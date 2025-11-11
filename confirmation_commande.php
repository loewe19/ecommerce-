<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté et a une commande en cours
if (!isClientLoggedIn() || !isset($_SESSION['commande_id'])) {
    header('Location: index.php');
    exit;
}

$commande_id = $_SESSION['commande_id'];

try {
    // Récupérer les détails de la commande
    $stmt_commande = $pdo->prepare("
        SELECT c.*, cl.prenom, cl.nom, cl.email, cl.telephone 
        FROM commandes c 
        JOIN clients cl ON c.client_id = cl.id 
        WHERE c.id = ?
    ");
    $stmt_commande->execute([$commande_id]);
    $commande = $stmt_commande->fetch(PDO::FETCH_ASSOC);

    if (!$commande) {
        throw new Exception("Commande non trouvée.");
    }

    // Récupérer les produits de la commande
    $stmt_produits = $pdo->prepare("
        SELECT cp.*, p.nom, p.image_url 
        FROM commandes_produits cp 
        JOIN produits p ON cp.produit_id = p.id 
        WHERE cp.commande_id = ?
    ");
    $stmt_produits->execute([$commande_id]);
    $produits_commande = $stmt_produits->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $_SESSION['erreur'] = "Erreur : " . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de commande - Maison Harmonie</title>
    <style>
        :root {
            --primary-color: #8a6d3b;
            --primary-light: #d4b483;
            --success-color: #28a745;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .success-icon {
            text-align: center;
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        h1 {
            text-align: center;
            color: var(--success-color);
            margin-bottom: 30px;
        }
        
        .commande-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .produits-list {
            margin-bottom: 30px;
        }
        
        .produit-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .produit-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 0 10px;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: var(--primary-light);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-icon">✅</div>
        <h1>Commande Confirmée !</h1>
        
        <div class="commande-info">
            <h3>Détails de la commande</h3>
            <p><strong>Numéro de commande :</strong> #<?= str_pad($commande['id'], 6, '0', STR_PAD_LEFT) ?></p>
            <p><strong>Date :</strong> <?= date('d/m/Y à H:i', strtotime($commande['date_commande'])) ?></p>
            <p><strong>Total :</strong> <?= number_format($commande['total'], 0, ',', ' ') ?> FCFA</p>
            <p><strong>Mode de paiement :</strong> <?= ucfirst(str_replace('_', ' ', $commande['mode_paiement'])) ?></p>
            <p><strong>Statut :</strong> <span style="color: var(--success-color);"><?= ucfirst($commande['statut']) ?></span></p>
        </div>
        
        <div class="produits-list">
            <h3>Produits commandés</h3>
            <?php foreach ($produits_commande as $produit): ?>
                <div class="produit-item">
                    <?php if ($produit['image_url']): ?>
                        <img src="<?= $produit['image_url'] ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" class="produit-image">
                    <?php else: ?>
                        <div style="width: 80px; height: 80px; background: #eee; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 15px;">
                            🛍️
                        </div>
                    <?php endif; ?>
                    <div>
                        <h4><?= htmlspecialchars($produit['nom']) ?></h4>
                        <p>Quantité : <?= $produit['quantite'] ?></p>
                        <p>Prix unitaire : <?= number_format($produit['prix_unitaire'], 0, ',', ' ') ?> FCFA</p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="actions">
            <a href="boutique.php" class="btn">🛒 Continuer mes achats</a>
            <a href="mes_commandes.php" class="btn">📋 Voir mes commandes</a>
        </div>
    </div>
</body>
</html>

<?php
// Nettoyer la session après affichage
unset($_SESSION['commande_id']);
?>