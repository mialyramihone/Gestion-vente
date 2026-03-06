<?php
require 'config.php';
session_start();
if(!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true){
    header("Location: index.php");
    exit();
}

$stats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM client) as total_clients,
        (SELECT COUNT(*) FROM produit) as total_produits,
        (SELECT COUNT(*) FROM vente) as total_ventes,
        (SELECT SUM(qtesortie) FROM vente) as produits_vendus,
        (SELECT SUM(stock) FROM produit) as stock_total,
        (SELECT COUNT(*) FROM produit WHERE stock = 0) as rupture_stock,
        (SELECT COUNT(*) FROM produit WHERE stock < 10) as stock_faible
")->fetch(PDO::FETCH_ASSOC);



$top_produits = $pdo->query("
    SELECT p.design, SUM(v.qtesortie) as total
    FROM vente v
    JOIN produit p ON v.n_produit = p.n_produit
    GROUP BY v.n_produit
    ORDER BY total DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$dernieres_ventes = $pdo->query("
    SELECT v.n_vente, c.nom as client, p.design as produit, v.qtesortie
    FROM vente v
    JOIN client c ON v.n_client = c.n_client
    JOIN produit p ON v.n_produit = p.n_produit
    ORDER BY v.n_vente DESC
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

    <style>
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            transition: transform 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--gray-200);
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .card-title {
            font-size: 1.1rem;
            color: var(--gray-600);
        }

        .card-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--gray-800);
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: var(--gray-200);
            border-radius: 5px;
            margin-top: 1rem;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success-color), var(--primary-color));
            border-radius: 5px;
            transition: width 0.3s ease;
        }

        .alert-card {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .alert-card.warning {
            background: #f8d7da;
            border-left-color: #dc3545;
        }

        .alert-card i {
            font-size: 1.2rem;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }

        .quick-action-btn {
            background: white;
            border: none;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: var(--shadow-md);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-700);
            text-decoration: none;
            text-align: center;
        }

        .quick-action-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            background: var(--primary-color);
            color: white;
        }

        .quick-action-btn i {
            font-size: 1.5rem;
        }

        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .list-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: var(--gray-100);
            border-radius: 10px;
            transition: transform 0.2s ease;
        }

        .list-item:hover {
            transform: translateX(5px);
            background: var(--gray-200);
        }

        .rank-badge {
            width: 30px;
            height: 30px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .product-name {
            flex: 1;
            font-weight: 500;
        }

        .product-sold {
            font-weight: 600;
            color: var(--success-color);
        }

        .client-name {
            font-weight: 600;
        }

        .product-detail {
            font-size: 0.85rem;
            color: var(--gray-600);
        }

        .quantity-badge {
            font-weight: 600;
            color: var(--primary-color);
        }

        @media (max-width: 768px) {
            .two-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <?php if(isset($_GET['login']) && $_GET['login'] == 'success'): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                if(typeof SoundManager !== 'undefined') {
                    SoundManager.playLogin();
                    
                    const notif = document.createElement('div');
                    notif.className = 'alert success';
                    notif.innerHTML = '<i class="fas fa-check-circle"></i> Connexion réussie ! Bienvenue ' + '<?= $username ?>';
                    notif.style.position = 'fixed';
                    notif.style.top = '20px';
                    notif.style.right = '20px';
                    notif.style.zIndex = '9999';
                    notif.style.animation = 'slideIn 0.3s ease';
                    notif.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
                    document.body.appendChild(notif);
                    
                    setTimeout(() => notif.remove(), 3000);
                }
            }, 300); 
        });
    </script>
    <?php endif; ?>

    <header>
        <div class="header-content">
            <div class="logo">
                <h1>Gestion Commerciale</h1>
            </div>
            <nav>
                <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="produit.php"><i class="fas fa-box"></i> Produits</a>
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
            <h1><i class="fas fa-home"></i> Tableau de Bord</h1>
            <p>Vue d'ensemble de votre activité commerciale</p>
        </div>

        <?php if($stats['rupture_stock'] > 0): ?>
            <div class="alert-card warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong><?= $stats['rupture_stock'] ?> produit(s)</strong> en rupture de stock !
            </div>
        <?php endif; ?>

        <?php if($stats['stock_faible'] > 0): ?>
            <div class="alert-card">
                <i class="fas fa-exclamation-circle"></i>
                <strong><?= $stats['stock_faible'] ?> produit(s)</strong> ont un stock faible (< 10 unités)
            </div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <div class="card-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="card-title">Total Clients</div>
                        <div class="card-value"><?= $stats['total_clients'] ?></div>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 100%"></div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div class="card-icon" style="background: linear-gradient(135deg, #48bb78, #38a169);">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div>
                        <div class="card-title">Total Produits</div>
                        <div class="card-value"><?= $stats['total_produits'] ?></div>
                    </div>
                </div>
                <div class="progress-bar">
                    <?php 
                    $produits_disponibles = $stats['total_produits'] - $stats['rupture_stock'];
                    $pourcentage = $stats['total_produits'] > 0 ? ($produits_disponibles / $stats['total_produits']) * 100 : 0;
                    ?>
                    <div class="progress-fill" style="width: <?= $pourcentage ?>%"></div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div class="card-icon" style="background: linear-gradient(135deg, #ecc94b, #d69e2e);">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div>
                        <div class="card-title">Total Ventes</div>
                        <div class="card-value"><?= $stats['total_ventes'] ?></div>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 100%"></div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div class="card-icon" style="background: linear-gradient(135deg, #f56565, #e53e3e);">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <div>
                        <div class="card-title">Stock Total</div>
                        <div class="card-value"><?= number_format($stats['stock_total']) ?></div>
                    </div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 100%"></div>
                </div>
            </div>
        </div>

        

        <div class="two-columns">
            <div class="dashboard-card">
                <h3 style="margin-bottom: 1rem;">
                    <i class="fas fa-star" style="color: #ecc94b;"></i> 
                    Top 5 des produits les plus vendus
                </h3>
                <?php if(empty($top_produits)): ?>
                    <p style="text-align: center; color: var(--gray-500); padding: 2rem;">
                        <i class="fas fa-box-open"></i><br>
                        Aucune vente enregistrée
                    </p>
                <?php else: ?>
                    <?php foreach($top_produits as $index => $p): ?>
                        <div class="list-item">
                            <span class="rank-badge">#<?= $index + 1 ?></span>
                            <span class="product-name"><?= htmlspecialchars($p['design']) ?></span>
                            <span class="product-sold"><?= $p['total'] ?> vendus</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="dashboard-card">
                <h3 style="margin-bottom: 1rem;">
                    <i class="fas fa-clock"></i> 
                    Dernières ventes
                </h3>
                <?php if(empty($dernieres_ventes)): ?>
                    <p style="text-align: center; color: var(--gray-500); padding: 2rem;">
                        <i class="fas fa-shopping-cart"></i><br>
                        Aucune vente récente
                    </p>
                <?php else: ?>
                    <?php foreach($dernieres_ventes as $v): ?>
                        <div class="list-item">
                            <i class="fas fa-shopping-cart" style="color: var(--primary-color);"></i>
                            <div style="flex: 1;">
                                <div class="client-name"><?= htmlspecialchars($v['client']) ?></div>
                                <div class="product-detail"><?= htmlspecialchars($v['produit']) ?></div>
                            </div>
                            <span class="quantity-badge"><?= $v['qtesortie'] ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

  

        <script>
    // Son de déconnexion
    document.getElementById('logout-btn')?.addEventListener('click', function(e) {
        e.preventDefault();
        SoundManager.playLogout();
        
        // Petit délai pour entendre le son avant la redirection
        setTimeout(() => {
            window.location.href = this.href;
        }, 300);
    });
    </script>

</body>
</html>