<?php
/**
 * API pour récupérer les messages du chat d'un tournoi
 */

header('Content-Type: application/json');
require_once '../includes/config.php';

if (!isset($_GET['tournament_id'])) {
    echo json_encode(['success' => false, 'error' => 'Tournament ID required']);
    exit;
}

$tournament_id = (int)$_GET['tournament_id'];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;

try {
    $stmt = $pdo->prepare("
        SELECT 
            tc.id,
            tc.message,
            tc.message_type,
            tc.created_at,
            u.username,
            u.avatar
        FROM tournament_chat tc
        JOIN users u ON tc.user_id = u.id
        WHERE tc.tournament_id = ?
        ORDER BY tc.created_at DESC
        LIMIT ?
    ");
    $stmt->execute([$tournament_id, $limit]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Inverser pour afficher du plus ancien au plus récent
    $messages = array_reverse($messages);
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
