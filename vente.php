<?php
require 'config.php';

session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}

if(isset($_POST['add'])){
    $n_client = $_POST['n_client'];
    $n_produit = $_POST['n_produit'];
    $qtesortie = $_POST['qtesortie'];
    
    $stock_stmt = $pdo->prepare("SELECT stock FROM produit WHERE n_produit = ?");
    $stock_stmt->execute([$n_produit]);
    $produit = $stock_stmt->fetch();
    
    if($produit && $produit['stock'] >= $qtesortie) {
        $stmt = $pdo->prepare("INSERT INTO vente(n_client, n_produit, qtesortie) VALUES (?, ?, ?)");
        $stmt->execute([$n_client, $n_produit, $qtesortie]);
        header("Location: vente.php?success=added");
    } else {
        header("Location: vente.php?error=stock");
    }
    exit();
}

if(isset($_GET['delete'])){
    $n_vente = $_GET['delete'];

    $stmt = $pdo->prepare("DELETE FROM vente WHERE n_vente=?");
    $stmt->execute([$n_vente]);
    
    header("Location: vente.php?success=deleted");
    exit();
}

if(isset($_POST['update'])){
    $n_vente = $_POST['n_vente'];
    $nouvelle_qte = $_POST['qtesortie'];
    
    $vente_stmt = $pdo->prepare("SELECT n_produit, qtesortie FROM vente WHERE n_vente = ?");
    $vente_stmt->execute([$n_vente]);
    $vente = $vente_stmt->fetch();
    
    if($vente) {
        $stock_stmt = $pdo->prepare("SELECT stock FROM produit WHERE n_produit = ?");
        $stock_stmt->execute([$vente['n_produit']]);
        $stock_actuel = $stock_stmt->fetchColumn();
        
        $stock_disponible = $stock_actuel + $vente['qtesortie'];
        
        if($stock_disponible >= $nouvelle_qte) {
            
            $stmt = $pdo->prepare("UPDATE vente SET qtesortie=? WHERE n_vente=?");
            $stmt->execute([$nouvelle_qte, $n_vente]);
            header("Location: vente.php?success=updated");
        } else {
            header("Location: vente.php?error=stock_update");
        }
    } else {
        header("Location: vente.php?error=not_found");
    }
    exit();
}


$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_ventes,
        COALESCE(SUM(qtesortie), 0) as total_produits_vendus,
        COUNT(DISTINCT n_client) as clients_ayant_achete,
        COUNT(DISTINCT n_produit) as produits_vendus,
        COALESCE(AVG(qtesortie), 0) as moyenne_quantite,
        COALESCE(MAX(qtesortie), 0) as vente_max,
        (SELECT COUNT(*) FROM client) as total_clients,
        (SELECT COUNT(*) FROM produit) as total_produits
    FROM vente
")->fetch(PDO::FETCH_ASSOC);

$meilleur_client = $pdo->query("
    SELECT c.nom, COUNT(*) as nb_ventes, COALESCE(SUM(v.qtesortie), 0) as total_achats
    FROM vente v
    JOIN client c ON v.n_client = c.n_client
    GROUP BY v.n_client
    ORDER BY total_achats DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$meilleur_produit = $pdo->query("
    SELECT p.design, COUNT(*) as nb_ventes, COALESCE(SUM(v.qtesortie), 0) as total_vendu
    FROM vente v
    JOIN produit p ON v.n_produit = p.n_produit
    GROUP BY v.n_produit
    ORDER BY total_vendu DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "
    SELECT v.n_vente, c.nom AS client, p.design AS produit, v.qtesortie
    FROM vente v
    JOIN client c ON v.n_client = c.n_client
    JOIN produit p ON v.n_produit = p.n_produit
";

if($search) {
    $query .= " WHERE c.nom LIKE :search OR p.design LIKE :search";
    $stmt = $pdo->prepare($query);
    $stmt->execute(['search' => "%$search%"]);
    $ventes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $ventes = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
}

$clients = $pdo->query("SELECT * FROM client ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$produits = $pdo->query("SELECT * FROM produit ORDER BY design")->fetchAll(PDO::FETCH_ASSOC);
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
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-shopping-cart"></i> Gestion des Ventes</h1>
            <p>Suivi des transactions et mouvements de stock</p>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php 
                    if($_GET['success'] == 'added') echo "Vente ajoutée avec succès !";
                    if($_GET['success'] == 'deleted') echo "Vente supprimée avec succès !";
                    if($_GET['success'] == 'updated') echo "Vente mise à jour avec succès !";
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    if($_GET['error'] == 'stock') echo "Stock insuffisant pour cette vente !";
                    if($_GET['error'] == 'stock_update') echo "Stock insuffisant pour la modification !";
                    if($_GET['error'] == 'not_found') echo "Vente non trouvée !";
                ?>
            </div>
        <?php endif; ?>

    
        <!-- Barre d'action -->
        <div class="action-bar">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Rechercher par client ou produit..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Rechercher</button>
            </form>
            <button class="btn-add" onclick="openModal()">
                <i class="fas fa-plus"></i> Nouvelle Vente
            </button>
        </div>

        <!-- Tableau des ventes -->
        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-shopping-cart"></i> Liste des Ventes</h2>
                <div class="table-info">
                    <i class="fas fa-chart-line"></i> <?= count($ventes) ?> vente(s) trouvée(s)
                </div>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($ventes)): ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="fas fa-shopping-cart"></i>
                                    <h3>Aucune vente trouvée</h3>
                                    <p>Commencez par ajouter une nouvelle vente.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($ventes as $v): ?>
                        <tr>
                            <td><i class="fas fa-user-circle"></i> <?= htmlspecialchars($v['client']) ?></td>
                            <td><i class="fas fa-box"></i> <?= htmlspecialchars($v['produit']) ?></td>
                            <td><span class="badge" style="background: #667eea;"><?= $v['qtesortie'] ?></span></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-action edit" onclick='openEditModal(<?= $v['n_vente'] ?>, "<?= addslashes($v['client']) ?>", "<?= addslashes($v['produit']) ?>", <?= $v['qtesortie'] ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="vente.php?delete=<?= $v['n_vente'] ?>" class="btn-action delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette vente ?')">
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

            <!-- Statistiques -->
        <div class="stats-grid" style="margin-top: 2rem;">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3>Total ventes</h3>
                    <div class="number"><?= number_format($stats['total_ventes'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">Transactions</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon insert">
                    <i class="fas fa-cubes"></i>
                </div>
                <div class="stat-info">
                    <h3>Produits vendus</h3>
                    <div class="number"><?= number_format($stats['total_produits_vendus'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">Unités écoulées</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon update">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3>Clients actifs</h3>
                    <div class="number"><?= $stats['clients_ayant_achete'] ?? 0 ?></div>
                    <div class="subtitle">
                        <?php if(($stats['total_clients'] ?? 0) > 0): ?>
                            <?= round(($stats['clients_ayant_achete'] / $stats['total_clients']) * 100, 1) ?>% des clients
                        <?php else: ?>
                            0%
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon delete">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3>Moyenne/vente</h3>
                    <div class="number"><?= round($stats['moyenne_quantite'] ?? 0, 1) ?></div>
                    <div class="subtitle">Produits par vente</div>
                </div>
            </div>
        </div>

    </div>

    <!-- Modal Ajout -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Nouvelle Vente</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label>Client</label>
                    <select name="n_client" required>
                        <option value="">Sélectionner un client</option>
                        <?php foreach($clients as $c): ?>
                            <option value="<?= $c['n_client'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Produit</label>
                    <select name="n_produit" id="produit_select" required>
                        <option value="">Sélectionner un produit</option>
                        <?php foreach($produits as $p): ?>
                            <option value="<?= $p['n_produit'] ?>" data-stock="<?= $p['stock'] ?>">
                                <?= htmlspecialchars($p['design']) ?> (Stock: <?= $p['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Quantité</label>
                    <input type="number" name="qtesortie" id="qte_select" min="1" required>
                </div>

                <button type="submit" name="add" class="btn-submit">
                    <i class="fas fa-save"></i> Enregistrer la vente
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Modification -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier Vente</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" name="n_vente" id="edit_n_vente">
                
                <div class="form-group">
                    <label>Client</label>
                    <input type="text" id="edit_client" readonly disabled>
                </div>

                <div class="form-group">
                    <label>Produit</label>
                    <input type="text" id="edit_produit" readonly disabled>
                </div>

                <div class="form-group">
                    <label>Quantité</label>
                    <input type="number" name="qtesortie" id="edit_qtesortie" min="1" required>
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
        }

        function closeModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        function openEditModal(id, client, produit, qte) {
            document.getElementById('edit_n_vente').value = id;
            document.getElementById('edit_client').value = client;
            document.getElementById('edit_produit').value = produit;
            document.getElementById('edit_qtesortie').value = qte;
            document.getElementById('editModal').classList.add('active');
        }

        
        document.getElementById('produit_select')?.addEventListener('change', function() {
            const stock = this.options[this.selectedIndex].getAttribute('data-stock');
            document.getElementById('qte_select').max = stock;
        });

        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>