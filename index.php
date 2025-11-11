<?php
require_once 'config.php';

// Récupérer les produits pour la page d'accueil
$stmt = $pdo->query("SELECT * FROM produits WHERE stock > 0 ORDER BY date_creation DESC LIMIT 8");
$produits_accueil = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si l'utilisateur est connecté
$est_connecte = isClientLoggedIn();
$nom_client = $est_connecte ? $_SESSION['client_prenom'] . ' ' . $_SESSION['client_nom'] : '';

// Gérer l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_panier'])) {
    if (!$est_connecte) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: connexion_client.php');
        exit;
    } else {
        $produit_id = $_POST['produit_id'];
        $quantite = $_POST['quantite'];
        
        if (!isset($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
        
        if (isset($_SESSION['panier'][$produit_id])) {
            $_SESSION['panier'][$produit_id] += $quantite;
        } else {
            $_SESSION['panier'][$produit_id] = $quantite;
        }
        
        $_SESSION['message_succes'] = "Produit ajouté au panier !";
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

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
    <title>Maison Harmonie - Meubles & Décoration d'Exception</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Styles généraux améliorés */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #fefefe;
            overflow-x: hidden;
        }

        /* Header amélioré */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(138, 109, 59, 0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .header.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 5px 0;
        }

        .header-top {
            background: linear-gradient(135deg, #8a6d3b, #a88c5c);
            color: white;
            padding: 8px 0;
            font-size: 0.9rem;
            text-align: center;
        }

        .header-main {
            padding: 15px 0;
            transition: padding 0.3s ease;
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo {
            flex-shrink: 0;
        }

        .logo a {
            text-decoration: none;
            color: #8a6d3b;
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
            background: linear-gradient(135deg, #8a6d3b, #d4b483);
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
            color: #333;
            font-weight: 500;
            padding: 8px 0;
            position: relative;
            transition: color 0.3s ease;
        }

        .nav-link:hover {
            color: #8a6d3b;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: #8a6d3b;
            transition: width 0.3s ease;
        }

        .nav-link:hover::after {
            width: 100%;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .search-box {
            display: flex;
            background: #f8f9fa;
            border-radius: 25px;
            padding: 8px 15px;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .search-box:focus-within {
            box-shadow: 0 0 0 2px rgba(138, 109, 59, 0.2);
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
            color: #8a6d3b;
            transition: transform 0.3s ease;
        }

        .search-btn:hover {
            transform: scale(1.1);
        }

        /* Section compte améliorée */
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
            border: 2px solid #8a6d3b;
            border-radius: 25px;
            text-decoration: none;
            color: #8a6d3b;
            font-weight: 500;
            transition: all 0.3s ease;
            background: white;
            cursor: pointer;
        }

        .auth-btn.primary {
            background: #8a6d3b;
            color: white;
        }

        .auth-btn:hover {
            background: #8a6d3b;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(138, 109, 59, 0.3);
        }

        .user-menu {
            position: relative;
            cursor: pointer;
        }

        .user-welcome {
            padding: 10px 20px;
            background: linear-gradient(135deg, #8a6d3b, #a88c5c);
            border-radius: 25px;
            font-size: 14px;
            color: white;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .user-menu:hover .user-welcome {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(138, 109, 59, 0.4);
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            min-width: 220px;
            display: none;
            z-index: 1000;
            overflow: hidden;
            animation: dropdownFade 0.3s ease;
        }

        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
            color: #333;
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: #f8f9fa;
            color: #8a6d3b;
            padding-left: 20px;
        }

        .dropdown-item:last-child {
            border-bottom: none;
            color: #e74c3c;
        }

        .cart-btn {
            position: relative;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #8a6d3b;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .cart-btn:hover {
            background: #8a6d3b;
            color: white;
            transform: translateY(-2px);
        }

        .cart-count {
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.8rem;
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 18px;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        /* Bannière Hero avec image de fond */
        .hero-banner {
            background: linear-gradient(rgba(0,0,0,0.4), rgba(0,0,0,0.4)), 
                        url('assets/images/hero-interieur-design.jpg') center/cover no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .hero-content {
            max-width: 800px;
            padding: 0 20px;
            z-index: 2;
            opacity: 0;
            transform: translateY(30px);
            animation: heroEntrance 1s ease-out 0.5s forwards;
        }

        @keyframes heroEntrance {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            background: linear-gradient(135deg, #fff, #f0f0f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            margin-bottom: 30px;
            opacity: 0.9;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }

        .hero-actions {
            display: flex;
            gap: 20px;
            justify-content: center;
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
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #8a6d3b, #d4b483);
            color: white;
            box-shadow: 0 5px 15px rgba(138, 109, 59, 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(138, 109, 59, 0.6);
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid white;
            backdrop-filter: blur(10px);
        }

        .btn-secondary:hover {
            background: white;
            color: #8a6d3b;
            transform: translateY(-3px);
        }

        /* Sections améliorées */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 50px;
            color: #2c3e50;
            position: relative;
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .section-title.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(135deg, #8a6d3b, #d4b483);
            border-radius: 2px;
        }

        /* Carousel des catégories amélioré */
        .quick-categories {
            padding: 100px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            position: relative;
            overflow: hidden;
        }

        .categories-carousel-container {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 60px;
        }

        .categories-carousel {
            display: flex;
            gap: 30px;
            transition: transform 0.5s ease;
            padding: 20px 0;
        }

        .category-card {
            flex: 0 0 300px;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            text-decoration: none;
            color: inherit;
            position: relative;
            opacity: 0;
            transform: translateY(50px);
        }

        .category-card.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .category-card:hover {
            transform: translateY(-15px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .category-image {
            height: 200px;
            overflow: hidden;
            position: relative;
        }

        .category-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.1) 100%);
            z-index: 1;
        }

        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .category-card:hover .category-image img {
            transform: scale(1.1);
        }

        .category-name {
            padding: 25px;
            text-align: center;
            font-size: 1.3rem;
            font-weight: 600;
            color: #2c3e50;
            background: white;
            position: relative;
            z-index: 2;
        }

        .carousel-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #8a6d3b;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .carousel-btn:hover {
            background: #8a6d3b;
            color: white;
            transform: translateY(-50%) scale(1.1);
        }

        .carousel-btn.prev {
            left: 0;
        }

        .carousel-btn.next {
            right: 0;
        }

        .carousel-indicators {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #ddd;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .indicator.active {
            background: #8a6d3b;
            transform: scale(1.2);
        }

        /* Produits */
        .trending-products {
            padding: 100px 0;
            background: white;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 50px;
        }

        .see-all {
            color: #8a6d3b;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .see-all:hover {
            color: #7a5d2b;
            transform: translateX(5px);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            opacity: 0;
            transform: translateY(30px);
        }

        .product-card.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .product-image {
            height: 250px;
            overflow: hidden;
            position: relative;
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .wishlist-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1.1rem;
            z-index: 2;
        }

        .wishlist-btn:hover {
            background: #e74c3c;
            color: white;
            transform: scale(1.1);
        }

        .wishlist-btn.active {
            background: #e74c3c;
            color: white;
        }

        .product-info {
            padding: 20px;
        }

        .product-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #2c3e50;
        }

        .product-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #8a6d3b;
            margin-bottom: 15px;
        }

        /* Boutons d'ajout au panier améliorés */
        .add-to-cart {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #8a6d3b, #d4b483);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .add-to-cart:hover {
            background: linear-gradient(135deg, #7a5d2b, #c4a473);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(138, 109, 59, 0.4);
        }

        .add-to-cart:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-connecter {
            display: block;
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            margin-top: 10px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-connecter:hover {
            background: linear-gradient(135deg, #218838, #1e9e8a);
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }

        /* Bannière promotion */
        .promo-banner {
            background: linear-gradient(135deg, #8a6d3b, #a88c5c);
            color: white;
            padding: 80px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .promo-banner::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/images/pattern.png');
            opacity: 0.1;
        }

        .promo-content {
            position: relative;
            z-index: 2;
        }

        .promo-content h2 {
            font-size: 3rem;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .promo-content p {
            font-size: 1.3rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        .btn-white {
            background: white;
            color: #8a6d3b;
            padding: 15px 35px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-white:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255,255,255,0.3);
        }

        /* Services */
        .services {
            padding: 100px 0;
            background: #f8f9fa;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .service-item {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            opacity: 0;
            transform: translateY(30px);
        }

        .service-item.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .service-item:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .service-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .service-item:hover .service-icon {
            transform: scale(1.1);
        }

        .service-item h3 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: #2c3e50;
            font-weight: 600;
        }

        .service-item p {
            color: #666;
        }

        /* Footer amélioré */
        .footer {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 80px 0 0;
            position: relative;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, #8a6d3b, transparent);
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-section h3 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #d4b483;
        }

        .footer-section h4 {
            font-size: 1.2rem;
            margin-bottom: 20px;
            color: #d4b483;
        }

        .footer-section a {
            display: block;
            color: #bdc3c7;
            text-decoration: none;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .footer-section a:hover {
            color: #8a6d3b;
            transform: translateX(5px);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-links a {
            background: rgba(255,255,255,0.1);
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .social-links a:hover {
            background: #8a6d3b;
            transform: translateY(-2px);
        }

        .newsletter-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .newsletter-form input {
            flex: 1;
            padding: 12px 15px;
            border: none;
            border-radius: 5px;
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .newsletter-form input::placeholder {
            color: #bdc3c7;
        }

        .newsletter-form input:focus {
            outline: none;
            border-color: #8a6d3b;
        }

        .newsletter-form button {
            background: #8a6d3b;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s ease;
        }

        .newsletter-form button:hover {
            background: #7a5d2b;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding: 30px 0;
            text-align: center;
            color: #bdc3c7;
        }

        /* Toast notifications */
        .toast {
            position: fixed;
            top: 100px;
            right: 20px;
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            border-left: 4px solid #27ae60;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.error {
            border-left-color: #e74c3c;
        }

        .toast-icon {
            font-size: 1.2rem;
        }

        /* Chatbot styles */
        .chatbot-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .chatbot-button {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #8a6d3b, #d4b483);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(138, 109, 59, 0.4);
            transition: all 0.3s ease;
            border: none;
            color: white;
            font-size: 1.5rem;
        }

        .chatbot-button:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(138, 109, 59, 0.6);
        }

        .chatbot-window {
            position: absolute;
            bottom: 80px;
            right: 0;
            width: 380px;
            height: 500px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: none;
            flex-direction: column;
            overflow: hidden;
            transform: scale(0.9);
            opacity: 0;
            transition: all 0.3s ease;
        }

        .chatbot-window.active {
            display: flex;
            transform: scale(1);
            opacity: 1;
        }

        .chatbot-header {
            background: linear-gradient(135deg, #8a6d3b, #a88c5c);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chatbot-title {
            font-weight: 600;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chatbot-close {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .chatbot-close:hover {
            transform: scale(1.1);
        }

        .chatbot-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message {
            max-width: 85%;
            padding: 12px 16px;
            border-radius: 18px;
            line-height: 1.4;
            font-size: 14px;
            animation: messageSlide 0.3s ease;
        }

        @keyframes messageSlide {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .bot-message {
            background: #f1f3f5;
            align-self: flex-start;
            border-bottom-left-radius: 5px;
        }

        .user-message {
            background: linear-gradient(135deg, #8a6d3b, #d4b483);
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 5px;
        }

        .typing-indicator {
            display: flex;
            gap: 4px;
            padding: 12px 16px;
            background: #f1f3f5;
            border-radius: 18px;
            align-self: flex-start;
            border-bottom-left-radius: 5px;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            background: #999;
            border-radius: 50%;
            animation: typing 1.4s infinite ease-in-out;
        }

        .typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .typing-dot:nth-child(2) { animation-delay: -0.16s; }

        @keyframes typing {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1); }
        }

        .chatbot-input-area {
            padding: 20px;
            border-top: 1px solid #e9ecef;
            display: flex;
            gap: 10px;
        }

        .chatbot-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 25px;
            outline: none;
            font-size: 14px;
        }

        .chatbot-input:focus {
            border-color: #8a6d3b;
        }

        .chatbot-send {
            background: #8a6d3b;
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chatbot-send:hover {
            background: #7a5d2b;
            transform: scale(1.05);
        }

        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 15px;
            border-top: 1px solid #e9ecef;
        }

        .quick-action {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 15px;
            padding: 8px 12px;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .quick-action:hover {
            background: #8a6d3b;
            color: white;
            border-color: #8a6d3b;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-wrap: wrap;
            }
            
            .main-nav {
                order: 3;
                width: 100%;
                justify-content: center;
                margin-top: 15px;
                flex-wrap: wrap;
                gap: 15px;
            }
            
            .hero-title {
                font-size: 2.5rem;
            }
            
            .categories-carousel-container {
                padding: 0 40px;
            }
            
            .category-card {
                flex: 0 0 250px;
            }
            
            .chatbot-window {
                width: calc(100vw - 40px);
                right: 20px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .social-links {
                justify-content: center;
            }
            
            .newsletter-form {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .categories-carousel-container {
                padding: 0 20px;
            }
            
            .carousel-btn {
                width: 40px;
                height: 40px;
            }
            
            .header-actions {
                gap: 10px;
            }
            
            .search-box input {
                width: 120px;
            }
        }

        /* Animation pour le scroll */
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
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header" id="mainHeader">
        <div class="header-top">
            <div class="container">
                <div class="header-promo">
                    <span>📦 Livraison offerte dès 50 000 FCFA d'achat | 🔄 Retour gratuit sous 30 jours | 💬 Service client 7j/7</span>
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
                        <a href="propos.php" class="nav-link">À propos</a>
                        <a href="contact.php" class="nav-link">Contact</a>
                    </nav>
                        <!-- Section Compte -->
                        <div class="account-section">
                            <?php if (isAdminLoggedIn()): ?>
                                <!-- Admin connecté -->
                                <div class="user-menu">
                                    <span class="user-welcome">⚙️ Admin <?= htmlspecialchars($_SESSION['admin_nom']) ?></span>
                                    <div class="user-dropdown">
                                        <a href="admin_dashboard.php" class="dropdown-item">📊 Tableau de bord</a>
                                        <a href="produits.php" class="dropdown-item">📦 Gérer produits</a>
                                        <a href="deconnexion_admin.php" class="dropdown-item">🚪 Déconnexion Admin</a>
                                    </div>
                                </div>
                                
                            <?php elseif (isClientLoggedIn()): ?>
                                <!-- Client connecté -->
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
                                <!-- Aucun utilisateur connecté -->
                                <div class="auth-buttons">
                                    <a href="connexion_client.php" class="auth-btn">Se connecter</a>
                                    <a href="inscription_client.php" class="auth-btn primary">S'inscrire</a>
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

    <!-- Bannière Hero -->
    <section class="hero-banner">
        <div class="hero-content">
            <h1 class="hero-title">Créez l'intérieur de vos rêves</h1>
            <p class="hero-subtitle">Découvrez nos meubles et décorations d'exception pour une maison unique et harmonieuse</p>
            <div class="hero-actions">
                <a href="boutique.php" class="btn btn-primary">✨ Découvrir la collection</a>
                <a href="inspirations.php" class="btn btn-secondary">🎨 S'inspirer</a>
            </div>
        </div>
    </section>

    <!-- Catégories Rapides -->
    <section class="quick-categories">
        <div class="container">
            <h2 class="section-title" id="categoriesTitle">Explorez Nos Univers</h2>
            <div class="categories-carousel-container">
                <button class="carousel-btn prev">❮</button>
                <div class="categories-carousel" id="categoriesCarousel">
                    <a href="boutique.php?categorie=meubles" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/commode-6-tiroirs.jpeg" alt="Meubles" loading="lazy">
                        </div>
                        <h3 class="category-name">Meubles</h3>
                    </a>
                    <a href="boutique.php?categorie=deco" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/luminaire2.webp" alt="Décoration" loading="lazy">
                        </div>
                        <h3 class="category-name">Décoration</h3>
                    </a>
                    <a href="boutique.php?categorie=luminaires" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/luminaire-suspension-tendance-tube.jpg" alt="Luminaires" loading="lazy">
                        </div>
                        <h3 class="category-name">Luminaires</h3>
                    </a>
                    <a href="boutique.php?categorie=textile" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/tapis-laine-naturelle.jpeg" alt="Textile" loading="lazy">
                        </div>
                        <h3 class="category-name">Textile</h3>
                    </a>
                     <a href="boutique.php?categorie=textile" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/tapis-laine-naturelle.jpeg" alt="Textile" loading="lazy">
                        </div>
                        <h3 class="category-name">Textile</h3>
                    </a>
                     <a href="boutique.php?categorie=textile" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/shelves_hero_ipad-1024x450.png" alt="Meubles" loading="lazy">
                        </div>
                        <h3 class="category-name">Meubles</h3>
                    </a>
                     <a href="boutique.php?categorie=textile" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/Industrie-textile-et-developpement-durable.png" alt="Textile" loading="lazy">
                        </div>
                        <h3 class="category-name">Textile</h3>
                    </a>
                    <a href="boutique.php?categorie=art-de-la-table" class="category-card">
                        <div class="category-image">
                            <img src="assets/images/table-bois-massif.jpeg" alt="Art de la Table" loading="lazy">
                        </div>
                        <h3 class="category-name">Art de la Table</h3>
                    </a>
                </div>
                <button class="carousel-btn next">❯</button>
            </div>
            <div class="carousel-indicators" id="carouselIndicators">
                <!-- Les indicateurs seront générés par JavaScript -->
            </div>
        </div>
    </section>

    <!-- Produits Tendances -->
    <section class="trending-products">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title" id="productsTitle">Les Tendances du Moment</h2>
                <a href="boutique.php" class="see-all">Voir tout <span>→</span></a>
            </div>
            <div class="products-grid" id="productsGrid">
                <?php if (count($produits_accueil) > 0): ?>
                    <?php foreach ($produits_accueil as $produit): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($produit['image_url'] && file_exists($produit['image_url'])): ?>
                                    <img src="<?= $produit['image_url'] ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" loading="lazy">
                                <?php else: ?>
                                    <img src="assets/images/placeholder.jpg" alt="<?= htmlspecialchars($produit['nom']) ?>" loading="lazy">
                                <?php endif; ?>
                                <button class="wishlist-btn" data-product-id="<?= $produit['id'] ?>">❤️</button>
                            </div>
                            <div class="product-info">
                                <h3 class="product-name"><?= htmlspecialchars($produit['nom']) ?></h3>
                                <p class="product-price"><?= number_format($produit['prix'], 0, ',', ' ') ?> FCFA</p>
                                
                                <?php if ($est_connecte): ?>
                                    <form method="POST" action="">
                                        <input type="hidden" name="produit_id" value="<?= $produit['id'] ?>">
                                        <input type="hidden" name="quantite" value="1">
                                        <button type="submit" name="ajouter_panier" class="add-to-cart">
                                            🛒 Ajouter au panier
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="connexion_client.php" class="btn-connecter">
                                        🔐 Connectez-vous pour acheter
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Produits par défaut -->
                    <div class="product-card">
                        <div class="product-image">
                            <img src="assets/images/canape-velours-vert.jpeg" alt="Canapé velours vert" loading="lazy">
                            <button class="wishlist-btn" data-product-id="1">❤️</button>
                        </div>
                        <div class="product-info">
                            <h3 class="product-name">Canapé velours vert émeraude</h3>
                            <p class="product-price">589 900 FCFA</p>
                            <a href="connexion_client.php" class="btn-connecter">
                                🔐 Connectez-vous pour acheter
                            </a>
                        </div>
                    </div>
                    
                    <div class="product-card">
                        <div class="product-image">
                            <img src="assets/images/table-bois-massif.jpeg" alt="Table bois massif" loading="lazy">
                            <button class="wishlist-btn" data-product-id="2">❤️</button>
                        </div>
                        <div class="product-info">
                            <h3 class="product-name">Table en chêne massif 180cm</h3>
                            <p class="product-price">295 000 FCFA</p>
                            <a href="connexion_client.php" class="btn-connecter">
                                🔐 Connectez-vous pour acheter
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Bannière Promotion -->
    <section class="promo-banner">
        <div class="container">
            <div class="promo-content">
                <h2>Soldes d'Hiver Exclusifs</h2>
                <p>Jusqu'à -50% sur une sélection de meubles et décorations d'exception</p>
                <a href="boutique.php?promo=soldes" class="btn btn-white">🎁 Profiter des offres</a>
            </div>
        </div>
    </section>

    <!-- Services -->
    <section class="services">
        <div class="container">
            <h2 class="section-title" id="servicesTitle">Nos Engagements</h2>
            <div class="services-grid" id="servicesGrid">
                <div class="service-item">
                    <div class="service-icon">🚚</div>
                    <h3>Livraison Offerte</h3>
                    <p>Dès 50 000 FCFA d'achat partout au Cameroun</p>
                </div>
                <div class="service-item">
                    <div class="service-icon">↩️</div>
                    <h3>Retour Gratuit</h3>
                    <p>Sous 30 jours, satisfait ou remboursé</p>
                </div>
                <div class="service-item">
                    <div class="service-icon">🔒</div>
                    <h3>Paiement Sécurisé</h3>
                    <p>Mobile Money et cartes bancaires acceptés</p>
                </div>
                <div class="service-item">
                    <div class="service-icon">💬</div>
                    <h3>Conseil Déco</h3>
                    <p>Experts à votre écoute 7j/7</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Maison Harmonie</h3>
                    <p>Votre spécialiste en meubles et décoration d'exception depuis 2024. Créons ensemble l'intérieur de vos rêves.</p>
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

<div class="chatbot-container">
    <div class="chatbot-window" id="chatbotWindow">
        <div class="chatbot-header">
            <div class="chatbot-title">
                <span>🤖</span>
                Assistant Maison Harmonie
            </div>
            <button class="chatbot-close" id="chatbotClose">×</button>
        </div>
        <div class="chatbot-messages" id="chatbotMessages">
            <div class="message bot-message">
                Bonjour ! 👋 Je suis Élise, votre conseillère déco. Comment puis-je vous aider pour votre projet aujourd'hui ?
            </div>
        </div>
        <div class="quick-actions">
            <div class="quick-action" data-question="Quels sont vos horaires d'ouverture ?">Horaires</div>
            <div class="quick-action" data-question="Quelle est votre politique de livraison ?">Livraison</div>
            <div class="quick-action" data-question="Comment puis-je retourner un article ?">Retours</div>
            <div class="quick-action" data-question="Avez-vous des promotions en cours ?">Promotions</div>
        </div>
        <div class="chatbot-input-area">
            <input type="text" class="chatbot-input" id="chatbotInput" placeholder="Tapez votre message...">
            <button class="chatbot-send" id="chatbotSend">
                <span>➤</span>
            </button>
        </div>
    </div>
    <button class="chatbot-button" id="chatbotButton">
        💬
    </button>
</div>

    <!-- JavaScript -->
    <script src="assets/js/animations.js"></script>
    <script>
        // Initialisation des composants
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des messages de succès
            <?php if (isset($_SESSION['message_succes'])): ?>
                showToast('<?= $_SESSION['message_succes'] ?>', 'success');
                <?php unset($_SESSION['message_succes']); ?>
            <?php endif; ?>

            // Initialisation du carousel
            initCategoryCarousel();
            
            // Initialisation des animations au scroll
            initScrollAnimations();
            
            // Initialisation du chatbot
            initChatbot();
            
            // Gestion du menu mobile
            const menuToggle = document.getElementById('menuToggle');
            const mainNav = document.getElementById('mainNav');
            
            if (menuToggle && mainNav) {
                menuToggle.addEventListener('click', function() {
                    mainNav.classList.toggle('active');
                    menuToggle.textContent = mainNav.classList.contains('active') ? '✕' : '☰';
                });
            }
            
            // Gestion de la newsletter
            const newsletterForm = document.getElementById('newsletterForm');
            if (newsletterForm) {
                newsletterForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const email = this.querySelector('input[type="email"]').value;
                    showToast('Merci pour votre inscription à la newsletter !', 'success');
                    this.reset();
                });
            }
            
            // Gestion de la recherche
            const searchInput = document.getElementById('searchInput');
            if (searchInput) {
                searchInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const query = this.value.trim();
                        if (query) {
                            window.location.href = `boutique.php?recherche=${encodeURIComponent(query)}`;
                        }
                    }
                });
            }
        });

        // Fonction pour afficher les toasts
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast ${type === 'error' ? 'error' : ''}`;
            toast.innerHTML = `
                <span class="toast-icon">${type === 'success' ? '✅' : '⚠️'}</span>
                <span>${message}</span>
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.classList.add('show');
            }, 100);
            
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }

        // Gestion du header au scroll
        let lastScrollY = window.scrollY;
        const header = document.getElementById('mainHeader');

        window.addEventListener('scroll', () => {
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
            
            if (window.scrollY > lastScrollY && window.scrollY > 200) {
                header.style.transform = 'translateY(-100%)';
            } else {
                header.style.transform = 'translateY(0)';
            }
            
            lastScrollY = window.scrollY;
        });
        class FunctionalChatbot {
    constructor() {
        this.responses = {
            'bonjour': `Bonjour ! 👋 Je suis Élise, votre conseillère déco chez Maison Harmonie. Comment puis-je aider votre intérieur aujourd'hui ?`,
            'bonsoir': `Bonsoir ! 🌙 Je suis Élise de Maison Harmonie. Un projet déco pour ce soir ?`,
            'salut': `Salut ! 😊 Élise à votre service. Parlez-moi de votre projet déco !`,
            
            'horaire': `🕒 **Nos horaires :**\n• **Lun-Ven :** 9h30-19h00\n• **Samedi :** 9h00-18h00\n• **Dimanche :** 10h00-17h00\n📞 Service client : 7j/7 de 8h à 20h`,

            'ouvert': `🏪 **Nous sommes ouverts :**\nLundi au vendredi : 9h30-19h00\nWeek-end : Samedi 9h-18h / Dimanche 10h-17h\nVenez nous voir ! ✨`,

            'livraison': `🚚 **Livraison OFFERTE** dès 79€ !\n• Délai : 3-5 jours ouvrés\n• France entière + Corse\n• Installation possible\n• Suivi en temps réel`,

            'livrer': `📦 **Service de livraison :**\n✓ Offerte dès 79€ d'achat\n✓ 3-5 jours ouvrés\n✓ Options installation disponibles\n✓ Suivi SMS/email`,

            'canapé': `🛋️ **Nos canapés :**\n• **2 places :** 140-160cm\n• **3 places :** 180-220cm\n• **Matériaux :** Velours, Cuir, Tissu\n• **Garantie :** 10 ans structure`,

            'canape': `🛋️ **Guide canapé :**\n• Mesures standard disponibles\n• Essais en magasin\n• Livraison et installation\n• Retour sous 30 jours`,

            'table': `🍽️ **Nos tables :**\n• **Bois massif :** Chêne, Noyer, Hêtre\n• **Tailles :** 4 à 8 personnes\n• **Extensibles :** Oui, sur certains modèles\n• **Style :** Moderne, Rustique, Scandinave`,

            'prix': `💰 **Nos gammes :**\n• **Entrée de gamme :** À partir de 199€\n• **Gamme moyenne :** 400-900€\n• **Premium :** 1000-2500€\n💳 **3x sans frais** disponible !`,

            'budget': `🎯 **Conseil budget :**\n• Canapé : 400-1200€\n• Table : 300-900€\n• Chaise : 100-300€\n• Meuble TV : 200-600€\n💎 **Rapport qualité-prix exceptionnel**`,

            'retour': `🔄 **Retours GRATUITS :**\n• 30 jours pour changer d'avis\n• Produits non assemblés\n• Emballage d'origine\n• Remboursement sous 14 jours`,

            'garantie': `🛡️ **Garanties :**\n• Structure : 10 ans\n• Mécanismes : 5 ans\n• Tissus : 2 ans\n• Assistance technique incluse`,

            'contact': `📞 **Nous contacter :**\n• **Téléphone :** 01 23 45 67 89\n• **Email :** contact@maisonharmonie.fr\n• **Chat :** Ici même !\n• **Magasin :** 123 Avenue de la Décoration, Paris`,

            'déco': `🎨 **Conseils déco :**\n• Prenez les mesures de votre pièce\n• Pensez à la circulation\n• Harmonisez les couleurs\n• Mélangez textures et matières\n📐 **Service conseil gratuit en magasin !**`,

            'conseil': `💡 **Mes conseils Élise :**\n1. Mesurez bien votre espace\n2. Pensez à l'éclairage naturel\n3. Créez des zones fonctionnelles\n4. Ajoutez des plantes pour la vie\n🎯 **Venez en magasin pour un conseil personnalisé !**`,

            'promo': `🔥 **Promotions en cours :**\n• -30% sur la collection été\n• -25% sur les canapés velours\n• Livraison OFFERTE toute l'année\n• Financement 3x sans frais\n💎 **Nouveautés chaque semaine !**`,

            'soldes': `🎁 **Soldes d'hiver :**\n• Jusqu'à -50% sur une sélection\n• Meubles de salon en promotion\n• Décoration à prix réduits\n⏰ **Offres limitées dans le temps !**`,

            'default': `Je suis Élise, votre experte déco chez Maison Harmonie ! 🏠\n\nJe peux vous aider avec :\n• 🛋️ **Choix de meubles** (canapés, tables, etc.)\n• 🚚 **Livraison offerte** dès 79€\n• 💰 **Promotions** et financement\n• 📞 **Contact** et horaires\n• 🎨 **Conseils déco** personnalisés\n\n**Dites-moi ce qui vous intéresse !** 😊`
        };
    }

    getResponse(userInput) {
        const cleanInput = userInput.toLowerCase();
        
        // Recherche de correspondance
        for (const [keyword, response] of Object.entries(this.responses)) {
            if (cleanInput.includes(keyword)) {
                return {
                    response: response,
                    suggestions: this.getSuggestions(keyword)
                };
            }
        }

        // Réponse par défaut
        return {
            response: this.responses.default,
            suggestions: this.getSuggestions('default')
        };
    }

    getSuggestions(context) {
        const suggestionMap = {
            'bonjour': ['🛋️ Canapés', '🚚 Livraison', '💰 Budget', '🎨 Conseil déco'],
            'horaire': ['📅 Prendre RDV', '📞 Contact urgent', '🏠 Adresse magasin'],
            'livraison': ['📦 Suivi commande', '💶 Installation', '⏰ Délais'],
            'canapé': ['📏 Guide mesures', '🎨 Coloris', '💺 Essayer en magasin'],
            'table': ['🪑 Choisir chaises', '📐 Dimensions', '🌳 Types de bois'],
            'prix': ['💳 Financement 3x', '🔥 Promotions', '💎 Produits premium'],
            'default': ['🛋️ Canapés', '🚚 Livraison', '💰 Prix', '📞 Contact']
        };

        return suggestionMap[context] || suggestionMap.default;
    }
}

// =============================================
// INITIALISATION DU CHATBOT
// =============================================

function initChatbot() {
    const elements = {
        button: document.getElementById('chatbotButton'),
        window: document.getElementById('chatbotWindow'),
        close: document.getElementById('chatbotClose'),
        messages: document.getElementById('chatbotMessages'),
        input: document.getElementById('chatbotInput'),
        send: document.getElementById('chatbotSend')
    };

    // Vérification que tous les éléments existent
    if (!elements.button || !elements.window) {
        console.error('Éléments du chatbot manquants');
        return;
    }

    const chatbot = new FunctionalChatbot();
    let isOpen = false;

    function toggleChatbot() {
        isOpen = !isOpen;
        elements.window.classList.toggle('active', isOpen);
        if (isOpen) {
            elements.input.focus();
        }
    }

    function addMessage(text, sender) {
        const messageElement = document.createElement('div');
        messageElement.className = `message ${sender}-message`;
        
        const messageContent = document.createElement('div');
        messageContent.className = 'message-content';
        
        const messageText = document.createElement('div');
        messageText.className = 'message-text';
        messageText.innerHTML = text.replace(/\n/g, '<br>');
        
        const messageTime = document.createElement('div');
        messageTime.className = 'message-time';
        messageTime.textContent = new Date().toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        messageContent.appendChild(messageText);
        messageContent.appendChild(messageTime);
        messageElement.appendChild(messageContent);
        
        elements.messages.appendChild(messageElement);
        elements.messages.scrollTop = elements.messages.scrollHeight;
        
        // Animation
        setTimeout(() => {
            messageElement.style.opacity = '1';
            messageElement.style.transform = 'translateY(0)';
        }, 100);
    }

    function showTyping() {
        const typingElement = document.createElement('div');
        typingElement.className = 'typing-indicator';
        typingElement.id = 'typingIndicator';
        typingElement.innerHTML = `
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
        `;
        elements.messages.appendChild(typingElement);
        elements.messages.scrollTop = elements.messages.scrollHeight;
    }

    function hideTyping() {
        const typing = document.getElementById('typingIndicator');
        if (typing) typing.remove();
    }

    function sendMessage() {
        const message = elements.input.value.trim();
        if (!message) return;

        // Ajouter message utilisateur
        addMessage(message, 'user');
        elements.input.value = '';
        
        // Désactiver input temporairement
        elements.input.disabled = true;
        elements.send.disabled = true;
        elements.send.innerHTML = '⏳';
        
        // Afficher indicateur de frappe
        showTyping();
        
        // Simuler un délai de traitement
        setTimeout(() => {
            hideTyping();
            
            // Obtenir la réponse du chatbot
            const response = chatbot.getResponse(message);
            
            // Ajouter la réponse du bot
            addMessage(response.response, 'bot');
            
            // Mettre à jour les actions rapides
            updateQuickActions(response.suggestions);
            
            // Réactiver l'input
            elements.input.disabled = false;
            elements.send.disabled = false;
            elements.send.innerHTML = '➤';
            elements.input.focus();
        }, 1000 + Math.random() * 1000); // Délai aléatoire entre 1 et 2 secondes
    }

    function updateQuickActions(suggestions) {
        const container = document.querySelector('.quick-actions');
        if (!container) return;
        
        container.innerHTML = '';
        
        suggestions.forEach(suggestion => {
            const action = document.createElement('div');
            action.className = 'quick-action';
            action.textContent = suggestion;
            
            action.addEventListener('click', function() {
                const question = this.textContent;
                elements.input.value = question;
                sendMessage();
            });
            
            container.appendChild(action);
        });
    }

    function handleQuickAction(question) {
        elements.input.value = question;
        sendMessage();
    }

    // Événements
    elements.button.addEventListener('click', toggleChatbot);
    
    elements.close.addEventListener('click', function() {
        isOpen = false;
        elements.window.classList.remove('active');
    });
    
    elements.send.addEventListener('click', sendMessage);
    
    elements.input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });

    // Actions rapides existantes
    document.querySelectorAll('.quick-action[data-question]').forEach(action => {
        action.addEventListener('click', function() {
            const question = this.getAttribute('data-question');
            handleQuickAction(question);
        });
    });

    // Fermer le chatbot en cliquant à l'extérieur
    document.addEventListener('click', function(e) {
        if (isOpen && 
            !elements.window.contains(e.target) && 
            !elements.button.contains(e.target)) {
            toggleChatbot();
        }
    });

    console.log('Chatbot initialisé avec succès !');
}

// =============================================
// STYLES AMÉLIORÉS POUR LE CHATBOT
// =============================================

const chatbotStyles = `
<style>
.chatbot-container {
    position: fixed;
    bottom: 30px;
    right: 30px;
    z-index: 1000;
}

.chatbot-button {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #8a6d3b, #d4b483);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 5px 20px rgba(138, 109, 59, 0.4);
    transition: all 0.3s ease;
    border: none;
    color: white;
    font-size: 1.5rem;
}

.chatbot-button:hover {
    transform: scale(1.1);
    box-shadow: 0 8px 25px rgba(138, 109, 59, 0.6);
}

.chatbot-window {
    position: absolute;
    bottom: 80px;
    right: 0;
    width: 380px;
    height: 500px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    display: none;
    flex-direction: column;
    overflow: hidden;
    transform: scale(0.9);
    opacity: 0;
    transition: all 0.3s ease;
    border: 1px solid #e9ecef;
}

.chatbot-window.active {
    display: flex;
    transform: scale(1);
    opacity: 1;
}

.chatbot-header {
    background: linear-gradient(135deg, #8a6d3b, #a88c5c);
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chatbot-title {
    font-weight: 600;
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.chatbot-close {
    background: none;
    border: none;
    color: white;
    font-size: 20px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.chatbot-close:hover {
    transform: scale(1.1);
}

.chatbot-messages {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 15px;
    background: #f8f9fa;
}

.message {
    max-width: 85%;
    padding: 12px 16px;
    border-radius: 18px;
    line-height: 1.4;
    font-size: 14px;
    transition: all 0.3s ease;
    opacity: 0;
    transform: translateY(10px);
}

.message.visible {
    opacity: 1;
    transform: translateY(0);
}

.bot-message {
    background: white;
    align-self: flex-start;
    border-bottom-left-radius: 5px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.user-message {
    background: linear-gradient(135deg, #8a6d3b, #d4b483);
    color: white;
    align-self: flex-end;
    border-bottom-right-radius: 5px;
}

.message-content {
    display: flex;
    flex-direction: column;
}

.message-text {
    margin-bottom: 5px;
}

.message-time {
    font-size: 11px;
    opacity: 0.7;
    align-self: flex-end;
}

.typing-indicator {
    display: flex;
    gap: 4px;
    padding: 12px 16px;
    background: white;
    border-radius: 18px;
    align-self: flex-start;
    border-bottom-left-radius: 5px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.typing-dot {
    width: 8px;
    height: 8px;
    background: #8a6d3b;
    border-radius: 50%;
    animation: typing 1.4s infinite ease-in-out;
}

.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes typing {
    0%, 80%, 100% { 
        transform: scale(0.8);
        opacity: 0.5;
    }
    40% { 
        transform: scale(1.2);
        opacity: 1;
    }
}

.chatbot-input-area {
    padding: 20px;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 10px;
    background: white;
}

.chatbot-input {
    flex: 1;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 25px;
    outline: none;
    font-size: 14px;
    transition: border-color 0.3s ease;
    font-family: inherit;
}

.chatbot-input:focus {
    border-color: #8a6d3b;
}

.chatbot-input:disabled {
    background: #f8f9fa;
    cursor: not-allowed;
}

.chatbot-send {
    background: #8a6d3b;
    color: white;
    border: none;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
}

.chatbot-send:hover:not(:disabled) {
    background: #7a5d2b;
    transform: scale(1.05);
}

.chatbot-send:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
}

.quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 15px;
    border-top: 1px solid #e9ecef;
    background: white;
}

.quick-action {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 15px;
    padding: 8px 12px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-weight: 500;
}

.quick-action:hover {
    background: #8a6d3b;
    color: white;
    border-color: #8a6d3b;
    transform: translateY(-1px);
}

/* Scrollbar personnalisée */
.chatbot-messages::-webkit-scrollbar {
    width: 6px;
}

.chatbot-messages::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.chatbot-messages::-webkit-scrollbar-thumb {
    background: #c4a473;
    border-radius: 3px;
}

.chatbot-messages::-webkit-scrollbar-thumb:hover {
    background: #8a6d3b;
}

/* Responsive */
@media (max-width: 768px) {
    .chatbot-container {
        bottom: 20px;
        right: 20px;
    }
    
    .chatbot-window {
        width: calc(100vw - 40px);
        right: 20px;
    }
    
    .chatbot-button {
        width: 50px;
        height: 50px;
        font-size: 1.3rem;
    }
}

@media (max-width: 480px) {
    .chatbot-container {
        bottom: 15px;
        right: 15px;
    }
    
    .chatbot-window {
        width: calc(100vw - 30px);
        right: 15px;
    }
    
    .quick-actions {
        padding: 10px;
    }
    
    .quick-action {
        font-size: 11px;
        padding: 6px 10px;
    }
}
</style>
`;

// Injection des styles
document.head.insertAdjacentHTML('beforeend', chatbotStyles);

// Initialisation du chatbot lorsque la page est chargée
document.addEventListener('DOMContentLoaded', function() {
    initChatbot();
});
    </script>
</body>
</html>