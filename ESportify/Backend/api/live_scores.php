<?php
/**
 * API pour récupérer les scores des matchs en direct
 */

header('Content-Type: application/json');
require_once '../includes/config.php';

if (!isset($_GET['tournament_id'])) {
    echo json_encode(['success' => false, 'error' => 'Tournament ID required']);
    exit;
}

$tournament_id = (int)$_GET['tournament_id'];

try {
    // Récupérer tous les matchs du tournoi (ongoing ou completed)
    $stmt = $pdo->prepare("
        SELECT 
            m.id,
            m.match_number,
            m.round,
            m.team1_id,
            m.team2_id,
            m.team1_score,
            m.team2_score,
            m.winner_id,
            m.status,
            m.scheduled_time,
            t1.name as team1_name,
            t2.name as team2_name
        FROM matches m
        LEFT JOIN teams t1 ON m.team1_id = t1.id
        LEFT JOIN teams t2 ON m.team2_id = t2.id
        WHERE m.tournament_id = ?
        ORDER BY m.round, m.match_number
    ");
    $stmt->execute([$tournament_id]);
    $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'matches' => $matches
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
