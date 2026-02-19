<?php
/* filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\admin\dashboard.php */

require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireRole(4); // Nécessite le rôle admin

// STATISTIQUES ACTIONABLES UNIQUEMENT
try {
    // Demandes organisateur en attente
    $stmt = $pdo->query("SELECT COUNT(*) FROM organizer_requests WHERE status = 'pending'");
    $pending_organizer_requests = $stmt->fetchColumn();
    
    // Utilisateurs nécessitant modération (exemple: comptes signalés, nouveaux comptes)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending' OR status IS NULL");
    $pending_users = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $pending_organizer_requests = $pending_users = 0;
}

// Total actions en attente
$total_pending = $pending_organizer_requests + $pending_users;

$pageTitle = "Dashboard Admin - E-Sportify";
include '../includes/header.php';

if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($_SESSION['success']) ?>
    </div>
    <?php unset($_SESSION['success']); // Nettoyer le message ?>
<?php endif; ?>

<main class="admin-dashboard">
    <div class="container">
        <div class="dashboard-header">
            <h1>👑 Administration E-Sportify</h1>
            <p>Bienvenue, <strong><?= htmlspecialchars($_SESSION['first_name']) ?></strong></p>
            
            <?php if ($total_pending > 0): ?>
                <div class="urgent-summary">
                    🚨 <strong><?= $total_pending ?> action(s) requise(s)</strong>
                </div>
            <?php else: ?>
                <div class="all-clear">
                    ✅ Aucune action en attente
                </div>
            <?php endif; ?>
        </div>
        
        <!-- ACTIONS PRINCIPALES - SIMPLIFIÉES -->
        <div class="admin-actions-grid">
            <!-- Demandes Organisateur -->
            <div class="action-tile <?= $pending_organizer_requests > 0 ? 'urgent' : '' ?>">
                <div class="tile-header">
                    <div class="tile-icon">🔗</div>
                    <h3>Organisateurs</h3>
                    <?php if ($pending_organizer_requests > 0): ?>
                        <div class="pending-badge"><?= $pending_organizer_requests ?></div>
                    <?php endif; ?>
                </div>
                <p>Traiter les demandes de rôle</p>
                <a href="organizer_requests.php" class="btn <?= $pending_organizer_requests > 0 ? 'btn-urgent' : 'btn-secondary' ?>">
                    <?= $pending_organizer_requests > 0 ? 'Traiter maintenant' : 'Voir toutes' ?>
                </a>
            </div>

            <!-- Gestion Utilisateurs -->
            <div class="action-tile <?= $pending_users > 0 ? 'urgent' : '' ?>">
                <div class="tile-header">
                    <div class="tile-icon">👥</div>
                    <h3>Utilisateurs</h3>
                    <?php if ($pending_users > 0): ?>
                        <div class="pending-badge"><?= $pending_users ?></div>
                    <?php endif; ?>
                </div>
                <p>Modérer les comptes</p>
                <a href="user_statut.php" class="btn <?= $pending_users > 0 ? 'btn-urgent' : 'btn-secondary' ?>">
                    <?= $pending_users > 0 ? 'Modérer maintenant' : 'Gérer' ?>
                </a>
            </div>

            <!-- Navigation Rapide -->
            <div class="action-tile navigation">
                <div class="tile-header">
                    <div class="tile-icon">🎮</div>
                    <h3>Site Public</h3>
                </div>
                <p>Accès rapide aux pages</p>
                <div class="nav-buttons">
                    <a href="../public/tournois.php" class="btn btn-outline btn-small">Tournois</a>
                    <a href="../user/create_tournament.php" class="btn btn-outline btn-small">Créer</a>
                </div>
            </div>
        </div>

        <!-- LIENS RAPIDES -->
        <div class="quick-links">
            <a href="../public/logout.php" class="btn btn-danger">🔓 Déconnexion</a>
            <a href="../public/index.php" class="btn btn-secondary">🏠 Accueil</a>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>