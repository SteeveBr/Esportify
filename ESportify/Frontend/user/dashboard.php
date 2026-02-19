<?php
// ESportify - Dashboard utilisateur
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireLogin(); // Nécessite d'être connecté
blockUserFromAdmin(); // Empêche les users d'accéder à l'admin

// Récupérer les inscriptions de l'utilisateur (participant)
$stmt = $pdo->prepare("
    SELECT 
        tr.id as registration_id,
        tr.tournament_id,
        tr.team_name,
        tr.status,
        tr.registration_date,
        t.name as tournament_name,
        t.tournament_start,
        t.tournament_end,
        t.prize_pool,
        t.max_teams,
        t.status as tournament_status,
        g.name as game_name,
        CONCAT(organizer.first_name, ' ', organizer.last_name) as organizer_name
    FROM tournament_registrations tr
    JOIN tournaments t ON tr.tournament_id = t.id
    JOIN games g ON t.game_id = g.id
    JOIN users organizer ON t.organizer_id = organizer.id
    WHERE tr.user_id = ? 
    ORDER BY tr.registration_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$my_registrations = $stmt->fetchAll();

// CALCUL DES STATISTIQUES POUR LE DASHBOARD
// Nombre total d'inscriptions
$total_registrations = count($my_registrations);

// Nombre de victoires (inscriptions confirmées avec tournoi terminé)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as victories
    FROM tournament_registrations tr
    JOIN tournaments t ON tr.tournament_id = t.id
    WHERE tr.user_id = ? AND tr.status = 'confirmed' AND t.status = 'completed'
");
$stmt->execute([$_SESSION['user_id']]);
$victories = $stmt->fetch()['victories'];

// Calculer le taux de victoire
$win_rate = $total_registrations > 0 ? round(($victories / $total_registrations) * 100) : 0;

// Gains totaux (simulation - à adapter selon votre base de données)
$total_earnings = $victories * 350; // Exemple: 350€ par victoire

// Statistiques ce mois
$stmt = $pdo->prepare("
    SELECT COUNT(*) as this_month
    FROM tournament_registrations
    WHERE user_id = ? AND MONTH(registration_date) = MONTH(CURRENT_DATE()) 
    AND YEAR(registration_date) = YEAR(CURRENT_DATE())
");
$stmt->execute([$_SESSION['user_id']]);
$registrations_this_month = $stmt->fetch()['this_month'];

// Activités récentes (dernières inscriptions/événements)
$stmt = $pdo->prepare("
    SELECT 
        tr.registration_date,
        t.name as tournament_name,
        g.name as game_name,
        tr.status
    FROM tournament_registrations tr
    JOIN tournaments t ON tr.tournament_id = t.id
    JOIN games g ON t.game_id = g.id
    WHERE tr.user_id = ?
    ORDER BY tr.registration_date DESC
    LIMIT 3
");
$stmt->execute([$_SESSION['user_id']]);
$recent_activities = $stmt->fetchAll();

$pageTitle = "Mon Dashboard - E-Sportify";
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
        
        <!-- Bouton de navigation entre dashboards (si organisateur) -->
        <?php if ($_SESSION['role_id'] == 2): ?>
        <div style="margin-bottom: var(--spacing-lg); display: flex; justify-content: space-between; align-items: center;">
            <h1 style="color: var(--text-primary); margin: 0;">Dashboard Joueur</h1>
            <a href="organizer_dashboard.php" class="btn btn-secondary">
                🎯 Dashboard Organisateur
            </a>
        </div>
        <?php endif; ?>
        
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
        </div>
        
        <!-- ONGLET 1: VUE D'ENSEMBLE -->
        <div class="tab-content active" id="overview-tab">
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card stat-purple">
                    <div class="stat-value"><?= $total_registrations ?></div>
                    <div class="stat-label">Tournois inscrits</div>
                    <div class="stat-sublabel">+<?= $registrations_this_month ?> ce mois-ci</div>
                </div>
                <div class="stat-card stat-green">
                    <div class="stat-value"><?= $victories ?></div>
                    <div class="stat-label">Victoires</div>
                    <div class="stat-sublabel">Tournois terminés</div>
                </div>
                <div class="stat-card stat-pink">
                    <div class="stat-value"><?= $win_rate ?>%</div>
                    <div class="stat-label">Taux de victoire</div>
                    <div class="stat-sublabel"><?= $total_registrations > 0 ? 'Basé sur ' . $total_registrations . ' tournois' : 'Aucun tournoi' ?></div>
                </div>
                <div class="stat-card stat-brown">
                    <div class="stat-value"><?= number_format($total_earnings, 0, ',', ' ') ?>€</div>
                    <div class="stat-label">Gains totaux</div>
                    <div class="stat-sublabel">Estimés</div>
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
                                            case 'pending': echo 'Inscription en attente'; break;
                                            case 'rejected': echo 'Inscription refusée'; break;
                                            default: echo 'Inscription au tournoi';
                                        }
                                        ?>
                                    </div>
                                    <div class="activity-subtitle"><?= htmlspecialchars($activity['tournament_name']) ?> - <?= htmlspecialchars($activity['game_name']) ?></div>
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
                                <div class="activity-subtitle">Inscrivez-vous à un tournoi pour commencer !</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Match terminé -->
            <div class="dashboard-section">
                <h2>Tournois terminés</h2>
                <div class="matches-list">
                    <?php
                    // Récupérer les tournois terminés
                    $stmt = $pdo->prepare("
                        SELECT 
                            t.name as tournament_name,
                            t.tournament_start,
                            tr.status,
                            g.name as game_name
                        FROM tournament_registrations tr
                        JOIN tournaments t ON tr.tournament_id = t.id
                        JOIN games g ON t.game_id = g.id
                        WHERE tr.user_id = ? AND t.status = 'completed'
                        ORDER BY t.tournament_start DESC
                        LIMIT 5
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $completed_tournaments = $stmt->fetchAll();
                    
                    if (!empty($completed_tournaments)):
                        foreach ($completed_tournaments as $match):
                    ?>
                        <div class="match-item">
                            <div class="match-date">
                                <?php
                                $date = new DateTime($match['tournament_start']);
                                $now = new DateTime();
                                $diff = $now->diff($date);
                                echo "Il y a " . $diff->d . " jours";
                                ?>
                            </div>
                            <div class="match-teams">
                                <span class="team-name"><?= htmlspecialchars($match['tournament_name']) ?></span>
                                <span class="match-score"><?= htmlspecialchars($match['game_name']) ?></span>
                            </div>
                            <span class="match-result <?= $match['status'] === 'confirmed' ? 'win' : 'loss' ?>">
                                <?= $match['status'] === 'confirmed' ? '✓' : '✗' ?>
                            </span>
                        </div>
                    <?php 
                        endforeach;
                    else:
                    ?>
                        <div class="match-item">
                            <div class="match-teams" style="flex: 1; justify-content: flex-start;">
                                <span class="team-name">Aucun tournoi terminé pour le moment</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- ONGLET 2: TOURNOIS -->
        <div class="tab-content" id="tournaments-tab">
            <?php 
            // Filtrer les inscriptions pour avoir les tournois uniques
            $registered_tournaments = [];
            foreach ($my_registrations as $reg) {
                if (!isset($registered_tournaments[$reg['tournament_id']])) {
                    $registered_tournaments[$reg['tournament_id']] = $reg;
                }
            }
            
            if (!empty($registered_tournaments)): 
            ?>
                <div class="tournaments-grid">
                    <?php foreach ($registered_tournaments as $tournament): ?>
                        <div class="tournament-card">
                            <div class="tournament-image" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); display: flex; align-items: center; justify-content: center;">
                                <span style="color:white;font-size:3rem;font-weight:bold;"><?= htmlspecialchars(substr($tournament['tournament_name'], 0, 1)) ?></span>
                                <span class="tournament-status-badge badge-<?= $tournament['status'] === 'confirmed' ? 'active' : 'warning' ?>">
                                    <?= $tournament['status'] === 'confirmed' ? 'Confirmé' : 'En attente' ?>
                                </span>
                            </div>
                            <div class="tournament-info">
                                <h3><?= htmlspecialchars($tournament['tournament_name']) ?></h3>
                                <div class="tournament-meta">
                                    <span>🎮 <?= htmlspecialchars($tournament['game_name']) ?></span>
                                    <span>📅 <?= date('d M', strtotime($tournament['tournament_start'])) ?> - <?= date('d M', strtotime($tournament['tournament_end'])) ?></span>
                                    <span>🏷️ Équipe: <?= htmlspecialchars($tournament['team_name']) ?></span>
                                </div>
                                <div class="tournament-prize">🏆 Prix: <?= number_format($tournament['prize_pool'] ?? 0, 0, ',', ' ') ?>€</div>
                                <div class="tournament-actions">
                                    <a href="../public/tournament_details.php?id=<?= $tournament['tournament_id'] ?>" class="btn btn-primary btn-small">Voir le tournoi</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-section">
                    <h2>Aucune inscription</h2>
                    <p style="color: var(--text-secondary); text-align: center; margin: var(--spacing-lg) 0;">
                        Vous n'êtes inscrit à aucun tournoi pour le moment.
                    </p>
                    <div style="text-align: center;">
                        <a href="../public/tournois.php" class="btn btn-primary">🏆 Découvrir les tournois</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- ONGLET 3: INSCRIPTIONS -->
        <div class="tab-content" id="registrations-tab">
            <?php if (!empty($my_registrations)): ?>
                <div class="registrations-list">
                    <?php foreach ($my_registrations as $registration): ?>
                        <div class="registration-item">
                            <div class="registration-header">
                                <h3><?= htmlspecialchars($registration['tournament_name']) ?></h3>
                                <span class="badge badge-<?= $registration['status'] === 'confirmed' ? 'success' : 'warning' ?>">
                                    <?php
                                    switch($registration['status']) {
                                        case 'confirmed': echo 'Confirmé'; break;
                                        case 'pending': echo 'En attente'; break;
                                        case 'rejected': echo 'Refusé'; break;
                                        case 'cancelled': echo 'Annulé'; break;
                                        default: echo ucfirst($registration['status']);
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="registration-meta">
                                <span>🎮 <?= htmlspecialchars($registration['game_name']) ?></span>
                                <span>📅 Inscrit le : <?= date('d M Y - H:i', strtotime($registration['registration_date'])) ?></span>
                                <span>🏷️ Équipe : <?= htmlspecialchars($registration['team_name']) ?></span>
                            </div>
                            <?php if ($registration['status'] === 'pending' || $registration['status'] === 'confirmed'): ?>
                                <a href="../public/tournament_details.php?id=<?= $registration['tournament_id'] ?>" class="btn btn-outline btn-full-width">Voir le tournoi</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-section">
                    <h2>Aucune inscription</h2>
                    <p style="color: var(--text-secondary); text-align: center; margin: var(--spacing-lg) 0;">
                        Vous n'êtes inscrit à aucun tournoi pour le moment.
                    </p>
                    <div style="text-align: center;">
                        <a href="../public/tournois.php" class="btn btn-primary">🏆 Voir les tournois disponibles</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="../assets/js/dashboard.js"></script>

<?php include '../includes/footer.php'; ?>