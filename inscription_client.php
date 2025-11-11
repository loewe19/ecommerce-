<?php
require_once 'config.php';

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $adresse = trim($_POST['adresse']);
    $ville = trim($_POST['ville']);
    $code_postal = trim($_POST['code_postal']);
    $mot_passe = $_POST['mot_de_passe'];
    $confirmation_mot_passe = $_POST['confirmation_mot_de_passe'];

    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($mot_passe)) {
        $erreur = "Les champs obligatoires doivent être remplis.";
    } elseif ($mot_passe !== $confirmation_mot_passe) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($mot_passe) < 6) {
        $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "L'adresse email n'est pas valide.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $erreur = "Cet email est déjà utilisé par un autre client.";
        } else {
            // Hasher le mot de passe
            $mot_passe_hash = password_hash($mot_passe, PASSWORD_DEFAULT);
            
            // Insérer le nouveau client
            $stmt = $pdo->prepare("INSERT INTO clients (nom, prenom, email, telephone, adresse, ville, code_postal, mot_passe, date_inscription) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");

            if ($stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $ville, $code_postal, $mot_passe_hash])) {
                // Redirection immédiate vers la page de connexion
                header('Location: connexion_client.php?inscription=success');
                exit;
            } else {
                $erreur = "Une erreur est survenue lors de la création du compte.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription Client - Maison Harmonie</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #8a6d3b 0%, #d4b483 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 500px;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #8a6d3b 0%, #a88c5b 100%);
        }

        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            margin-bottom: 15px;
        }

        .logo h1 {
            color: #8a6d3b;
            font-size: 28px;
            margin-bottom: 5px;
        }

        .logo p {
            color: #666;
            font-size: 14px;
        }

        .register-header h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .register-header p {
            color: #666;
            font-size: 14px;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group.full-width {
            width: 100%;
        }

        .form-group.half-width {
            flex: 1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group label.required::after {
            content: '*';
            color: #e74c3c;
            margin-left: 4px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }

        .form-group input:focus {
            outline: none;
            border-color: #8a6d3b;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(138, 109, 59, 0.1);
        }

        .form-group input:valid {
            border-color: #4CAF50;
        }

        .btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #8a6d3b 0%, #a88c5b 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(138, 109, 59, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(138, 109, 59, 0.3);
        }

        .btn:active {
            transform: translateY(0);
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid #fcc;
            font-size: 14px;
        }

        .links {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .links a {
            color: #8a6d3b;
            text-decoration: none;
            font-size: 14px;
            margin: 0 10px;
            font-weight: 500;
            display: inline-block;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }

        .links a:hover {
            color: #7a5d2b;
            background-color: rgba(138, 109, 59, 0.1);
            text-decoration: none;
        }

        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            padding-left: 5px;
        }

        .form-note {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
            font-style: italic;
        }

        /* Animation d'entrée */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .register-container {
            animation: fadeIn 0.6s ease-out;
        }

        /* Responsive */
        @media (max-width: 520px) {
            .register-container {
                padding: 30px 20px;
                border-radius: 15px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }

        /* Icônes pour les champs */
        .form-group i {
            position: absolute;
            right: 16px;
            top: 42px;
            color: #999;
            cursor: pointer;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="logo">
                <h1><i class="fas fa-home"></i> Maison Harmonie</h1>
                <p>Votre spécialiste en décoration d'intérieur</p>
            </div>
            <h2>Créer un compte client</h2>
            <p>Rejoignez notre communauté de passionnés</p>
        </div>

        <?php if (!empty($erreur)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erreur); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group half-width">
                    <label for="nom" class="required">Nom :</label>
                    <input type="text" id="nom" name="nom" required 
                           value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>"
                           placeholder="Votre nom">
                    <i class="fas fa-user"></i>
                </div>

                <div class="form-group half-width">
                    <label for="prenom" class="required">Prénom :</label>
                    <input type="text" id="prenom" name="prenom" required 
                           value="<?php echo isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : ''; ?>"
                           placeholder="Votre prénom">
                    <i class="fas fa-user"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="email" class="required">Email :</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                       placeholder="exemple@email.com">
                <i class="fas fa-envelope"></i>
            </div>

            <div class="form-group">
                <label for="telephone">Téléphone :</label>
                <input type="tel" id="telephone" name="telephone" 
                       value="<?php echo isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : ''; ?>"
                       placeholder="+33 1 23 45 67 89">
                <i class="fas fa-phone"></i>
                <div class="form-note">Optionnel - pour les notifications de commande</div>
            </div>

            <div class="form-group">
                <label for="adresse">Adresse :</label>
                <input type="text" id="adresse" name="adresse" 
                       value="<?php echo isset($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : ''; ?>"
                       placeholder="Votre adresse complète">
                <i class="fas fa-map-marker-alt"></i>
            </div>

            <div class="form-row">
                <div class="form-group half-width">
                    <label for="ville">Ville :</label>
                    <input type="text" id="ville" name="ville" 
                           value="<?php echo isset($_POST['ville']) ? htmlspecialchars($_POST['ville']) : ''; ?>"
                           placeholder="Votre ville">
                    <i class="fas fa-city"></i>
                </div>

                <div class="form-group half-width">
                    <label for="code_postal">Code postal :</label>
                    <input type="text" id="code_postal" name="code_postal" 
                           value="<?php echo isset($_POST['code_postal']) ? htmlspecialchars($_POST['code_postal']) : ''; ?>"
                           placeholder="75000">
                    <i class="fas fa-mail-bulk"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="mot_de_passe" class="required">Mot de passe :</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required
                       placeholder="Votre mot de passe">
                <i class="fas fa-lock password-toggle"></i>
                <div class="password-requirements">Minimum 6 caractères</div>
            </div>

            <div class="form-group">
                <label for="confirmation_mot_de_passe" class="required">Confirmer le mot de passe :</label>
                <input type="password" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" required
                       placeholder="Confirmez votre mot de passe">
                <i class="fas fa-lock password-toggle"></i>
            </div>

            <button type="submit" class="btn">
                <i class="fas fa-user-plus"></i> Créer mon compte client
            </button>
        </form>

        <div class="links">
            <a href="connexion_client.php"><i class="fas fa-sign-in-alt"></i> Déjà un compte ?</a>
            <a href="index.php"><i class="fas fa-arrow-left"></i> Retour à l'accueil</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Afficher/masquer le mot de passe
            const passwordToggles = document.querySelectorAll('.password-toggle');
            
            passwordToggles.forEach(toggle => {
                toggle.addEventListener('click', function() {
                    const input = this.parentElement.querySelector('input');
                    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                    input.setAttribute('type', type);
                    this.classList.toggle('fa-lock');
                    this.classList.toggle('fa-lock-open');
                });
            });

            // Validation en temps réel des mots de passe
            const passwordInput = document.getElementById('mot_de_passe');
            const confirmInput = document.getElementById('confirmation_mot_de_passe');
            
            function validatePassword() {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (confirm && password !== confirm) {
                    confirmInput.style.borderColor = '#e74c3c';
                } else if (confirm) {
                    confirmInput.style.borderColor = '#4CAF50';
                }
            }
            
            passwordInput.addEventListener('input', validatePassword);
            confirmInput.addEventListener('input', validatePassword);

            // Animation pour les champs de formulaire
            const inputs = document.querySelectorAll('input');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.parentElement.classList.remove('focused');
                    }
                });
            });
        });
    </script>
</body>
</html>