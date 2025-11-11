<?php
require_once 'config.php';

// Journalisation pour le débogage
file_put_contents('paiement_log.txt', date('Y-m-d H:i:s') . " - Callback reçu: " . json_encode($_POST) . "\n", FILE_APPEND);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    
    // Vérifier la signature si nécessaire
    $reference = $data['reference'] ?? '';
    $status = $data['status'] ?? '';
    $amount = $data['amount'] ?? 0;
    
    if (!empty($reference)) {
        // Trouver la commande correspondante
        $stmt = $pdo->prepare("SELECT * FROM commandes WHERE reference_paiement = ?");
        $stmt->execute([$reference]);
        $commande = $stmt->fetch();
        
        if ($commande) {
            if ($status === 'success') {
                // Paiement réussi
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'payee', date_paiement = NOW() WHERE reference_paiement = ?");
                $stmt->execute([$reference]);
                
                // Mettre à jour les stocks
                $stmt = $pdo->prepare("SELECT produit_id, quantite FROM commande_produits WHERE commande_id = ?");
                $stmt->execute([$commande['id']]);
                $produits = $stmt->fetchAll();
                
                foreach ($produits as $produit) {
                    $stmt = $pdo->prepare("UPDATE produits SET stock = stock - ? WHERE id = ?");
                    $stmt->execute([$produit['quantite'], $produit['produit_id']]);
                }
                
                // Envoyer un email de confirmation
                // (code d'envoi d'email à implémenter)
                
            } else {
                // Paiement échoué
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'echec_paiement' WHERE reference_paiement = ?");
                $stmt->execute([$reference]);
            }
        }
    }
    
    // Répondre à Mesomb
    http_response_code(200);
    echo "OK";
    exit;
}
?>