<!-- header.php -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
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
            <a href="dashboard.php">
                <img src="img/logo.svg" alt="Logo" class="logo-img">
                <span class="logo-text">Gestion Commerciale</span>
            </a>
        </div>
        <button class="menu-toggle" id="menuToggle">
            <i class="fas fa-bars"></i>
        </button>
        <nav id="mainNav">
            <a href="dashboard.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : '' ?>>
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="produit.php" <?= basename($_SERVER['PHP_SELF']) == 'produit.php' ? 'class="active"' : '' ?>>
                <i class="fas fa-box"></i> Produits
            </a>
            <a href="client.php" <?= basename($_SERVER['PHP_SELF']) == 'client.php' ? 'class="active"' : '' ?>>
                <i class="fas fa-users"></i> Clients
            </a>
            <a href="vente.php" <?= basename($_SERVER['PHP_SELF']) == 'vente.php' ? 'class="active"' : '' ?>>
                <i class="fas fa-shopping-cart"></i> Ventes
            </a>
            <a href="audit.php" <?= basename($_SERVER['PHP_SELF']) == 'audit.php' ? 'class="active"' : '' ?>>
                <i class="fas fa-chart-line"></i> Audit
            </a>
            <a href="logout.php" onclick="SoundManager.playLogout(); return true;" class="btn-logout">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </nav>
    </div>
</header>

<script>
    // Menu burger pour mobile
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.getElementById('menuToggle');
        const mainNav = document.getElementById('mainNav');
        
        if(menuToggle && mainNav) {
            menuToggle.addEventListener('click', function() {
                mainNav.classList.toggle('active');
                const icon = menuToggle.querySelector('i');
                if(mainNav.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
            
            mainNav.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', () => {
                    mainNav.classList.remove('active');
                    const icon = menuToggle.querySelector('i');
                    if(icon) {
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                    }
                });
            });
        }
    });
</script>