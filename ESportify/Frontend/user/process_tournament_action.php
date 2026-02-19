<?php
/**
 * process_tournament_action.php
 * Traite les actions sur un tournoi (démarrer, annuler, etc.)
 */

require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: organizer_dashboard.php');
    exit;
}

$tournament_id = $_POST['tournament_id'] ?? 0;
$action = $_POST['action'] ?? '';

if (!$tournament_id || !$action) {
    $_SESSION['error'] = 'Données manquantes';
    header('Location: organizer_dashboard.php');
    exit;
}

try {
    // Vérifier que l'utilisateur est bien l'organisateur
    $stmt = $pdo->prepare("
        SELECT t.*
        FROM tournaments t
        WHERE t.id = ?
    ");
    $stmt->execute([$tournament_id]);
    $tournament = $stmt->fetch();

    if (!$tournament) {
        $_SESSION['error'] = 'Tournoi introuvable';
        header('Location: organizer_dashboard.php');
        exit;
    }

    if ($tournament['organizer_id'] != $_SESSION['user_id']) {
        $_SESSION['error'] = 'Vous n\'êtes pas autorisé à modifier ce tournoi';
        header('Location: organizer_dashboard.php');
        exit;
    }

    // Traiter l'action
    switch ($action) {
        case 'start':
            // Vérifier que le tournoi est ouvert
            if ($tournament['status'] !== 'open') {
                $_SESSION['error'] = 'Le tournoi n\'est pas ouvert aux inscriptions';
                header('Location: manage_tournament.php?id=' . $tournament_id);
                exit;
            }

            // Vérifier qu'il y a au moins 2 équipes inscrites
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM registrations 
                WHERE tournament_id = ? AND status = 'confirmed'
            ");
            $stmt->execute([$tournament_id]);
            $confirmed_teams = $stmt->fetchColumn();

            if ($confirmed_teams < 2) {
                $_SESSION['error'] = 'Il faut au moins 2 équipes confirmées pour démarrer le tournoi';
                header('Location: manage_tournament.php?id=' . $tournament_id);
                exit;
            }

            // Démarrer le tournoi
            $stmt = $pdo->prepare("UPDATE tournaments SET status = 'ongoing' WHERE id = ?");
            $stmt->execute([$tournament_id]);

            $_SESSION['success'] = 'Le tournoi a été démarré avec succès !';
            break;

        case 'complete':
            // Terminer le tournoi
            $stmt = $pdo->prepare("UPDATE tournaments SET status = 'completed' WHERE id = ?");
            $stmt->execute([$tournament_id]);

            $_SESSION['success'] = 'Le tournoi a été marqué comme terminé';
            break;

        case 'cancel':
            // Annuler le tournoi
            $stmt = $pdo->prepare("UPDATE tournaments SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$tournament_id]);

            $_SESSION['success'] = 'Le tournoi a été annulé';
            break;

        default:
            $_SESSION['error'] = 'Action inconnue';
            break;
    }

} catch (PDOException $e) {
    error_log("Erreur process_tournament_action: " . $e->getMessage());
    $_SESSION['error'] = 'Une erreur est survenue';
}

header('Location: manage_tournament.php?id=' . $tournament_id);
exit;
