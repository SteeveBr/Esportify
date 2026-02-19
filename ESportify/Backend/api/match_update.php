<?php
/**
 * match_update.php
 * Met à jour les scores et le statut d'un match
 */

require_once '../includes/config.php';
session_start();

header('Content-Type: application/json');

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

// Récupérer les données POST
$data = json_decode(file_get_contents('php://input'), true);
$match_id = $data['match_id'] ?? 0;
$score_team1 = $data['score_team1'] ?? 0;
$score_team2 = $data['score_team2'] ?? 0;
$status = $data['status'] ?? 'pending';

// Validation
if (!$match_id) {
    echo json_encode(['success' => false, 'error' => 'ID de match manquant']);
    exit;
}

$valid_statuses = ['pending', 'ongoing', 'completed', 'forfeit'];
if (!in_array($status, $valid_statuses)) {
    echo json_encode(['success' => false, 'error' => 'Statut invalide']);
    exit;
}

try {
    // Récupérer le match et vérifier les permissions
    $stmt = $pdo->prepare("
        SELECT m.*, t.id as tournament_id, t.organizer_id
        FROM matches m
        JOIN tournaments t ON m.tournament_id = t.id
        WHERE m.id = ?
    ");
    $stmt->execute([$match_id]);
    $match = $stmt->fetch();

    if (!$match) {
        echo json_encode(['success' => false, 'error' => 'Match introuvable']);
        exit;
    }

    // Vérifier que l'utilisateur est bien l'organisateur
    if ($match['organizer_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'Vous n\'êtes pas autorisé à modifier ce match']);
        exit;
    }

    // Déterminer le gagnant si le match est terminé
    $winner_id = null;
    if ($status === 'completed') {
        if ($score_team1 > $score_team2) {
            $winner_id = $match['team1_id'];
        } elseif ($score_team2 > $score_team1) {
            $winner_id = $match['team2_id'];
        }
        // Si égalité, winner_id reste null
    }

    // Mettre à jour le match
    $stmt = $pdo->prepare("
        UPDATE matches 
        SET score_team1 = ?, 
            score_team2 = ?, 
            status = ?,
            winner_id = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $score_team1,
        $score_team2,
        $status,
        $winner_id,
        $match_id
    ]);

    // Si le match est terminé, mettre à jour le prochain match (si bracket)
    if ($status === 'completed' && $winner_id) {
        // Trouver si ce match alimente un match suivant
        // Dans un bracket simple, le match N du round R alimente le match ceil(N/2) du round R+1
        $next_round = $match['round_number'] + 1;
        $next_match_number = ceil($match['match_number'] / 2);

        $stmt = $pdo->prepare("
            SELECT id, team1_id, team2_id 
            FROM matches 
            WHERE tournament_id = ? 
              AND round_number = ? 
              AND match_number = ?
        ");
        $stmt->execute([$match['tournament_id'], $next_round, $next_match_number]);
        $next_match = $stmt->fetch();

        if ($next_match) {
            // Déterminer si le gagnant va dans team1 ou team2 du prochain match
            // Si le match actuel est impair, le gagnant va dans team1, sinon dans team2
            if ($match['match_number'] % 2 == 1) {
                $stmt = $pdo->prepare("UPDATE matches SET team1_id = ? WHERE id = ?");
                $stmt->execute([$winner_id, $next_match['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE matches SET team2_id = ? WHERE id = ?");
                $stmt->execute([$winner_id, $next_match['id']]);
            }
        }
    }

    echo json_encode([
        'success' => true,
        'match_id' => $match_id,
        'winner_id' => $winner_id,
        'status' => $status
    ]);

} catch (PDOException $e) {
    error_log("Erreur match_update: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur lors de la mise à jour du match']);
}
