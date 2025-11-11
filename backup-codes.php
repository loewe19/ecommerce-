<?php
session_start();

// Vérifier que l'admin est connecté et a des codes à afficher
if(!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || !isset($_SESSION['backup_codes'])) {
    header("Location: connexion_admin.php");
    exit();
}

$backupCodes = $_SESSION['backup_codes'];
// Nettoyer la session après affichage
unset($_SESSION['backup_codes']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Codes de Secours - Maison Harmonie</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 40px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; padding: 20px; border-radius: 5px; margin: 20px 0; }
        .backup-codes { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin: 30px 0; }
        .code { font-family: 'Courier New', monospace; padding: 15px; background: #f8f9fa; border: 1px dashed #dee2e6; text-align: center; font-size: 16px; font-weight: bold; }
        .btn { display: inline-block; padding: 12px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
        .btn-success { background: #28a745; }
        .btn:hover { opacity: 0.9; }
        .print-btn { background: #6c757d; }
    </style>
</head>
<body>
    <div class="container">
        <h2 style="text-align: center; color: #28a745;">✅ 2FA Activé avec Succès !</h2>
        
        <div class="warning">
            <h3>⚠️ CONSERVEZ CES CODES EN SÉCURITÉ !</h3>
            <p><strong>Ces codes sont votre filet de sécurité.</strong> Utilisez-les si vous perdez l'accès à votre application d'authentification.</p>
            <p>Chaque code ne peut être utilisé qu'une seule fois.</p>
        </div>
        
        <h3>Vos codes de secours :</h3>
        <div class="backup-codes">
            <?php foreach($backupCodes as $index => $code): ?>
                <div class="code"><?php echo strtoupper($code); ?></div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 40px;">
            <p><strong>Conseils de sécurité :</strong></p>
            <ul style="text-align: left; display: inline-block; margin: 20px 0;">
                <li>Imprimez cette page et rangez-la en lieu sûr</li>
                <li>Sauvegardez les codes dans un gestionnaire de mots de passe</li>
                <li>Ne stockez pas les codes sur votre ordinateur</li>
                <li>Ne partagez jamais ces codes</li>
            </ul>
            
            <div style="margin-top: 30px;">
                <button class="btn print-btn" onclick="window.print()">🖨️ Imprimer cette page</button>
                <a href="admin_dashboard.php" class="btn btn-success">🚀 Accéder au Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>