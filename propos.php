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
    <title>À Propos - Maison Harmonie</title>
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

        /* ===== HERO SECTION ===== */
        .about-hero {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 180px 0 100px;
            text-align: center;
            margin-top: 80px;
        }

        .about-hero h1 {
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            margin-bottom: 20px;
            font-weight: 700;
        }

        .about-hero p {
            font-size: clamp(1.1rem, 2.5vw, 1.3rem);
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        /* ===== CONTENU PRINCIPAL ===== */
        .about-content {
            padding: 80px 0;
        }

        .section-title {
            text-align: center;
            font-size: clamp(2rem, 4vw, 2.5rem);
            font-weight: 700;
            margin-bottom: 50px;
            color: var(--secondary-color);
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 2px;
        }

        /* ===== MISSION ===== */
        .mission-section {
            background: var(--light-bg);
            padding: 80px 0;
        }

        .mission-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }

        .mission-text h2 {
            color: var(--primary-color);
            margin-bottom: 30px;
            font-size: 2.2rem;
        }

        .mission-text p {
            margin-bottom: 20px;
            line-height: 1.8;
            font-size: 1.1rem;
            color: var(--secondary-color);
        }

        .mission-image {
            text-align: center;
        }

        .mission-placeholder {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            box-shadow: var(--shadow-hover);
        }

        /* ===== VALEURS ===== */
        .values-section {
            padding: 80px 0;
            background: white;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }

        .value-card {
            text-align: center;
            padding: 50px 30px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid var(--border-color);
        }

        .value-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary-color);
        }

        .value-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 2rem;
            transition: var(--transition);
        }

        .value-card:hover .value-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .value-card h3 {
            color: var(--secondary-color);
            margin-bottom: 15px;
            font-size: 1.4rem;
        }

        .value-card p {
            color: var(--text-light);
            line-height: 1.7;
        }

        /* ===== STATISTIQUES ===== */
        .stats-section {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 40px;
            margin-top: 40px;
        }

        .stat-item {
            padding: 30px 20px;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 10px;
            display: block;
            color: var(--primary-light);
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* ===== ÉQUIPE ===== */
        .team-section {
            padding: 80px 0;
            background: var(--light-bg);
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 40px;
        }

        .team-member {
            text-align: center;
            padding: 40px 30px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .team-member:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .member-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
            margin: 0 auto 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }

        .team-member h3 {
            color: var(--secondary-color);
            margin-bottom: 10px;
            font-size: 1.3rem;
        }

        .team-member .role {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 15px;
            display: block;
        }

        .team-member p {
            color: var(--text-light);
            line-height: 1.6;
        }

        /* ===== ENGAGEMENTS ===== */
        .commitments-section {
            padding: 80px 0;
            background: white;
        }

        .commitments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .commitment-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            padding: 30px;
            background: var(--light-bg);
            border-radius: 15px;
            transition: var(--transition);
        }

        .commitment-item:hover {
            background: white;
            box-shadow: var(--shadow);
            transform: translateX(10px);
        }

        .commitment-icon {
            width: 60px;
            height: 60px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .commitment-content h3 {
            color: var(--secondary-color);
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .commitment-content p {
            color: var(--text-light);
            line-height: 1.6;
        }

        /* ===== CTA ===== */
        .cta-section {
            background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
            color: white;
            padding: 100px 0;
            text-align: center;
        }

        .cta-section .section-title {
            color: white;
        }

        .cta-section .section-title::after {
            background: white;
        }

        .cta-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: white;
            color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(255,255,255,0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255,255,255,0.4);
        }

        .btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
        }

        .btn-secondary:hover {
            background: white;
            color: var(--primary-color);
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
            .mission-grid {
                gap: 40px;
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

            .about-hero {
                padding: 150px 0 80px;
                margin-top: 70px;
            }

            .mission-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }

            .mission-text h2 {
                font-size: 1.8rem;
            }

            .values-grid,
            .team-grid,
            .commitments-grid {
                grid-template-columns: 1fr;
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }

            .btn {
                width: 100%;
                max-width: 300px;
                justify-content: center;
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

            .about-hero h1 {
                font-size: 2rem;
            }

            .section-title {
                font-size: 1.8rem;
            }

            .value-card,
            .team-member,
            .commitment-item {
                padding: 30px 20px;
            }

            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .social-links {
                justify-content: center;
            }
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease;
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
                        <a href="a_propos.php" class="nav-link active">À propos</a>
                        <a href="contact.php" class="nav-link">Contact</a>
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

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="container">
            <h1>Notre Histoire</h1>
            <p>Découvrez l'univers Maison Harmonie et notre passion pour la décoration d'intérieur</p>
        </div>
    </section>

    <!-- Section Mission -->
    <section class="mission-section">
        <div class="container">
            <div class="mission-grid">
                <div class="mission-text">
                    <h2>Notre Mission</h2>
                    <p>Chez <strong>Maison Harmonie</strong>, nous croyons que chaque maison mérite d'être un sanctuaire de beauté et de confort. Fondée en 2025, notre entreprise est née d'une passion commune pour l'art de vivre et la décoration d'intérieur.</p>
                    <p>Notre mission est de vous accompagner dans la création d'espaces qui vous ressemblent, où chaque meuble, chaque accessoire déco raconte une histoire et contribue à l'harmonie de votre intérieur.</p>
                    <p>Nous sélectionnons avec soin des pièces uniques alliant savoir-faire artisanal, design contemporain et qualité exceptionnelle. De la conception à la livraison, notre équipe dévouée s'engage à vous offrir une expérience shopping mémorable.</p>
                </div>
                <div class="mission-image">
                    <div class="mission-placeholder">
                        <div>
                            <div style="font-size: 4rem; margin-bottom: 20px;">🎨</div>
                            <div>Notre univers déco</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Statistiques -->
    <section class="stats-section">
        <div class="container">
            <h2 class="section-title">Maison Harmonie en Chiffres</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number">500+</span>
                    <div class="stat-label">Clients Satisfaits</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number">1000+</span>
                    <div class="stat-label">Produits Uniques</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number">98%</span>
                    <div class="stat-label">Taux de Satisfaction</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number">15+</span>
                    <div class="stat-label">Artisans Partenaires</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Valeurs -->
    <section class="values-section">
        <div class="container">
            <h2 class="section-title">Nos Valeurs Fondamentales</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon">🌟</div>
                    <h3>Qualité Exceptionnelle</h3>
                    <p>Nous sélectionnons rigoureusement chaque produit pour vous garantir durabilité, esthétique et fonctionnalité. Chaque pièce est choisie pour son excellence.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">🎨</div>
                    <h3>Créativité & Innovation</h3>
                    <p>Nous repoussons les limites du design pour vous proposer des pièces uniques qui subliment votre intérieur. L'innovation est au cœur de notre démarche.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon">🌿</div>
                    <h3>Éco-responsabilité</h3>
                    <p>Nous privilégions les matériaux durables et les pratiques respectueuses de l'environnement. Notre engagement pour la planète guide nos choix.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Équipe -->
    <section class="team-section">
        <div class="container">
            <h2 class="section-title">Notre Équipe Passionnée</h2>
            <div class="team-grid">
                <div class="team-member">
                    <div class="member-photo">👨‍💼</div>
                    <h3>Jean Dupont</h3>
                    <span class="role">Fondateur & CEO</span>
                    <p>Passionné de design depuis 15 ans, Jean a créé Maison Harmonie pour partager sa vision de la décoration d'intérieur.</p>
                </div>
                <div class="team-member">
                    <div class="member-photo">👩‍🎨</div>
                    <h3>Marie Lambert</h3>
                    <span class="role">Directrice Artistique</span>
                    <p>Expert en décoration d'intérieur, Marie sélectionne chaque produit avec un œil avisé et créatif.</p>
                </div>
                <div class="team-member">
                    <div class="member-photo">👨‍💻</div>
                    <h3>Paul Martin</h3>
                    <span class="role">Responsable Clientèle</span>
                    <p>À votre écoute pour tous vos projets, Paul et son équipe vous accompagnent de A à Z.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Engagements -->
    <section class="commitments-section">
        <div class="container">
            <h2 class="section-title">Nos Engagements</h2>
            <div class="commitments-grid">
                <div class="commitment-item">
                    <div class="commitment-icon">🚚</div>
                    <div class="commitment-content">
                        <h3>Livraison Rapide</h3>
                        <p>Livraison offerte dès 50 000 FCFA avec suivi en temps réel et options d'installation.</p>
                    </div>
                </div>
                <div class="commitment-item">
                    <div class="commitment-icon">↩️</div>
                    <div class="commitment-content">
                        <h3>Retours Gratuits</h3>
                        <p>30 jours pour changer d'avis. Retours gratuits et remboursement sous 14 jours.</p>
                    </div>
                </div>
                <div class="commitment-item">
                    <div class="commitment-icon">🔧</div>
                    <div class="commitment-content">
                        <h3>Service Après-vente</h3>
                        <p>Assistance technique et conseils personnalisés même après votre achat.</p>
                    </div>
                </div>
                <div class="commitment-item">
                    <div class="commitment-icon">💳</div>
                    <div class="commitment-content">
                        <h3>Paiement Sécurisé</h3>
                        <p>3x sans frais disponible et multiples moyens de paiement sécurisés.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section CTA -->
    <section class="cta-section">
        <div class="container">
            <h2 class="section-title">Prêt à Créer Votre Intérieur de Rêve ?</h2>
            <p style="font-size: 1.2rem; margin-bottom: 30px; opacity: 0.9;">Rejoignez des centaines de clients satisfaits qui ont transformé leur espace avec Maison Harmonie</p>
            <div class="cta-buttons">
                <a href="boutique.php" class="btn btn-primary">✨ Découvrir la boutique</a>
                <a href="contact.php" class="btn btn-secondary">💬 Obtenir des conseils déco</a>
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
        document.querySelectorAll('.value-card, .team-member, .commitment-item, .stat-item').forEach(item => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(30px)';
            item.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            observer.observe(item);
        });

        // Newsletter
        document.getElementById('newsletterForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            alert('Merci pour votre inscription à la newsletter !');
            this.reset();
        });
    </script>
</body>
</html>