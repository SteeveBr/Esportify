<?php
// organizer_dashboard.php - Dashboard pour les organisateurs de tournois
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireLogin();
blockUserFromAdmin();

// Vérifier que l'utilisateur est bien organisateur
if ($_SESSION['role_id'] != 2) {
    header('Location: dashboard.php?error=Vous devez être organisateur pour accéder à cette page');
    exit;
}

// === RÉCUPÉRATION DES DONNÉES ORGANISATEUR ===

// Récupérer les tournois créés par l'organisateur
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name 
    FROM tournaments t 
    LEFT JOIN games g ON t.game_id = g.id 
    WHERE t.organizer_id = ? 
    ORDER BY t.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$my_tournaments = $stmt->fetchAll();

// Récupérer toutes les inscriptions en attente pour les tournois de l'organisateur
$stmt = $pdo->prepare("
    SELECT 
        tr.id,
        tr.tournament_id,
        tr.registration_type,
        tm.name as team_name,
        tr.status,
        tr.registration_date,
        tr.notes as player_notes,
        t.name as tournament_name,
        t.tournament_start,
        u.first_name,
        u.last_name,
        u.email,
        u.username,
        g.name as game_name
    FROM registrations tr
    JOIN tournaments t ON tr.tournament_id = t.id
    JOIN users u ON tr.user_id = u.id
    JOIN games g ON t.game_id = g.id
    LEFT JOIN teams tm ON tr.team_id = tm.id
    WHERE t.organizer_id = ? AND tr.status = 'pending'
    ORDER BY tr.registration_date ASC
");
$stmt->execute([$_SESSION['user_id']]);
$pending_registrations = $stmt->fetchAll();

// === CALCUL DES STATISTIQUES ORGANISATEUR ===

// Nombre total de tournois créés
$total_tournaments = count($my_tournaments);

// Nombre de tournois actifs (open)
$active_tournaments = count(array_filter($my_tournaments, fn($t) => $t['status'] === 'open'));

// Nombre total de participants (inscriptions confirmées)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_participants
    FROM registrations tr
    JOIN tournaments t ON tr.tournament_id = t.id
    WHERE t.organizer_id = ? AND tr.status = 'confirmed'
");
$stmt->execute([$_SESSION['user_id']]);
$total_participants = $stmt->fetch()['total_participants'];

// Nombre d'inscriptions en attente
$pending_count = count($pending_registrations);

// Tournois complétés
$completed_tournaments = count(array_filter($my_tournaments, fn($t) => $t['status'] === 'completed'));

// Activités récentes (dernières inscriptions/actions)
$stmt = $pdo->prepare("
    SELECT 
        tr.registration_date,
        tr.status,
        t.name as tournament_name,
        u.username,
        g.name as game_name
    FROM registrations tr
    JOIN tournaments t ON tr.tournament_id = t.id
    JOIN users u ON tr.user_id = u.id
    JOIN games g ON t.game_id = g.id
    WHERE t.organizer_id = ?
    ORDER BY tr.registration_date DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_activities = $stmt->fetchAll();

$pageTitle = "Dashboard Organisateur - E-Sportify";
include '../includes/header.php';
?>

<main class="dashboard-page">
    <div class="container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($_SESSION['success']) ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>
        
        <!-- Bouton de navigation entre dashboards -->
        <div style="margin-bottom: var(--spacing-lg); display: flex; justify-content: space-between; align-items: center;">
            <h1 style="color: var(--text-primary); margin: 0;">Dashboard Organisateur</h1>
            <a href="dashboard.php" class="btn btn-secondary">
                🎮 Dashboard Joueur
            </a>
        </div>
        
        <!-- Navigation par onglets -->
        <div class="dashboard-tabs">
            <button class="tab-button active" onclick="switchTab('overview')" data-tab="overview">
                Vue d'ensemble
            </button>
            <button class="tab-button" onclick="switchTab('tournaments')" data-tab="tournaments">
                Tournois
            </button>
            <button class="tab-button" onclick="switchTab('registrations')" data-tab="registrations">
                Inscriptions
            </button>
        </div>
        
        <!-- ONGLET 1: VUE D'ENSEMBLE -->
        <div class="tab-content active" id="overview-tab">
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card stat-purple">
                    <div class="stat-value"><?= $total_tournaments ?></div>
                    <div class="stat-label">Tournois créés</div>
                    <div class="stat-sublabel"><?= $completed_tournaments ?> terminés</div>
                </div>
                <div class="stat-card stat-green">
                    <div class="stat-value"><?= $total_participants ?></div>
                    <div class="stat-label">Total participants</div>
                    <div class="stat-sublabel">Inscrits confirmés</div>
                </div>
                <div class="stat-card stat-pink">
                    <div class="stat-value"><?= $pending_count ?></div>
                    <div class="stat-label">Inscriptions en attente</div>
                    <div class="stat-sublabel">À traiter</div>
                </div>
                <div class="stat-card stat-brown">
                    <div class="stat-value"><?= $active_tournaments ?></div>
                    <div class="stat-label">Tournois actifs</div>
                    <div class="stat-sublabel">En cours</div>
                </div>
            </div>
            
            <!-- Activités récentes -->
            <div class="dashboard-section">
                <h2>Activités récentes</h2>
                <div class="activities-list">
                    <?php if (!empty($recent_activities)): ?>
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <?php 
                                    switch($activity['status']) {
                                        case 'confirmed': echo '✅'; break;
                                        case 'pending': echo '⏳'; break;
                                        case 'rejected': echo '❌'; break;
                                        default: echo '🎮';
                                    }
                                    ?>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">
                                        <?php 
                                        switch($activity['status']) {
                                            case 'confirmed': echo 'Inscription confirmée'; break;
                                            case 'pending': echo 'Nouvelle inscription'; break;
                                            case 'rejected': echo 'Inscription refusée'; break;
                                            default: echo 'Inscription';
                                        }
                                        ?>
                                    </div>
                                    <div class="activity-subtitle">
                                        <?= htmlspecialchars($activity['username']) ?> - <?= htmlspecialchars($activity['tournament_name']) ?>
                                    </div>
                                </div>
                                <div class="activity-time">
                                    <?php
                                    $date = new DateTime($activity['registration_date']);
                                    $now = new DateTime();
                                    $diff = $now->diff($date);
                                    
                                    if ($diff->d == 0) {
                                        echo "Aujourd'hui";
                                    } elseif ($diff->d == 1) {
                                        echo "Il y a 1 jour";
                                    } else {
                                        echo "Il y a " . $diff->d . " jours";
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="activity-item">
                            <div class="activity-icon">📭</div>
                            <div class="activity-content">
                                <div class="activity-title">Aucune activité récente</div>
                                <div class="activity-subtitle">Les inscriptions apparaîtront ici</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- ONGLET 2: TOURNOIS -->
        <div class="tab-content" id="tournaments-tab">
            <?php if (!empty($my_tournaments)): ?>
                <div class="tournaments-grid">
                    <?php foreach ($my_tournaments as $tournament): ?>
                        <div class="tournament-card">
                            <div class="tournament-image" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center;">
                                <span style="color:white;font-size:3rem;font-weight:bold;"><?= htmlspecialchars(substr($tournament['name'], 0, 1)) ?></span>
                                <span class="tournament-status-badge badge-<?= $tournament['status'] === 'open' ? 'active' : 'inactive' ?>">
                                    <?php 
                                    switch($tournament['status']) {
                                        case 'draft': echo 'Brouillon'; break;
                                        case 'open': echo 'Actif'; break;
                                        case 'full': echo 'Complet'; break;
                                        case 'ongoing': echo 'En cours'; break;
                                        case 'completed': echo 'Terminé'; break;
                                        case 'cancelled': echo 'Annulé'; break;
                                        default: echo ucfirst($tournament['status']);
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="tournament-info">
                                <h3><?= htmlspecialchars($tournament['name']) ?></h3>
                                <div class="tournament-meta">
                                    <span>🎮 <?= htmlspecialchars($tournament['game_name']) ?></span>
                                    <span>📅 <?= date('d M', strtotime($tournament['tournament_start'])) ?> - <?= date('d M', strtotime($tournament['tournament_end'])) ?></span>
                                    <?php
                                    // Compter les inscrits
                                    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE tournament_id = ? AND status = 'confirmed'");
                                    $stmt_count->execute([$tournament['id']]);
                                    $registered = $stmt_count->fetchColumn();
                                    ?>
                                    <span>👥 <?= $registered ?>/<?= $tournament['max_teams'] ?> inscrits</span>
                                </div>
                                <div class="tournament-prize">🏆 Prix: <?= number_format($tournament['prize_pool'] ?? 0, 0, ',', ' ') ?>€</div>
                                <div class="tournament-actions">
                                    <?php if (in_array($tournament['status'], ['draft', 'open'])): ?>
                                        <a href="manage_tournament.php?id=<?= $tournament['id'] ?>" class="btn btn-primary btn-small">Gérer</a>
                                    <?php endif; ?>
                                    <?php if ($tournament['status'] === 'open'): ?>
                                        <a href="../public/tournament_register.php?id=<?= $tournament['id'] ?>" class="btn btn-outline btn-small">Inscrire</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-section">
                    <h2>Aucun tournoi créé</h2>
                    <p style="color: var(--text-secondary); text-align: center; margin: var(--spacing-lg) 0;">
                        Vous n'avez pas encore créé de tournoi.
                    </p>
                    <div style="text-align: center;">
                        <a href="create_tournament.php" class="btn btn-primary">➕ Créer mon premier tournoi</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- ONGLET 3: INSCRIPTIONS EN ATTENTE -->
        <div class="tab-content" id="registrations-tab">
            <?php if (!empty($pending_registrations)): ?>
                <div class="registrations-list">
                    <?php foreach ($pending_registrations as $registration): ?>
                        <div class="registration-item organizer-registration">
                            <div class="registration-header">
                                <div>
                                    <h3><?= htmlspecialchars($registration['username']) ?></h3>
                                    <p style="color: var(--text-secondary); font-size: 0.875rem; margin: 0;">
                                        <?= htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']) ?>
                                    </p>
                                </div>
                                <span class="badge badge-warning">En attente</span>
                            </div>
                            <div class="registration-details-organizer">
                                <div class="detail-row">
                                    <span class="detail-label">Tournoi :</span>
                                    <span class="detail-value"><?= htmlspecialchars($registration['tournament_name']) ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Jeu :</span>
                                    <span class="detail-value"><?= htmlspecialchars($registration['game_name']) ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Équipe :</span>
                                    <span class="detail-value"><?= htmlspecialchars($registration['team_name']) ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">Inscrit le :</span>
                                    <span class="detail-value"><?= date('d M Y - H:i', strtotime($registration['registration_date'])) ?></span>
                                </div>
                            </div>
                            <div class="registration-actions" style="display: flex; gap: var(--spacing-sm);">
                                <form method="POST" action="process_registration_action.php" style="flex: 1;">
                                    <input type="hidden" name="registration_id" value="<?= $registration['id'] ?>">
                                    <input type="hidden" name="action" value="confirm">
                                    <button type="submit" class="btn btn-success" style="width: 100%;" 
                                            onclick="return confirm('Approuver cette inscription ?')">
                                        ✅ Approuver
                                    </button>
                                </form>
                                <button class="btn btn-outline" onclick="viewDetails(<?= $registration['id'] ?>)">
                                    👁️ Voir
                                </button>
                            </div>
                            
                            <!-- Détails cachés -->
                            <div id="details-<?= $registration['id'] ?>" class="registration-extra-details" style="display: none;">
                                <div class="detail-section">
                                    <h4>Informations complémentaires</h4>
                                    <p><strong>Email :</strong> <?= htmlspecialchars($registration['email']) ?></p>
                                    <?php if (!empty($registration['player_notes'])): ?>
                                        <p><strong>Notes du joueur :</strong></p>
                                        <div class="player-notes"><?= nl2br(htmlspecialchars($registration['player_notes'])) ?></div>
                                    <?php endif; ?>
                                </div>
                                <form method="POST" action="process_registration_action.php" style="margin-top: var(--spacing-md);">
                                    <input type="hidden" name="registration_id" value="<?= $registration['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-danger" style="width: 100%;" 
                                            onclick="return confirm('Refuser cette inscription ?')">
                                        ❌ Refuser
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-section">
                    <h2>Aucune inscription en attente</h2>
                    <p style="color: var(--text-secondary); text-align: center; margin: var(--spacing-lg) 0;">
                        Toutes les inscriptions ont été traitées.
                    </p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Bouton créer tournoi -->
        <div class="dashboard-actions" style="margin-top: 2rem; text-align: center;">
            <a href="create_tournament.php" class="btn btn-primary">
                ➕ Créer un nouveau tournoi
            </a>
        </div>
    </div>
</main>

<script src="../assets/js/dashboard.js"></script>
<script>
// Fonction pour afficher/masquer les détails d'une inscription
function viewDetails(registrationId) {
    const detailsDiv = document.getElementById('details-' + registrationId);
    if (detailsDiv.style.display === 'none') {
        detailsDiv.style.display = 'block';
    } else {
        detailsDiv.style.display = 'none';
    }
}
</script>

<?php include '../includes/footer.php'; ?>
