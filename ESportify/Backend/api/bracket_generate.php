<?php
/**
 * bracket_generate.php
 * Génère automatiquement un bracket d'élimination simple pour un tournoi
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
$tournament_id = $data['tournament_id'] ?? 0;

if (!$tournament_id) {
    echo json_encode(['success' => false, 'error' => 'ID de tournoi manquant']);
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
        echo json_encode(['success' => false, 'error' => 'Tournoi introuvable']);
        exit;
    }

    if ($tournament['organizer_id'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'error' => 'Vous n\'êtes pas l\'organisateur de ce tournoi']);
        exit;
    }

    // Vérifier qu'il n'y a pas déjà de matchs
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE tournament_id = ?");
    $stmt->execute([$tournament_id]);
    $existing_matches = $stmt->fetchColumn();

    if ($existing_matches > 0) {
        echo json_encode(['success' => false, 'error' => 'Des matchs existent déjà pour ce tournoi']);
        exit;
    }

    // Récupérer toutes les équipes inscrites et confirmées
    $stmt = $pdo->prepare("
        SELECT t.id, t.name
        FROM teams t
        JOIN registrations r ON r.team_id = t.id
        WHERE r.tournament_id = ? AND r.status = 'confirmed'
        ORDER BY r.registration_date ASC
    ");
    $stmt->execute([$tournament_id]);
    $teams = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $team_count = count($teams);

    if ($team_count < 2) {
        echo json_encode(['success' => false, 'error' => 'Il faut au moins 2 équipes confirmées']);
        exit;
    }

    // Mélanger les équipes (seed aléatoire)
    shuffle($teams);

    // Créer le bracket en élimination simple
    // Pour n équipes, on a n-1 matchs total (arbre binaire)
    
    // Trouver la puissance de 2 supérieure ou égale au nombre d'équipes
    $bracket_size = pow(2, ceil(log($team_count, 2)));
    
    // Premier round : créer les matchs initiaux
    $current_round_teams = $teams;
    $match_number = 1;
    $round_number = 1;
    
    // Ajouter des "byes" (équipes fantômes) si nécessaire
    while (count($current_round_teams) < $bracket_size) {
        $current_round_teams[] = null; // Bye
    }

    // Générer tous les rounds
    while (count($current_round_teams) > 1) {
        $next_round_teams = [];
        
        // Créer les matchs par paires
        for ($i = 0; $i < count($current_round_teams); $i += 2) {
            $team1 = $current_round_teams[$i];
            $team2 = $current_round_teams[$i + 1] ?? null;

            // Si une des deux équipes est null (bye), l'autre avance automatiquement
            if ($team1 === null && $team2 === null) {
                continue;
            } elseif ($team1 === null) {
                $next_round_teams[] = $team2;
                continue;
            } elseif ($team2 === null) {
                $next_round_teams[] = $team1;
                continue;
            }

            // Créer le match
            $stmt = $pdo->prepare("
                INSERT INTO matches (
                    tournament_id, 
                    team1_id, 
                    team2_id, 
                    round_number, 
                    match_number, 
                    status
                ) VALUES (?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $tournament_id,
                $team1['id'],
                $team2['id'],
                $round_number,
                $match_number
            ]);

            $match_number++;
            
            // Pour le prochain round, on met null car on ne connaît pas encore le gagnant
            $next_round_teams[] = null;
        }

        $current_round_teams = $next_round_teams;
        $round_number++;
    }

    // Compter le nombre total de matchs créés
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE tournament_id = ?");
    $stmt->execute([$tournament_id]);
    $total_matches = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'matches_created' => $total_matches,
        'teams_count' => $team_count,
        'rounds' => $round_number - 1
    ]);

} catch (PDOException $e) {
    error_log("Erreur bracket_generate: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur lors de la génération du bracket']);
}
