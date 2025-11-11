<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
$est_connecte = isClientLoggedIn();
$nom_client = $est_connecte ? $_SESSION['client_prenom'] . ' ' . $_SESSION['client_nom'] : '';

// Calculer le nombre d'articles dans le panier
$nombre_articles_panier = 0;
if (isset($_SESSION['panier'])) {
    $nombre_articles_panier = array_sum($_SESSION['panier']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Maison Harmonie</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ===== VARIABLES ET RESET ===== */
        :root {
            --primary-color: #8a6d3b;
            --primary-dark: #7a5d2b;
            --primary-light: #d4b483;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --light-bg: #f8f9fa;
            --border-color: #e9ecef;
            --text-light: #6c757d;
            --shadow: 0 5px 15px rgba(0,0,0,0.1);
            --shadow-hover: 0 10px 30px rgba(0,0,0,0.15);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #fff;
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* ===== HEADER IDENTIQUE À L'ACCUEIL ===== */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            transition: var(--transition);
        }

        .header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: var(--shadow);
        }

        .header-top {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            padding: 8px 0;
            font-size: 0.9rem;
            text-align: center;
        }

        .header-main {
            padding: 15px 0;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            position: relative;
        }

        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--primary-color);
        }

        .logo a {
            text-decoration: none;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 1.5rem;
        }

        .logo-icon {
            font-size: 2rem;
        }

        .logo-text {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .main-nav {
            display: flex;
            gap: 30px;
        }

        .nav-link {
            text-decoration: none;
            color: var(--secondary-color);
            font-weight: 500;
            padding: 8px 0;
            position: relative;
            transition: var(--transition);
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--primary-color);
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: var(--transition);
        }

        .nav-link:hover::after,
        .nav-link.active::after {
            width: 100%;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .search-box {
            display: flex;
            background: var(--light-bg);
            border-radius: 25px;
            padding: 8px 15px;
            border: 1px solid var(--border-color);
            transition: var(--transition);
        }

        .search-box:focus-within {
            box-shadow: 0 0 0 2px rgba(138, 109, 59, 0.2);
            border-color: var(--primary-color);
        }

        .search-box input {
            border: none;
            background: none;
            outline: none;
            width: 200px;
            padding: 5px;
        }

        .search-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--primary-color);
            transition: var(--transition);
        }

        .account-section {
            display: flex;
            align-items: center;
        }

        .auth-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .auth-btn {
            padding: 10px 20px;
            border: 2px solid var(--primary-color);
            border-radius: 25px;
            text-decoration: none;
            color: var(--primary-color);
            font-weight: 500;
            transition: var(--transition);
            background: white;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .auth-btn.primary {
            background: var(--primary-color);
            color: white;
        }

        .auth-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .user-menu {
            position: relative;
            cursor: pointer;
        }

        .user-welcome {
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 25px;
            font-size: 14px;
            color: white;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-hover);
            min-width: 200px;
            display: none;
            z-index: 1000;
        }

        .user-menu:hover .user-dropdown {
            display: block;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            text-decoration: none;
            color: var(--secondary-color);
            border-bottom: 1px solid var(--light-bg);
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .dropdown-item:hover {
            background: var(--light-bg);
            color: var(--primary-color);
        }

        .cart-btn {
            position: relative;
            padding: 10px;
            background: var(--light-bg);
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: var(--primary-color);
            transition: var(--transition);
        }

        .cart-count {
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 18px;
            text-align: center;
            font-weight: 600;
        }

        /* ===== HERO SECTION CONTACT ===== */
        .contact-hero {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 180px 0 100px;
            text-align: center;
            margin-top: 80px;
        }

        .contact-hero h1 {
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            margin-bottom: 20px;
            font-weight: 700;
        }

        .contact-hero p {
            font-size: clamp(1.1rem, 2.5vw, 1.3rem);
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        /* ===== SECTION CONTACT PRINCIPALE ===== */
        .contact-main {
            padding: 80px 0;
            background: var(--light-bg);
        }

        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
        }

        /* ===== INFORMATIONS DE CONTACT ===== */
        .contact-info {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .section-title {
            font-size: clamp(2rem, 4vw, 2.2rem);
            margin-bottom: 40px;
            color: var(--secondary-color);
            position: relative;
            font-weight: 700;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            width: 60px;
            height: 4px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 2px;
        }

        .contact-method {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 25px;
            background: var(--light-bg);
            border-radius: 15px;
            transition: var(--transition);
            border: 1px solid transparent;
        }

        .contact-method:hover {
            transform: translateX(10px);
            background: white;
            border-color: var(--primary-color);
            box-shadow: var(--shadow);
        }

        .contact-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
            transition: var(--transition);
        }

        .contact-method:hover .contact-icon {
            transform: scale(1.1);
        }

        .contact-details h3 {
            margin-bottom: 8px;
            color: var(--secondary-color);
            font-size: 1.2rem;
            font-weight: 600;
        }

        .contact-details p {
            color: var(--text-light);
            margin: 0;
            line-height: 1.5;
        }

        /* ===== FORMULAIRE DE CONTACT ===== */
        .contact-form-container {
            background: white;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: var(--shadow);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 1rem;
        }

        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 16px;
            transition: var(--transition);
            background: var(--light-bg);
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 0 0 3px rgba(138, 109, 59, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
            line-height: 1.5;
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%238a6d3b' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 20px center;
            padding-right: 50px;
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            font-family: inherit;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(138, 109, 59, 0.4);
        }

        .btn-submit:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* ===== SECTION CARTE ===== */
        .map-section {
            padding: 80px 0;
            background: white;
        }

        .map-container {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-hover);
            background: white;
        }

        .map-header {
            padding: 30px;
            background: var(--light-bg);
            border-bottom: 1px solid var(--border-color);
        }

        .map-header h2 {
            color: var(--secondary-color);
            margin-bottom: 10px;
            font-size: 1.8rem;
        }

        .map-header p {
            color: var(--text-light);
            margin: 0;
        }

        .map-frame {
            width: 100%;
            height: 400px;
            border: none;
        }

        .map-info {
            padding: 25px 30px;
            background: white;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .info-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .info-content h4 {
            color: var(--secondary-color);
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .info-content p {
            color: var(--text-light);
            margin: 0;
            font-size: 0.9rem;
        }

        /* ===== SECTION FAQ ===== */
        .faq-section {
            padding: 80px 0;
            background: var(--light-bg);
        }

        .faq-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .faq-item {
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            overflow: hidden;
            background: white;
            transition: var(--transition);
        }

        .faq-item:hover {
            border-color: var(--primary-color);
        }

        .faq-question {
            padding: 25px;
            background: white;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: var(--secondary-color);
            transition: var(--transition);
            font-size: 1.1rem;
        }

        .faq-question:hover {
            background: var(--light-bg);
        }

        .faq-question span:last-child {
            font-size: 1.3rem;
            transition: transform 0.3s ease;
            color: var(--primary-color);
        }

        .faq-item.active .faq-question span:last-child {
            transform: rotate(45deg);
        }

        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.4s ease;
            background: white;
        }

        .faq-item.active .faq-answer {
            padding: 0 25px 25px;
            max-height: 500px;
        }

        .faq-answer p {
            color: var(--text-light);
            line-height: 1.7;
            margin: 0;
        }

        /* ===== SECTION RÉSEAUX SOCIAUX ===== */
        .social-section {
            padding: 60px 0;
            background: white;
            text-align: center;
        }

        .social-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            max-width: 600px;
            margin: 40px auto 0;
        }

        .social-item {
            padding: 30px;
            background: var(--light-bg);
            border-radius: 15px;
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
        }

        .social-item:hover {
            transform: translateY(-5px);
            background: white;
            box-shadow: var(--shadow);
        }

        .social-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: block;
        }

        .social-item h3 {
            color: var(--secondary-color);
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .social-item p {
            color: var(--text-light);
            margin: 0;
            font-size: 0.9rem;
        }

        /* ===== FOOTER IDENTIQUE ===== */
        .footer {
            background: linear-gradient(135deg, var(--secondary-color), #34495e);
            color: white;
            padding: 80px 0 0;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-section h3 {
            font-size: 1.4rem;
            margin-bottom: 20px;
            color: var(--primary-light);
        }

        .footer-section h4 {
            font-size: 1.1rem;
            margin-bottom: 20px;
            color: var(--primary-light);
        }

        .footer-section a {
            display: block;
            color: #bdc3c7;
            text-decoration: none;
            margin-bottom: 12px;
            transition: var(--transition);
        }

        .footer-section a:hover {
            color: var(--primary-light);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .social-links a {
            background: rgba(255,255,255,0.1);
            padding: 10px 15px;
            border-radius: 8px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }

        .social-links a:hover {
            background: var(--primary-color);
        }

        .newsletter-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .newsletter-form input {
            flex: 1;
            min-width: 200px;
            padding: 12px 15px;
            border: none;
            border-radius: 5px;
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .newsletter-form button {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding: 30px 0;
            text-align: center;
            color: #bdc3c7;
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .contact-grid {
                gap: 40px;
            }
            
            .contact-info,
            .contact-form-container {
                padding: 40px 30px;
            }
        }

        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }

            .main-nav {
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: var(--shadow);
                display: none;
                gap: 15px;
            }

            .main-nav.active {
                display: flex;
            }

            .header-actions {
                gap: 10px;
            }

            .search-box input {
                width: 150px;
            }

            .auth-buttons {
                flex-direction: column;
                gap: 5px;
            }

            .auth-btn {
                padding: 8px 15px;
                font-size: 0.8rem;
            }

            .contact-hero {
                padding: 150px 0 80px;
                margin-top: 70px;
            }

            .contact-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }

            .contact-info,
            .contact-form-container {
                padding: 35px 25px;
            }

            .contact-method {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }

            .map-info {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .info-item {
                justify-content: center;
            }

            .social-grid {
                grid-template-columns: 1fr;
            }

            .newsletter-form {
                flex-direction: column;
            }

            .newsletter-form input {
                min-width: auto;
            }
        }

        @media (max-width: 480px) {
            .header-content {
                padding: 0 15px;
            }

            .logo a {
                font-size: 1.2rem;
            }

            .logo-icon {
                font-size: 1.5rem;
            }

            .search-box {
                display: none;
            }

            .contact-hero h1 {
                font-size: 2rem;
            }

            .contact-info,
            .contact-form-container {
                padding: 30px 20px;
            }

            .section-title {
                font-size: 1.8rem;
            }

            .faq-question {
                padding: 20px;
                font-size: 1rem;
            }

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .social-links {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Header identique à l'accueil -->
    <header class="header" id="mainHeader">
        <div class="header-top">
            <div class="container">
                <div class="header-promo">
                    <span>📦 Livraison offerte dès 50 000 FCFA | 🔄 Retour gratuit 30 jours | 💬 Service client 7j/7</span>
                </div>
            </div>
        </div>
        
        <div class="header-main">
            <div class="container">
                <div class="header-content">
                    <button class="menu-toggle" id="menuToggle">☰</button>
                    
                    <div class="logo">
                        <a href="index.php">
                            <span class="logo-icon">🏠</span>
                            <span class="logo-text">Maison Harmonie</span>
                        </a>
                    </div>
                    
                    <nav class="main-nav" id="mainNav">
                        <a href="index.php" class="nav-link">Accueil</a>
                        <a href="boutique.php" class="nav-link">Boutique</a>
                        <a href="a_propos.php" class="nav-link">À propos</a>
                        <a href="contact.php" class="nav-link active">Contact</a>
                    </nav>
                        <div class="account-section">
                            <?php if (isAdminLoggedIn()): ?>
                                <div class="user-menu">
                                    <span class="user-welcome">⚙️ Admin</span>
                                    <div class="user-dropdown">
                                        <a href="admin_dashboard.php" class="dropdown-item">📊 Tableau de bord</a>
                                        <a href="produits.php" class="dropdown-item">📦 Gérer produits</a>
                                        <a href="deconnexion_admin.php" class="dropdown-item">🚪 Déconnexion</a>
                                    </div>
                                </div>
                            <?php elseif (isClientLoggedIn()): ?>
                                <div class="user-menu">
                                    <span class="user-welcome">👋 <?= htmlspecialchars($_SESSION['client_prenom']) ?></span>
                                    <div class="user-dropdown">
                                        <a href="mon_compte.php" class="dropdown-item">👤 Mon compte</a>
                                        <a href="mes_commandes.php" class="dropdown-item">📋 Mes commandes</a>
                                        <a href="mes_favoris.php" class="dropdown-item">❤️ Mes favoris</a>
                                        <a href="deconnexion_client.php" class="dropdown-item">🚪 Déconnexion</a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="auth-buttons">
                                    <a href="connexion_client.php" class="auth-btn">Connexion</a>
                                    <a href="inscription_client.php" class="auth-btn primary">Inscription</a>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <a href="panier.php" class="cart-btn">
                            🛒
                            <?php if ($nombre_articles_panier > 0): ?>
                                <span class="cart-count"><?= $nombre_articles_panier ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section Contact -->
    <section class="contact-hero">
        <div class="container">
            <h1>Contactez-Nous</h1>
            <p>Une question, un projet déco ? Notre équipe est là pour vous accompagner</p>
        </div>
    </section>

    <!-- Section Contact Principale -->
    <section class="contact-main">
        <div class="container">
            <div class="contact-grid">
                <!-- Informations de contact -->
                <div class="contact-info">
                    <h2 class="section-title">Nos Coordonnées</h2>
                    
                    <div class="contact-method">
                        <div class="contact-icon">📍</div>
                        <div class="contact-details">
                            <h3>Notre Showroom</h3>
                            <p>Douala, Ndopassi<br>Rue des Artisans, Cameroun</p>
                        </div>
                    </div>
                    
                    <div class="contact-method">
                        <div class="contact-icon">📞</div>
                        <div class="contact-details">
                            <h3>Téléphone</h3>
                            <p>+237 653 125 629<br>Lun-Sam : 8h-19h</p>
                        </div>
                    </div>
                    
                    <div class="contact-method">
                        <div class="contact-icon">✉️</div>
                        <div class="contact-details">
                            <h3>Email</h3>
                            <p>contact@maisonharmonie.cm<br>Réponse sous 24h</p>
                        </div>
                    </div>
                    
                    <div class="contact-method">
                        <div class="contact-icon">🕒</div>
                        <div class="contact-details">
                            <h3>Horaires</h3>
                            <p>Lundi - Samedi : 8h-19h<br>Dimanche : 9h-17h</p>
                        </div>
                    </div>

                    <div class="contact-method">
                        <div class="contact-icon">💬</div>
                        <div class="contact-details">
                            <h3>Réponse Rapide</h3>
                            <p>Notre équipe s'engage à vous répondre dans les plus brefs délais</p>
                        </div>
                    </div>
                </div>

                <!-- Formulaire de contact -->
                <div class="contact-form-container">
                    <h2 class="section-title">Envoyez un Message</h2>
                    
                    <form id="contactForm" action="https://formspree.io/f/xdkgjjpl" method="POST">
                        <div class="form-group">
                            <label class="form-label" for="nom">Nom complet *</label>
                            <input type="text" class="form-control" id="nom" name="nom" 
                                   value="<?= $est_connecte ? htmlspecialchars($nom_client) : '' ?>" 
                                   required placeholder="Votre nom et prénom">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="email">Email *</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   value="<?= $est_connecte ? htmlspecialchars($_SESSION['client_email']) : '' ?>"
                                   required placeholder="votre@email.com">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="telephone">Téléphone</label>
                            <input type="tel" class="form-control" id="telephone" name="telephone"
                                   placeholder="+237 6XX XX XX XX">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="sujet">Sujet *</label>
                            <select class="form-control" id="sujet" name="sujet" required>
                                <option value="">Choisissez un sujet</option>
                                <option value="Question produit">Question sur un produit</option>
                                <option value="Commande">Suivi de commande</option>
                                <option value="Livraison">Question livraison</option>
                                <option value="Retour">Demande de retour</option>
                                <option value="Partenaire">Devenir partenaire</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="message">Message *</label>
                            <textarea class="form-control" id="message" name="message" 
                                      placeholder="Décrivez-nous votre demande en détail..." 
                                      required></textarea>
                        </div>
                        
                        <!-- Champs cachés Formspree -->
                        <input type="hidden" name="_subject" value="Nouveau message depuis Maison Harmonie">
                        <input type="hidden" name="_replyto" id="replyTo">
                        <input type="hidden" name="_cc" value="contact@maisonharmonie.cm">
                        <input type="text" name="_gotcha" style="display:none">
                        
                        <button type="submit" id="submitBtn" class="btn-submit">
                            📤 Envoyer le message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Carte -->
    <section class="map-section">
        <div class="container">
            <div class="map-container">
                <div class="map-header">
                    <h2>Notre Localisation</h2>
                    <p>Venez nous rencontrer dans notre showroom à Douala</p>
                </div>
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3979.949293233536!2d9.708583974852295!3d4.060251095995101!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x1061126c80b60c31%3A0x5a6f6d3e7a6a4a4a!2sDouala%20Ndopassi!5e0!3m2!1sfr!2scm!4v1700000000000!5m2!1sfr!2scm" 
                    class="map-frame"
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
                <div class="map-info">
                    <div class="info-item">
                        <div class="info-icon">📍</div>
                        <div class="info-content">
                            <h4>Adresse</h4>
                            <p>Douala Ndopassi, Rue des Artisans</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon">📞</div>
                        <div class="info-content">
                            <h4>Téléphone</h4>
                            <p>+237 653 125 629</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-icon">🕒</div>
                        <div class="info-content">
                            <h4>Horaires</h4>
                            <p>Lun-Sam: 8h-19h<br>Dim: 9h-17h</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section FAQ -->
    <section class="faq-section">
        <div class="container">
            <div class="faq-container">
                <h2 class="section-title" style="text-align: center;">Questions Fréquentes</h2>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>Quels sont les délais de livraison à Douala ?</span>
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        <p>À Douala, la livraison se fait sous 24 à 48 heures. Pour les autres villes du Cameroun, comptez 3 à 7 jours ouvrés selon votre localisation.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>Proposez-vous l'assemblage des meubles ?</span>
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Oui, nous proposons un service d'assemblage à domicile pour 5 000 FCFA. Ce service est disponible dans tout Douala et ses environs.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <span>Comment puis-je retourner un article ?</span>
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Vous avez 14 jours pour retourner un article non utilisé dans son emballage d'origine. Les retours sont gratuits et le remboursement est effectué sous 5 jours ouvrés.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <span>Acceptez-vous les commandes sur mesure ?</span>
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Oui, nous réalisons des meubles sur mesure. Contactez-nous pour discuter de votre projet et obtenir un devis personnalisé.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <span>Quelles sont vos méthodes de paiement ?</span>
                        <span>+</span>
                    </div>
                    <div class="faq-answer">
                        <p>Nous acceptons les paiements en espèces, par mobile money (Orange Money, MTN Mobile Money), virements bancaires et cartes bancaires.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Réseaux Sociaux -->
    <section class="social-section">
        <div class="container">
            <h2 class="section-title" style="text-align: center;">Suivez-Nous</h2>
            <p style="text-align: center; font-size: 1.1rem; color: var(--text-light); max-width: 600px; margin: 0 auto 40px;">
                Restez connecté avec Maison Harmonie sur les réseaux sociaux pour découvrir nos dernières inspirations déco
            </p>
            
            <div class="social-grid">
                <a href="#" class="social-item">
                    <span class="social-icon">📘</span>
                    <h3>Facebook</h3>
                    <p>Rejoignez notre communauté</p>
                </a>
                <a href="#" class="social-item">
                    <span class="social-icon">📷</span>
                    <h3>Instagram</h3>
                    <p>Découvrez nos inspirations</p>
                </a>
                <a href="#" class="social-item">
                    <span class="social-icon">🐦</span>
                    <h3>Pinterest</h3>
                    <p>Explorez nos tableaux déco</p>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer identique à l'accueil -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Maison Harmonie</h3>
                    <p>Votre spécialiste en meubles et décoration d'exception depuis 2024.</p>
                    <div class="social-links">
                        <a href="#"><span>📘</span> Facebook</a>
                        <a href="#"><span>📷</span> Instagram</a>
                        <a href="#"><span>🐦</span> Pinterest</a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Boutique</h4>
                    <a href="boutique.php?categorie=meubles">Meubles</a>
                    <a href="boutique.php?categorie=deco">Décoration</a>
                    <a href="boutique.php?categorie=luminaires">Luminaires</a>
                    <a href="boutique.php?categorie=textile">Textile</a>
                </div>
                <div class="footer-section">
                    <h4>Service client</h4>
                    <a href="contact.php">Contact</a>
                    <a href="livraison.php">Livraison</a>
                    <a href="retours.php">Retours</a>
                    <a href="cgv.php">CGV</a>
                </div>
                <div class="footer-section">
                    <h4>Newsletter</h4>
                    <p>Recevez nos inspirations et offres exclusives</p>
                    <form class="newsletter-form" id="newsletterForm">
                        <input type="email" placeholder="Votre email" required>
                        <button type="submit">S'abonner</button>
                    </form>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Maison Harmonie - Tous droits réservés | Créé avec ❤️ pour vos intérieurs</p>
            </div>
        </div>
    </footer>

    <script>
        // Menu mobile
        document.getElementById('menuToggle').addEventListener('click', function() {
            const nav = document.getElementById('mainNav');
            nav.classList.toggle('active');
            this.textContent = nav.classList.contains('active') ? '✕' : '☰';
        });

        // Header scroll
        window.addEventListener('scroll', function() {
            const header = document.getElementById('mainHeader');
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Recherche
        document.getElementById('searchInput')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const query = this.value.trim();
                if (query) {
                    window.location.href = `boutique.php?recherche=${encodeURIComponent(query)}`;
                }
            }
        });

        // FAQ
        const faqItems = document.querySelectorAll('.faq-item');
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question');
            question.addEventListener('click', () => {
                // Fermer tous les autres items
                faqItems.forEach(otherItem => {
                    if (otherItem !== item) {
                        otherItem.classList.remove('active');
                    }
                });
                
                // Ouvrir/fermer l'item actuel
                item.classList.toggle('active');
            });
        });

        // Gestion du formulaire Formspree
        const contactForm = document.getElementById('contactForm');
        const submitBtn = document.getElementById('submitBtn');

        // Mettre à jour le champ _replyto avec l'email saisi
        const emailField = document.getElementById('email');
        const replyToField = document.getElementById('replyTo');
        
        emailField.addEventListener('input', function() {
            replyToField.value = this.value;
        });

        // Initialiser le champ _replyto
        replyToField.value = emailField.value;

        contactForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Afficher le statut de chargement
            submitBtn.disabled = true;
            submitBtn.innerHTML = '⏳ Envoi en cours...';
            
            try {
                const formData = new FormData(this);
                const response = await fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                
                if (response.ok) {
                    // Succès
                    alert('✅ Merci ! Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.');
                    contactForm.reset();
                    
                    // Réinitialiser les champs pour l'utilisateur connecté
                    <?php if ($est_connecte): ?>
                        document.getElementById('nom').value = '<?= htmlspecialchars($nom_client) ?>';
                        document.getElementById('email').value = '<?= htmlspecialchars($_SESSION['client_email']) ?>';
                        replyToField.value = '<?= htmlspecialchars($_SESSION['client_email']) ?>';
                    <?php endif; ?>
                } else {
                    // Erreur
                    alert('❌ Une erreur est survenue lors de l\'envoi du message. Veuillez réessayer.');
                }
            } catch (error) {
                // Erreur réseau
                alert('❌ Erreur de connexion. Veuillez vérifier votre connexion internet et réessayer.');
            } finally {
                // Réinitialiser le bouton
                submitBtn.disabled = false;
                submitBtn.innerHTML = '📤 Envoyer le message';
            }
        });

        // Newsletter
        document.getElementById('newsletterForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            alert('Merci pour votre inscription à la newsletter !');
            this.reset();
        });

        // Animation au scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observer les éléments à animer
        document.querySelectorAll('.contact-method, .social-item, .faq-item').forEach(item => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(30px)';
            item.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(item);
        });
    </script>
</body>
</html>