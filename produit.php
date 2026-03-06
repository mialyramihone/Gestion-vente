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
    
    $check_ventes = $pdo->prepare("SELECT COUNT(*) FROM vente WHERE n_produit = ?");
    $check_ventes->execute([$n_produit]);
    $nb_ventes = $check_ventes->fetchColumn();
    
    if($nb_ventes == 0) {
        $stmt = $pdo->prepare("DELETE FROM produit WHERE n_produit=?");
        $stmt->execute([$n_produit]);
        header("Location: produit.php?success=deleted");
    } else {
        header("Location: produit.php?error=has_ventes");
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
        SUM(stock) as stock_total,
        AVG(stock) as stock_moyen,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as produits_rupture,
        SUM(CASE WHEN stock < 10 THEN 1 ELSE 0 END) as stock_faible
    FROM produit
")->fetch(PDO::FETCH_ASSOC);

$top_produits = $pdo->query("
    SELECT p.design, SUM(v.qtesortie) as total_vendu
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
    <title>Gestion Commerciale</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles css/style.css">

        <link rel="icon" type="image/svg+xml" href="img/logo.svg">

    
    <script src="sounds.js"></script>

</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">
                <h1>Gestion Commerciale</h1>
            </div>
            <nav>
                <a href="dashboard.php" ><i class="fas fa-home"></i> Dashboard</a>
                <a href="produit.php" class="active"><i class="fas fa-box"></i> Produits</a>
                <a href="client.php"><i class="fas fa-users"></i> Clients</a>
                <a href="vente.php"><i class="fas fa-shopping-cart"></i> Ventes</a>
                <a href="audit.php"><i class="fas fa-chart-line"></i> Audit</a>
                 <a href="logout.php" onclick="SoundManager.playLogout(); return true;" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </nav>
        </div>
    </header>

    <div class="container">

        <div class="page-title">
            <h1><i class="fas fa-boxes"></i> Gestion des Produits</h1>
            <p>Inventaire et suivi des stocks disponibles</p>
        </div>


        <?php if(isset($_GET['success'])): ?>
            <div class="alert success" id="notification-sound">
                <i class="fas fa-check-circle"></i>
                <?php 
                     if($_GET['success'] == 'added') echo "Produit ajouté avec succès !";
                    if($_GET['success'] == 'deleted') echo "Produit supprimé avec succès !";
                    if($_GET['success'] == 'updated') echo "Produit modifié avec succès !";
                ?>
            </div>
            
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    try {
                        let audio = new Audio('sounds/success.mp3');
                        audio.volume = 0.5;
                        audio.play().catch(e => console.log('Son bloqué:', e));
                    } catch(e) {
                        console.log('Erreur son:', e);
                    }
                }, 500); 
            });
            </script>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert error" id="notification-sound">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    if($_GET['error'] == 'has_ventes') echo "Impossible de supprimer ce produit car il a des ventes associées.";
                    if($_GET['error'] == 'duplicate_add') echo "Ce produit existe déjà !";
                ?>
            </div>
            
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(function() {
                    try {
                        let audio = new Audio('sounds/error.mp3');
                        audio.volume = 0.5;
                        audio.play().catch(e => console.log('Son bloqué:', e));
                    } catch(e) {
                        console.log('Erreur son:', e);
                    }
                }, 500);
            });
            </script>
        <?php endif; ?>


        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <h3>Total produits</h3>
                    <div class="number"><?= $stats['total_produits'] ?></div>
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
                    <div class="number"><?= $stats['stock_faible'] ?? 0 ?></div>
                    <div class="subtitle">Produits avec stock < 10</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon delete">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Rupture de stock</h3>
                    <div class="number"><?= $stats['produits_rupture'] ?? 0 ?></div>
                    <div class="subtitle">Produits épuisés</div>
                </div>
            </div>
        </div>
        
        <?php if(!empty($top_produits) && $top_produits[0]['total_vendu'] > 0): ?>
        <div class="chart-container">
            <h2><i class="fas fa-chart-line"></i> Top 5 des produits les plus vendus</h2>
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <?php foreach($top_produits as $index => $p): ?>
                <div style="flex: 1; min-width: 150px; background: var(--gray-100); padding: 1rem; border-radius: 10px; text-align: center;">
                    <div style="font-size: 2rem; color: var(--primary-color); margin-bottom: 0.5rem;">#<?= $index + 1 ?></div>
                    <div style="font-weight: 600;"><?= htmlspecialchars($p['design']) ?></div>
                    <div style="color: var(--success-color); font-size: 1.2rem;"><?= $p['total_vendu'] ?> vendus</div>
                </div>
                <?php endforeach; ?>
            </div>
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
                            $ventes_stmt = $pdo->prepare("SELECT COUNT(*) as nb, SUM(qtesortie) as total FROM vente WHERE n_produit = ?");
                            $ventes_stmt->execute([$p['n_produit']]);
                            $ventes = $ventes_stmt->fetch(PDO::FETCH_ASSOC);
                            $nb_ventes = $ventes['nb'];
                            $total_vendu = $ventes['total'] ?: 0;
                            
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
                                <span class="badge" style="background: <?= $p['stock'] == 0 ? 'var(--danger-color)' : ($p['stock'] < 10 ? 'var(--warning-color)' : 'var(--success-color)') ?>;">
                                    <?= $p['stock'] ?> unités
                                </span>
                                <?php if($total_vendu > 0): ?>
                                    <div style="font-size: 0.8rem; color: var(--gray-600); margin-top: 0.25rem;">
                                        <i class="fas fa-chart-line"></i> <?= $total_vendu ?> vendus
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
                                    <button class="btn-action edit" onclick="openEditModal(<?= $p['n_produit'] ?>, '<?= htmlspecialchars(addslashes($p['design'])) ?>', <?= $p['stock'] ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if($nb_ventes == 0): ?>
                                        <a href="produit.php?delete=<?= $p['n_produit'] ?>" class="btn-action delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn-action delete" style="opacity: 0.5; cursor: not-allowed;" title="Impossible de supprimer : ce produit a des ventes" disabled>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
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
                    <label for="design"><i class="fas fa-tag"></i> Nom du produit</label>
                    <input type="text" name="design" id="design" placeholder="Entrez le nom du produit" required autofocus>
                </div>

                <div class="form-group">
                    <label for="stock"><i class="fas fa-cubes"></i> Stock initial</label>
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
                <h2><i class="fas fa-box-edit"></i> Modifier Produit</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" name="n_produit" id="edit_n_produit">
                
                <div class="form-group">
                    <label for="edit_design"><i class="fas fa-tag"></i> Nom du produit</label>
                    <input type="text" name="design" id="edit_design" placeholder="Entrez le nouveau nom" required>
                </div>

                <div class="form-group">
                    <label for="edit_stock"><i class="fas fa-cubes"></i> Stock</label>
                    <input type="number" name="stock" id="edit_stock" placeholder="Quantité en stock" min="0" required>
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

        document.querySelector('#addModal form').addEventListener('submit', function(e) {
            const stock = parseInt(document.getElementById('stock').value);
            if(stock < 0) {
                e.preventDefault();
                alert('Le stock ne peut pas être négatif');
            }
            
            const design = document.getElementById('design').value.trim();
            if(design === '') {
                e.preventDefault();
                alert('Le nom du produit ne peut pas être vide');
            }
        });

        document.querySelector('#editModal form').addEventListener('submit', function(e) {
            const stock = parseInt(document.getElementById('edit_stock').value);
            if(stock < 0) {
                e.preventDefault();
                alert('Le stock ne peut pas être négatif');
            }
            
            const design = document.getElementById('edit_design').value.trim();
            if(design === '') {
                e.preventDefault();
                alert('Le nom du produit ne peut pas être vide');
            }
        });
    </script>
</body>
</html>