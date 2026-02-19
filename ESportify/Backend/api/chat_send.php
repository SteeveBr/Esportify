<?php
/**
 * API pour envoyer un message dans le chat d'un tournoi
 */

header('Content-Type: application/json');
require_once '../includes/config.php';
session_start();

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

// Récupérer les données POST
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['tournament_id']) || !isset($input['message'])) {
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

$tournament_id = (int)$input['tournament_id'];
$message = trim($input['message']);
$user_id = $_SESSION['user_id'];

// Validation
if (empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
    exit;
}

if (strlen($message) > 200) {
    echo json_encode(['success' => false, 'error' => 'Message too long (max 200 characters)']);
    exit;
}

try {
    // Vérifier que le tournoi existe et est en cours
    $stmt = $pdo->prepare("SELECT status FROM tournaments WHERE id = ?");
    $stmt->execute([$tournament_id]);
    $tournament = $stmt->fetch();
    
    if (!$tournament) {
        echo json_encode(['success' => false, 'error' => 'Tournament not found']);
        exit;
    }
    
    if ($tournament['status'] !== 'ongoing') {
        echo json_encode(['success' => false, 'error' => 'Tournament is not live']);
        exit;
    }
    
    // Insérer le message
    $stmt = $pdo->prepare("
        INSERT INTO tournament_chat (tournament_id, user_id, message, message_type)
        VALUES (?, ?, ?, 'user')
    ");
    $stmt->execute([$tournament_id, $user_id, $message]);
    
    echo json_encode([
        'success' => true,
        'message_id' => $pdo->lastInsertId()
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
