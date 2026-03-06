<?php
require 'config.php';

session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}

$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : '';
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT * FROM audit_vente WHERE 1=1";
$params = [];

if($type_filter) {
    $query .= " AND type_operation = :type";
    $params['type'] = $type_filter;
}

if($date_debut) {
    $query .= " AND DATE(date_mise_a_jour) >= :date_debut";
    $params['date_debut'] = $date_debut;
}

if($date_fin) {
    $query .= " AND DATE(date_mise_a_jour) <= :date_fin";
    $params['date_fin'] = $date_fin;
}

if($search) {
    $query .= " AND (nom LIKE :search OR design LIKE :search OR utilisateur LIKE :search)";
    $params['search'] = "%$search%";
}

$query .= " ORDER BY date_mise_a_jour DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$audits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(type_operation = 'AJOUT') as nb_insert,
        SUM(type_operation = 'MODIFICATION') as nb_update,
        SUM(type_operation = 'SUPPRESSION') as nb_delete,
        COUNT(DISTINCT DATE(date_mise_a_jour)) as nb_jours
    FROM audit_vente
")->fetch(PDO::FETCH_ASSOC);

$stats_par_jour = $pdo->query("
    SELECT 
        DATE(date_mise_a_jour) as jour,
        COUNT(*) as total,
        SUM(type_operation = 'AJOUT') as insertions,
        SUM(type_operation = 'MODIFICATION') as modifications,
        SUM(type_operation = 'SUPPRESSION') as suppressions
    FROM audit_vente
    GROUP BY DATE(date_mise_a_jour)
    ORDER BY jour DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);

$recent_activity = $pdo->query("
    SELECT COUNT(*) as count_24h
    FROM audit_vente
    WHERE date_mise_a_jour >= NOW() - INTERVAL 1 DAY
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commerciale</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                <a href="client.php"><i class="fas fa-users"></i> Clients</a>
                <a href="vente.php"><i class="fas fa-shopping-cart"></i> Ventes</a>
                <a href="audit.php" class="active"><i class="fas fa-chart-line"></i> Audit</a>
                 <a href="logout.php" onclick="SoundManager.playLogout(); return true;" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-history"></i> Audit des Ventes</h1>
            <p>Historique complet des opérations sur les ventes</p>
        </div>
        
       
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-database"></i>
                </div>
                <div class="stat-info">
                    <h3>Total opérations</h3>
                    <div class="number"><?= number_format($stats['total'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle"><?= $stats['nb_jours'] ?? 0 ?> jours d'activité</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon insert">
                    <i class="fas fa-plus"></i>
                </div>
                <div class="stat-info">
                    <h3>Insertions</h3>
                    <div class="number"><?= number_format($stats['nb_insert'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total'] > 0): ?>
                            <?= round(($stats['nb_insert'] / $stats['total']) * 100, 1) ?>% du total
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon update">
                    <i class="fas fa-edit"></i>
                </div>
                <div class="stat-info">
                    <h3>Modifications</h3>
                    <div class="number"><?= number_format($stats['nb_update'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total'] > 0): ?>
                            <?= round(($stats['nb_update'] / $stats['total']) * 100, 1) ?>% du total
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon delete">
                    <i class="fas fa-trash"></i>
                </div>
                <div class="stat-info">
                    <h3>Suppressions</h3>
                    <div class="number"><?= number_format($stats['nb_delete'] ?? 0, 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total'] > 0): ?>
                            <?= round(($stats['nb_delete'] / $stats['total']) * 100, 1) ?>% du total
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

       

        
        <?php if(!empty($stats_par_jour)): ?>
        <div class="chart-container">
            <h2><i class="fas fa-chart-bar"></i> Activité des 30 derniers jours</h2>
            <canvas id="activityChart"></canvas>
        </div>
        <?php endif; ?>

        

        
        <div class="filters-card">
            <div class="filters-title">
                <i class="fas fa-filter"></i>
                <span>Filtrer l'historique</span>
            </div>
            
            <form method="GET" class="filters-grid">
                <div class="filter-group">
                    <label>Type d'opération</label>
                    <select name="type">
                        <option value="">Tous les types</option>
                        <option value="AJOUT" <?= $type_filter == 'AJOUT' ? 'selected' : '' ?>>Insertions</option>
                        <option value="MODIFICATION" <?= $type_filter == 'MODIFICATION' ? 'selected' : '' ?>>Modifications</option>
                        <option value="SUPPRESSION" <?= $type_filter == 'SUPPRESSION' ? 'selected' : '' ?>>Suppressions</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Date début</label>
                    <input type="date" name="date_debut" value="<?= htmlspecialchars($date_debut) ?>">
                </div>

                <div class="filter-group">
                    <label>Date fin</label>
                    <input type="date" name="date_fin" value="<?= htmlspecialchars($date_fin) ?>">
                </div>

                <div class="filter-group">
                    <label>Recherche</label>
                    <input type="text" name="search" placeholder="Client, produit, utilisateur..." value="<?= htmlspecialchars($search) ?>">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-filter">
                        <i class="fas fa-search"></i> Appliquer
                    </button>
                    <a href="audit.php" class="btn-reset">
                        <i class="fas fa-undo"></i> Réinitialiser
                    </a>
                </div>
            </form>
        </div>

        
        <div class="table-container">
            <div class="table-header">
                <h2><i class="fas fa-list"></i> Historique détaillé</h2>
                <div class="table-info">
                    <i class="fas fa-clock"></i> 
                    Dernière activité : 
                    <?php if($recent_activity > 0): ?>
                        <strong><?= $recent_activity ?></strong> opération(s) dans les dernières 24h
                    <?php else: ?>
                        Aucune activité récente
                    <?php endif; ?>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Client</th>
                        <th>Produit</th>
                        <th>Modification</th>
                        <th>Utilisateur</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($audits)): ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fas fa-history"></i>
                                    <h3>Aucun historique trouvé</h3>
                                    <p>Aucune opération ne correspond à vos critères de recherche.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($audits as $a): ?>
                        <tr>
                            <td>
                                <?php 
                                    $badge_class = '';
                                    $icon = '';
                                    if($a['type_operation'] == 'AJOUT') {
                                        $badge_class = 'insert';
                                        $icon = 'fa-plus';
                                    } elseif($a['type_operation'] == 'MODIFICATION') {
                                        $badge_class = 'update';
                                        $icon = 'fa-edit';
                                    } else {
                                        $badge_class = 'delete';
                                        $icon = 'fa-trash';
                                    }
                                ?>
                                <span class="badge <?= $badge_class ?>">
                                    <i class="fas <?= $icon ?>"></i>
                                    <?= $a['type_operation'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <span class="date-main">
                                        <?= date('d/m/Y', strtotime($a['date_mise_a_jour'])) ?>
                                    </span>
                                    <span class="date-sub">
                                        <?= date('H:i:s', strtotime($a['date_mise_a_jour'])) ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <i class="fas fa-user" style="color: #667eea; margin-right: 0.5rem;"></i>
                                <?= htmlspecialchars($a['nom']) ?>
                            </td>
                            <td>
                                <i class="fas fa-box" style="color: #48bb78; margin-right: 0.5rem;"></i>
                                <?= htmlspecialchars($a['design']) ?>
                            </td>
                            <td>
                                <?php if($a['type_operation'] == 'MODIFICATION'): ?>
                                    <span class="diff-value old"><?= $a['qtesortie_ancien'] ?></span>
                                    <i class="fas fa-arrow-right arrow-icon"></i>
                                    <span class="diff-value new"><?= $a['qtesortie_nouv'] ?></span>
                                <?php elseif($a['type_operation'] == 'AJOUT'): ?>
                                    <span class="diff-value new">+ <?= $a['qtesortie_nouv'] ?></span>
                                <?php else: ?>
                                    <span class="diff-value old">- <?= $a['qtesortie_ancien'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <i class="fas fa-user-circle" style="color: #ecc94b; margin-right: 0.5rem;"></i>
                                <?= htmlspecialchars($a['utilisateur'] ?? 'Système') ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if(!empty($stats_par_jour)): ?>
    <script>
        const jours = <?= json_encode(array_column($stats_par_jour, 'jour')) ?>;
        const insertions = <?= json_encode(array_column($stats_par_jour, 'insertions')) ?>;
        const modifications = <?= json_encode(array_column($stats_par_jour, 'modifications')) ?>;
        const suppressions = <?= json_encode(array_column($stats_par_jour, 'suppressions')) ?>;

        const ctx = document.getElementById('activityChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: jours.map(jour => {
                    const date = new Date(jour);
                    return date.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit' });
                }),
                datasets: [
                    {
                        label: 'Insertions',
                        data: insertions,
                        backgroundColor: '#48bb78',
                        borderRadius: 5
                    },
                    {
                        label: 'Modifications',
                        data: modifications,
                        backgroundColor: '#ecc94b',
                        borderRadius: 5
                    },
                    {
                        label: 'Suppressions',
                        data: suppressions,
                        backgroundColor: '#f56565',
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>