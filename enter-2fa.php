<?php
session_start();

// Vérifier qu'il y a une tentative de connexion en attente
if(!isset($_SESSION['pending_admin'])) {
    header("Location: connexion_admin.php");
    exit();
}

$admin = $_SESSION['pending_admin'];
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification 2FA - Maison Harmonie</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        input[type="text"] { width: 200px; padding: 15px; border: 2px solid #ddd; border-radius: 5px; font-size: 18px; text-align: center; letter-spacing: 5px; }
        button { padding: 15px 30px; background: #007bff; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-top: 20px; }
        button:hover { background: #0056b3; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .backup-link { margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>📱 Vérification en Deux Étapes</h2>
        <p>Ouvrez votre application <strong>Google Authenticator</strong> et entrez le code à 6 chiffres :</p>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="verify-2fa-login.php">
            <div>
                <input type="text" name="twofa_code" placeholder="000000" required maxlength="6" pattern="[0-9]{6}" autofocus>
            </div>
            <button type="submit">Vérifier et se connecter</button>
        </form>
        
        <div class="backup-link">
            <p><a href="backup-login.php">🔑 Utiliser un code de secours</a></p>
        </div>
        
        <p style="margin-top: 30px; color: #666; font-size: 14px;">
            Connecté en tant que :<br>
            <strong><?php echo $admin['email']; ?></strong>
        </p>
    </div>
</body>
</html>