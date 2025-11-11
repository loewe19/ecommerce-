<?php
require_once 'config.php';

// Vérifier si l'admin est connecté
checkAdminAuth();

// Période par défaut (30 derniers jours)
$date_debut = $_GET['date_debut'] ?? date('Y-m-d', strtotime('-30 days'));
$date_fin = $_GET['date_fin'] ?? date('Y-m-d');

// Statistiques générales
$stats = [];

// Chiffre d'affaires total
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as ca_total FROM commandes WHERE statut IN ('payee', 'expediee', 'livree')");
$stmt->execute();
$stats['ca_total'] = $stmt->fetch(PDO::FETCH_ASSOC)['ca_total'];

// Chiffre d'affaires période
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as ca_periode FROM commandes WHERE statut IN ('payee', 'expediee', 'livree') AND DATE(date_commande) BETWEEN ? AND ?");
$stmt->execute([$date_debut, $date_fin]);
$stats['ca_periode'] = $stmt->fetch(PDO::FETCH_ASSOC)['ca_periode'];

// Nombre total de commandes
$stmt = $pdo->query("SELECT COUNT(*) as total_commandes FROM commandes");
$stats['total_commandes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_commandes'];

// Commandes de la période
$stmt = $pdo->prepare("SELECT COUNT(*) as commandes_periode FROM commandes WHERE DATE(date_commande) BETWEEN ? AND ?");
$stmt->execute([$date_debut, $date_fin]);
$stats['commandes_periode'] = $stmt->fetch(PDO::FETCH_ASSOC)['commandes_periode'];

// Clients inscrits
$stmt = $pdo->query("SELECT COUNT(*) as total_clients FROM clients");
$stats['total_clients'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_clients'];

// Produits en stock
$stmt = $pdo->query("SELECT COUNT(*) as total_produits FROM produits WHERE actif = 1");
$stats['total_produits'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_produits'];

// Produits faible stock
$stmt = $pdo->query("SELECT COUNT(*) as faible_stock FROM produits WHERE stock <= 5 AND stock > 0 AND actif = 1");
$stats['faible_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['faible_stock'];

// Produits rupture stock
$stmt = $pdo->query("SELECT COUNT(*) as rupture_stock FROM produits WHERE stock = 0 AND actif = 1");
$stats['rupture_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['rupture_stock'];

// Statistiques par statut de commande
$stmt = $pdo->query("
    SELECT statut, COUNT(*) as count 
    FROM commandes 
    GROUP BY statut 
    ORDER BY count DESC
");
$stats_par_statut = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Produits les plus vendus
$stmt = $pdo->prepare("
    SELECT p.nom, p.categorie, SUM(cp.quantite) as total_vendu, 
           SUM(cp.quantite * cp.prix_unitaire) as ca_produit
    FROM commande_produits cp
    JOIN produits p ON cp.produit_id = p.id
    JOIN commandes c ON cp.commandes_id = c.id
    WHERE c.statut IN ('payee', 'expediee', 'livree')
    AND DATE(c.date_commande) BETWEEN ? AND ?
    GROUP BY p.id, p.nom, p.categorie
    ORDER BY total_vendu DESC
    LIMIT 10
");
$stmt->execute([$date_debut, $date_fin]);
$produits_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Évolution du CA par jour
$stmt = $pdo->prepare("
    SELECT DATE(date_commande) as date, SUM(total) as ca_jour
    FROM commandes
    WHERE statut IN ('payee', 'expediee', 'livree')
    AND DATE(date_commande) BETWEEN ? AND ?
    GROUP BY DATE(date_commande)
    ORDER BY date
");
$stmt->execute([$date_debut, $date_fin]);
$evolution_ca = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Catégories les plus populaires
$stmt = $pdo->prepare("
    SELECT p.categorie, COUNT(cp.id) as nb_ventes, 
           SUM(cp.quantite * cp.prix_unitaire) as ca_categorie
    FROM commande_produits cp
    JOIN produits p ON cp.produit_id = p.id
    JOIN commandes c ON cp.commandes_id = c.id
    WHERE c.statut IN ('payee', 'expediee', 'livree')
    AND DATE(c.date_commande) BETWEEN ? AND ?
    GROUP BY p.categorie
    ORDER BY ca_categorie DESC
");
$stmt->execute([$date_debut, $date_fin]);
$categories_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Clients les plus actifs
$stmt = $pdo->prepare("
    SELECT cl.prenom, cl.nom, cl.email, 
           COUNT(c.id) as nb_commandes, 
           SUM(c.total) as total_achats
    FROM commandes c
    JOIN clients cl ON c.client_id = cl.id
    WHERE c.statut IN ('payee', 'expediee', 'livree')
    AND DATE(c.date_commande) BETWEEN ? AND ?
    GROUP BY cl.id, cl.prenom, cl.nom, cl.email
    ORDER BY total_achats DESC
    LIMIT 10
");
$stmt->execute([$date_debut, $date_fin]);
$clients_actifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Préparer les données pour les graphiques
$labels_evolution = [];
$data_evolution = [];

foreach ($evolution_ca as $jour) {
    $labels_evolution[] = date('d/m', strtotime($jour['date']));
    $data_evolution[] = floatval($jour['ca_jour']);
}

$labels_categories = [];
$data_categories = [];

foreach ($categories_populaires as $categorie) {
    $labels_categories[] = $categorie['categorie'];
    $data_categories[] = floatval($categorie['ca_categorie']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Tableau de Bord - Maison Harmonie</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #8a6d3b;
            --primary-dark: #7a5d2b;
            --primary-light: #d4b483;
            --secondary-color: #2c3e50;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --info-color: #3498db;
            --light-bg: #f8f9fa;
            --border-color: #e9ecef;
            --text-light: #6c757d;
            --shadow: 0 4px 6px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7f9;
            color: var(--secondary-color);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, var(--secondary-color), #34495e);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header h1 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--primary-color);
        }

        .nav-item i {
            font-size: 1.1rem;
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
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: var(--secondary-color);
            font-size: 1.8rem;
        }

        .filtres {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .filtres input, .filtres button {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
        }

        .filtres button {
            background: var(--primary-color);
            color: white;
            border: none;
            cursor: pointer;
            transition: var(--transition);
        }

        .filtres button:hover {
            background: var(--primary-dark);
        }

        /* KPI Cards */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .kpi-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary-color);
            transition: var(--transition);
        }

        .kpi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }

        .kpi-card.ca {
            border-left-color: var(--success-color);
        }

        .kpi-card.commandes {
            border-left-color: var(--info-color);
        }

        .kpi-card.clients {
            border-left-color: var(--warning-color);
        }

        .kpi-card.produits {
            border-left-color: var(--danger-color);
        }

        .kpi-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
            color: var(--secondary-color);
        }

        .kpi-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .kpi-trend {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .trend-up {
            color: var(--success-color);
        }

        .trend-down {
            color: var(--danger-color);
        }

        /* Charts Grid */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .chart-card h3 {
            margin-bottom: 20px;
            color: var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Tables */
        .tables-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .table-card h3 {
            margin-bottom: 20px;
            color: var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background: var(--light-bg);
            font-weight: 600;
            color: var(--secondary-color);
        }

        tr:hover {
            background: var(--light-bg);
        }

        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: var(--success-color);
        }

        .badge-warning {
            background: #fff3cd;
            color: var(--warning-color);
        }

        .badge-danger {
            background: #f8d7da;
            color: var(--danger-color);
        }

        .badge-info {
            background: #d1ecf1;
            color: var(--info-color);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .charts-grid, .tables-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h1 span, .nav-item span {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .filtres {
                flex-wrap: wrap;
                justify-content: center;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .kpi-card, .chart-card, .table-card {
            animation: fadeIn 0.6s ease;
        }

        /* Loading states */
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .export-btn {
            background: var(--success-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .export-btn:hover {
            background: #218838;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h1>🏠 Maison Harmonie</h1>
            </div>
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="nav-item">
                    <span>📊</span>
                    <span>Tableau de Bord</span>
                </a>
                <a href="produits.php" class="nav-item">
                    <span>📦</span>
                    <span>Produits</span>
                </a>
                <a href="commandes.php" class="nav-item">
                    <span>📋</span>
                    <span>Commandes</span>
                </a>
                <a href="clients.php" class="nav-item">
                    <span>👥</span>
                    <span>Clients</span>
                </a>
                <a href="dashboard_statistiques.php" class="nav-item active">
                    <span>📈</span>
                    <span>Statistiques</span>
                </a>
                <a href="deconnexion_admin.php" class="nav-item">
                    <span>🚪</span>
                    <span>Déconnexion</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>📈 Tableau de Bord Statistiques</h1>
                <div class="filtres">
                    <form method="GET" class="filtres-form" style="display: flex; gap: 10px; align-items: center;">
                        <input type="date" name="date_debut" value="<?= $date_debut ?>" required>
                        <span>au</span>
                        <input type="date" name="date_fin" value="<?= $date_fin ?>" required>
                        <button type="submit">🔍 Appliquer</button>
                        <button type="button" class="export-btn" onclick="exporterPDF()">
                            📄 Exporter PDF
                        </button>
                    </form>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="kpi-grid">
                <div class="kpi-card ca">
                    <div class="kpi-label">Chiffre d'Affaires (Période)</div>
                    <div class="kpi-value"><?= number_format($stats['ca_periode'], 2, ',', ' ') ?> €</div>
                    <div class="kpi-trend trend-up">
                        <span>📈</span>
                        Sur <?= $date_debut ?> au <?= $date_fin ?>
                    </div>
                </div>

                <div class="kpi-card commandes">
                    <div class="kpi-label">Commandes (Période)</div>
                    <div class="kpi-value"><?= $stats['commandes_periode'] ?></div>
                    <div class="kpi-trend">
                        <span>📦</span>
                        <?= $stats['commandes_periode'] > 0 ? number_format($stats['commandes_periode'] / max(1, (strtotime($date_fin) - strtotime($date_debut)) / (60*60*24)) * 30, 1) : '0' ?> cmd/mois
                    </div>
                </div>

                <div class="kpi-card clients">
                    <div class="kpi-label">Clients Inscrits</div>
                    <div class="kpi-value"><?= $stats['total_clients'] ?></div>
                    <div class="kpi-trend">
                        <span>👥</span>
                        Base clients totale
                    </div>
                </div>

                <div class="kpi-card produits">
                    <div class="kpi-label">État du Stock</div>
                    <div class="kpi-value"><?= $stats['total_produits'] ?></div>
                    <div class="kpi-trend">
                        <span>⚠️ <?= $stats['faible_stock'] ?> faible</span>
                        <span>❌ <?= $stats['rupture_stock'] ?> rupture</span>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-card">
                    <h3>📈 Évolution du Chiffre d'Affaires</h3>
                    <div class="chart-container">
                        <canvas id="chartEvolution"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <h3>🥇 Répartition par Catégorie</h3>
                    <div class="chart-container">
                        <canvas id="chartCategories"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tables -->
            <div class="tables-grid">
                <!-- Produits populaires -->
                <div class="table-card">
                    <h3>🔥 Produits les Plus Vendus</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Catégorie</th>
                                <th>Quantité</th>
                                <th>CA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produits_populaires as $produit): ?>
                            <tr>
                                <td><?= htmlspecialchars($produit['nom']) ?></td>
                                <td><?= htmlspecialchars($produit['categorie']) ?></td>
                                <td><?= $produit['total_vendu'] ?></td>
                                <td><?= number_format($produit['ca_produit'], 2, ',', ' ') ?> €</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Clients actifs -->
                <div class="table-card">
                    <h3>⭐ Clients les Plus Actifs</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Commandes</th>
                                <th>Total Achats</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients_actifs as $client): ?>
                            <tr>
                                <td><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom']) ?></td>
                                <td><?= $client['nb_commandes'] ?></td>
                                <td><?= number_format($client['total_achats'], 2, ',', ' ') ?> €</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Statuts des commandes -->
            <div class="chart-card">
                <h3>📊 Répartition des Commandes par Statut</h3>
                <div class="chart-container">
                    <canvas id="chartStatuts"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Chart.js Configuration
        document.addEventListener('DOMContentLoaded', function() {
            // Évolution du CA
            const ctxEvolution = document.getElementById('chartEvolution').getContext('2d');
            new Chart(ctxEvolution, {
                type: 'line',
                data: {
                    labels: <?= json_encode($labels_evolution) ?>,
                    datasets: [{
                        label: 'Chiffre d\'Affaires (FCFA)',
                        data: <?= json_encode($data_evolution) ?>,
                        borderColor: '#8a6d3b',
                        backgroundColor: 'rgba(138, 109, 59, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value + ' €';
                                }
                            }
                        }
                    }
                }
            });

            // Répartition par catégorie
            const ctxCategories = document.getElementById('chartCategories').getContext('2d');
            new Chart(ctxCategories, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($labels_categories) ?>,
                    datasets: [{
                        data: <?= json_encode($data_categories) ?>,
                        backgroundColor: [
                            '#8a6d3b', '#d4b483', '#a88c5c', 
                            '#7a5d2b', '#c4a473', '#9c7e4c'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });

            // Statuts des commandes
            const ctxStatuts = document.getElementById('chartStatuts').getContext('2d');
            new Chart(ctxStatuts, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($stats_par_statut, 'statut')) ?>,
                    datasets: [{
                        label: 'Nombre de Commandes',
                        data: <?= json_encode(array_column($stats_par_statut, 'count')) ?>,
                        backgroundColor: '#3498db',
                        borderColor: '#2980b9',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });

        // Export PDF (fonction simulée)
        function exporterPDF() {
            alert('📄 Fonction d\'export PDF à implémenter !');
            // Ici vous pourriez intégrer une librairie comme jsPDF
        }

        // Auto-refresh toutes les 5 minutes
        setInterval(() => {
            if (!document.hidden) {
                window.location.reload();
            }
        }, 300000); // 5 minutes
    </script>
</body>
</html>