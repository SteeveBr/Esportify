<?php
/* filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\user\process_registration_action.php */

require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$registration_id = (int)($_POST['registration_id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$registration_id || !in_array($action, ['confirm', 'reject'])) {
    $_SESSION['error'] = 'Action invalide';
    header('Location: dashboard.php');
    exit;
}

try {
    // Vérifier que l'utilisateur est bien l'organisateur de ce tournoi
    $stmt = $pdo->prepare("
        SELECT tr.*, t.organizer_id, t.name as tournament_name, t.max_teams
        FROM tournament_registrations tr
        JOIN tournaments t ON tr.tournament_id = t.id
        WHERE tr.id = ?
    ");
    $stmt->execute([$registration_id]);
    $registration = $stmt->fetch();
    
    if (!$registration) {
        throw new Exception('Inscription non trouvée');
    }
    
    if ($registration['organizer_id'] != $_SESSION['user_id']) {
        throw new Exception('Vous n\'êtes pas autorisé à modifier cette inscription');
    }
    
    if ($registration['status'] !== 'pending') {
        throw new Exception('Cette inscription a déjà été traitée');
    }
    
    // Commencer la transaction
    $pdo->beginTransaction();
    
    if ($action === 'confirm') {
        // Vérifier qu'il reste de la place
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as confirmed_count 
            FROM tournament_registrations 
            WHERE tournament_id = ? AND status = 'confirmed'
        ");
        $stmt->execute([$registration['tournament_id']]);
        $confirmed_count = $stmt->fetchColumn();
        
        if ($confirmed_count >= $registration['max_teams']) {
            throw new Exception('Le tournoi est déjà complet');
        }
        
        // Confirmer l'inscription
        $stmt = $pdo->prepare("
            UPDATE tournament_registrations 
            SET status = 'confirmed' 
            WHERE id = ?
        ");
        $stmt->execute([$registration_id]);
        
        // Mettre à jour le compteur du tournoi
        $stmt = $pdo->prepare("
            UPDATE tournaments 
            SET current_teams = (
                SELECT COUNT(*) FROM tournament_registrations 
                WHERE tournament_id = ? AND status = 'confirmed'
            )
            WHERE id = ?
        ");
        $stmt->execute([$registration['tournament_id'], $registration['tournament_id']]);
        
        // Vérifier si le tournoi est maintenant complet
        $stmt = $pdo->prepare("
            UPDATE tournaments 
            SET status = 'full' 
            WHERE id = ? AND current_teams >= max_teams AND status = 'open'
        ");
        $stmt->execute([$registration['tournament_id']]);
        
        $message = "Inscription confirmée avec succès !";
        
    } else { // reject
        // Refuser l'inscription
        $stmt = $pdo->prepare("
            UPDATE tournament_registrations 
            SET status = 'rejected' 
            WHERE id = ?
        ");
        $stmt->execute([$registration_id]);
        
        $message = "Inscription refusée.";
    }
    
    // Valider la transaction
    $pdo->commit();
    
    $_SESSION['success'] = $message;
    
} catch (Exception $e) {
    // Annuler la transaction
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    $_SESSION['error'] = $e->getMessage();
    error_log("Erreur validation inscription: " . $e->getMessage());
}

header('Location: dashboard.php');
exit;
?>