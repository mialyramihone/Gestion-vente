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
        
        $update_stock = $pdo->prepare("UPDATE produit SET stock = stock - ? WHERE n_produit = ?");
        $update_stock->execute([$qtesortie, $n_produit]);
        
        header("Location: vente.php?success=added");
    } else {
        header("Location: vente.php?error=stock");
    }
    exit();
}

if(isset($_GET['delete'])){
    $n_vente = $_GET['delete'];
    
    $vente_stmt = $pdo->prepare("SELECT n_produit, qtesortie FROM vente WHERE n_vente = ?");
    $vente_stmt->execute([$n_vente]);
    $vente = $vente_stmt->fetch();
    
    if($vente) {
        $restore_stock = $pdo->prepare("UPDATE produit SET stock = stock + ? WHERE n_produit = ?");
        $restore_stock->execute([$vente['qtesortie'], $vente['n_produit']]);
        
        $stmt = $pdo->prepare("DELETE FROM vente WHERE n_vente=?");
        $stmt->execute([$n_vente]);
    }
    
    header("Location: vente.php?success=deleted");
    exit();
}

if(isset($_POST['update'])){
    $n_vente = $_POST['n_vente'];
    $n_produit = $_POST['n_produit'];
    $nouvelle_qte = $_POST['qtesortie'];

    $vente_stmt = $pdo->prepare("SELECT qtesortie FROM vente WHERE n_vente = ?");
    $vente_stmt->execute([$n_vente]);
    $ancienne_qte = $vente_stmt->fetchColumn();

    $stock_stmt = $pdo->prepare("SELECT stock FROM produit WHERE n_produit = ?");
    $stock_stmt->execute([$n_produit]);
    $stock_actuel = $stock_stmt->fetchColumn();

    
    $stock_disponible = $stock_actuel + $ancienne_qte;

    if($stock_disponible >= $nouvelle_qte) {
        
        $stmt = $pdo->prepare("UPDATE vente SET qtesortie=? WHERE n_vente=?");
        $stmt->execute([$nouvelle_qte, $n_vente]);

        
        $nouveau_stock = $stock_disponible - $nouvelle_qte;
        $update_stock = $pdo->prepare("UPDATE produit SET stock=? WHERE n_produit=?");
        $update_stock->execute([$nouveau_stock, $n_produit]);

        header("Location: vente.php?success=updated");
    } else {
        header("Location: vente.php?error=stock_update");
    }
    exit();
}

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_ventes,
        SUM(qtesortie) as total_produits_vendus,
        COUNT(DISTINCT n_client) as clients_ayant_achete,
        COUNT(DISTINCT n_produit) as produits_vendus,
        AVG(qtesortie) as moyenne_quantite,
        MAX(qtesortie) as vente_max,
        (SELECT COUNT(*) FROM client) as total_clients,
        (SELECT COUNT(*) FROM produit) as total_produits
    FROM vente
")->fetch(PDO::FETCH_ASSOC);

$meilleur_client = $pdo->query("
    SELECT c.nom, COUNT(*) as nb_ventes, SUM(v.qtesortie) as total_achats
    FROM vente v
    JOIN client c ON v.n_client = c.n_client
    GROUP BY v.n_client
    ORDER BY total_achats DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$meilleur_produit = $pdo->query("
    SELECT p.design, COUNT(*) as nb_ventes, SUM(v.qtesortie) as total_vendu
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
    <header>
        <div class="header-content">
            <div class="logo">
                <h1>Gestion Commerciale</h1>
            </div>
            <nav>
                <a href="dashboard.php" ><i class="fas fa-home"></i> Dashboard</a>
                <a href="produit.php"><i class="fas fa-box"></i> Produits</a>
                <a href="client.php"><i class="fas fa-users"></i> Clients</a>
                <a href="vente.php" class="active"><i class="fas fa-shopping-cart"></i> Ventes</a>
                <a href="audit.php"><i class="fas fa-chart-line"></i> Audit</a>
                <a href="logout.php" onclick="SoundManager.playLogout(); return true;" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-shopping-cart"></i> Gestion des Ventes</h1>
            <p>Suivi des transactions et mouvements de stock</p>
        </div>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert success" id="notification-sound">
                <i class="fas fa-check-circle"></i>
                <?php 
                    if($_GET['success'] == 'added') echo "Vente ajoutée avec succès !";
                    if($_GET['success'] == 'deleted') echo "Vente supprimée avec succès !";
                    if($_GET['success'] == 'updated') echo "Vente mise à jour avec succès !";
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
                    if($_GET['error'] == 'stock') echo "Stock insuffisant pour cette vente !";
                    if($_GET['error'] == 'stock_update') echo "Stock insuffisant pour la modification !";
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
                        <?php if($stats['total_clients'] > 0): ?>
                            <?= round(($stats['clients_ayant_achete'] / $stats['total_clients']) * 100, 1) ?>% des clients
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

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 2rem;">
            <?php if($meilleur_client && $meilleur_client['nom']): ?>
            <div style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: var(--shadow-lg);">
                <h3 style="color: var(--gray-700); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-crown" style="color: #ecc94b;"></i>
                    Meilleur client
                </h3>
                <div style="font-size: 1.2rem; font-weight: 600; color: var(--gray-800); margin-bottom: 0.5rem;">
                    <?= htmlspecialchars($meilleur_client['nom']) ?>
                </div>
                <div style="display: flex; gap: 1rem; color: var(--gray-600);">
                    <span><i class="fas fa-shopping-cart"></i> <?= $meilleur_client['nb_ventes'] ?> vente(s)</span>
                    <span><i class="fas fa-cubes"></i> <?= $meilleur_client['total_achats'] ?> produit(s)</span>
                </div>
            </div>
            <?php endif; ?>

            <?php if($meilleur_produit && $meilleur_produit['design']): ?>
            <div style="background: white; border-radius: 15px; padding: 1.5rem; box-shadow: var(--shadow-lg);">
                <h3 style="color: var(--gray-700); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-star" style="color: #ecc94b;"></i>
                    Meilleur produit
                </h3>
                <div style="font-size: 1.2rem; font-weight: 600; color: var(--gray-800); margin-bottom: 0.5rem;">
                    <?= htmlspecialchars($meilleur_produit['design']) ?>
                </div>
                <div style="display: flex; gap: 1rem; color: var(--gray-600);">
                    <span><i class="fas fa-shopping-cart"></i> <?= $meilleur_produit['nb_ventes'] ?> vente(s)</span>
                    <span><i class="fas fa-cubes"></i> <?= $meilleur_produit['total_vendu'] ?> vendu(s)</span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="action-bar">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Rechercher par client ou produit..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit"><i class="fas fa-search"></i> Rechercher</button>
            </form>
            <button class="btn-add" onclick="openModal()">
                <i class="fas fa-plus"></i> Nouvelle Vente
            </button>
        </div>


       

        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-shopping-cart"></i> Liste des Ventes</h2>
                <div class="table-info">
                    <i class="fas fa-chart-line"></i> <?= count($ventes) ?> vente(s) trouvée(s)
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th><i class="fas fa-user"></i> Client</th>
                        <th><i class="fas fa-box"></i> Produit</th>
                        <th><i class="fas fa-sort-numeric-up"></i> Quantité</th>
                        <th><i class="fas fa-cog"></i> Actions</th>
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
                            <td>
                                <div class="client-info">
                                    <i class="fas fa-user-circle"></i>
                                    <span><?= htmlspecialchars($v['client']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="client-info">
                                    <i class="fas fa-box"></i>
                                    <span><?= htmlspecialchars($v['produit']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge" style="background: var(--primary-color);">
                                    <?= htmlspecialchars($v['qtesortie']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn-action edit" data-id="<?= $v['n_vente'] ?>" data-client="<?= htmlspecialchars($v['client'], ENT_QUOTES) ?>" data-produit="<?= htmlspecialchars($v['produit'], ENT_QUOTES) ?>" data-qte="<?= $v['qtesortie'] ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="vente.php?delete=<?= $v['n_vente'] ?>" class="btn-action delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette vente ? Cette action restaurera le stock.')">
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
    </div>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Nouvelle Vente</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="client"><i class="fas fa-user"></i> Client</label>
                    <select name="n_client" id="client" required>
                        <option value="">Sélectionner un client</option>
                        <?php foreach($clients as $c): ?>
                            <option value="<?= $c['n_client'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="produit"><i class="fas fa-box"></i> Produit</label>
                    <select name="n_produit" id="produit" required>
                        <option value="">Sélectionner un produit</option>
                        <?php foreach($produits as $p): ?>
                            <option value="<?= $p['n_produit'] ?>" data-stock="<?= $p['stock'] ?>">
                                <?= htmlspecialchars($p['design']) ?> (Stock: <?= $p['stock'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="qtesortie"><i class="fas fa-sort-numeric-up"></i> Quantité</label>
                    <input type="number" name="qtesortie" id="qtesortie" min="1" required>
                </div>

                <button type="submit" name="add" class="btn-submit">
                    <i class="fas fa-save"></i> Enregistrer la vente
                </button>
            </form>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier Vente</h2>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="post">
                <input type="hidden" name="n_vente" id="edit_n_vente">
                <input type="hidden" name="n_produit" id="edit_n_produit">
                
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Client</label>
                    <input type="text" id="edit_client" readonly disabled class="readonly">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-box"></i> Produit</label>
                    <input type="text" id="edit_produit" readonly disabled class="readonly">
                </div>

                <div class="form-group">
                    <label for="edit_qtesortie"><i class="fas fa-sort-numeric-up"></i> Quantité</label>
                    <input type="number" name="qtesortie" id="edit_qtesortie" min="1" required>
                </div>

                <button type="submit" name="update" class="btn-submit">
                    <i class="fas fa-save"></i> Mettre à jour
                </button>
            </form>
        </div>
    </div>

    <script>
        
        window.openModal = function() {
            document.getElementById('addModal').classList.add('active');
            document.getElementById('qtesortie').removeAttribute('max');
            document.getElementById('qtesortie').value = '';
        };

        window.closeModal = function() {
            document.getElementById('addModal').classList.remove('active');
        };

        window.closeEditModal = function() {
            document.getElementById('editModal').classList.remove('active');
            const oldInfo = document.querySelector('.stock-info-edit');
            if(oldInfo) oldInfo.remove();
        };

        
        window.openEditModal = function(n_vente, client, produit, qtesortie) {
            document.getElementById('edit_n_vente').value = n_vente;
            document.getElementById('edit_client').value = client;
            document.getElementById('edit_produit').value = produit;
            document.getElementById('edit_qtesortie').value = qtesortie;
            
            document.getElementById('edit_qtesortie').removeAttribute('max');
            
            
            const select = document.getElementById('produit');
            const options = select.options;
            
            let produitTrouve = false;
            
            for(let i = 0; i < options.length; i++) {
                if(options[i].text.includes(produit)) {
                    const stockActuel = parseInt(options[i].getAttribute('data-stock'));
                    const stockDisponible = stockActuel + parseInt(qtesortie);
                    
                    document.getElementById('edit_n_produit').value = options[i].value;
                    
                    const editQte = document.getElementById('edit_qtesortie');
                    editQte.max = stockDisponible;
                    
                    
                    const oldInfo = document.querySelector('.stock-info-edit');
                    if(oldInfo) oldInfo.remove();
                    
                    
                    const info = document.createElement('small');
                    info.className = 'stock-info-edit';
                    info.style.display = 'block';
                    info.style.color = 'var(--gray-600)';
                    info.style.marginTop = '0.25rem';
                    info.innerHTML = `<i class="fas fa-info-circle"></i> Stock actuel: ${stockActuel}, disponible après remise: ${stockDisponible}`;
                    
                    document.querySelector('#editModal .form-group:last-child').appendChild(info);
                    
                    produitTrouve = true;
                    break;
                }
            }
            
            if(!produitTrouve) {
                alert('Produit non trouvé dans la liste');
            }
            
            document.getElementById('editModal').classList.add('active');
        };

        
        document.addEventListener('DOMContentLoaded', function() {
            
            document.querySelectorAll('.btn-action.edit').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const id = this.dataset.id;
                    const client = this.dataset.client;
                    const produit = this.dataset.produit;
                    const qte = this.dataset.qte;
                    openEditModal(id, client, produit, qte);
                });
            });

            
            window.onclick = function(event) {
                if (event.target.classList.contains('modal')) {
                    event.target.classList.remove('active');
                    const oldInfo = document.querySelector('.stock-info-edit');
                    if(oldInfo) oldInfo.remove();
                }
            };

            
            document.getElementById('produit').addEventListener('change', function() {
                const selected = this.options[this.selectedIndex];
                const stock = selected.getAttribute('data-stock');
                const quantite = document.getElementById('qtesortie');
                
                quantite.max = stock;
                quantite.setAttribute('max', stock);
            });

            
            document.querySelector('#addModal form').addEventListener('submit', function(e) {
                const quantite = parseInt(document.getElementById('qtesortie').value);
                const max = parseInt(document.getElementById('qtesortie').max);
                
                if(quantite > max) {
                    e.preventDefault();
                    alert('La quantité ne peut pas dépasser le stock disponible (' + max + ')');
                }
            });

            
            document.querySelector('#editModal form').addEventListener('submit', function(e) {
                const quantite = parseInt(document.getElementById('edit_qtesortie').value);
                const max = parseInt(document.getElementById('edit_qtesortie').max);
                
                if(quantite < 1) {
                    e.preventDefault();
                    alert('La quantité doit être d\'au moins 1');
                }
                
                if(quantite > max) {
                    e.preventDefault();
                    alert('La quantité ne peut pas dépasser le stock disponible après remise (' + max + ')');
                }
            });

            function openEditModal(n_vente, client, produit, qtesortie) {
                const editModal = document.getElementById('editModal');
                document.getElementById('edit_n_vente').value = n_vente;
                document.getElementById('edit_client').value = client;
                document.getElementById('edit_produit').value = produit;
                document.getElementById('edit_qtesortie').value = qtesortie;

                const selectProduit = document.getElementById('produit');
                let stockDisponible = 0;

                for(let i = 0; i < selectProduit.options.length; i++){
                    if(selectProduit.options[i].text.includes(produit)){
                        const stockActuel = parseInt(selectProduit.options[i].getAttribute('data-stock'));
                        stockDisponible = stockActuel + parseInt(qtesortie);
                        document.getElementById('edit_n_produit').value = selectProduit.options[i].value;
                        break;
                    }
                }

                const editQte = document.getElementById('edit_qtesortie');
                editQte.max = stockDisponible;

                let oldInfo = document.querySelector('.stock-info-edit');
                if(oldInfo) oldInfo.remove();

                const info = document.createElement('small');
                info.className = 'stock-info-edit';
                info.style.display = 'block';
                info.style.color = 'gray';
                info.style.marginTop = '0.25rem';
                info.innerHTML = `Stock disponible après remise : ${stockDisponible}`;
                editQte.parentNode.appendChild(info);

                editModal.classList.add('active');
            }

            
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeModal();
                    closeEditModal();
                }
            });
        });
    </script>

</body>
</html>