<?php
header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../models/Tournament.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            // Récupérer un tournoi spécifique
            $tournament = Tournament::getTournamentById($pdo, $_GET['id']);
            echo json_encode($tournament ? $tournament : ['error' => 'Tournoi non trouvé']);
        } else {
            // Récupérer tous les tournois
            $tournaments = Tournament::getAllTournaments($pdo);
            echo json_encode($tournaments);
        }
        break;
        
    case 'POST':
        // Créer un nouveau tournoi
        $data = json_decode(file_get_contents('php://input'), true);
        $tournament = new Tournament($pdo);
        $tournament->setName($data['name']);
        $tournament->setDescription($data['description']);
        // ... autres setters
        
        if ($tournament->save()) {
            echo json_encode(['success' => true, 'tournament' => $tournament]);
        } else {
            echo json_encode(['error' => 'Erreur lors de la création']);
        }
        break;
        
    case 'PUT':
        // Mettre à jour un tournoi
        break;
        
    case 'DELETE':
        // Supprimer un tournoi
        if (!isset($_GET['id'])) {
        echo json_encode(['error' => 'ID du tournoi requis']);
        break;
    }
    
    $tournament_id = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id = ?");
        $deleted = $stmt->execute([$tournament_id]);
        
        if ($deleted && $stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Tournoi supprimé']);
        } else {
            echo json_encode(['error' => 'Tournoi non trouvé ou non supprimé']);
        }
    } catch (Exception $e) {
        echo json_encode(['error' => 'Erreur lors de la suppression: ' . $e->getMessage()]);
    }
        break;
}
?>