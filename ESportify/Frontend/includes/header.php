<?php
$current_path = $_SERVER['PHP_SELF'];
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['role_id'] ?? null;

// Détection des chemins pour assets et navigation
if (strpos($current_path, '/admin/') !== false) {
    $assets_path = '../assets/';
    $context = 'admin';
} elseif (strpos($current_path, '/user/') !== false) {
    $assets_path = '../assets/';
    $context = 'user';
} else {
    // Pour les pages dans Frontend/public/
    $assets_path = '../assets/';  
    $context = 'public';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO essentiels -->
    <meta name="description" content="<?php echo $pageDescription ?? 'E-Sportify - Plateforme française de tournois e-sport'; ?>">
    <meta name="keywords" content="<?php echo $pageKeywords ?? 'esport, tournoi, gaming, compétition, france'; ?>">
    <meta name="author" content="E-Sportify">
    
    <!-- Open Graph (réseaux sociaux) -->
    <meta property="og:title" content="<?php echo $pageTitle ?? 'E-Sportify - Tournois E-Sport'; ?>">
    <meta property="og:description" content="<?php echo $pageDescription ?? 'Plateforme française de tournois e-sport'; ?>">
    <meta property="og:image" content="<?= $assets_path ?>images/og-esportify.jpg">
    <meta property="og:url" content="https://votre-domaine.com">
    <meta property="og:type" content="website">

    <!-- Chemins vers CSS et JS -->
    <link rel="stylesheet" href="<?= $assets_path ?>css/main.css">
    <script src="<?= $assets_path ?>js/scripts.js" defer></script>
    <title><?php echo $pageTitle ?? 'E-Sportify'; ?></title>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo-section">
                <?php if ($context === 'admin'): ?>
                    <a href="dashboard.php" class="logo-link">
                        <div class="logo">E</div>
                        <span class="site-title">E-Sportify Admin</span>
                    </a>
                <?php elseif ($context === 'user'): ?>
                    <a href="dashboard.php" class="logo-link">
                        <div class="logo">E</div>
                        <span class="site-title">E-Sportify</span>
                    </a>
                <?php else: ?>
                    <a href="index.php" class="logo-link">
                        <div class="logo">E</div>
                        <span class="site-title">E-Sportify</span>
                    </a>
                <?php endif; ?>
            </div>
            
            <nav>
                <ul>
                    <?php if ($context === 'admin' && $user_role === 4): ?>
                        <!-- Navigation Admin -->
                        <li><a href="dashboard.php">📊 Dashboard</a></li>
                        <li><a href="tournament_validation.php">🏆 Validation</a></li>
                        <li><a href="user_statut.php">👥 Utilisateurs</a></li>
                        <li><a href="organizer_requests.php">🔗 Demandes</a></li>
                        
                    <?php elseif ($context === 'user' && $is_logged_in): ?>
                        <!-- Navigation Utilisateur/Organisateur -->
                        <li><a href="dashboard.php" <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>📊 Dashboard</a></li>
                        <?php if ($user_role === 2): // Organisateur ?>
                            <li><a href="create_tournament.php" <?= basename($_SERVER['PHP_SELF']) == 'create_tournament.php' ? 'class="active"' : ''; ?>>➕ Créer</a></li>
                        <?php endif; ?>
                        <li><a href="../public/tournois.php">🏆 Tournois</a></li>
                        
                    <?php else: ?>
                        <!-- Navigation Publique -->
                        <li><a href="<?= $context === 'public' ? '' : '../public/' ?>tournois.php" <?= basename($_SERVER['PHP_SELF']) == 'tournois.php' ? 'class="active"' : ''; ?>>🏆 Tournois</a></li>
                        <li><a href="<?= $context === 'public' ? '' : '../public/' ?>contact.php" <?= basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'class="active"' : ''; ?>>📞 Contact</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            
            <div class="auth-nav">
                <?php if ($is_logged_in): ?>
                    <span>Bonjour, <?= htmlspecialchars($_SESSION['first_name']) ?></span>
                    <?php if ($context !== 'admin' && $user_role === 4): ?>
                        <a href="../admin/dashboard.php">👑 Admin</a>
                    <?php elseif ($context !== 'user' && ($user_role === 1 || $user_role === 2)): ?>
                        <a href="../user/dashboard.php">🎮 Dashboard</a>
                    <?php endif; ?>
                    <a href="<?= $context === 'public' ? '' : '../public/' ?>logout.php">🔓 Déconnexion</a>
                <?php else: ?>
                    <a href="<?= $context === 'public' ? '' : '../public/' ?>login.php">🔐 Connexion</a>
                    <a href="<?= $context === 'public' ? '' : '../public/' ?>register.php">📝 Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </header>