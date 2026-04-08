<?php
require 'config.php';

session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}

if(isset($_POST['add'])){
    $design = $_POST['design'];
    $stock = $_POST['stock'];
    
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM produit WHERE design = ?");
    $check_stmt->execute([$design]);
    $existe = $check_stmt->fetchColumn();
    
    if($existe > 0) {
        header("Location: produit.php?error=duplicate_add&produit=" . urlencode($design));
        exit();
    }
    
    $stmt = $pdo->prepare("INSERT INTO produit(design, stock) VALUES (?, ?)");
    $stmt->execute([$design, $stock]);
    header("Location: produit.php?success=added");
    exit();
}

if(isset($_GET['delete'])){
    $n_produit = $_GET['delete'];
    
    try {
        $pdo->beginTransaction();
        
        
        $check_ventes = $pdo->prepare("SELECT COUNT(*) FROM vente WHERE n_produit = ?");
        $check_ventes->execute([$n_produit]);
        $nb_ventes = $check_ventes->fetchColumn();
        
        if($nb_ventes > 0) {
            
            $ventes_stmt = $pdo->prepare("
                SELECT v.*, c.nom as client_nom, p.design as produit_design 
                FROM vente v
                JOIN client c ON v.n_client = c.n_client
                JOIN produit p ON v.n_produit = p.n_produit
                WHERE v.n_produit = ?
            ");
            $ventes_stmt->execute([$n_produit]);
            $ventes = $ventes_stmt->fetchAll();
            
            
            $audit_stmt = $pdo->prepare("
                INSERT INTO audit_vente (type_operation, nom, design, qtesortie_ancien, utilisateur)
                VALUES ('SUPPRESSION_VENTE', ?, ?, ?, USER())
            ");
            
            foreach($ventes as $vente) {
                $audit_stmt->execute([
                    $vente['client_nom'],
                    $vente['produit_design'],
                    $vente['qtesortie']
                ]);
            }
            
            
            $delete_ventes = $pdo->prepare("DELETE FROM vente WHERE n_produit = ?");
            $delete_ventes->execute([$n_produit]);
        }
        
        
        $produit_info = $pdo->prepare("SELECT design FROM produit WHERE n_produit = ?");
        $produit_info->execute([$n_produit]);
        $produit = $produit_info->fetch();
        
        
        $audit_produit = $pdo->prepare("
            INSERT INTO audit_vente (type_operation, design, utilisateur)
            VALUES ('SUPPRESSION_PRODUIT', ?, USER())
        ");
        $audit_produit->execute([$produit['design']]);
        
        
        $delete_produit = $pdo->prepare("DELETE FROM produit WHERE n_produit = ?");
        $delete_produit->execute([$n_produit]);
        
        $pdo->commit();
        
        header("Location: produit.php?success=deleted");
    } catch(Exception $e) {
        $pdo->rollBack();
        header("Location: produit.php?error=delete_failed");
    }
    exit();
}

if(isset($_POST['update'])){
    $n_produit = $_POST['n_produit'];
    $design = $_POST['design'];
    $stock = $_POST['stock'];
    
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM produit WHERE design = ? AND n_produit != ?");
    $check_stmt->execute([$design, $n_produit]);
    $existe = $check_stmt->fetchColumn();
    
    if($existe > 0) {
        header("Location: produit.php?error=duplicate_update&produit=" . urlencode($design));
        exit();
    }
    
    $stmt = $pdo->prepare("UPDATE produit SET design=?, stock=? WHERE n_produit=?");
    $stmt->execute([$design, $stock, $n_produit]);
    header("Location: produit.php?success=updated");
    exit();
}

$search = isset($_GET['search']) ? $_GET['search'] : '';

if($search) {
    $stmt = $pdo->prepare("SELECT * FROM produit WHERE design LIKE :search ORDER BY design");
    $stmt->execute(['search' => "%$search%"]);
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $produits = $pdo->query("SELECT * FROM produit ORDER BY design")->fetchAll(PDO::FETCH_ASSOC);
}

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_produits,
        COALESCE(SUM(stock), 0) as stock_total,
        COALESCE(AVG(stock), 0) as stock_moyen,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as produits_rupture,
        SUM(CASE WHEN stock < 10 THEN 1 ELSE 0 END) as stock_faible
    FROM produit
")->fetch(PDO::FETCH_ASSOC);

$top_produits = $pdo->query("
    SELECT p.design, COALESCE(SUM(v.qtesortie), 0) as total_vendu
    FROM produit p
    LEFT JOIN vente v ON p.n_produit = v.n_produit
    GROUP BY p.n_produit
    ORDER BY total_vendu DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commerciale - Produits</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <script src="sounds.js"></script>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-boxes"></i> Gestion des Produits</h1>
            <p>Inventaire et suivi des stocks disponibles</p>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php 
                    if($_GET['success'] == 'added') echo "Produit ajouté avec succès !";
                    if($_GET['success'] == 'deleted') echo "Produit supprimé avec succès ainsi que ses ventes associées !";
                    if($_GET['success'] == 'updated') echo "Produit modifié avec succès !";
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    if($_GET['error'] == 'duplicate_add') echo "Ce produit existe déjà !";
                    if($_GET['error'] == 'duplicate_update') echo "Ce produit existe déjà !";
                    if($_GET['error'] == 'delete_failed') echo "Erreur lors de la suppression du produit !";
                ?>
            </div>
        <?php endif; ?>

        <div class="action-bar">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Rechercher un produit..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Rechercher</button>
            </form>
            <button class="btn-add" onclick="openModal()">
                <i class="fas fa-plus"></i> Nouveau Produit
            </button>
        </div>
        
        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-boxes"></i> Liste des Produits</h2>
                <div class="table-info">
                    <i class="fas fa-box"></i> <?= count($produits) ?> produit(s) trouvé(s)
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-tag"></i> Produit</th>
                        <th><i class="fas fa-cubes"></i> Stock</th>
                        <th><i class="fas fa-chart-line"></i> Statut</th>
                        <th><i class="fas fa-cog"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($produits)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="fas fa-box-open"></i>
                                    <h3>Aucun produit trouvé</h3>
                                    <p>Commencez par ajouter un nouveau produit.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($produits as $p): 
                            $ventes_stmt = $pdo->prepare("SELECT COALESCE(COUNT(*), 0) as nb, COALESCE(SUM(qtesortie), 0) as total FROM vente WHERE n_produit = ?");
                            $ventes_stmt->execute([$p['n_produit']]);
                            $ventes = $ventes_stmt->fetch(PDO::FETCH_ASSOC);
                            $nb_ventes = $ventes['nb'];
                            $total_vendu = $ventes['total'];
                            
                            if($p['stock'] == 0) {
                                $statut_class = 'delete';
                                $statut_text = 'Rupture';
                                $statut_icon = 'fa-times-circle';
                            } elseif($p['stock'] < 10) {
                                $statut_class = 'update';
                                $statut_text = 'Stock faible';
                                $statut_icon = 'fa-exclamation-triangle';
                            } else {
                                $statut_class = 'insert';
                                $statut_text = 'Disponible';
                                $statut_icon = 'fa-check-circle';
                            }
                        ?>
                        <tr>
                            <td>
                                <div class="client-info">
                                    <i class="fas fa-box" style="color: var(--primary-color);"></i>
                                    <span><?= htmlspecialchars($p['design']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge" style="background: <?= $p['stock'] == 0 ? 'var(--danger-color)' : ($p['stock'] < 10 ? 'var(--warning-color)' : 'var(--success-color)') ?>; color: white;">
                                    <?= number_format($p['stock'], 0, ',', ' ') ?> unités
                                </span>
                                <?php if($total_vendu > 0): ?>
                                    <div style="font-size: 0.8rem; color: var(--gray-600); margin-top: 0.25rem;">
                                        <i class="fas fa-chart-line"></i> <?= number_format($total_vendu, 0, ',', ' ') ?> vendus
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $statut_class ?>">
                                    <i class="fas <?= $statut_icon ?>"></i>
                                    <?= $statut_text ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-action edit" onclick='openEditModal(<?= $p['n_produit'] ?>, "<?= htmlspecialchars(addslashes($p['design'])) ?>", <?= $p['stock'] ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="produit.php?delete=<?= $p['n_produit'] ?>" class="btn-action delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ? Toutes les ventes associées seront également supprimées.')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="stats-grid" style="margin-top: 2rem;">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <h3>Total produits</h3>
                    <div class="number"><?= number_format($stats['total_produits'], 0, ',', ' ') ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon insert">
                    <i class="fas fa-cubes"></i>
                </div>
                <div class="stat-info">
                    <h3>Stock total</h3>
                    <div class="number"><?= number_format($stats['stock_total'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">Moyenne: <?= round($stats['stock_moyen'] ?? 0) ?> par produit</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon update">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3>Stock faible</h3>
                    <div class="number"><?= number_format($stats['stock_faible'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">Produits avec stock &lt; 10</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon delete">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Rupture de stock</h3>
                    <div class="number"><?= number_format($stats['produits_rupture'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">Produits épuisés</div>
                </div>
            </div>
        </div>
    </div>
    
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-box-open"></i> Nouveau Produit</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nom du produit</label>
                    <input type="text" name="design" id="design" placeholder="Entrez le nom du produit" required autofocus>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-cubes"></i> Stock initial</label>
                    <input type="number" name="stock" id="stock" placeholder="Quantité en stock" min="0" required>
                </div>

                <button type="submit" name="add" class="btn-submit">
                    <i class="fas fa-save"></i> Enregistrer le produit
                </button>
            </form>
        </div>
    </div>
    
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier Produit</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" name="n_produit" id="edit_n_produit">
                
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nom du produit</label>
                    <input type="text" name="design" id="edit_design" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-cubes"></i> Stock</label>
                    <input type="number" name="stock" id="edit_stock" min="0" required>
                </div>

                <button type="submit" name="update" class="btn-submit">
                    <i class="fas fa-save"></i> Mettre à jour
                </button>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('addModal').classList.add('active');
            document.getElementById('design').focus();
            document.getElementById('stock').value = '';
        }

        function closeModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function openEditModal(n_produit, design, stock) {
            document.getElementById('edit_n_produit').value = n_produit;
            document.getElementById('edit_design').value = design;
            document.getElementById('edit_stock').value = stock;
            document.getElementById('editModal').classList.add('active');
            document.getElementById('edit_design').focus();
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
                closeEditModal();
            }
        });
    </script>
</body>
</html>