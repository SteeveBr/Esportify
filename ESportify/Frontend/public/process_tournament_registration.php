<?php
/* filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\public\process_tournament_registration.php */

require_once '../includes/auth_check.php';
require_once '../../Backend/includes/config.php';

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Traitement uniquement en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tournois.php');
    exit;
}

// Variables de résultat
$success = false;
$error = '';
$registration_id = null;

try {
    // Récupérer les données du formulaire
    $tournament_id = (int)($_POST['tournament_id'] ?? 0);
    $tournament_type = $_POST['tournament_type'] ?? '';
    $user_id = $_SESSION['user_id'];
    
    // Validation de base
    if (!$tournament_id) {
        throw new Exception('ID du tournoi manquant');
    }
    
    if (!in_array($tournament_type, ['solo', 'team'])) {
        throw new Exception('Type de tournoi invalide');
    }
    
    // CORRECTION: Vérifier que le tournoi existe et est ouvert (structure adaptée)
    $stmt = $pdo->prepare("
        SELECT t.*, g.name as game_name FROM tournaments t
        LEFT JOIN games g ON t.game_id = g.id
        WHERE t.id = ? AND t.status = 'open' 
        AND (t.registration_end IS NULL OR t.registration_end > NOW())
        AND t.tournament_start > NOW()
    ");
    $stmt->execute([$tournament_id]);
    $tournament = $stmt->fetch();
    
    if (!$tournament) {
        throw new Exception('Tournoi non trouvé ou inscriptions fermées');
    }
    
    // Vérifier si l'utilisateur n'est pas déjà inscrit
    $stmt = $pdo->prepare("
        SELECT id FROM tournament_registrations 
        WHERE tournament_id = ? AND user_id = ? AND status != 'cancelled'
    ");
    $stmt->execute([$tournament_id, $user_id]);
    
    if ($stmt->fetch()) {
        throw new Exception('Vous êtes déjà inscrit à ce tournoi');
    }
    
    // Commencer la transaction
    $pdo->beginTransaction();
    
    if ($tournament_type === 'solo') {
        // === INSCRIPTION SOLO ===
        $registration_id = processSoloRegistration($pdo, $tournament_id, $user_id, $_POST);
        
    } else {
        // === INSCRIPTION ÉQUIPE ===
        $registration_id = processTeamRegistration($pdo, $tournament_id, $user_id, $_POST);
    }
    
    // Valider la transaction
    $pdo->commit();
    $success = true;
    
    // Message de succès simple (en attendant la page de confirmation)
    echo "<!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <title>Inscription réussie | E-Sportify</title>
        <link rel='stylesheet' href='../assets/css/main.css'>
    </head>
    <body>
        <div class='page-content'>
            <div class='auth-container'>
                <div class='auth-card'>
                    <div class='auth-header'>
                        <h1>✅ Inscription réussie !</h1>
                    </div>
                    <div class='alert alert-success'>
                        <p>Votre inscription au tournoi a été enregistrée avec succès.</p>
                        <p>Statut : En attente de validation</p>
                        <p>ID d'inscription : #{$registration_id}</p>
                    </div>
                    <div class='form-navigation'>
                        <a href='tournois.php' class='btn btn-primary'>Retour aux tournois</a>
                        <a href='user/dashboard.php' class='btn btn-secondary'>Mon dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>";
    exit;
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    $error = $e->getMessage();
    error_log("Erreur inscription tournoi: " . $e->getMessage());
}

/**
 * Traiter une inscription solo - ADAPTÉ À VOTRE STRUCTURE
 */
function processSoloRegistration($pdo, $tournament_id, $user_id, $data) {
    // Valider les données solo
    $game_pseudo = trim($data['game_pseudo'] ?? '');
    $current_rank = trim($data['current_rank'] ?? '');
    $experience_level = $data['experience_level'] ?? '';
    $platform = $data['platform'] ?? '';
    $motivation = trim($data['motivation'] ?? '');
    $availability = $data['availability'] ?? [];
    $accept_rules = isset($data['accept_rules']);
    
    // Validations
    if (empty($game_pseudo)) {
        throw new Exception('Le pseudo de jeu est obligatoire');
    }
    
    if (empty($experience_level)) {
        throw new Exception('Le niveau d\'expérience est obligatoire');
    }
    
    if (empty($platform)) {
        throw new Exception('La plateforme est obligatoire');
    }
    
    if (empty($availability)) {
        throw new Exception('Au moins un créneau de disponibilité est requis');
    }
    
    if (!$accept_rules) {
        throw new Exception('Vous devez accepter le règlement du tournoi');
    }
    
    // Créer les notes du joueur (données solo en format texte)
    $player_notes = "=== INSCRIPTION SOLO ===\n";
    $player_notes .= "Pseudo: {$game_pseudo}\n";
    $player_notes .= "Rang: {$current_rank}\n";
    $player_notes .= "Niveau: {$experience_level}\n";
    $player_notes .= "Plateforme: {$platform}\n";
    $player_notes .= "Disponibilités: " . implode(', ', $availability) . "\n";
    if ($motivation) {
        $player_notes .= "Motivation: {$motivation}\n";
    }
    
    // INSERTION ADAPTÉE À VOTRE STRUCTURE
    $stmt = $pdo->prepare("
        INSERT INTO tournament_registrations 
        (tournament_id, user_id, team_name, status, player_notes) 
        VALUES (?, ?, ?, 'pending', ?)
    ");
    
    $stmt->execute([
        $tournament_id,
        $user_id,
        "Solo - {$game_pseudo}", // team_name utilisé pour le pseudo solo
        $player_notes
    ]);
    
    return $pdo->lastInsertId();
}

/**
 * Traiter une inscription équipe - ADAPTÉ À VOTRE STRUCTURE
 */
function processTeamRegistration($pdo, $tournament_id, $user_id, $data) {
    // Valider les données équipe
    $team_name = trim($data['team_name'] ?? '');
    $team_level = $data['team_level'] ?? '';
    $team_description = trim($data['team_description'] ?? '');
    $platform = $data['platform'] ?? '';
    $region = $data['region'] ?? '';
    $availability = $data['availability'] ?? [];
    $accept_rules = isset($data['accept_rules']);
    $team_confirmation = isset($data['team_confirmation']);
    
    // Validations équipe
    if (empty($team_name)) {
        throw new Exception('Le nom de l\'équipe est obligatoire');
    }
    
    if (strlen($team_name) < 3) {
        throw new Exception('Le nom de l\'équipe doit contenir au moins 3 caractères');
    }
    
    if (empty($team_level)) {
        throw new Exception('Le niveau de l\'équipe est obligatoire');
    }
    
    if (empty($platform)) {
        throw new Exception('La plateforme est obligatoire');
    }
    
    if (empty($availability)) {
        throw new Exception('Au moins un créneau de disponibilité est requis');
    }
    
    if (!$accept_rules) {
        throw new Exception('Vous devez accepter le règlement du tournoi');
    }
    
    if (!$team_confirmation) {
        throw new Exception('Vous devez confirmer l\'accord de tous les membres');
    }
    
    // Vérifier que le nom d'équipe n'est pas déjà pris pour ce tournoi
    $stmt = $pdo->prepare("
        SELECT id FROM tournament_registrations 
        WHERE tournament_id = ? AND team_name = ? AND status != 'cancelled'
    ");
    $stmt->execute([$tournament_id, $team_name]);
    
    if ($stmt->fetch()) {
        throw new Exception("Le nom d'équipe '{$team_name}' est déjà pris pour ce tournoi");
    }
    
    // Traiter les membres de l'équipe
    $players = $data['players'] ?? [];
    $substitute_pseudo = trim($data['substitute_pseudo'] ?? '');
    
    // Créer les notes d'équipe (données équipe en format texte)
    $player_notes = "=== INSCRIPTION ÉQUIPE ===\n";
    $player_notes .= "Nom équipe: {$team_name}\n";
    $player_notes .= "Niveau: {$team_level}\n";
    $player_notes .= "Plateforme: {$platform}\n";
    $player_notes .= "Région: {$region}\n";
    $player_notes .= "Disponibilités: " . implode(', ', $availability) . "\n";
    
    if ($team_description) {
        $player_notes .= "Description: {$team_description}\n";
    }
    
    $player_notes .= "\n=== MEMBRES ===\n";
    foreach ($players as $index => $player) {
        $pseudo = trim($player['pseudo'] ?? '');
        $role = $player['role'] ?? 'Non défini';
        $captain = ($index == 1) ? ' (CAPITAINE)' : '';
        $player_notes .= "Joueur {$index}: {$pseudo} - {$role}{$captain}\n";
    }
    
    if ($substitute_pseudo) {
        $player_notes .= "Remplaçant: {$substitute_pseudo}\n";
    }
    
    // INSERTION ADAPTÉE À VOTRE STRUCTURE
    $stmt = $pdo->prepare("
        INSERT INTO tournament_registrations 
        (tournament_id, user_id, team_name, status, player_notes) 
        VALUES (?, ?, ?, 'pending', ?)
    ");
    
    $stmt->execute([
        $tournament_id,
        $user_id,
        $team_name,
        $player_notes
    ]);
    
    return $pdo->lastInsertId();
}

// Si on arrive ici, il y a eu une erreur
$tournament_id = (int)($_POST['tournament_id'] ?? 0);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erreur d'inscription | E-Sportify</title>
    <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>
    <div class="page-content">
        <div class="auth-container">
            <div class="auth-card">
                <div class="auth-header">
                    <h1>❌ Erreur d'inscription</h1>
                </div>
                
                <div class="alert alert-error">
                    <h3>Une erreur est survenue lors de votre inscription :</h3>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
                
                <div class="form-navigation">
                    <a href="tournament_register.php?id=<?php echo $tournament_id; ?>" class="btn btn-secondary">
                        ← Retour au formulaire
                    </a>
                    <a href="tournois.php" class="btn btn-primary">
                        Voir les tournois
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>