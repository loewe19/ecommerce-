<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isClientLoggedIn()) {
    header('Location: connexion_client.php');
    exit;
}

// Vérifier si le panier n'est pas vide
if (!isset($_SESSION['panier']) || empty($_SESSION['panier'])) {
    $_SESSION['erreur'] = "Votre panier est vide.";
    header('Location: panier.php');
    exit;
}

try {
    // Démarrer une transaction
    $pdo->beginTransaction();

    // Récupérer les informations du client
    $client_id = $_SESSION['client_id'];
    $stmt_client = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt_client->execute([$client_id]);
    $client = $stmt_client->fetch(PDO::FETCH_ASSOC);

    if (!$client) {
        throw new Exception("Client non trouvé.");
    }

    // Calculer le total du panier
    $total = 0;
    $produits_panier = [];

    foreach ($_SESSION['panier'] as $produit_id => $quantite) {
        $stmt_produit = $pdo->prepare("SELECT * FROM produits WHERE id = ? AND stock >= ?");
        $stmt_produit->execute([$produit_id, $quantite]);
        $produit = $stmt_produit->fetch(PDO::FETCH_ASSOC);

        if (!$produit) {
            throw new Exception("Produit non disponible ou stock insuffisant.");
        }

        $sous_total = $produit['prix'] * $quantite;
        $total += $sous_total;

        $produits_panier[] = [
            'produit' => $produit,
            'quantite' => $quantite,
            'sous_total' => $sous_total
        ];
    }

    // Vérifier le mode de paiement
    $mode_paiement = $_POST['mode_paiement'] ?? 'mobile_money';
    $statut_paiement = 'en_attente'; // À modifier selon le résultat du paiement

    // Insérer la commande
    $stmt_commande = $pdo->prepare("
        INSERT INTO commandes 
        (client_id, total, statut, mode_paiement, statut_paiement, date_commande) 
        VALUES (?, ?, 'en_attente', ?, ?, NOW())
    ");
    
    $stmt_commande->execute([
        $client_id, 
        $total, 
        $mode_paiement, 
        $statut_paiement
    ]);

    $commande_id = $pdo->lastInsertId();

    // Insérer les produits de la commande
    $stmt_commande_produit = $pdo->prepare("
        INSERT INTO commandes_produits 
        (commande_id, produit_id, quantite, prix_unitaire) 
        VALUES (?, ?, ?, ?)
    ");

    foreach ($produits_panier as $item) {
        $stmt_commande_produit->execute([
            $commande_id,
            $item['produit']['id'],
            $item['quantite'],
            $item['produit']['prix']
        ]);

        // Mettre à jour le stock
        $nouveau_stock = $item['produit']['stock'] - $item['quantite'];
        $stmt_update_stock = $pdo->prepare("UPDATE produits SET stock = ? WHERE id = ?");
        $stmt_update_stock->execute([$nouveau_stock, $item['produit']['id']]);
    }

    // Valider la transaction
    $pdo->commit();

    // Vider le panier
    unset($_SESSION['panier']);

    // Rediriger vers la page de confirmation
    $_SESSION['commande_id'] = $commande_id;
    $_SESSION['message_succes'] = "Votre commande a été passée avec succès !";
    header('Location: confirmation_commande.php');
    exit;

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    $pdo->rollBack();
    
    $_SESSION['erreur'] = "Erreur lors du traitement de la commande : " . $e->getMessage();
    header('Location: panier.php');
    exit;
}
?>