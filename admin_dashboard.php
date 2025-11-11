<?php
require_once 'config.php';
checkAdminAuth();

// --- GESTION DES CLIENTS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_client') {
        // Ajouter un client
        $nom = $_POST['nom'];
        $prenom = $_POST['prenom'];
        $email = $_POST['email'];
        $telephone = $_POST['telephone'] ?? '';
        $adresse = $_POST['adresse'] ?? '';
        $ville = $_POST['ville'] ?? '';
        $code_postal = $_POST['code_postal'] ?? '';
        $mot_passe = password_hash($_POST['mot_passe'], PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO clients (nom, prenom, email, telephone, adresse, ville, code_postal, mot_passe) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $ville, $code_postal, $mot_passe]);
            $_SESSION['message'] = "Client ajouté avec succès!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Erreur lors de l'ajout du client: " . $e->getMessage();
        }
        
    } elseif ($_POST['action'] === 'edit_client') {
        // Modifier un client
        $id = $_POST['client_id'];
        $nom = $_POST['nom'];
        $prenom = $_POST['prenom'];
        $email = $_POST['email'];
        $telephone = $_POST['telephone'] ?? '';
        $adresse = $_POST['adresse'] ?? '';
        $ville = $_POST['ville'] ?? '';
        $code_postal = $_POST['code_postal'] ?? '';
        
        $sql = "UPDATE clients SET nom=?, prenom=?, email=?, telephone=?, adresse=?, ville=?, code_postal=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nom, $prenom, $email, $telephone, $adresse, $ville, $code_postal, $id]);
        $_SESSION['message'] = "Client modifié avec succès!";
    }
    
    header("Location: admin_dashboard.php");
    exit;
}

// --- SUPPRESSION ---
if (isset($_GET['supprimer'])) {
    $id = (int) $_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['message'] = "Client supprimé avec succès!";
    header("Location: admin_dashboard.php");
    exit;
}

// Récupérer les produits récents pour le dashboard
$stmt = $pdo->query("SELECT * FROM produits ORDER BY date_creation DESC LIMIT 5");
$produits_recents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les statistiques réelles
$stats = getSiteStats();

// Vérification du stock faible
$stock_faible = [];
$stock_epuise = [];
$stmt_all = $pdo->query("SELECT * FROM produits");
$tous_produits = $stmt_all->fetchAll(PDO::FETCH_ASSOC);

foreach ($tous_produits as $produit) {
    if ($produit['stock'] == 0) {
        $stock_epuise[] = $produit;
    } elseif ($produit['stock'] <= 5) {
        $stock_faible[] = $produit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Maison Harmonie</title>
    <style>
        /* Reset et styles de base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary-color: #8a6d3b;
            --secondary-color: #f5f5f5;
            --accent-color: #7a5d2b;
            --text-color: #333;
            --light-text: #666;
            --border-color: #e0e0e0;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
        }

        body {
            background-color: #f8f9fa;
            color: var(--text-color);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .logo {
            text-align: center;
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 20px;
        }

        .logo h1 {
            color: var(--primary-color);
            font-size: 24px;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: var(--secondary-color);
            color: var(--primary-color);
            border-right: 3px solid var(--primary-color);
        }

        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 30px;
        }

        .header h2 {
            color: var(--primary-color);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Cards Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary-color);
        }

        .stat-card h3 {
            color: var(--light-text);
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: var(--text-color);
            margin-bottom: 5px;
        }

        .stat-change {
            font-size: 14px;
            color: var(--success-color);
        }

        .stat-change.negative {
            color: var(--danger-color);
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h3 {
            color: var(--text-color);
        }

        /* Tables */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background-color: var(--secondary-color);
            font-weight: 600;
            color: var(--light-text);
        }

        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status.completed {
            background: #e8f5e8;
            color: var(--success-color);
        }

        .status.pending {
            background: #fff3cd;
            color: var(--warning-color);
        }

        .status.cancelled {
            background: #f8d7da;
            color: var(--danger-color);
        }

        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--accent-color);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-color);
        }

        .btn-outline:hover {
            background: var(--secondary-color);
        }

        /* Styles pour les produits */
        .product-image-dashboard {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .badge-danger {
            background: #e74c3c;
            color: white;
        }
        
        .badge-warning {
            background: #f39c12;
            color: white;
        }
        
        .badge-success {
            background: #27ae60;
            color: white;
        }
        
        .categorie {
            background: #e8e8e8;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .prix {
            font-weight: 600;
            color: #2c3e50;
        }

        /* Styles pour les sections dashboard */
        .dashboard-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-header h2 {
            margin: 0;
            color: #333;
        }

        .actions {
            display: flex;
            gap: 5px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn-sm {
            padding: 6px 10px;
            font-size: 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-info {
            background: #17a2b8;
            color: white;
        }

        .btn-warning {
            background: #ffc107;
            color: black;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-sm:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .btn:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-en_attente { background: #fff3cd; color: #856404; }
        .status-confirmee { background: #d1ecf1; color: #0c5460; }
        .status-expediee { background: #d4edda; color: #155724; }
        .status-livree { background: #e2e3e5; color: #383d41; }
        .status-annulee { background: #f8d7da; color: #721c24; }

        .status-select {
            padding: 4px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 12px;
        }

        .text-center {
            text-align: center;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 20px;
        }

        .close {
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        /* Messages de notification */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid transparent;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .section-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
            
            .actions {
                flex-wrap: wrap;
                flex-direction: column;
            }
            
            .btn-sm {
                width: 100%;
                margin-bottom: 5px;
            }
            
            .status-select {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="logo">
            <h1>🏠 Maison Harmonie</h1>
            <small>Dashboard Admin</small>
        </div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin_dashboard.php" class="nav-link active">
                    <i>📊</i> Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a href="produits.php" class="nav-link">
                    <i>📦</i> Produits
                </a>
            </li>
            <li class="nav-item">
                <a href="#commandes" class="nav-link">
                    <i>🛒</i> Commandes
                </a>
            </li>
            <li class="nav-item">
                <a href="#clients" class="nav-link">
                    <i>👥</i> Clients
                </a>
            </li>
            <li class="nav-item">
                <a href="dashboard_statistiques.php" class="nav-link">
                    <i>📈</i> Analytics
                </a>
            </li>
            <li class="nav-item">
                <a href="#parametres" class="nav-link">
                    <i>⚙️</i> Paramètres
                </a>
            </li>
            <li class="nav-item">
                <a href="index.php" class="nav-link">
                    <i>🏠</i> Retour au site
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="header">
            <h2>Tableau de Bord</h2>
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['admin_nom'], 0, 2)) ?></div>
                <span><?= htmlspecialchars($_SESSION['admin_nom']) ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:12px">
                <button class="btn btn-outline" title="Se déconnecter" onclick="if(confirm('Voulez-vous vous déconnecter ?')) window.location.href='deconnexion_admin.php'">
                    Se déconnecter
                </button>
            </div>
        </div>

        <!-- Messages de notification -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success">
                <?= $_SESSION['message'] ?>
                <?php unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?= $_SESSION['error'] ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Stats Cards avec données réelles -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Produits</h3>
                <div class="stat-value"><?= $stats['total_products'] ?></div>
                <div class="stat-change">Dans le catalogue</div>
            </div>
            <div class="stat-card">
                <h3>Produits en stock</h3>
                <div class="stat-value"><?= $stats['total_products'] - count($stock_epuise) ?></div>
                <div class="stat-change">Disponibles</div>
            </div>
            <div class="stat-card">
                <h3>Stock faible</h3>
                <div class="stat-value"><?= count($stock_faible) ?></div>
                <div class="stat-change">À réapprovisionner</div>
            </div>
            <div class="stat-card">
                <h3>Rupture de stock</h3>
                <div class="stat-value"><?= count($stock_epuise) ?></div>
                <div class="stat-change">Indisponibles</div>
            </div>
        </div>

        <!-- Produits récents -->
        <div class="table-container">
            <div class="table-header">
                <h3>Produits récemment ajoutés</h3>
                <button class="btn btn-primary" onclick="window.location.href='gestion_produits.php'">Voir tous</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Stock</th>
                        <th>Date d'ajout</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($produits_recents) > 0): ?>
                        <?php foreach ($produits_recents as $produit): ?>
                            <tr>
                                <td>
                                    <?php if ($produit['image_url'] && file_exists($produit['image_url'])): ?>
                                        <img src="<?= $produit['image_url'] ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" class="product-image-dashboard">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 5px;">
                                            📷
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($produit['nom']) ?></strong></td>
                                <td><span class="categorie"><?= htmlspecialchars($produit['categorie']) ?></span></td>
                                <td class="prix"><?= number_format($produit['prix'], 2, ',', ' ') ?> FCFA</td>
                                <td>
                                    <span class="badge <?= $produit['stock'] == 0 ? 'badge-danger' : ($produit['stock'] <= 5 ? 'badge-warning' : 'badge-success') ?>">
                                        <?= $produit['stock'] ?> unité(s)
                                    </span>
                                </td>
                                <td><?= date('d/m/Y', strtotime($produit['date_creation'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 20px;">
                                Aucun produit dans le catalogue. <a href="gestion_produits.php">Ajoutez votre premier produit</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Produits en stock faible -->
        <?php if (count($stock_faible) > 0): ?>
        <div class="table-container">
            <div class="table-header">
                <h3>Produits en stock faible</h3>
                <button class="btn btn-primary" onclick="window.location.href='produits.php'">Gérer le stock</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Stock</th>
                        <th>Prix</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stock_faible as $produit): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($produit['nom']) ?></strong></td>
                            <td><span class="categorie"><?= htmlspecialchars($produit['categorie']) ?></span></td>
                            <td><?= $produit['stock'] ?></td>
                            <td class="prix"><?= number_format($produit['prix'], 2, ',', ' ') ?> FCFA</td>
                            <td><span class="status pending">Stock faible</span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Section Clients -->
        <section id="clients">
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>📋 Gestion des Clients</h2>
                    <div class="section-actions">
                        <button class="btn btn-primary" onclick="showAddClientModal()">
                            <i class="fas fa-plus"></i> Ajouter un client
                        </button>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Prénom</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Date d'inscription</th>
                                <th>Dernière connexion</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Récupérer tous les clients
                            $stmt_clients = $pdo->query("SELECT * FROM clients ORDER BY date_inscription DESC");
                            $clients = $stmt_clients->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($clients) > 0): 
                                foreach ($clients as $client): 
                            ?>
                                <tr>
                                    <td><?= $client['id'] ?></td>
                                    <td><?= htmlspecialchars($client['nom']) ?></td>
                                    <td><?= htmlspecialchars($client['prenom']) ?></td>
                                    <td><?= htmlspecialchars($client['email']) ?></td>
                                    <td><?= htmlspecialchars($client['telephone'] ?? 'Non renseigné') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($client['date_inscription'])) ?></td>
                                    <td>
                                        <?php if ($client['derniere_connexion']): ?>
                                            <?= date('d/m/Y H:i', strtotime($client['derniere_connexion'])) ?>
                                        <?php else: ?>
                                            Jamais connecté
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <button class="btn btn-sm btn-info" onclick="viewClient(<?= $client['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="editClient(<?= $client['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteClient(<?= $client['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <tr>
                                    <td colspan="8" class="text-center">Aucun client enregistré</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Section Commandes -->
        <section id="commandes">
            <div class="dashboard-section">
                <div class="section-header">
                    <h2>📦 Gestion des Commandes</h2>
                    <div class="section-actions">
                        <select id="filterStatus" onchange="filterOrders()">
                            <option value="">Tous les statuts</option>
                            <option value="en_attente">En attente</option>
                            <option value="confirmee">Confirmée</option>
                            <option value="expediee">Expédiée</option>
                            <option value="livree">Livrée</option>
                            <option value="annulee">Annulée</option>
                        </select>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>N° Commande</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Statut</th>
                                <th>Produits</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Récupérer toutes les commandes avec les informations client
                            $stmt_commandes = $pdo->query("
                                SELECT c.*, cl.nom, cl.prenom, cl.email 
                                FROM commandes c 
                                LEFT JOIN clients cl ON c.client_id = cl.id 
                                ORDER BY c.date_commande DESC
                            ");
                            $commandes = $stmt_commandes->fetchAll(PDO::FETCH_ASSOC);
                            
                            if (count($commandes) > 0): 
                                foreach ($commandes as $commande): 
                                    // Récupérer les produits de la commande
                                    $stmt_produits = $pdo->prepare("
                                        SELECT cp.*, p.nom as produit_nom 
                                        FROM commande_produits cp 
                                        LEFT JOIN produits p ON cp.produit_id = p.id 
                                        WHERE cp.commandes_id = ?
                                    ");
                                    $stmt_produits->execute([$commande['id']]);
                                    $produits_commande = $stmt_produits->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                                <tr>
                                    <td>#<?= $commande['id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom']) ?></strong><br>
                                        <small><?= htmlspecialchars($commande['email']) ?></small>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($commande['date_commande'])) ?></td>
                                    <td><?= number_format($commande['total'], 2, ',', ' ') ?> FCFA</td>
                                    <td>
                                        <span class="status-badge status-<?= $commande['statut'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $commande['statut'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            <?php 
                                            $produits_list = [];
                                            foreach ($produits_commande as $produit) {
                                                $produits_list[] = $produit['produit_nom'] . ' (x' . $produit['quantite'] . ')';
                                            }
                                            echo implode(', ', $produits_list);
                                            ?>
                                        </small>
                                    </td>
                                    <td class="actions">
                                        <button class="btn btn-sm btn-info" onclick="viewOrder(<?= $commande['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="editOrder(<?= $commande['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <select class="status-select" onchange="updateOrderStatus(<?= $commande['id'] ?>, this.value)">
                                            <option value="en_attente" <?= $commande['statut'] == 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                            <option value="confirmee" <?= $commande['statut'] == 'confirmee' ? 'selected' : '' ?>>Confirmée</option>
                                            <option value="expediee" <?= $commande['statut'] == 'expediee' ? 'selected' : '' ?>>Expédiée</option>
                                            <option value="livree" <?= $commande['statut'] == 'livree' ? 'selected' : '' ?>>Livrée</option>
                                            <option value="annulee" <?= $commande['statut'] == 'annulee' ? 'selected' : '' ?>>Annulée</option>
                                        </select>
                                    </td>
                                </tr>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <tr>
                                    <td colspan="7" class="text-center">Aucune commande enregistrée</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Modal pour ajouter/modifier un client -->
        <div id="clientModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="clientModalTitle">Ajouter un client</h3>
                    <span class="close" onclick="closeClientModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <form id="clientForm" method="POST">
                        <input type="hidden" id="client_id" name="client_id">
                        <input type="hidden" name="action" id="form_action" value="add_client">
                        <div class="form-group">
                            <label for="client_nom">Nom *</label>
                            <input type="text" id="client_nom" name="nom" required>
                        </div>
                        <div class="form-group">
                            <label for="client_prenom">Prénom *</label>
                            <input type="text" id="client_prenom" name="prenom" required>
                        </div>
                        <div class="form-group">
                            <label for="client_email">Email *</label>
                            <input type="email" id="client_email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="client_telephone">Téléphone</label>
                            <input type="tel" id="client_telephone" name="telephone">
                        </div>
                        <div class="form-group">
                            <label for="client_adresse">Adresse</label>
                            <textarea id="client_adresse" name="adresse" rows="3"></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="client_ville">Ville</label>
                                <input type="text" id="client_ville" name="ville">
                            </div>
                            <div class="form-group">
                                <label for="client_code_postal">Code postal</label>
                                <input type="text" id="client_code_postal" name="code_postal">
                            </div>
                        </div>
                        <div class="form-group" id="password_field">
                            <label for="client_password">Mot de passe *</label>
                            <input type="password" id="client_password" name="mot_passe" required>
                        </div>
                        <div class="modal-actions">
                            <button type="button" class="btn btn-secondary" onclick="closeClientModal()">Annuler</button>
                            <button type="submit" class="btn btn-primary">Enregistrer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
    // Gestion des clients
    function showAddClientModal() {
        document.getElementById('clientModalTitle').textContent = 'Ajouter un client';
        document.getElementById('clientForm').reset();
        document.getElementById('client_id').value = '';
        document.getElementById('form_action').value = 'add_client';
        document.getElementById('password_field').style.display = 'block';
        document.getElementById('client_password').required = true;
        document.getElementById('clientModal').style.display = 'block';
    }

    function closeClientModal() {
        document.getElementById('clientModal').style.display = 'none';
    }

    function viewClient(clientId) {
        // Récupérer les infos du client via AJAX et afficher dans un modal
        fetch('get_client.php?id=' + clientId)
            .then(response => response.json())
            .then(client => {
                alert(
                    'Détails du client:\n\n' +
                    'Nom: ' + client.nom + '\n' +
                    'Prénom: ' + client.prenom + '\n' +
                    'Email: ' + client.email + '\n' +
                    'Téléphone: ' + (client.telephone || 'Non renseigné') + '\n' +
                    'Adresse: ' + (client.adresse || 'Non renseignée') + '\n' +
                    'Ville: ' + (client.ville || 'Non renseignée') + '\n' +
                    'Code postal: ' + (client.code_postal || 'Non renseigné') + '\n' +
                    'Date d\'inscription: ' + client.date_inscription
                );
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement des données du client');
            });
    }

    function editClient(clientId) {
        // Récupérer les infos du client via AJAX et remplir le formulaire
        fetch('get_client.php?id=' + clientId)
            .then(response => response.json())
            .then(client => {
                document.getElementById('clientModalTitle').textContent = 'Modifier le client';
                document.getElementById('client_id').value = client.id;
                document.getElementById('client_nom').value = client.nom;
                document.getElementById('client_prenom').value = client.prenom;
                document.getElementById('client_email').value = client.email;
                document.getElementById('client_telephone').value = client.telephone || '';
                document.getElementById('client_adresse').value = client.adresse || '';
                document.getElementById('client_ville').value = client.ville || '';
                document.getElementById('client_code_postal').value = client.code_postal || '';
                document.getElementById('form_action').value = 'edit_client';
                document.getElementById('password_field').style.display = 'none';
                document.getElementById('client_password').required = false;
                document.getElementById('clientModal').style.display = 'block';
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement des données du client');
            });
    }

    function deleteClient(clientId) {
        if (confirm('Êtes-vous sûr de vouloir supprimer ce client ? Cette action est irréversible.')) {
            window.location.href = 'admin_dashboard.php?supprimer=' + clientId;
        }
    }

    // Gestion des commandes
    function viewOrder(orderId) {
        // Afficher les détails de la commande
        window.open('order_details.php?id=' + orderId, '_blank');
    }

    function editOrder(orderId) {
        // Éditer la commande
        alert('Éditer la commande #' + orderId);
    }

    function updateOrderStatus(orderId, newStatus) {
        if (confirm('Êtes-vous sûr de vouloir changer le statut de cette commande ?')) {
            fetch('update_order_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orderId: orderId, status: newStatus })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors de la mise à jour du statut');
            });
        } else {
            // Recharger la page pour réinitialiser le select
            location.reload();
        }
    }

    function filterOrders() {
        const status = document.getElementById('filterStatus').value;
        const rows = document.querySelectorAll('#commandes tbody tr');
        
        rows.forEach(row => {
            const rowStatus = row.querySelector('.status-select').value;
            if (status === '' || rowStatus === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // Gestion du formulaire client
    document.getElementById('clientForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.ok) {
                location.reload();
            } else {
                alert('Erreur lors de l\'enregistrement');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors de l\'enregistrement');
        });
    });

    // Fermer le modal en cliquant à l'extérieur
    window.onclick = function(event) {
        const modal = document.getElementById('clientModal');
        if (event.target === modal) {
            closeClientModal();
        }
    }
    </script>
</body>
</html>