<?php
require_once 'config.php';

// Vérifier si l'utilisateur est connecté (client)
$est_connecte = isClientLoggedIn();
$nom_client = $est_connecte ? $_SESSION['client_prenom'] . ' ' . $_SESSION['client_nom'] : '';

// Récupérer tous les produits disponibles
$sql = "SELECT * FROM produits WHERE stock > 0 AND actif = 1";
$params = [];

// Gestion des filtres
$categorie = $_GET['categorie'] ?? '';
$prix_min = $_GET['prix_min'] ?? '';
$prix_max = $_GET['prix_max'] ?? '';
$recherche = $_GET['recherche'] ?? '';

if ($categorie) {
    $sql .= " AND categorie = ?";
    $params[] = $categorie;
}

if ($recherche) {
    $sql .= " AND (nom LIKE ? OR description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

if ($prix_min !== '') {
    $sql .= " AND prix >= ?";
    $params[] = $prix_min;
}

if ($prix_max !== '') {
    $sql .= " AND prix <= ?";
    $params[] = $prix_max;
}

// Tri des produits
$tri = $_GET['tri'] ?? 'date_desc';
switch ($tri) {
    case 'prix_asc':
        $sql .= " ORDER BY prix ASC";
        break;
    case 'prix_desc':
        $sql .= " ORDER BY prix DESC";
        break;
    case 'nom_asc':
        $sql .= " ORDER BY nom ASC";
        break;
    case 'nom_desc':
        $sql .= " ORDER BY nom DESC";
        break;
    default:
        $sql .= " ORDER BY date_creation DESC";
        break;
}

// Exécuter la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter le nombre total de produits
$count_sql = "SELECT COUNT(*) as total FROM produits WHERE stock > 0 AND actif = 1";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute();
$total_produits = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Gérer l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_panier'])) {
    if (!$est_connecte) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: connexion_client.php');
        exit;
    } else {
        $produit_id = $_POST['produit_id'];
        $quantite = $_POST['quantite'] ?? 1;
        
        // Vérifier le stock
        $stmt = $pdo->prepare("SELECT stock FROM produits WHERE id = ?");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($produit && $quantite <= $produit['stock']) {
            if (!isset($_SESSION['panier'])) {
                $_SESSION['panier'] = [];
            }
            
            if (isset($_SESSION['panier'][$produit_id])) {
                $_SESSION['panier'][$produit_id] += $quantite;
            } else {
                $_SESSION['panier'][$produit_id] = $quantite;
            }
            
            $_SESSION['message_succes'] = "Produit ajouté au panier !";
        } else {
            $_SESSION['erreur'] = "Stock insuffisant pour ce produit.";
        }
        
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
    <title>Boutique - Maison Harmonie | Meubles & Décoration d'Exception</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* ===== VARIABLES ET STYLES GLOBAUX ===== */
        :root {
            --primary-color: #8a6d3b;
            --primary-dark: #7a5d2b;
            --primary-light: #d4b483;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --success-color: #27ae60;
            --warning-color: #f39c12;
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

        /* ===== HEADER ===== */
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
            padding: 5px 0;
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
            transition: var(--transition);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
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
            gap: 20px;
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

        .search-btn:hover {
            transform: scale(1.1);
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
        }

        .auth-btn.primary {
            background: var(--primary-color);
            color: white;
        }

        .auth-btn:hover {
            background: var(--primary-color);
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

        .user-menu:hover .user-welcome {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(138, 109, 59, 0.4);
        }

        .user-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: var(--shadow-hover);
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
            color: var(--secondary-color);
            border-bottom: 1px solid var(--light-bg);
            transition: var(--transition);
        }

        .dropdown-item:hover {
            background: var(--light-bg);
            color: var(--primary-color);
            padding-left: 20px;
        }

        .dropdown-item:last-child {
            border-bottom: none;
            color: var(--accent-color);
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
            font-size: 1.2rem;
            transition: var(--transition);
        }

        .cart-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .cart-count {
            background: var(--accent-color);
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
            transition: var(--transition);
        }

        /* ===== BANNIÈRE HERO BOUTIQUE ===== */
        .boutique-hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/boutique-hero.jpg') center/cover no-repeat;
            padding: 150px 0 100px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .boutique-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/images/pattern.png');
            opacity: 0.1;
            animation: backgroundShift 20s ease-in-out infinite;
        }

        @keyframes backgroundShift {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .boutique-hero .container {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .boutique-hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
            animation: fadeInUp 1s ease;
        }

        .boutique-hero p {
            font-size: 1.3rem;
            opacity: 0.9;
            margin-bottom: 30px;
            animation: fadeInUp 1s ease 0.2s both;
        }

        .hero-stats {
            display: flex;
            justify-content: center;
            gap: 40px;
            margin-top: 40px;
            animation: fadeInUp 1s ease 0.4s both;
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-light);
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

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

        /* ===== FILTRES DE PRODUITS ===== */
        .products-filters {
            background: linear-gradient(135deg, var(--light-bg) 0%, #f1f3f5 100%);
            padding: 50px 0;
            border-bottom: 1px solid var(--border-color);
            position: relative;
        }

        .products-filters::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--secondary-color);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-group label::before {
            content: '🎯';
            font-size: 1rem;
        }

        .filter-group select, .filter-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            background: white;
            font-size: 14px;
            transition: var(--transition);
            font-family: inherit;
        }

        .filter-group select:focus, .filter-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(138, 109, 59, 0.1);
            transform: translateY(-2px);
        }

        .filter-actions {
            text-align: center;
            margin-top: 30px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 14px 28px;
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
            font-family: inherit;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            box-shadow: 0 5px 15px rgba(138, 109, 59, 0.4);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(138, 109, 59, 0.6);
        }

        .clear-filters {
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 25px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .clear-filters:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        /* ===== EN-TÊTE DES PRODUITS ===== */
        .products-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 60px auto 40px;
            padding: 0 20px;
            max-width: 1200px;
            animation: fadeInUp 0.8s ease;
        }

        .products-title-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .products-title-section h1::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 2px;
        }

        .products-count {
            color: var(--text-light);
            font-size: 1.1rem;
            font-weight: 500;
        }

        .sort-options {
            display: flex;
            align-items: center;
            gap: 15px;
            background: var(--light-bg);
            padding: 12px 20px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .sort-options label {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 0.9rem;
        }

        .sort-options select {
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: white;
            font-size: 14px;
            transition: var(--transition);
            cursor: pointer;
        }

        .sort-options select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* ===== GRILLE DE PRODUITS ===== */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px 80px;
        }

        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            opacity: 0;
            transform: translateY(30px);
            animation: cardEntrance 0.6s ease forwards;
        }

        @keyframes cardEntrance {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .product-card.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .product-image {
            height: 280px;
            overflow: hidden;
            position: relative;
            background: var(--light-bg);
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.1);
        }

        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            z-index: 2;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .product-badge.nouveau {
            background: linear-gradient(135deg, var(--success-color), #2ecc71);
        }

        .product-badge.populaire {
            background: linear-gradient(135deg, var(--warning-color), #f1c40f);
        }

        .product-badge.exclusif {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
        }

        .wishlist-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255,255,255,0.95);
            border: none;
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 1.2rem;
            z-index: 2;
            backdrop-filter: blur(10px);
        }

        .wishlist-btn:hover {
            background: var(--accent-color);
            color: white;
            transform: scale(1.1) rotate(8deg);
        }

        .wishlist-btn.active {
            background: var(--accent-color);
            color: white;
            animation: heartBeat 0.6s ease;
        }

        @keyframes heartBeat {
            0%, 100% { transform: scale(1); }
            25% { transform: scale(1.3); }
            50% { transform: scale(0.9); }
            75% { transform: scale(1.2); }
        }

        .product-info {
            padding: 25px;
            position: relative;
        }

        .product-category {
            color: var(--primary-color);
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .product-category::before {
            content: '📦';
            font-size: 0.8rem;
        }

        .product-name {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 12px;
            color: var(--secondary-color);
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-description {
            color: var(--text-light);
            font-size: 0.95rem;
            margin-bottom: 20px;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .product-price::before {
            content: '💰';
            font-size: 1.2rem;
        }

        .product-stock {
            font-size: 0.9rem;
            margin-bottom: 20px;
            padding: 8px 12px;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .stock-faible {
            background: rgba(231, 76, 60, 0.1);
            color: var(--accent-color);
            border: 1px solid rgba(231, 76, 60, 0.2);
        }

        .stock-normal {
            background: rgba(39, 174, 96, 0.1);
            color: var(--success-color);
            border: 1px solid rgba(39, 174, 96, 0.2);
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .quantity-selector label {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 0.9rem;
        }

        .quantity-selector input {
            width: 80px;
            padding: 10px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            transition: var(--transition);
        }

        .quantity-selector input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* Boutons d'ajout au panier */
        .add-to-cart {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-family: inherit;
        }

        .add-to-cart:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-color));
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(138, 109, 59, 0.4);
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
            padding: 14px;
            background: linear-gradient(135deg, var(--success-color), #2ecc71);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-family: inherit;
        }

        .btn-connecter:hover {
            background: linear-gradient(135deg, #218838, #27ae60);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.4);
            color: white;
            text-decoration: none;
        }

        /* ===== ÉTAT AUCUN PRODUIT ===== */
        .no-products {
            text-align: center;
            padding: 80px 20px;
            color: var(--text-light);
            grid-column: 1 / -1;
        }

        .no-products-icon {
            font-size: 5rem;
            margin-bottom: 25px;
            opacity: 0.3;
            animation: bounce 2s ease infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        .no-products h3 {
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: var(--secondary-color);
        }

        .no-products p {
            font-size: 1.1rem;
            margin-bottom: 25px;
        }

        .no-products a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .no-products a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* ===== PAGINATION ===== */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 60px 0 40px;
            padding: 0 20px;
        }

        .pagination-btn {
            padding: 12px 18px;
            border: 2px solid var(--border-color);
            background: white;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            color: var(--secondary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .pagination-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .pagination-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        /* ===== TOAST NOTIFICATIONS ===== */
        .toast {
            position: fixed;
            top: 120px;
            right: 20px;
            background: white;
            padding: 18px 22px;
            border-radius: 12px;
            box-shadow: var(--shadow-hover);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: 12px;
            transform: translateX(400px);
            transition: transform 0.4s ease;
            border-left: 4px solid var(--success-color);
            max-width: 350px;
        }

        .toast.show {
            transform: translateX(0);
        }

        .toast.error {
            border-left-color: var(--accent-color);
        }

        .toast-icon {
            font-size: 1.3rem;
        }

        .toast-message {
            font-weight: 500;
        }

        /* ===== FOOTER ===== */
        .footer {
            background: linear-gradient(135deg, var(--secondary-color), #34495e);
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
            background: linear-gradient(90deg, transparent, var(--primary-color), transparent);
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
            max-width: 1200px;
            margin: 0 auto 40px;
            padding: 0 20px;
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
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-section a:hover {
            color: var(--primary-light);
            transform: translateX(5px);
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-links a {
            background: rgba(255,255,255,0.1);
            padding: 12px 16px;
            border-radius: 10px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .social-links a:hover {
            background: var(--primary-color);
            transform: translateY(-3px);
        }

        .newsletter-form {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .newsletter-form input {
            flex: 1;
            padding: 14px 16px;
            border: none;
            border-radius: 8px;
            background: rgba(255,255,255,0.1);
            color: white;
            border: 1px solid rgba(255,255,255,0.2);
            transition: var(--transition);
        }

        .newsletter-form input::placeholder {
            color: #bdc3c7;
        }

        .newsletter-form input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: rgba(255,255,255,0.15);
        }

        .newsletter-form button {
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
        }

        .newsletter-form button:hover {
            background: var(--primary-dark);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding: 30px 0;
            text-align: center;
            color: #bdc3c7;
        }

        /* ===== CHATBOT ===== */
        .chatbot-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .chatbot-button {
            width: 65px;
            height: 65px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(138, 109, 59, 0.4);
            transition: var(--transition);
            border: none;
            color: white;
            font-size: 1.6rem;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .chatbot-button:hover {
            transform: scale(1.1);
            box-shadow: 0 12px 30px rgba(138, 109, 59, 0.6);
        }

        .chatbot-window {
            position: absolute;
            bottom: 85px;
            right: 0;
            width: 400px;
            height: 550px;
            background: white;
            border-radius: 20px;
            box-shadow: var(--shadow-hover);
            display: none;
            flex-direction: column;
            overflow: hidden;
            transform: scale(0.9);
            opacity: 0;
            transition: var(--transition);
        }

        .chatbot-window.active {
            display: flex;
            transform: scale(1);
            opacity: 1;
        }

        .chatbot-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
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
            gap: 10px;
        }

        .chatbot-close {
            background: none;
            border: none;
            color: white;
            font-size: 22px;
            cursor: pointer;
            transition: var(--transition);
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
            padding: 14px 18px;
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
            background: var(--light-bg);
            align-self: flex-start;
            border-bottom-left-radius: 5px;
        }

        .user-message {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 5px;
        }

        .typing-indicator {
            display: flex;
            gap: 5px;
            padding: 14px 18px;
            background: var(--light-bg);
            border-radius: 18px;
            align-self: flex-start;
            border-bottom-left-radius: 5px;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            background: var(--text-light);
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
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 12px;
        }

        .chatbot-input {
            flex: 1;
            padding: 14px 16px;
            border: 2px solid var(--border-color);
            border-radius: 25px;
            outline: none;
            font-size: 14px;
            transition: var(--transition);
        }

        .chatbot-input:focus {
            border-color: var(--primary-color);
        }

        .chatbot-send {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 45px;
            height: 45px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .chatbot-send:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }

        .quick-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding: 15px;
            border-top: 1px solid var(--border-color);
        }

        .quick-action {
            background: var(--light-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 8px 14px;
            font-size: 12px;
            cursor: pointer;
            transition: var(--transition);
        }

        .quick-action:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 1024px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 25px;
            }
        }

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
            
            .boutique-hero h1 {
                font-size: 2.8rem;
            }
            
            .products-header {
                flex-direction: column;
                gap: 25px;
                text-align: center;
            }

            .filter-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 20px;
            }

            .hero-stats {
                gap: 30px;
            }

            .chatbot-window {
                width: calc(100vw - 40px);
                right: 20px;
            }
            
            .footer-content {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 30px;
            }
            
            .social-links {
                justify-content: center;
            }
            
            .newsletter-form {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .boutique-hero h1 {
                font-size: 2.2rem;
            }
            
            .boutique-hero p {
                font-size: 1.1rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .sort-options {
                flex-direction: column;
                gap: 10px;
                width: 100%;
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
                font-size: 0.9rem;
            }
        }

        /* ===== ANIMATIONS SUPPLÉMENTAIRES ===== */
        .fade-in {
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .slide-in-left {
            animation: slideInLeft 0.6s ease;
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .slide-in-right {
            animation: slideInRight 0.6s ease;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* ===== EFFETS DE SURVOL AVANCÉS ===== */
        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(138, 109, 59, 0.1), transparent);
            opacity: 0;
            transition: var(--transition);
            border-radius: 20px;
            pointer-events: none;
        }

        .product-card:hover::before {
            opacity: 1;
        }

        .filter-group select, .filter-group input {
            position: relative;
            z-index: 1;
        }

        .filter-group select::after {
            content: '▼';
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header" id="mainHeader">
        <div class="header-top">
            <div class="container">
                <div class="header-promo">
                    <span>📦 Livraison offerte dès 79€ d'achat | 🔄 Retour gratuit sous 30 jours | 💬 Service client 7j/7</span>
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
                        <a href="boutique.php" class="nav-link active">Boutique</a>
                        <a href="propos.php" class="nav-link">À propos</a>
                        <a href="contact.php" class="nav-link">Contact</a>
                    </nav>
                        
                        <!-- Section Compte -->
                        <div class="account-section">
                            <?php if (isAdminLoggedIn()): ?>
                                <div class="user-menu">
                                    <span class="user-welcome">⚙️ Admin <?= htmlspecialchars($_SESSION['admin_nom']) ?></span>
                                    <div class="user-dropdown">
                                        <a href="admin_dashboard.php" class="dropdown-item">📊 Tableau de bord</a>
                                        <a href="produits.php" class="dropdown-item">📦 Gérer produits</a>
                                        <a href="deconnexion_admin.php" class="dropdown-item">🚪 Déconnexion Admin</a>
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

    <!-- Bannière Hero Boutique -->
    <section class="boutique-hero">
        <div class="container">
            <h1>Notre Collection Exclusive</h1>
            <p>Découvrez nos meubles et décorations soigneusement sélectionnés pour embellir votre intérieur</p>
            
            <div class="hero-stats">
                <div class="stat-item">
                    <span class="stat-number"><?= $total_produits ?></span>
                    <span class="stat-label">Produits uniques</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">6</span>
                    <span class="stat-label">Catégories</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">30</span>
                    <span class="stat-label">Jours retours</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Filtres de produits -->
    <section class="products-filters">
        <div class="container">
            <form method="GET" action="boutique.php" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="categorie">Catégorie</label>
                        <select id="categorie" name="categorie">
                            <option value="">Toutes les catégories</option>
                            <option value="Meubles" <?= $categorie === 'Meubles' ? 'selected' : '' ?>>Meubles</option>
                            <option value="Décoration" <?= $categorie === 'Décoration' ? 'selected' : '' ?>>Décoration</option>
                            <option value="Luminaires" <?= $categorie === 'Luminaires' ? 'selected' : '' ?>>Luminaires</option>
                            <option value="Textile" <?= $categorie === 'Textile' ? 'selected' : '' ?>>Textile</option>
                            <option value="Art de la Table" <?= $categorie === 'Art de la Table' ? 'selected' : '' ?>>Art de la Table</option>
                            <option value="Miroirs" <?= $categorie === 'Miroirs' ? 'selected' : '' ?>>Miroirs</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="prix_min">Prix minimum (FCFA)</label>
                        <input type="number" id="prix_min" name="prix_min" value="<?= $prix_min ?>" placeholder="0" min="0" step="10">
                    </div>
                    <div class="filter-group">
                        <label for="prix_max">Prix maximum (FCFA)</label>
                        <input type="number" id="prix_max" name="prix_max" value="<?= $prix_max ?>" placeholder="10000" min="0" step="10">
                    </div>
                    <div class="filter-group">
                        <label for="recherche">Recherche</label>
                        <input type="text" id="recherche" name="recherche" value="<?= htmlspecialchars($recherche) ?>" placeholder="Nom du produit...">
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        🔍 Appliquer les filtres
                    </button>
                    <?php if ($categorie || $prix_min || $prix_max || $recherche): ?>
                        <a href="boutique.php" class="clear-filters">
                            ❌ Effacer les filtres
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <!-- En-tête des produits -->
    <div class="products-header">
        <div class="products-title-section">
            <h1>Nos Produits</h1>
            <p class="products-count">
                <?= count($produits) ?> produit(s) trouvé(s)
                <?php if ($categorie || $prix_min || $prix_max || $recherche): ?>
                    sur <?= $total_produits ?> au total
                <?php endif; ?>
            </p>
        </div>
        <div class="sort-options">
            <label for="tri">Trier par :</label>
            <select id="tri" name="tri" onchange="this.form.submit()">
                <option value="date_desc" <?= $tri === 'date_desc' ? 'selected' : '' ?>>Nouveautés</option>
                <option value="prix_asc" <?= $tri === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
                <option value="prix_desc" <?= $tri === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                <option value="nom_asc" <?= $tri === 'nom_asc' ? 'selected' : '' ?>>Nom A-Z</option>
                <option value="nom_desc" <?= $tri === 'nom_desc' ? 'selected' : '' ?>>Nom Z-A</option>
            </select>
        </div>
    </div>

    <!-- Grille de produits -->
    <div class="products-grid" id="productsGrid">
        <?php if (count($produits) > 0): ?>
            <?php foreach ($produits as $produit): 
                // Déterminer le badge du produit
                $badge = '';
                $date_ajout = strtotime($produit['date_creation']);
                $now = time();
                $days_diff = ($now - $date_ajout) / (60 * 60 * 24);
                
                if ($days_diff < 30) {
                    $badge = 'nouveau';
                } elseif ($produit['stock'] <= 5) {
                    $badge = 'populaire';
                } elseif ($produit['prix'] > 1000) {
                    $badge = 'exclusif';
                }
            ?>
                <div class="product-card" style="animation-delay: <?= $index * 0.1 ?>s">
                    <div class="product-image">
                        <?php if ($produit['image_url'] && file_exists($produit['image_url'])): ?>
                            <img src="<?= $produit['image_url'] ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" loading="lazy">
                        <?php else: ?>
                            <img src="assets/images/placeholder.jpg" alt="<?= htmlspecialchars($produit['nom']) ?>" loading="lazy">
                        <?php endif; ?>
                        
                        <?php if ($badge): ?>
                            <div class="product-badge <?= $badge ?>">
                                <?= $badge === 'nouveau' ? 'Nouveau' : ($badge === 'populaire' ? 'Populaire' : 'Exclusif') ?>
                            </div>
                        <?php endif; ?>
                        
                        <button class="wishlist-btn" data-product-id="<?= $produit['id'] ?>">
                            ❤️
                        </button>
                    </div>
                    
                    <div class="product-info">
                        <div class="product-category">
                            <?= htmlspecialchars($produit['categorie']) ?>
                        </div>
                        
                        <h3 class="product-name">
                            <?= htmlspecialchars($produit['nom']) ?>
                        </h3>
                        
                        <p class="product-description">
                            <?= htmlspecialchars($produit['description']) ?>
                        </p>
                        
                        <div class="product-price">
                            <?= number_format($produit['prix'], 2, ',', ' ') ?> FCFA
                        </div>
                        
                        <div class="product-stock <?= $produit['stock'] <= 5 ? 'stock-faible' : 'stock-normal' ?>">
                            <?php if ($produit['stock'] <= 5): ?>
                                ⚠️ Plus que <?= $produit['stock'] ?> en stock
                            <?php else: ?>
                                ✅ En stock (<?= $produit['stock'] ?> disponibles)
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($est_connecte): ?>
                            <form method="POST" action="" class="add-to-cart-form">
                                <input type="hidden" name="produit_id" value="<?= $produit['id'] ?>">
                                
                                <div class="quantity-selector">
                                    <label for="quantite_<?= $produit['id'] ?>">Quantité :</label>
                                    <input type="number" id="quantite_<?= $produit['id'] ?>" name="quantite" value="1" min="1" max="<?= $produit['stock'] ?>">
                                </div>
                                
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
            <div class="no-products">
                <div class="no-products-icon">😔</div>
                <h3>Aucun produit trouvé</h3>
                <p>Essayez de modifier vos critères de recherche ou <a href="boutique.php">afficher tous les produits</a>.</p>
                <div style="margin-top: 30px;">
                    <a href="boutique.php" class="btn btn-primary" style="text-decoration: none;">
                        🔄 Voir tous les produits
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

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
                    <a href="boutique.php?categorie=Meubles">Meubles</a>
                    <a href="boutique.php?categorie=Décoration">Décoration</a>
                    <a href="boutique.php?categorie=Luminaires">Luminaires</a>
                    <a href="boutique.php?categorie=Textile">Textile</a>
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
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des messages
            <?php if (isset($_SESSION['message_succes'])): ?>
                showToast('<?= $_SESSION['message_succes'] ?>', 'success');
                <?php unset($_SESSION['message_succes']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['erreur'])): ?>
                showToast('<?= $_SESSION['erreur'] ?>', 'error');
                <?php unset($_SESSION['erreur']); ?>
            <?php endif; ?>

            // Initialisation des animations
            initScrollAnimations();
            initChatbot();
            initWishlist();

            // Animation des produits
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('visible');
                }, index * 100);
            });

            // Gestion de la recherche dans le header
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

            // Soumission automatique du formulaire de tri
            const triSelect = document.getElementById('tri');
            if (triSelect) {
                triSelect.addEventListener('change', function() {
                    document.getElementById('filterForm').submit();
                });
            }

            // Gestion des favoris
            const wishlistButtons = document.querySelectorAll('.wishlist-btn');
            wishlistButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    const isActive = this.classList.contains('active');
                    
                    this.style.transform = 'scale(1.3)';
                    
                    if (isActive) {
                        this.classList.remove('active');
                        this.innerHTML = '🤍';
                        showToast('Produit retiré des favoris');
                    } else {
                        this.classList.add('active');
                        this.innerHTML = '❤️';
                        showToast('Produit ajouté aux favoris !');
                    }
                    
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 300);
                    
                    // Sauvegarder dans localStorage
                    let wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
                    
                    if (isActive) {
                        wishlist = wishlist.filter(id => id != productId);
                    } else {
                        wishlist.push(productId);
                    }
                    
                    localStorage.setItem('wishlist', JSON.stringify(wishlist));
                });
            });

            // Vérifier les favoris au chargement
            const savedWishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');
            wishlistButtons.forEach(button => {
                const productId = button.dataset.productId;
                if (savedWishlist.includes(productId)) {
                    button.classList.add('active');
                    button.innerHTML = '❤️';
                }
            });

            // Animation des statistiques
            const statNumbers = document.querySelectorAll('.stat-number');
            statNumbers.forEach(stat => {
                const target = parseInt(stat.textContent);
                let current = 0;
                const increment = target / 50;
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    stat.textContent = Math.floor(current);
                }, 30);
            });
        });

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `toast ${type === 'error' ? 'error' : ''}`;
            toast.innerHTML = `
                <span class="toast-icon">${type === 'success' ? '✅' : '⚠️'}</span>
                <span class="toast-message">${message}</span>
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