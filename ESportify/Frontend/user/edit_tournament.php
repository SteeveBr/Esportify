<?php
// edit_tournament.php - Page privée - Modification d'un tournoi existant
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireLogin();
blockUserFromAdmin();

// Vérifier que l'utilisateur peut modifier ce tournoi
$tournament_id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name 
    FROM tournaments t 
    LEFT JOIN games g ON t.game_id = g.id 
    WHERE t.id = ? AND t.organizer_id = ? AND t.status IN ('draft', 'open')
");
$stmt->execute([$tournament_id, $_SESSION['user_id']]);
$tournament = $stmt->fetch();

if (!$tournament) {
    header('Location: dashboard.php?error=Tournoi non trouvé ou non modifiable');
    exit;
}

// Récupérer la liste des jeux
$stmt = $pdo->query("SELECT id, name FROM games ORDER BY name");
$games = $stmt->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des données 
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $game_id = (int)$_POST['game_id'];
    $registration_start = $_POST['registration_start'];
    $registration_end = $_POST['registration_deadline']; 
    $tournament_start = $_POST['tournament_start'];
    $tournament_end = $_POST['tournament_end'];
    $max_teams = (int)$_POST['max_participants']; 
    $entry_fee = (float)$_POST['entry_fee'];
    $prize_pool = (float)$_POST['prize_pool']; 
    $rules = trim($_POST['rules']);

    
    // Validation basique
    if (empty($name) || empty($description) || empty($game_id) || empty($tournament_start) || empty($max_teams)) {
        $error = 'Veuillez remplir tous les champs obligatoires';
    } elseif ($max_teams < 1) { // CHANGÉ: 2 → 1 pour les équipes
        $error = 'Le nombre d\'équipes doit être au minimum de 1';
    } elseif ($entry_fee < 0) {
        $error = 'Les frais d\'inscription ne peuvent pas être négatifs';
    } elseif ($prize_pool < 0) {
        $error = 'Le prize pool ne peut pas être négatif';
    } elseif (!empty($tournament_end) && strtotime($tournament_end) <= strtotime($tournament_start)) {
        $error = 'La date de fin doit être après le début du tournoi';
    } elseif (strtotime($registration_start) >= strtotime($tournament_start)) {
        $error = 'Le début des inscriptions doit être avant le début du tournoi';
    } elseif (strtotime($registration_end) >= strtotime($tournament_start)) {
        $error = 'La date limite d\'inscription doit être avant le début du tournoi';
    } elseif (strtotime($registration_end) <= strtotime($registration_start)) {
        $error = 'La date limite d\'inscription doit être après le début des inscriptions';
    } else {
        try {
            // Mettre à jour le tournoi dans la base de données
            $stmt = $pdo->prepare("
                UPDATE tournaments SET 
                    name = ?, 
                    description = ?, 
                    game_id = ?, 
                    registration_start = ?,
                    registration_end = ?, 
                    tournament_start = ?, 
                    tournament_end = ?,
                    max_teams = ?, 
                    entry_fee = ?, 
                    prize_pool = ?, 
                    rules = ?
                WHERE id = ? AND organizer_id = ?
            ");
            
            $result = $stmt->execute([
                $name, 
                $description, 
                $game_id, 
                $registration_start,
                $registration_end, 
                $tournament_start, 
                $tournament_end,
                $max_teams, 
                $entry_fee, 
                $prize_pool, 
                $rules,
                $tournament_id, 
                $_SESSION['user_id']
            ]);
            
            if ($result) {
                $success = 'Tournoi modifié avec succès !';
                
                // Recharger les données du tournoi
                $stmt = $pdo->prepare("
                    SELECT t.*, g.name as game_name 
                    FROM tournaments t 
                    LEFT JOIN games g ON t.game_id = g.id 
                    WHERE t.id = ?
                ");
                $stmt->execute([$tournament_id]);
                $tournament = $stmt->fetch();
            } else {
                $error = 'Erreur lors de la modification du tournoi';
            }
        } catch (Exception $e) {
            $error = 'Erreur : ' . $e->getMessage();
        }
    }
}

$pageTitle = "Modifier le tournoi - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <div class="edit-tournament-header">
            <h1>✏️ Modifier le tournoi</h1>
            <p>Modifiez les informations de votre tournoi : <strong><?= htmlspecialchars($tournament['name']) ?></strong></p>
        </div>
        
        <div class="tournament-info-banner">
            <div class="tournament-status">
                <span class="status-badge status-<?= $tournament['status'] ?>">
                    <?= ucfirst($tournament['status']) ?>
                </span>
            </div>
            <div class="tournament-stats">
                <span><strong>Jeu :</strong> <?= htmlspecialchars($tournament['game_name']) ?></span>
                <span><strong>Créé le :</strong> <?= date('d/m/Y H:i', strtotime($tournament['created_at'])) ?></span>
            </div>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <strong>Erreur :</strong> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>Succès :</strong> <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="tournament-form">
            <div class="form-grid">
                <!-- Informations générales -->
                <div class="form-section">
                    <h3>🏆 Informations générales</h3>
                    
                    <div class="form-group">
                        <label for="name">Nom du tournoi *</label>
                        <input type="text" id="name" name="name" required maxlength="150"
                                value="<?= htmlspecialchars($tournament['name']) ?>"
                                placeholder="Ex: Championship League of Legends 2025">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" required rows="4"
                                placeholder="Décrivez votre tournoi, les règles, les prix..."><?= htmlspecialchars($tournament['description']) ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="game_id">Jeu *</label>
                        <select id="game_id" name="game_id" required>
                            <option value="">-- Sélectionnez un jeu --</option>
                            <?php foreach ($games as $game): ?>
                                <option value="<?= $game['id'] ?>" 
                                        <?= $tournament['game_id'] == $game['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($game['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Dates et horaires -->
                <div class="form-section">
                    <h3>📅 Dates et horaires</h3>
                    
                    <div class="form-group">
                        <label for="registration_start">Début des inscriptions *</label>
                        <input type="datetime-local" id="registration_start" name="registration_start" required
                                value="<?= $tournament['registration_start'] ? date('Y-m-d\TH:i', strtotime($tournament['registration_start'])) : '' ?>">
                        <small>Quand les équipes peuvent commencer à s'inscrire</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="registration_deadline">Date limite d'inscription *</label>
                        <input type="datetime-local" id="registration_deadline" name="registration_deadline" required
                                value="<?= $tournament['registration_end'] ? date('Y-m-d\TH:i', strtotime($tournament['registration_end'])) : '' ?>">
                        <small>Dernière date pour s'inscrire au tournoi</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="tournament_start">Début du tournoi *</label>
                        <input type="datetime-local" id="tournament_start" name="tournament_start" required
                                value="<?= $tournament['tournament_start'] ? date('Y-m-d\TH:i', strtotime($tournament['tournament_start'])) : '' ?>">
                        <small>Quand le tournoi commence effectivement</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="tournament_end">Fin du tournoi</label>
                        <input type="datetime-local" id="tournament_end" name="tournament_end"
                                value="<?= $tournament['tournament_end'] ? date('Y-m-d\TH:i', strtotime($tournament['tournament_end'])) : '' ?>">
                        <small>Fin prévue du tournoi (optionnel)</small>
                    </div>
                </div>
                
                <!-- Configuration -->
                <div class="form-section">
                    <h3>⚙️ Configuration</h3>
                    
                    <div class="form-group">
                        <label for="max_participants">Nombre maximum d'équipes *</label>
                        <input type="number" id="max_participants" name="max_participants" required min="1" max="128"
                                value="<?= $tournament['max_teams'] ?>">
                        <small>Nombre d'équipes qui peuvent participer</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="entry_fee">Frais d'inscription (€)</label>
                        <input type="number" id="entry_fee" name="entry_fee" min="0" step="0.01"
                                value="<?= $tournament['entry_fee'] ?>"
                                placeholder="0.00">
                        <small>Coût pour s'inscrire au tournoi (0 = gratuit)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="prize_pool">Prize Pool (€)</label>
                        <input type="number" id="prize_pool" name="prize_pool" min="0" step="0.01"
                                value="<?= $tournament['prize_pool'] ?>"
                                placeholder="0.00">
                        <small>Montant total des récompenses</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="rules">Règlement</label>
                        <textarea id="rules" name="rules" rows="6"
                                placeholder="Règles spécifiques du tournoi..."><?= htmlspecialchars($tournament['rules']) ?></textarea>
                        <small>Règles particulières, format, restrictions...</small>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    ✏️ Modifier le tournoi
                </button>
                <a href="dashboard.php" class="btn btn-secondary">
                    ↩️ Retour au dashboard
                </a>
            </div>
        </form>
    </div>
</main>

<?php include '../includes/footer.php'; ?>