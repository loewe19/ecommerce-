<?php
require_once 'config.php';

$erreur = '';

// Vérifier si l'utilisateur vient de s'inscrire
if (isset($_GET['inscription']) && $_GET['inscription'] === 'success') {
    $succes_inscription = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (!empty($email) && !empty($password)) {
        // Vérifier les identifiants du client
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ?");
        $stmt->execute([$email]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($client && password_verify($password, $client['mot_passe'])) {
            // Connexion réussie
            $_SESSION['client_id'] = $client['id'];
            $_SESSION['client_nom'] = $client['nom'];
            $_SESSION['client_prenom'] = $client['prenom'];
            $_SESSION['client_email'] = $client['email'];
            
            // CORRECTION : derniere_connexion au lieu de derniere_connexio
            $update_stmt = $pdo->prepare("UPDATE clients SET derniere_connexion = NOW() WHERE id = ?");
            $update_stmt->execute([$client['id']]);
            
            // Redirection vers la page d'accueil
            header('Location: index.php');
            exit;
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}

// Vérifier si le client est déjà connecté
if (isset($_SESSION['client_id'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Client - Maison Harmonie</title>
    <style>
        /* Reset et styles de base */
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
            color: #333;
            line-height: 1.6;
        }

        /* Conteneur principal */
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
            position: relative;
        }

        /* En-tête avec effet de vague */
        .login-header {
            background: linear-gradient(135deg, #8a6d3b 0%, #a88c5b 100%);
            color: white;
            padding: 40px 30px 30px;
            text-align: center;
            position: relative;
        }

        .login-header::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 100%;
            height: 20px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120' preserveAspectRatio='none'%3E%3Cpath d='M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z' fill='%23ffffff'%3E%3C/path%3E%3C/svg%3E");
            background-size: cover;
        }

        .logo {
            margin-bottom: 15px;
        }

        .logo h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
            letter-spacing: 1px;
        }

        .logo p {
            font-size: 14px;
            opacity: 0.9;
            font-weight: 300;
        }

        .login-header h2 {
            font-size: 24px;
            font-weight: 600;
            margin-top: 10px;
        }

        /* Corps du formulaire */
        .login-body {
            padding: 40px 30px 30px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #eaeaea;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }

        .form-group input:focus {
            outline: none;
            border-color: #8a6d3b;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(138, 109, 59, 0.1);
        }

        /* Options supplémentaires */
        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #8a6d3b;
        }

        .forgot-password {
            color: #8a6d3b;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: #7a5d2b;
            text-decoration: underline;
        }

        /* Bouton de connexion */
        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #8a6d3b 0%, #a88c5b 100%);
            color: white;
            border: none;
            border-radius: 12px;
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

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(138, 109, 59, 0.3);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        /* Messages */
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

        .success-message {
            background: #efe;
            color: #363;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            border: 1px solid #cfc;
            font-size: 14px;
        }

        /* Séparateur */
        .separator {
            display: flex;
            align-items: center;
            margin: 30px 0;
            color: #999;
            font-size: 14px;
        }

        .separator::before,
        .separator::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #eaeaea;
        }

        .separator span {
            padding: 0 15px;
        }

        /* Liens supplémentaires */
        .login-links {
            text-align: center;
            margin-top: 25px;
        }

        .login-links a {
            display: block;
            color: #8a6d3b;
            text-decoration: none;
            margin-bottom: 12px;
            font-weight: 500;
            transition: color 0.3s;
            padding: 10px;
            border-radius: 8px;
        }

        .login-links a:hover {
            color: #7a5d2b;
            background-color: rgba(138, 109, 59, 0.05);
        }

        .login-links a i {
            margin-right: 8px;
        }

        /* Pied de page */
        .login-footer {
            text-align: center;
            padding: 20px;
            background-color: #f9f9f9;
            color: #777;
            font-size: 13px;
        }

        /* Animation d'entrée */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-container {
            animation: fadeIn 0.6s ease-out;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-container {
                border-radius: 15px;
            }
            
            .login-header {
                padding: 30px 20px 20px;
            }
            
            .login-body {
                padding: 30px 20px 20px;
            }
            
            .login-options {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }

        /* Indicateur de champ requis */
        .required::after {
            content: '*';
            color: #e74c3c;
            margin-left: 4px;
        }

        /* Icônes de champ */
        .form-group i {
            position: absolute;
            right: 20px;
            top: 42px;
            color: #999;
            cursor: pointer;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <h1><i class="fas fa-home"></i> Maison Harmonie</h1>
                <p>Votre univers de décoration d'intérieur</p>
            </div>
            <h2>Connexion Client</h2>
        </div>
        
        <div class="login-body">
            <?php if (!empty($erreur)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($erreur); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($succes_inscription)): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($succes_inscription); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="client_email" class="required">Email :</label>
                    <input type="email" id="client_email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                           placeholder="exemple@email.com">
                    <i class="fas fa-envelope"></i>
                </div>

                <div class="form-group">
                    <label for="client_password" class="required">Mot de passe :</label>
                    <input type="password" id="client_password" name="password" required
                           placeholder="Votre mot de passe">
                    <i class="fas fa-lock password-toggle"></i>
                </div>

                <div class="login-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Se souvenir de moi</label>
                    </div>
                    <a href="mot_de_passe_oublie.php" class="forgot-password">Mot de passe oublié ?</a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>

            <div class="separator">
                <span>Ou</span>
            </div>

            <div class="login-links">
                <a href="inscription_client.php">
                    <i class="fas fa-user-plus"></i> Créer un compte client
                </a>
                <a href="index.php">
                    <i class="fas fa-arrow-left"></i> Retour à l'accueil
                </a>
            </div>
        </div>
        
        <div class="login-footer">
            <p>&copy; 2023 Maison Harmonie. Tous droits réservés.</p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
            
            // Afficher/masquer le mot de passe
            const passwordInput = document.getElementById('client_password');
            const passwordIcon = document.querySelector('.password-toggle');
            
            passwordIcon.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                this.classList.toggle('fa-lock');
                this.classList.toggle('fa-lock-open');
            });
        });
    </script>
</body>
</html>