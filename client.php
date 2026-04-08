<?php
require 'config.php';

session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}


if(isset($_POST['add'])){
    $nom = $_POST['nom'];
    
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM client WHERE nom = ?");
    $check_stmt->execute([$nom]);
    $existe = $check_stmt->fetchColumn();
    
    if($existe > 0) {
        header("Location: client.php?error=duplicate_add&client=" . urlencode($nom));
        exit();
    }
    
    $stmt = $pdo->prepare("INSERT INTO client(nom) VALUES (?)");
    $stmt->execute([$nom]);
    header("Location: client.php?success=added");
    exit();
}


if(isset($_GET['delete'])){
    $n_client = $_GET['delete'];
    
    try {
        $pdo->beginTransaction();
        
        
        $check_ventes = $pdo->prepare("SELECT COUNT(*) FROM vente WHERE n_client = ?");
        $check_ventes->execute([$n_client]);
        $nb_ventes = $check_ventes->fetchColumn();
        
        if($nb_ventes > 0) {
            
            $ventes_stmt = $pdo->prepare("
                SELECT v.*, c.nom as client_nom, p.design as produit_design 
                FROM vente v
                JOIN client c ON v.n_client = c.n_client
                JOIN produit p ON v.n_produit = p.n_produit
                WHERE v.n_client = ?
            ");
            $ventes_stmt->execute([$n_client]);
            $ventes = $ventes_stmt->fetchAll();
            
            
            $restore_stmt = $pdo->prepare("UPDATE produit SET stock = stock + ? WHERE n_produit = ?");
            
            foreach($ventes as $vente) {
                $restore_stmt->execute([$vente['qtesortie'], $vente['n_produit']]);
            }
            
            
            $audit_stmt = $pdo->prepare("
                INSERT INTO audit_vente (type_operation, nom, design, qtesortie_ancien, utilisateur)
                VALUES ('SUPPRESSION_CLIENT_VENTES', ?, ?, ?, USER())
            ");
            
            foreach($ventes as $vente) {
                $audit_stmt->execute([
                    $vente['client_nom'],
                    $vente['produit_design'],
                    $vente['qtesortie']
                ]);
            }
            
            
            $delete_ventes = $pdo->prepare("DELETE FROM vente WHERE n_client = ?");
            $delete_ventes->execute([$n_client]);
        }
        
        
        $client_info = $pdo->prepare("SELECT nom FROM client WHERE n_client = ?");
        $client_info->execute([$n_client]);
        $client = $client_info->fetch();
        
        
        $audit_client = $pdo->prepare("
            INSERT INTO audit_vente (type_operation, nom, utilisateur)
            VALUES ('SUPPRESSION_CLIENT', ?, USER())
        ");
        $audit_client->execute([$client['nom']]);
        
        
        $delete_client = $pdo->prepare("DELETE FROM client WHERE n_client = ?");
        $delete_client->execute([$n_client]);
        
        $pdo->commit();
        
        header("Location: client.php?success=deleted");
    } catch(Exception $e) {
        $pdo->rollBack();
        header("Location: client.php?error=delete_failed");
    }
    exit();
}


if(isset($_POST['update'])){
    $n_client = $_POST['n_client'];
    $nom = $_POST['nom'];
    
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM client WHERE nom = ? AND n_client != ?");
    $check_stmt->execute([$nom, $n_client]);
    $existe = $check_stmt->fetchColumn();
    
    if($existe > 0) {
        header("Location: client.php?error=duplicate_update&client=" . urlencode($nom));
        exit();
    }
    
    $stmt = $pdo->prepare("UPDATE client SET nom=? WHERE n_client=?");
    $stmt->execute([$nom, $n_client]);
    header("Location: client.php?success=updated");
    exit();
}

$search = isset($_GET['search']) ? $_GET['search'] : '';

if($search) {
    $stmt = $pdo->prepare("SELECT * FROM client WHERE nom LIKE :search ORDER BY nom");
    $stmt->execute(['search' => "%$search%"]);
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $clients = $pdo->query("SELECT * FROM client ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
}

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_clients,
        COALESCE((SELECT COUNT(*) FROM vente), 0) as total_ventes,
        COALESCE((SELECT COUNT(DISTINCT n_client) FROM vente), 0) as clients_actifs
    FROM client
")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commerciale - Clients</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="styles css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <script src="sounds.js"></script>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-users"></i> Gestion des Clients</h1>
            <p>Liste complète des clients enregistrés dans le système</p>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php 
                    if($_GET['success'] == 'added') echo "Client ajouté avec succès !";
                    if($_GET['success'] == 'deleted') echo "Client supprimé avec succès ainsi que ses ventes associées !";
                    if($_GET['success'] == 'updated') echo "Client modifié avec succès !";
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['error'])): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-circle"></i>
                <?php 
                    if($_GET['error'] == 'duplicate_add') echo "Ce client existe déjà !";
                    if($_GET['error'] == 'duplicate_update') echo "Ce client existe déjà !";
                    if($_GET['error'] == 'delete_failed') echo "Erreur lors de la suppression du client !";
                ?>
            </div>
        <?php endif; ?>

        <div class="action-bar">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Rechercher un client..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Rechercher</button>
            </form>
            <button class="btn-add" onclick="openModal()">
                <i class="fas fa-plus"></i> Nouveau Client
            </button>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-users"></i> Liste des Clients</h2>
                <div class="table-info">
                    <i class="fas fa-user"></i> <?= count($clients) ?> client(s) trouvé(s)
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> Nom du client</th>
                        <th><i class="fas fa-shopping-cart"></i> Ventes</th>
                        <th><i class="fas fa-cog"></i> Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($clients)): ?>
                        <tr>
                            <td colspan="3">
                                <div class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <h3>Aucun client trouvé</h3>
                                    <p>Commencez par ajouter un nouveau client.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($clients as $c): 
                            $ventes_stmt = $pdo->prepare("SELECT COALESCE(COUNT(*), 0) as nb, COALESCE(SUM(qtesortie), 0) as total FROM vente WHERE n_client = ?");
                            $ventes_stmt->execute([$c['n_client']]);
                            $ventes = $ventes_stmt->fetch(PDO::FETCH_ASSOC);
                            $nb_ventes = $ventes['nb'];
                            $total_qte = $ventes['total'];
                        ?>
                        <tr>
                            <td>
                                <div class="client-info">
                                    <i class="fas fa-user-circle"></i>
                                    <span><?= htmlspecialchars($c['nom']) ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if($nb_ventes > 0): ?>
                                    <span style="color: var(--success-color);">
                                        <i class="fas fa-shopping-cart"></i>
                                        <?= number_format($nb_ventes, 0, ',', ' ') ?> vente(s) - <?= number_format($total_qte, 0, ',', ' ') ?> produit(s)
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--gray-500);">
                                        <i class="fas fa-times-circle"></i>
                                        Aucune vente
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-action edit" onclick='openEditModal(<?= $c['n_client'] ?>, "<?= htmlspecialchars(addslashes($c['nom'])) ?>")'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="client.php?delete=<?= $c['n_client'] ?>" class="btn-action delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce client ? Toutes ses ventes seront supprimées et les stocks seront restaurés.')">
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
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3>Total clients</h3>
                    <div class="number"><?= number_format($stats['total_clients'], 0, ',', ' ') ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon insert">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-info">
                    <h3>Clients actifs</h3>
                    <div class="number"><?= number_format($stats['clients_actifs'], 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total_clients'] > 0): ?>
                            <?= round(($stats['clients_actifs'] / $stats['total_clients']) * 100, 1) ?>% des clients
                        <?php else: ?>
                            0%
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon update">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3>Ventes totales</h3>
                    <div class="number"><?= number_format($stats['total_ventes'], 0, ',', ' ') ?></div>
                    <div class="subtitle">Toutes ventes confondues</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon delete">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3>Moyenne ventes</h3>
                    <div class="number">
                        <?= $stats['clients_actifs'] > 0 ? round($stats['total_ventes'] / $stats['clients_actifs'], 1) : 0 ?>
                    </div>
                    <div class="subtitle">Ventes par client actif</div>
                </div>
            </div>
        </div>
    </div>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Nouveau Client</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nom du client</label>
                    <input type="text" name="nom" id="nom" placeholder="Entrez le nom du client" required autofocus>
                </div>

                <button type="submit" name="add" class="btn-submit">
                    <i class="fas fa-save"></i> Enregistrer le client
                </button>
            </form>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Modifier Client</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" name="n_client" id="edit_n_client">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nom du client</label>
                    <input type="text" name="nom" id="edit_nom" required>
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
            document.getElementById('nom').focus();
        }

        function closeModal() {
            document.getElementById('addModal').classList.remove('active');
        }

        function openEditModal(n_client, nom) {
            document.getElementById('edit_n_client').value = n_client;
            document.getElementById('edit_nom').value = nom;
            document.getElementById('editModal').classList.add('active');
            document.getElementById('edit_nom').focus();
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