<?php
require_once 'config.php';

// Vérifier que l'admin est connecté
checkAdminAuth();

// --- AJOUT D'UN PRODUIT ---
if (isset($_POST['ajouter'])) {
    $nom_produit = $_POST['nom_produit'] ?? '';
    $description = $_POST['description'] ?? '';
    $prix = (float) ($_POST['prix'] ?? 0);
    $categorie = $_POST['categorie'] ?? '';
    $stock = (int) ($_POST['stock'] ?? 0);
    $date_ajout = date('Y-m-d H:i:s');
    
    // Gestion de l'upload d'image
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/produits/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        // Vérifier le type de fichier
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_path = $file_path;
            }
        }
    }

    if ($nom_produit && $description && $prix > 0 && $categorie && $stock >= 0) {
        $stmt = $pdo->prepare("INSERT INTO produits (nom, description, prix, categorie, stock, image_url, date_creation) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nom_produit, $description, $prix, $categorie, $stock, $image_path, $date_ajout]);
        $_SESSION['message'] = "Produit ajouté avec succès!";
    } else {
        $_SESSION['erreur'] = "Tous les champs sont obligatoires et le prix doit être positif!";
    }
    header("Location: produits.php");
    exit;
}

// --- SUPPRESSION ---
if (isset($_GET['supprimer'])) {
    $id = (int) $_GET['supprimer'];
    
    // Récupérer le chemin de l'image pour la supprimer
    $stmt = $pdo->prepare("SELECT image_url FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $produit = $stmt->fetch();

    if ($produit && $produit['image_url'] && file_exists($produit['image_url'])) {
        unlink($produit['image_url']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['message'] = "Produit supprimé avec succès!";
    header("Location: produits.php");
    exit;
}

// --- MODIFICATION ---
if (isset($_POST['modifier'])) {
    $id = (int) $_POST['id'];
    $nom_produit = $_POST['nom_produit'] ?? '';
    $description = $_POST['description'] ?? '';
    $prix = (float) ($_POST['prix'] ?? 0);
    $categorie = $_POST['categorie'] ?? '';
    $stock = (int) ($_POST['stock'] ?? 0);
    
    // Gestion de l'upload d'image
    $image_url = $_POST['image_actuelle'] ?? '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/produits/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '_' . time() . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array(strtolower($file_extension), $allowed_types)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                // Supprimer l'ancienne image si elle existe
                if ($image_url && file_exists($image_url)) {
                    unlink($image_url);
                }
                $image_url = $file_path;
            }
        }
    }

    if ($nom_produit && $description && $prix > 0 && $categorie && $stock >= 0) {
        $stmt = $pdo->prepare("UPDATE produits SET nom=?, description=?, prix=?, categorie=?, stock=?, image_url=? WHERE id=?");
        $stmt->execute([$nom_produit, $description, $prix, $categorie, $stock, $image_url, $id]);
        $_SESSION['message'] = "Produit modifié avec succès!";
    } else {
        $_SESSION['erreur'] = "Tous les champs sont obligatoires et le prix doit être positif!";
    }
    header("Location: produits.php");
    exit;
}

// --- LECTURE DES PRODUITS ---
$stmt = $pdo->query("SELECT * FROM produits ORDER BY date_creation DESC");
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- CHARGEMENT D'UN PRODUIT POUR MODIFICATION ---
$produitEdit = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->execute([$id]);
    $produitEdit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// --- VÉRIFICATION DU STOCK FAIBLE ---
$stock_faible = [];
$stock_epuise = [];

foreach ($produits as $produit) {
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
    <title>Gestion des Produits - Maison Harmonie</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #8a6d3b, #a88c5c);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .admin-bar {
            background: #2c3e50;
            color: white;
            padding: 10px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-info {
            font-size: 0.9rem;
        }
        
        .admin-actions a {
            color: white;
            text-decoration: none;
            margin-left: 15px;
            padding: 5px 10px;
            border-radius: 5px;
            background: #34495e;
            transition: background 0.3s;
        }
        
        .admin-actions a:hover {
            background: #4a6572;
        }
        
        .content {
            padding: 30px;
        }
        
        .form-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #8a6d3b;
        }
        
        .form-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-section h2::before {
            content: "🛋️";
            font-size: 1.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group-full {
            grid-column: 1 / -1;
        }
        
        label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #2c3e50;
        }
        
        input, select, textarea {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #8a6d3b;
            box-shadow: 0 0 0 3px rgba(138, 109, 59, 0.1);
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #8a6d3b;
            color: white;
        }
        
        .btn-primary:hover {
            background: #7a5d2b;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .alertes-section {
            margin-bottom: 30px;
        }
        
        .alerte {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .alerte-danger {
            background: #ffeaea;
            border-left: 4px solid #e74c3c;
            color: #c0392b;
        }
        
        .alerte-warning {
            background: #fff4e6;
            border-left: 4px solid #f39c12;
            color: #d35400;
        }
        
        .table-section {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #8a6d3b;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .stock-epuise {
            background: #ffeaea;
        }
        
        .stock-faible {
            background: #fff4e6;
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
        
        .badge-info {
            background: #3498db;
            color: white;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }
        
        .message-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #7f8c8d;
        }
        
        .empty-state::before {
            content: "🛋️";
            font-size: 3rem;
            display: block;
            margin-bottom: 15px;
        }
        
        .prix {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .categorie {
            background: #e8e8e8;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        /* Styles pour l'upload d'image */
        .image-preview {
            width: 150px;
            height: 150px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: 10px;
        }
        
        .image-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
        }
        
        .file-input-label {
            display: inline-block;
            padding: 10px 15px;
            background: #8a6d3b;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .file-input-label:hover {
            background: #7a5d2b;
        }
        
        .product-image-table {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🏠 Gestion des Produits - Maison Harmonie</h1>
        <p>Administration de votre catalogue de meubles et décoration</p>
    </div>

    <div class="admin-bar">
        <div class="admin-info">
            Connecté en tant que : <strong><?= htmlspecialchars($_SESSION['admin_nom']) ?></strong>
        </div>
        <div class="admin-actions">
            <a href="admin_dashboard.php">📊 Tableau de bord</a>
            <a href="deconnexion.php">🚪 Déconnexion</a>
        </div>
    </div>

    <div class="content">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message message-success">
                <?= $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['erreur'])): ?>
            <div class="message message-error">
                <?= $_SESSION['erreur']; unset($_SESSION['erreur']); ?>
            </div>
        <?php endif; ?>

        <!-- FORMULAIRE -->
        <div class="form-section">
            <?php if ($produitEdit): ?>
                <h2>✏️ Modifier un Produit</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $produitEdit['id'] ?>">
                    <input type="hidden" name="image_actuelle" value="<?= $produitEdit['image_url'] ?>">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nom_produit">Nom du produit</label>
                            <input type="text" id="nom_produit" name="nom_produit" value="<?= htmlspecialchars($produitEdit['nom']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="categorie">Catégorie</label>
                            <select id="categorie" name="categorie" required>
                                <option value="Meubles" <?= $produitEdit['categorie'] == 'Meubles' ? 'selected' : '' ?>>Meubles</option>
                                <option value="Décoration" <?= $produitEdit['categorie'] == 'Décoration' ? 'selected' : '' ?>>Décoration</option>
                                <option value="Luminaires" <?= $produitEdit['categorie'] == 'Luminaires' ? 'selected' : '' ?>>Luminaires</option>
                                <option value="Textile" <?= $produitEdit['categorie'] == 'Textile' ? 'selected' : '' ?>>Textile</option>
                                <option value="Art de la Table" <?= $produitEdit['categorie'] == 'Art de la Table' ? 'selected' : '' ?>>Art de la Table</option>
                                <option value="Miroirs" <?= $produitEdit['categorie'] == 'Miroirs' ? 'selected' : '' ?>>Miroirs</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="prix">Prix (€)</label>
                            <input type="number" id="prix" name="prix" value="<?= $produitEdit['prix'] ?>" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="stock">Stock</label>
                            <input type="number" id="stock" name="stock" value="<?= $produitEdit['stock'] ?>" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="image">Image du produit</label>
                            <div class="file-input-wrapper">
                                <div class="file-input-label">📷 Choisir une image</div>
                                <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(this)">
                            </div>
                            <div class="image-preview">
                                <?php if ($produitEdit['image_url'] && file_exists($produitEdit['image_url'])): ?>
                                    <img src="<?= $produitEdit['image_url'] ?>" alt="Image actuelle">
                                <?php else: ?>
                                    <span>Aucune image</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="form-group form-group-full">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" required><?= htmlspecialchars($produitEdit['description']) ?></textarea>
                        </div>
                    </div>
                    <button type="submit" name="modifier" class="btn btn-primary">💾 Modifier le produit</button>
                    <a href="produits.php" class="btn btn-secondary">❌ Annuler</a>
                </form>
            <?php else: ?>
                <h2>➕ Ajouter un Nouveau Produit</h2>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="nom_produit">Nom du produit</label>
                            <input type="text" id="nom_produit" name="nom_produit" placeholder="Ex: Canapé velours vert..." required>
                        </div>
                        <div class="form-group">
                            <label for="categorie">Catégorie</label>
                            <select id="categorie" name="categorie" required>
                                <option value="">Sélectionnez...</option>
                                <option value="Meubles">Meubles</option>
                                <option value="Décoration">Décoration</option>
                                <option value="Luminaires">Luminaires</option>
                                <option value="Textile">Textile</option>
                                <option value="Art de la Table">Art de la Table</option>
                                <option value="Miroirs">Miroirs</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="prix">Prix (FCFA)</label>
                            <input type="number" id="prix" name="prix" placeholder="Ex: 899.00" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="stock">Stock</label>
                            <input type="number" id="stock" name="stock" placeholder="Ex: 10" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="image">Image du produit</label>
                            <div class="file-input-wrapper">
                                <div class="file-input-label">📷 Choisir une image</div>
                                <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(this)" required>
                            </div>
                            <div class="image-preview">
                                <span>Aucune image sélectionnée</span>
                            </div>
                        </div>
                        <div class="form-group form-group-full">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" placeholder="Description détaillée du produit..." required></textarea>
                        </div>
                    </div>
                    <button type="submit" name="ajouter" class="btn btn-primary">📥 Ajouter le produit</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- ALERTES STOCK -->
        <?php if (count($stock_epuise) > 0 || count($stock_faible) > 0): ?>
        <div class="alertes-section">
            <?php if (count($stock_epuise) > 0): ?>
                <div class="alerte alerte-danger">
                    <span style="font-size: 1.5rem;">⚠️</span>
                    <div>
                        <strong><?= count($stock_epuise) ?> produit(s) en rupture de stock!</strong>
                        <p>Ces produits ne sont plus disponibles à la vente.</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (count($stock_faible) > 0): ?>
                <div class="alerte alerte-warning">
                    <span style="font-size: 1.5rem;">🔔</span>
                    <div>
                        <strong><?= count($stock_faible) ?> produit(s) avec stock faible!</strong>
                        <p>Ces produits ont moins de 5 unités en stock.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- TABLEAU DES PRODUITS -->
        <div class="table-section">
            <h2 style="padding: 20px; margin: 0; border-bottom: 1px solid #ecf0f1;">📋 Catalogue des Produits (<?= count($produits) ?>)</h2>
            
            <?php if (count($produits) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Nom</th>
                            <th>Catégorie</th>
                            <th>Description</th>
                            <th>Prix</th>
                            <th>Stock</th>
                            <th>Date d'ajout</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produits as $produit): 
                            $row_class = '';
                            $badge_class = '';
                            $badge_text = '';
                            
                            if ($produit['stock'] == 0) {
                                $row_class = 'stock-epuise';
                                $badge_class = 'badge-danger';
                                $badge_text = 'Rupture';
                            } elseif ($produit['stock'] <= 5) {
                                $row_class = 'stock-faible';
                                $badge_class = 'badge-warning';
                                $badge_text = $produit['stock'] . ' unité(s)';
                            } else {
                                $badge_class = 'badge-success';
                                $badge_text = $produit['stock'] . ' unité(s)';
                            }
                        ?>
                            <tr class="<?= $row_class ?>">
                                <td>
                                    <?php if ($produit['image_url'] && file_exists($produit['image_url'])): ?>
                                        <img src="<?= $produit['image_url'] ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" class="product-image-table">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 60px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 5px;">
                                            📷
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= htmlspecialchars($produit['nom']) ?></strong></td>
                                <td><span class="categorie"><?= htmlspecialchars($produit['categorie']) ?></span></td>
                                <td><?= htmlspecialchars(mb_substr($produit['description'], 0, 50)) ?>...</td>
                                <td class="prix"><?= number_format($produit['prix'], 2, ',', ' ') ?> €</td>
                                <td><?= $produit['stock'] ?></td>
                                <td><?= date('d/m/Y', strtotime($produit['date_creation'])) ?></td>
                                <td><span class="badge <?= $badge_class ?>"><?= $badge_text ?></span></td>
                                <td class="actions">
                                    <a href="?edit=<?= $produit['id'] ?>" class="btn btn-primary" style="padding: 8px 12px; font-size: 0.9rem;">✏️</a>
                                    <a href="?supprimer=<?= $produit['id'] ?>" class="btn btn-danger" style="padding: 8px 12px; font-size: 0.9rem;" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">🗑️</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <h3>Aucun produit dans le catalogue</h3>
                    <p>Commencez par ajouter votre premier produit!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = input.parentElement.parentElement.querySelector('.image-preview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.innerHTML = '<span>Aucune image sélectionnée</span>';
    }
}
</script>
</body>
</html>