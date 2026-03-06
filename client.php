<?php
require 'config.php';

session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}


if(isset($_POST['add'])){
    $nom = $_POST['nom'];
    $stmt = $pdo->prepare("INSERT INTO client(nom) VALUES (?)");
    $stmt->execute([$nom]);
    header("Location: client.php?success=added");
    exit();
}

if(isset($_GET['delete'])){
    $n_client = $_GET['delete'];
    
    
    $check_ventes = $pdo->prepare("SELECT COUNT(*) FROM vente WHERE n_client = ?");
    $check_ventes->execute([$n_client]);
    $nb_ventes = $check_ventes->fetchColumn();
    
    if($nb_ventes == 0) {
        $stmt = $pdo->prepare("DELETE FROM client WHERE n_client=?");
        $stmt->execute([$n_client]);
        header("Location: client.php?success=deleted");
    } else {
        header("Location: client.php?error=has_ventes");
    }
    exit();
}

if(isset($_POST['update'])){
    $n_client = $_POST['n_client'];
    $nom = $_POST['nom'];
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
        (SELECT COUNT(*) FROM vente) as total_ventes,
        (SELECT COUNT(DISTINCT n_client) FROM vente) as clients_actifs
    FROM client
")->fetch(PDO::FETCH_ASSOC);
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
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="produit.php"><i class="fas fa-box"></i> Produits</a>
                <a href="client.php" class="active"><i class="fas fa-users"></i> Clients</a>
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
            <h1><i class="fas fa-users"></i> Gestion des Clients</h1>
            <p>Liste complète des clients enregistrés dans le système</p>
        </div>

        

            <?php if(isset($_GET['success'])): ?>
            <div class="alert success" id="notification-sound">
                <i class="fas fa-check-circle"></i>
                <?php 
                    if($_GET['success'] == 'added') echo "Client ajoutée avec succès !";
                    if($_GET['success'] == 'deleted') echo "Client supprimée avec succès !";
                    if($_GET['success'] == 'updated') echo "Client mise à jour avec succès !";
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
                        if($_GET['error'] == 'has_ventes') echo "Impossible de supprimer ce client car il a des ventes associées.";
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
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3>Total clients</h3>
                    <div class="number"><?= $stats['total_clients'] ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon insert">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-info">
                    <h3>Clients actifs</h3>
                    <div class="number"><?= $stats['clients_actifs'] ?></div>
                    <div class="subtitle">
                        <?php if($stats['total_clients'] > 0): ?>
                            <?= round(($stats['clients_actifs'] / $stats['total_clients']) * 100, 1) ?>% des clients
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
                    <div class="number"><?= $stats['total_ventes'] ?></div>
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
                        
                            $ventes_stmt = $pdo->prepare("SELECT COUNT(*) as nb, SUM(qtesortie) as total FROM vente WHERE n_client = ?");
                            $ventes_stmt->execute([$c['n_client']]);
                            $ventes = $ventes_stmt->fetch(PDO::FETCH_ASSOC);
                            $nb_ventes = $ventes['nb'];
                            $total_qte = $ventes['total'] ?: 0;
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
                                    <span class="ventes-count active">
                                        <i class="fas fa-shopping-cart"></i>
                                        <?= $nb_ventes ?> vente(s) - <?= $total_qte ?> produit(s)
                                    </span>
                                <?php else: ?>
                                    <span class="ventes-count">
                                        <i class="fas fa-times-circle"></i>
                                        Aucune vente
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-action edit" onclick="openEditModal(<?= $c['n_client'] ?>, '<?= htmlspecialchars(addslashes($c['nom'])) ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if($nb_ventes == 0): ?>
                                        <a href="client.php?delete=<?= $c['n_client'] ?>" class="btn-action delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce client ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <button class="btn-action delete" style="opacity: 0.5; cursor: not-allowed;" title="Impossible de supprimer : ce client a des ventes" disabled>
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
                <h2><i class="fas fa-user-plus"></i> Nouveau Client</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="nom"><i class="fas fa-user"></i> Nom du client</label>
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
                    <label for="edit_nom"><i class="fas fa-user"></i> Nom du client</label>
                    <input type="text" name="nom" id="edit_nom" placeholder="Entrez le nouveau nom" required>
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