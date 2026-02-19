<?php
// tournament_details.php - Page publique - Détails d'un tournoi et inscription
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';

$tournament_id = $_GET['id'] ?? 0;

// Récupérer les détails du tournoi 
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name, u.first_name, u.last_name 
    FROM tournaments t 
    LEFT JOIN games g ON t.game_id = g.id 
    LEFT JOIN organizers o ON t.organizer_id = o.id
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE t.id = ? AND t.status IN ('open', 'ongoing', 'completed', 'draft', 'full', 'cancelled') 
");
$stmt->execute([$tournament_id]);
$tournament = $stmt->fetch();

if (!$tournament) {
    header('Location: tournois.php');
    exit;
}

// Vérifier si l'utilisateur est déjà inscrit
$is_registered = false;
$user_registration = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM registrations WHERE tournament_id = ? AND user_id = ?");
    $stmt->execute([$tournament_id, $_SESSION['user_id']]);
    $user_registration = $stmt->fetch();
    $is_registered = !empty($user_registration);
}

// Compter les inscriptions actuelles
$stmt = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE tournament_id = ? AND status IN ('confirmed', 'pending')");
$stmt->execute([$tournament_id]);
$current_registrations = $stmt->fetchColumn();

// Déterminer l'état d'affichage
$display_state = 'info'; // Par défaut

if ($tournament['status'] === 'ongoing') {
    $display_state = 'live';
} elseif (in_array($tournament['status'], ['open', 'full']) && 
            strtotime($tournament['registration_end']) > time()) {
    $display_state = 'registration';
}

// Données spécifiques selon l'état
$tournament_data = [
    'tournament' => $tournament,
    'is_registered' => $is_registered,
    'user_registration' => $user_registration,
    'current_registrations' => $current_registrations,
    'display_state' => $display_state
];

// État LIVE - récupérer données supplémentaires
if ($display_state === 'live') {
    // Stream info
    $stmt = $pdo->prepare("SELECT * FROM tournament_streams WHERE tournament_id = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$tournament_id]);
    $tournament_data['stream'] = $stmt->fetch();
    
    // Matchs en cours
    $stmt = $pdo->prepare("
        SELECT m.*, t1.name as team1_name, t2.name as team2_name 
        FROM matches m 
        LEFT JOIN teams t1 ON m.team1_id = t1.id 
        LEFT JOIN teams t2 ON m.team2_id = t2.id 
        WHERE m.tournament_id = ? AND m.status = 'ongoing'
        ORDER BY m.round_number, m.match_number
    ");
    $stmt->execute([$tournament_id]);
    $tournament_data['live_matches'] = $stmt->fetchAll();
    
    // Bracket complet
    $stmt = $pdo->prepare("
        SELECT m.*, t1.name as team1_name, t2.name as team2_name, tw.name as winner_name
        FROM matches m 
        LEFT JOIN teams t1 ON m.team1_id = t1.id 
        LEFT JOIN teams t2 ON m.team2_id = t2.id 
        LEFT JOIN teams tw ON m.winner_id = tw.id 
        WHERE m.tournament_id = ? 
        ORDER BY m.round_number, m.match_number
    ");
    $stmt->execute([$tournament_id]);
    $tournament_data['bracket'] = $stmt->fetchAll();
    
    // Équipes participantes
    $stmt = $pdo->prepare("
        SELECT DISTINCT t.*, u.username as captain_name
        FROM teams t
        JOIN registrations r ON r.team_id = t.id
        LEFT JOIN users u ON t.captain_id = u.id
        WHERE r.tournament_id = ? AND r.status = 'confirmed'
    ");
    $stmt->execute([$tournament_id]);
    $tournament_data['teams'] = $stmt->fetchAll();
}

// État REGISTRATION - logique d'inscription 
if ($display_state === 'registration') {

    $can_register = false;
    $registration_message = '';

    if (!isset($_SESSION['user_id'])) {
        $registration_message = 'Vous devez être connecté pour vous inscrire';
    } elseif ($tournament['status'] === 'draft') {
        $registration_message = '⏳ Ce tournoi est en attente de validation par un administrateur';
    } elseif ($tournament['status'] !== 'open') {
        switch($tournament['status']) {
            case 'full':
                $registration_message = '❌ Ce tournoi est complet';
                break;
            case 'ongoing':
                $registration_message = '🔥 Ce tournoi est déjà en cours';
                break;
            case 'completed':
                $registration_message = '🏆 Ce tournoi est terminé';
                break;
            case 'cancelled':
                $registration_message = '❌ Ce tournoi a été annulé';
                break;
            default:
                $registration_message = '❌ Les inscriptions ne sont pas ouvertes';
        }
    } else {
        // Vérification des dates et capacité
        $now = new DateTime();
        $reg_start = !empty($tournament['registration_start']) && $tournament['registration_start'] != '0000-00-00 00:00:00' 
            ? new DateTime($tournament['registration_start']) 
            : new DateTime();

        $reg_end = !empty($tournament['registration_end']) && $tournament['registration_end'] != '0000-00-00 00:00:00'
            ? new DateTime($tournament['registration_end']) 
            : new DateTime($tournament['tournament_start'] . ' -1 day');
            
        $tournament_start = new DateTime($tournament['tournament_start']);
        
        if ($now < $reg_start) {
            $registration_message = "🕐 Les inscriptions ouvrent le " . $reg_start->format('d/m/Y à H:i');
        } elseif ($now > $reg_end) {
            $registration_message = "⏰ Les inscriptions sont fermées depuis le " . $reg_end->format('d/m/Y à H:i');
        } elseif ($now > $tournament_start) {
            $registration_message = "⏰ Le tournoi a déjà commencé";
        } elseif ($current_registrations >= $tournament['max_teams']) {
            $registration_message = "❌ Tournoi complet (" . $tournament['max_teams'] . " équipes max)";
        } else {
            $can_register = true;
            $places_remaining = $tournament['max_teams'] - $current_registrations;
            $registration_message = "✅ Places disponibles : " . $places_remaining . "/" . $tournament['max_teams'];
        }
    }
    
    $tournament_data['can_register'] = $can_register;
    $tournament_data['registration_message'] = $registration_message;
    
    // Traitement de l'inscription 
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
        if (isset($_POST['register'])) {
            $team_name = trim($_POST['team_name']);
            $player_notes = trim($_POST['player_notes']);
            
            if (!$is_registered && $current_registrations < $tournament['max_teams']) {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO registrations (tournament_id, user_id, registration_type, status, notes) 
                        VALUES (?, ?, 'solo', 'confirmed', ?)
                    ");
                    $stmt->execute([$tournament_id, $_SESSION['user_id'], $team_name . ' - ' . $player_notes]);
                    $tournament_data['success'] = "✅ Inscription réussie ! Vous participez maintenant au tournoi.";
                    $is_registered = true;
                    $current_registrations++;
                } catch (Exception $e) {
                    $tournament_data['error'] = "Erreur lors de l'inscription : " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['unregister'])) {
            if ($is_registered) {
                $stmt = $pdo->prepare("UPDATE registrations SET status = 'cancelled' WHERE tournament_id = ? AND user_id = ?");
                $stmt->execute([$tournament_id, $_SESSION['user_id']]);
                $tournament_data['success'] = "Vous vous êtes désinscrit du tournoi.";
                $is_registered = false;
                $current_registrations--;
            }
        }
    }
}

$pageTitle = htmlspecialchars($tournament['name']) . " - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <div class="tournament-details">
            <!-- Header commun à tous les états -->
            <header class="tournament-header">
                <div class="tournament-badges">
                    <?php if ($tournament['status'] === 'ongoing'): ?>
                        <span class="badge-live">🔴 En direct</span>
                    <?php endif; ?>
                    <span class="badge-game"><?= htmlspecialchars($tournament['game_name']) ?></span>
                </div>
                
                <h1 class="tournament-title"><?= htmlspecialchars($tournament['name']) ?></h1>
                
                <?php if (!empty($tournament['description'])): ?>
                    <p class="tournament-description"><?= htmlspecialchars($tournament['description']) ?></p>
                <?php endif; ?>
                
                <div class="tournament-meta-icons">
                    <div class="meta-item">
                        <span class="icon">👥</span>
                        <span class="label">Équipes</span>
                        <span class="value"><?= $current_registrations ?>/<?= $tournament['max_teams'] ?></span>
                    </div>
                    <?php if (!empty($tournament['prize_pool'])): ?>
                        <div class="meta-item">
                            <span class="icon">💰</span>
                            <span class="label">Prize</span>
                            <span class="value"><?= htmlspecialchars($tournament['prize_pool']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <span class="icon">📅</span>
                        <span class="label">Date</span>
                        <span class="value"><?= date('d/m/Y', strtotime($tournament['tournament_start'])) ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="icon">🕐</span>
                        <span class="label">Heure</span>
                        <span class="value"><?= date('H:i', strtotime($tournament['tournament_start'])) ?></span>
                    </div>
                </div>
            </header>

            <!-- Messages d'alerte -->
            <?php if (isset($tournament_data['success'])): ?>
                <div class="alert alert-success"><?= $tournament_data['success'] ?></div>
            <?php endif; ?>

            <?php if (isset($tournament_data['error'])): ?>
                <div class="alert alert-error"><?= $tournament_data['error'] ?></div>
            <?php endif; ?>

            <!-- Contenu selon l'état -->
            <div class="tournament-content">
                <?php
                switch($display_state) {
                    case 'live':
                        include '../includes/tournament_live.php';
                        break;
                    case 'registration':
                        include '../includes/tournament_register.php';
                        break;
                    default:
                        include '../includes/tournament_info.php';
                        break;
                }
                ?>
            </div>
        </div>
        
        <div class="navigation-back">
            <a href="tournois.php" class="btn btn-secondary">⬅️ Retour à la liste des tournois</a>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>