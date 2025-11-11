<?php
require_once 'config.php';

// Vérifier si le client est connecté
if (!isClientLoggedIn()) {
    header('Location: connexion_client.php');
    exit;
}

$client_id = $_SESSION['client_id'];
$message = '';
$erreur = '';

// Gestion du panier
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter_panier'])) {
        // Ajouter un produit au panier
        $produit_id = $_POST['produit_id'];
        $quantite = $_POST['quantite'];
        
        // Vérifier si le produit existe
        $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ? AND stock > 0");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch();
        
        if ($produit) {
            // Vérifier si le panier existe dans la session
            if (!isset($_SESSION['panier'])) {
                $_SESSION['panier'] = [];
            }
            
            // Ajouter ou mettre à jour le produit dans le panier
            if (isset($_SESSION['panier'][$produit_id])) {
                $_SESSION['panier'][$produit_id] += $quantite;
            } else {
                $_SESSION['panier'][$produit_id] = $quantite;
            }
            
            $message = "Produit ajouté au panier !";
        } else {
            $erreur = "Produit non disponible.";
        }
    }
    elseif (isset($_POST['modifier_quantite'])) {
        // Modifier la quantité d'un produit
        $produit_id = $_POST['produit_id'];
        $quantite = $_POST['quantite'];
        
        if (isset($_SESSION['panier'][$produit_id])) {
            if ($quantite <= 0) {
                unset($_SESSION['panier'][$produit_id]);
            } else {
                $_SESSION['panier'][$produit_id] = $quantite;
            }
        }
    }
    elseif (isset($_POST['supprimer_produit'])) {
        // Supprimer un produit du panier
        $produit_id = $_POST['produit_id'];
        if (isset($_SESSION['panier'][$produit_id])) {
            unset($_SESSION['panier'][$produit_id]);
        }
    }
    elseif (isset($_POST['initier_paiement'])) {
        // Initialiser le processus de paiement
        if (!empty($_SESSION['panier'])) {
            try {
                $pdo->beginTransaction();
                
                // Calculer le total
                $total_commande = 0;
                foreach ($_SESSION['panier'] as $produit_id => $quantite) {
                    $stmt = $pdo->prepare("SELECT prix, stock, nom FROM produits WHERE id = ?");
                    $stmt->execute([$produit_id]);
                    $produit = $stmt->fetch();
                    if ($produit) {
                        // Vérifier le stock
                        if ($produit['stock'] < $quantite) {
                            throw new Exception("Stock insuffisant pour " . $produit['nom']);
                        }
                        $total_commande += $produit['prix'] * $quantite;
                    }
                }
                
                // Ajouter les frais de livraison si nécessaire
                $frais_livraison = ($total_commande >= 79) ? 0 : 9.90;
                $total_avec_livraison = $total_commande + $frais_livraison;
                
                // CORRECTION : Utiliser des statuts courts
                // Vérifier d'abord la longueur maximale de la colonne statut
                $stmt = $pdo->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'commandes' AND COLUMN_NAME = 'statut'");
                $max_length = $stmt->fetchColumn();
                
                $statut = 'attente'; // Statut court pour éviter l'erreur
                
                // Créer la commande avec un statut court
                $stmt = $pdo->prepare("INSERT INTO commandes (client_id, statut, total, date_commande) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$client_id, $statut, $total_avec_livraison]);
                $commandes_id = $pdo->lastInsertId();
                
                // Sauvegarder les produits de la commande
                foreach ($_SESSION['panier'] as $produit_id => $quantite) {
                    $stmt = $pdo->prepare("SELECT prix FROM produits WHERE id = ?");
                    $stmt->execute([$produit_id]);
                    $produit = $stmt->fetch();
                    
                    if ($produit) {
                        // Vérifier si la colonne prix_unitaire existe
                        try {
                            $stmt = $pdo->prepare("INSERT INTO commande_produits (commandes_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
                            $stmt->execute([$commandes_id, $produit_id, $quantite, $produit['prix']]);
                        } catch (Exception $e) {
                            // Si la colonne n'existe pas, utiliser une requête sans prix_unitaire
                            $stmt = $pdo->prepare("INSERT INTO commandes_produits (commandes_id, produit_id, quantite) VALUES (?, ?, ?)");
                            $stmt->execute([$commandes_id, $produit_id, $quantite]);
                        }
                    }
                }
                
                $pdo->commit();
                
                // Rediriger vers la page de paiement
                $_SESSION['commande_en_cours'] = $commandes_id;
                header('Location: traitement_paiement.php?commandes_id=' . $commandes_id);
                exit;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $erreur = "Erreur lors de l'initialisation du paiement : " . $e->getMessage();
            }
        } else {
            $erreur = "Votre panier est vide.";
        }
    }
}

// Récupérer les produits du panier
$produits_panier = [];
$total_panier = 0;

if (isset($_SESSION['panier']) && !empty($_SESSION['panier'])) {
    foreach ($_SESSION['panier'] as $produit_id => $quantite) {
        $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch();
        
        if ($produit) {
            $produit['quantite_panier'] = $quantite;
            $produit['prix_total'] = $produit['prix'] * $quantite;
            $produits_panier[] = $produit;
            $total_panier += $produit['prix_total'];
        }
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
    <title>Panier - Maison Harmonie</title>
    <style>
        /* Styles généraux */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f9f9f9;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header */
        .header-top {
            background-color: #f5f5f5;
            padding: 8px 0;
            font-size: 14px;
            border-bottom: 1px solid #eee;
        }
        
        .header-promo {
            text-align: center;
        }
        
        .header-main {
            background-color: white;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
        }
        
        .logo a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #333;
            font-weight: bold;
            font-size: 24px;
        }
        
        .logo-icon {
            font-size: 28px;
            margin-right: 10px;
        }
        
        .main-nav {
            display: flex;
            gap: 25px;
        }
        
        .nav-link {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-link:hover {
            color: #8a6d3b;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .search-box {
            display: flex;
            border: 1px solid #ddd;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .search-box input {
            border: none;
            padding: 8px 12px;
            outline: none;
            width: 200px;
        }
        
        .search-btn {
            background: none;
            border: none;
            padding: 8px 12px;
            cursor: pointer;
            background-color: #f5f5f5;
        }
        
        .account-section {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-welcome {
            padding: 8px 15px;
            background: #f5f5f5;
            border-radius: 20px;
            font-size: 14px;
            color: #333;
        }
        
        .cart-btn {
            text-decoration: none;
            color: #333;
            font-size: 20px;
            position: relative;
        }
        
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #8a6d3b;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            text-align: center;
        }
        
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Page Panier */
        .page-header {
            background-color: #f5f5f5;
            padding: 30px 0;
            margin-bottom: 40px;
        }
        
        .page-title {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .breadcrumb {
            display: flex;
            list-style: none;
            font-size: 14px;
            color: #666;
        }
        
        .breadcrumb li:not(:last-child)::after {
            content: ">";
            margin: 0 10px;
        }
        
        .breadcrumb a {
            color: #666;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .cart-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 40px;
        }
        
        .cart-header {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            padding: 15px 20px;
            background-color: #f5f5f5;
            font-weight: 600;
            border-bottom: 1px solid #eee;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            padding: 20px;
            align-items: center;
            border-bottom: 1px solid #eee;
        }
        
        .cart-product {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .cart-product-image {
            width: 80px;
            height: 80px;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .cart-product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .cart-product-info h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .cart-product-info p {
            font-size: 14px;
            color: #666;
        }
        
        .cart-quantity {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            background: none;
            border: 1px solid #ddd;
            width: 30px;
            height: 30px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .quantity-btn:hover {
            background-color: #f5f5f5;
        }
        
        .quantity-input {
            width: 50px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
        }
        
        .cart-price {
            font-weight: 600;
            font-size: 18px;
        }
        
        .cart-price-unit {
            font-size: 12px;
            color: #666;
            display: block;
            margin-top: 5px;
        }
        
        .remove-btn {
            background: none;
            border: none;
            color: #e74c3c;
            cursor: pointer;
            font-size: 14px;
            text-decoration: underline;
        }
        
        .cart-summary {
            display: flex;
            justify-content: space-between;
            padding: 20px;
            background-color: #f9f9f9;
            border-top: 1px solid #eee;
        }
        
        .cart-totals {
            flex: 1;
            max-width: 300px;
        }
        
        .total-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .total-line:last-child {
            border-bottom: none;
            font-weight: 600;
            font-size: 18px;
            color: #8a6d3b;
        }
        
        .checkout-btn {
            background-color: #8a6d3b;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            font-size: 16px;
            transition: background-color 0.3s;
            width: 100%;
            margin-top: 15px;
            text-decoration: none;
            display: block;
            text-align: center;
        }
        
        .checkout-btn:hover {
            background-color: #7a5d2b;
        }
        
        .continue-shopping {
            display: inline-block;
            margin-top: 20px;
            color: #8a6d3b;
            text-decoration: none;
            font-weight: 500;
        }
        
        .continue-shopping:hover {
            text-decoration: underline;
        }
        
        .empty-cart {
            text-align: center;
            padding: 50px 20px;
        }
        
        .empty-cart-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .empty-cart h2 {
            margin-bottom: 15px;
        }
        
        .empty-cart p {
            color: #666;
            margin-bottom: 25px;
        }

        /* Section sécurité */
        .security-info {
            background: #f0f8ff;
            border: 1px solid #b8daff;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }
        
        .security-info h3 {
            color: #004085;
            margin-bottom: 10px;
        }
        
        .security-features {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .security-feature {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #004085;
        }
        
        /* Footer */
        .footer {
            background-color: #333;
            color: white;
            padding: 50px 0 20px;
            margin-top: 50px;
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section h3, .footer-section h4 {
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .footer-section p, .footer-section a {
            color: #ccc;
            margin-bottom: 10px;
            display: block;
            text-decoration: none;
        }
        
        .footer-section a:hover {
            color: white;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }
        
        .newsletter-form {
            display: flex;
            margin-top: 15px;
        }
        
        .newsletter-form input {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 4px 0 0 4px;
        }
        
        .newsletter-form button {
            background-color: #8a6d3b;
            color: white;
            border: none;
            padding: 0 15px;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #444;
            color: #999;
            font-size: 14px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            
            .main-nav {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background-color: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: 0 5px 10px rgba(0,0,0,0.1);
                z-index: 100;
            }
            
            .main-nav.active {
                display: flex;
            }
            
            .search-box input {
                width: 150px;
            }
            
            .cart-header, .cart-item {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .cart-header {
                display: none;
            }
            
            .cart-product {
                flex-direction: column;
                text-align: center;
            }
            
            .cart-summary {
                flex-direction: column;
            }
            
            .cart-totals {
                max-width: 100%;
                margin-bottom: 20px;
            }
            
            .security-features {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-top">
            <div class="container">
                <div class="header-promo">
                    <span>📦 Livraison offerte dès 79€ d'achat</span>
                </div>
            </div>
        </div>
        
        <div class="header-main">
            <div class="container">
                <div class="header-content">
                    <button class="menu-toggle">☰</button>
                    
                    <div class="logo">
                        <a href="index.php">
                            <span class="logo-icon">🏠</span>
                            <span class="logo-text">Maison Harmonie</span>
                        </a>
                    </div>
                    
                    <nav class="main-nav">
                        <a href="boutique.php" class="nav-link">Meubles</a>
                        <a href="boutique.php" class="nav-link">Décoration</a>
                        <a href="boutique.php" class="nav-link">Luminaires</a>
                        <a href="boutique.php" class="nav-link">Textile</a>
                    </nav>
                    
                    <div class="header-actions">
                        <div class="search-box">
                            <input type="text" placeholder="Rechercher un produit...">
                            <button class="search-btn">🔍</button>
                        </div>
                        
                        <div class="account-section">
                            <?php if (isClientLoggedIn()): ?>
                                <span class="user-welcome">👋 <?= htmlspecialchars($_SESSION['client_prenom']) ?></span>
                                <a href="deconnexion_client.php" class="nav-link">Déconnexion</a>
                            <?php else: ?>
                                <a href="connexion_client.php" class="nav-link">Connexion</a>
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

    <!-- Page Panier -->
    <div class="page-header">
        <div class="container">
            <h1 class="page-title">Mon Panier</h1>
            <ul class="breadcrumb">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="boutique.php">Boutique</a></li>
                <li>Panier</li>
            </ul>
        </div>
    </div>

    <div class="container">
        <?php if (!empty($message)): ?>
            <div class="message success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($erreur)): ?>
            <div class="message error"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        
        <?php if (empty($produits_panier)): ?>
            <div class="cart-container">
                <div class="empty-cart">
                    <div class="empty-cart-icon">🛒</div>
                    <h2>Votre panier est vide</h2>
                    <p>Découvrez nos produits et trouvez l'inspiration pour votre intérieur</p>
                    <a href="boutique.php" class="checkout-btn">Découvrir la boutique</a>
                </div>
            </div>
        <?php else: ?>
            <!-- Information de sécurité -->
            <div class="security-info">
                <h3>🛡️ Paiement Sécurisé</h3>
                <p>Votre transaction est protégée par le système de paiement Mesomb</p>
                <div class="security-features">
                    <div class="security-feature">
                        <span>🔒</span>
                        <span>Chiffrement SSL</span>
                    </div>
                    <div class="security-feature">
                        <span>✅</span>
                        <span>Paiement vérifié</span>
                    </div>
                    <div class="security-feature">
                        <span>💳</span>
                        <span>Multiples moyens de paiement</span>
                    </div>
                </div>
            </div>

            <div class="cart-container">
                <div class="cart-header">
                    <div>Produit</div>
                    <div>Quantité</div>
                    <div>Prix</div>
                    <div>Action</div>
                </div>
                
                <?php foreach ($produits_panier as $index => $produit): ?>
                    <div class="cart-item" data-product-id="<?= $produit['id'] ?>">
                        <div class="cart-product">
                            <div class="cart-product-image">
                                <?php if ($produit['image_url'] && file_exists($produit['image_url'])): ?>
                                    <img src="<?= $produit['image_url'] ?>" alt="<?= htmlspecialchars($produit['nom']) ?>">
                                <?php else: ?>
                                    <img src="assets/images/placeholder.jpg" alt="<?= htmlspecialchars($produit['nom']) ?>">
                                <?php endif; ?>
                            </div>
                            <div class="cart-product-info">
                                <h3><?= htmlspecialchars($produit['nom']) ?></h3>
                                <p>Stock disponible : <?= $produit['stock'] ?></p>
                            </div>
                        </div>
                        
                        <div class="cart-quantity">
                            <form method="POST" class="quantity-form" data-product-id="<?= $produit['id'] ?>" data-prix-unitaire="<?= $produit['prix'] ?>">
                                <input type="hidden" name="produit_id" value="<?= $produit['id'] ?>">
                                <button type="button" class="quantity-btn minus-btn" onclick="updateQuantity(<?= $produit['id'] ?>, -1)">-</button>
                                <input type="number" name="quantite" value="<?= $produit['quantite_panier'] ?>" min="1" max="<?= $produit['stock'] ?>" 
                                       class="quantity-input" id="quantity-<?= $produit['id'] ?>" 
                                       onchange="updatePrice(<?= $produit['id'] ?>)">
                                <button type="button" class="quantity-btn plus-btn" onclick="updateQuantity(<?= $produit['id'] ?>, 1)">+</button>
                                <button type="submit" name="modifier_quantite" style="display:none;" id="submit-<?= $produit['id'] ?>"></button>
                            </form>
                        </div>
                        
                        <div class="cart-price">
                            <span id="price-<?= $produit['id'] ?>"><?= number_format($produit['prix_total'], 2, ',', ' ') ?> FCFA</span>
                            <span class="cart-price-unit"><?= number_format($produit['prix'], 2, ',', ' ') ?> FCFA l'unité</span>
                        </div>
                        
                        <div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="produit_id" value="<?= $produit['id'] ?>">
                                <button type="submit" name="supprimer_produit" class="remove-btn">Supprimer</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <div class="cart-summary">
                    <div class="cart-totals">
                        <div class="total-line">
                            <span>Sous-total</span>
                            <span id="subtotal"><?= number_format($total_panier, 2, ',', ' ') ?> FCFA</span>
                        </div>
                        <div class="total-line">
                            <span>Livraison</span>
                            <span id="shipping"><?= $total_panier >= 79 ? 'Gratuite' : '9,90 FCFA' ?></span>
                        </div>
                        <div class="total-line">
                            <span>Total</span>
                            <span id="total"><?= number_format($total_panier >= 79 ? $total_panier : $total_panier + 9.90, 2, ',', ' ') ?> FCFA</span>
                        </div>
                        
                        <!-- Bouton pour initier le paiement -->
                        <form method="POST">
                            <button type="submit" name="initier_paiement" class="checkout-btn">
                                💳 Procéder au paiement sécurisé
                            </button>
                        </form>
                        
                        <a href="boutique.php" class="continue-shopping">← Continuer mes achats</a>
                    </div>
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
                    <p>Votre spécialiste en meubles et décoration depuis 2024</p>
                    <div class="social-links">
                        <a href="#">📘 Facebook</a>
                        <a href="#">📷 Instagram</a>
                        <a href="#">🐦 Pinterest</a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Boutique</h4>
                    <a href="boutique.php">Meubles</a>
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
                    <form class="newsletter-form">
                        <input type="email" placeholder="Votre email" required>
                        <button type="submit">S'abonner</button>
                    </form>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Maison Harmonie - Tous droits réservés</p>
            </div>
        </div>
    </footer>

    <script>
        // Gestion du panier côté client
        document.addEventListener('DOMContentLoaded', function() {
            // Menu mobile
            document.querySelector('.menu-toggle').addEventListener('click', function() {
                document.querySelector('.main-nav').classList.toggle('active');
            });

            // Gestion des formulaires de quantité
            document.querySelectorAll('.quantity-input').forEach(input => {
                input.addEventListener('change', function() {
                    const productId = this.id.replace('quantity-', '');
                    updatePrice(productId);
                });
            });

            // Confirmation avant paiement
            document.querySelector('form[method="POST"] button[name="initier_paiement"]')?.addEventListener('click', function(e) {
                if (!confirm('Vous allez être redirigé vers notre plateforme de paiement sécurisée. Confirmez-vous votre commande ?')) {
                    e.preventDefault();
                }
            });
        });

        // Fonction pour mettre à jour la quantité
        function updateQuantity(productId, change) {
            const input = document.getElementById('quantity-' + productId);
            let newQuantity = parseInt(input.value) + change;
            
            // Vérifier les limites
            if (newQuantity < 1) newQuantity = 1;
            if (newQuantity > parseInt(input.max)) newQuantity = parseInt(input.max);
            
            input.value = newQuantity;
            updatePrice(productId);
        }

        // Fonction pour mettre à jour le prix
        function updatePrice(productId) {
            const input = document.getElementById('quantity-' + productId);
            const quantity = parseInt(input.value);
            const unitPrice = parseFloat(document.querySelector(`.quantity-form[data-product-id="${productId}"]`).getAttribute('data-prix-unitaire'));
            
            // Calculer le nouveau prix total pour ce produit
            const newPrice = quantity * unitPrice;
            
            // Mettre à jour l'affichage du prix
            document.getElementById('price-' + productId).textContent = formatPrice(newPrice) + ' FCFA';
            
            // Soumettre automatiquement le formulaire pour mettre à jour le panier
            setTimeout(() => {
                document.getElementById('submit-' + productId).click();
            }, 500);
            
            // Mettre à jour les totaux (simulation côté client)
            updateTotals();
        }

        // Fonction pour mettre à jour les totaux (simulation côté client)
        function updateTotals() {
            let subtotal = 0;
            
            // Recalculer le sous-total
            document.querySelectorAll('.cart-item').forEach(item => {
                const productId = item.getAttribute('data-product-id');
                const quantity = parseInt(document.getElementById('quantity-' + productId).value);
                const unitPrice = parseFloat(document.querySelector(`.quantity-form[data-product-id="${productId}"]`).getAttribute('data-prix-unitaire'));
                subtotal += quantity * unitPrice;
            });
            
            // Mettre à jour l'affichage des totaux
            document.getElementById('subtotal').textContent = formatPrice(subtotal) + ' FCFA';
            
            const shipping = subtotal >= 79 ? 0 : 9.90;
            document.getElementById('shipping').textContent = shipping === 0 ? 'Gratuite' : formatPrice(shipping) + ' FCFA';
            
            const total = subtotal + shipping;
            document.getElementById('total').textContent = formatPrice(total) + ' FCFA';
        }

        // Fonction pour formater les prix
        function formatPrice(price) {
            return price.toFixed(2).replace('.', ',');
        }

        // Initialiser les totaux au chargement
        updateTotals();
    </script>
</body>
</html>