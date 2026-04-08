<?php
require 'config.php';

session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}


function safe($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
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
        COALESCE(COUNT(*), 0) as total,
        COALESCE(SUM(type_operation = 'AJOUT'), 0) as nb_insert,
        COALESCE(SUM(type_operation = 'MODIFICATION'), 0) as nb_update,
        COALESCE(SUM(type_operation = 'SUPPRESSION'), 0) as nb_delete,
        COALESCE(COUNT(DISTINCT DATE(date_mise_a_jour)), 0) as nb_jours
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
    SELECT COALESCE(COUNT(*), 0)
    FROM audit_vente
    WHERE date_mise_a_jour >= NOW() - INTERVAL 1 DAY
")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Commerciale - Audit</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="styles css/style.css">
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <script src="sounds.js"></script>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <div class="page-title">
            <h1><i class="fas fa-history"></i> Audit des Ventes</h1>
            <p>Historique complet des opérations sur les ventes avec mise à jour automatique des stocks</p>
        </div>

        

        <!-- Graphique d'activité -->
        <?php if(!empty($stats_par_jour)): ?>
        <div class="chart-container">
            <h2><i class="fas fa-chart-bar"></i> Activité des 30 derniers jours</h2>
            <canvas id="activityChart" style="height: 400px;"></canvas>
        </div>
        <?php endif; ?>

        <!-- Filtres -->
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
                        <option value="SUPPRESSION_VENTE" <?= $type_filter == 'SUPPRESSION_VENTE' ? 'selected' : '' ?>>Suppressions de ventes</option>
                        <option value="SUPPRESSION_PRODUIT" <?= $type_filter == 'SUPPRESSION_PRODUIT' ? 'selected' : '' ?>>Suppressions de produits</option>
                        <option value="SUPPRESSION_CLIENT" <?= $type_filter == 'SUPPRESSION_CLIENT' ? 'selected' : '' ?>>Suppressions de clients</option>
                        <option value="SUPPRESSION_CLIENT_VENTES" <?= $type_filter == 'SUPPRESSION_CLIENT_VENTES' ? 'selected' : '' ?>>Ventes supprimées (client)</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Date début</label>
                    <input type="date" name="date_debut" value="<?= htmlspecialchars($date_debut ?? '') ?>">
                </div>

                <div class="filter-group">
                    <label>Date fin</label>
                    <input type="date" name="date_fin" value="<?= htmlspecialchars($date_fin ?? '') ?>">
                </div>

                <div class="filter-group">
                    <label>Recherche</label>
                    <input type="text" name="search" placeholder="Client, produit, utilisateur..." value="<?= htmlspecialchars($search ?? '') ?>">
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

        <!-- Tableau d'audit -->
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

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Client</th>
                            <th>Produit</th>
                            <th>Quantité</th>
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
                                        $type_op = $a['type_operation'] ?? '';
                                        
                                        if($type_op == 'AJOUT') {
                                            $badge_class = 'badge-insert';
                                            $icon = 'fa-plus-circle';
                                        } elseif($type_op == 'MODIFICATION') {
                                            $badge_class = 'badge-update';
                                            $icon = 'fa-edit';
                                        } elseif($type_op == 'SUPPRESSION') {
                                            $badge_class = 'badge-delete';
                                            $icon = 'fa-trash-alt';
                                        } elseif($type_op == 'SUPPRESSION_VENTE') {
                                            $badge_class = 'badge-delete';
                                            $icon = 'fa-trash-alt';
                                        } elseif($type_op == 'SUPPRESSION_PRODUIT') {
                                            $badge_class = 'badge-delete';
                                            $icon = 'fa-box';
                                        } elseif($type_op == 'SUPPRESSION_CLIENT') {
                                            $badge_class = 'badge-delete';
                                            $icon = 'fa-user-times';
                                        } elseif($type_op == 'SUPPRESSION_CLIENT_VENTES') {
                                            $badge_class = 'badge-delete';
                                            $icon = 'fa-trash-alt';
                                        } else {
                                            $badge_class = 'badge-delete';
                                            $icon = 'fa-trash-alt';
                                        }
                                    ?>
                                    <span class="badge <?= $badge_class ?>">
                                        <i class="fas <?= $icon ?>"></i>
                                        <?= safe($a['type_operation']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="date-cell">
                                        <span class="date-main">
                                            <?= date('d/m/Y', strtotime($a['date_mise_a_jour'] ?? 'now')) ?>
                                        </span>
                                        <span class="date-sub">
                                            <?= date('H:i:s', strtotime($a['date_mise_a_jour'] ?? 'now')) ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <i class="fas fa-user" style="color: #667eea; margin-right: 0.5rem;"></i>
                                    <?= safe($a['nom']) ?>
                                </td>
                                <td>
                                    <i class="fas fa-box" style="color: #48bb78; margin-right: 0.5rem;"></i>
                                    <?= safe($a['design']) ?>
                                </td>
                                <td>
                                    <?php 
                                        $type_op = $a['type_operation'] ?? '';
                                        if($type_op == 'MODIFICATION'): 
                                    ?>
                                        <span class="old-value"><?= safe($a['qtesortie_ancien']) ?></span>
                                        <i class="fas fa-arrow-right"></i>
                                        <span class="new-value"><?= safe($a['qtesortie_nouv']) ?></span>
                                    <?php elseif($type_op == 'AJOUT'): ?>
                                        <span class="new-value">+ <?= safe($a['qtesortie_nouv']) ?></span>
                                    <?php elseif($type_op == 'SUPPRESSION_VENTE'): ?>
                                        <span class="old-value">- <?= safe($a['qtesortie_ancien']) ?></span>
                                    <?php elseif($type_op == 'SUPPRESSION_PRODUIT'): ?>
                                        <span class="old-value">Produit supprimé</span>
                                    <?php elseif($type_op == 'SUPPRESSION_CLIENT'): ?>
                                        <span class="old-value">Client supprimé</span>
                                    <?php elseif($type_op == 'SUPPRESSION_CLIENT_VENTES'): ?>
                                        <span class="old-value">- <?= safe($a['qtesortie_ancien']) ?></span>
                                    <?php else: ?>
                                        <span class="old-value">- <?= safe($a['qtesortie_ancien']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <i class="fas fa-user-circle" style="color: #ecc94b; margin-right: 0.5rem;"></i>
                                    <?= safe($a['utilisateur'] ?? 'Système') ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Cartes de statistiques -->
        <div class="stats-grid" style="margin-top: 2rem;">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-database"></i>
                </div>
                <div class="stat-info">
                    <h3>Total opérations</h3>
                    <div class="number"><?= number_format($stats['total'], 0, ',', ' ') ?></div>
                    <div class="subtitle"><?= $stats['nb_jours'] ?> jours d'activité</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon insert">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Insertions</h3>
                    <div class="number"><?= number_format($stats['nb_insert'], 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total'] > 0): ?>
                            <?= round(($stats['nb_insert'] / $stats['total']) * 100, 1) ?>% du total
                        <?php else: ?>
                            0%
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
                    <div class="number"><?= number_format($stats['nb_update'], 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total'] > 0): ?>
                            <?= round(($stats['nb_update'] / $stats['total']) * 100, 1) ?>% du total
                        <?php else: ?>
                            0%
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon delete">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <div class="stat-info">
                    <h3>Suppressions</h3>
                    <div class="number"><?= number_format($stats['nb_delete'], 0, ',', ' ') ?></div>
                    <div class="subtitle">
                        <?php if($stats['total'] > 0): ?>
                            <?= round(($stats['nb_delete'] / $stats['total']) * 100, 1) ?>% du total
                        <?php else: ?>
                            0%
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>


    </div>

    <?php if(!empty($stats_par_jour)): ?>
    <script>
        const jours = <?= json_encode(array_reverse(array_column($stats_par_jour, 'jour'))) ?>;
        const insertions = <?= json_encode(array_reverse(array_column($stats_par_jour, 'insertions'))) ?>;
        const modifications = <?= json_encode(array_reverse(array_column($stats_par_jour, 'modifications'))) ?>;
        const suppressions = <?= json_encode(array_reverse(array_column($stats_par_jour, 'suppressions'))) ?>;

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
                        backgroundColor: 'rgba(72, 187, 120, 0.7)',
                        borderColor: '#48bb78',
                        borderWidth: 1,
                        borderRadius: 5
                    },
                    {
                        label: 'Modifications',
                        data: modifications,
                        backgroundColor: 'rgba(236, 201, 75, 0.7)',
                        borderColor: '#ecc94b',
                        borderWidth: 1,
                        borderRadius: 5
                    },
                    {
                        label: 'Suppressions',
                        data: suppressions,
                        backgroundColor: 'rgba(245, 101, 101, 0.7)',
                        borderColor: '#f56565',
                        borderWidth: 1,
                        borderRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.raw + ' opération(s)';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        },
                        title: {
                            display: true,
                            text: 'Nombre d\'opérations'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Date'
                        }
                    }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>