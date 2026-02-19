<?php
// create_tournament.php - Page privée - Création d'un nouveau tournoi
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireOrganizerOrAdmin(); // Vérifie que l'utilisateur peut créer des tournois

// Récupérer la liste des jeux
$stmt = $pdo->query("SELECT id, name FROM games ORDER BY name");
$games = $stmt->fetchAll();

function generateSlug($name, $pdo) {
    $base_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $base_slug = trim($base_slug, '-');
    
    $slug = $base_slug;
    $counter = 1;
    
    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM tournaments WHERE slug = ?");
        $stmt->execute([$slug]);
        
        if (!$stmt->fetch()) {
            return $slug;
        }
        
        $slug = $base_slug . '-' . $counter;
        $counter++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des données
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $game_id = (int)$_POST['game_id'];
    $tournament_start = $_POST['tournament_start'];
    $tournament_end = $_POST['tournament_end'];
    $registration_start = $_POST['registration_start'];
    $registration_end = $_POST['registration_end'];
    $prize_pool = (float)$_POST['prize_pool'];
    $max_teams = (int)$_POST['max_teams'];
    
    // Validation
    if (empty($name) || empty($description) || empty($game_id) || empty($tournament_start) || empty($max_teams)) {
        $error = 'Veuillez remplir tous les champs obligatoires';
    } elseif ($max_teams < 2) {
        $error = 'Le nombre d\'équipes doit être au minimum de 2';
    } elseif ($prize_pool < 0) {
        $error = 'Le prix ne peut pas être négatif';
    } elseif (strtotime($tournament_start) <= time()) {
        $error = 'La date de début du tournoi doit être dans le futur';
    } elseif (!empty($tournament_end) && strtotime($tournament_end) <= strtotime($tournament_start)) {
        $error = 'La date de fin doit être après la date de début';
    } elseif (!empty($registration_end) && strtotime($registration_end) >= strtotime($tournament_start)) {
        $error = 'Les inscriptions doivent se terminer avant le début du tournoi';
    } else {
        try {
            // Générer le slug unique
            $slug = generateSlug($name, $pdo);
            
            // Protection anti-doublon
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM tournaments 
                WHERE name = ? AND organizer_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)
            ");
            $stmt->execute([$name, $_SESSION['user_id']]);
            $recent_duplicate = $stmt->fetchColumn();

            if ($recent_duplicate > 0) {
                $error = "Vous avez déjà créé un tournoi avec ce nom récemment. Attendez avant de créer un nouveau tournoi.";
            } else {
                // Si registration_end est vide, calculer automatiquement
                if (empty($registration_end)) {
                    $tournament_start_date = new DateTime($tournament_start);
                    $tournament_start_date->modify('-1 day');
                    $registration_end = $tournament_start_date->format('Y-m-d H:i:s');
                }
                
                // Insérer le tournoi
                $stmt = $pdo->prepare("
                    INSERT INTO tournaments (
                        name, slug, description, game_id, organizer_id, 
                        registration_start, registration_end, 
                        tournament_start, tournament_end, 
                        max_teams, entry_fee, prize_pool, rules, 
                        status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())
                ");
                
                $result = $stmt->execute([
                    $name, 
                    $slug,        
                    $description, 
                    $game_id, 
                    $_SESSION['user_id'],
                    $registration_start,
                    $registration_end, 
                    $tournament_start, 
                    $tournament_end,
                    $max_teams, 
                    0, // entry_fee
                    $prize_pool, 
                    '', // rules
                ]);
                
                if ($result) {
                    // Redirection après création réussie
                    $_SESSION['success'] = "✅ Tournoi '" . htmlspecialchars($name) . "' créé avec succès et publié !";
                    
                    if ($_SESSION['role_id'] == 4) {
                        header('Location: ../admin/dashboard.php');
                    } else {
                        header('Location: dashboard.php');
                    }
                    exit;
                } else {
                    $error = "Erreur lors de l'insertion en base de données.";
                }
            }
        } catch (Exception $e) {
            $error = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}

$pageTitle = "Créer un Tournoi - E-Sportify";
include '../includes/header.php';
?>

<div class="auth-background">
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <strong>Erreur :</strong> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="auth-container">
        <div class="auth-card">
            <h1 class="auth-title">Créer un tournoi</h1>
            <p class="auth-subtitle">Configurez votre tournoi esport en quelques étapes</p>

            <form method="POST" action="create_tournament.php" class="auth-form" id="tournamentForm">
                
                <!-- ÉTAPE 1 : Informations -->
                <div class="form-step active" id="step-1">
                    <h3 class="step-title">Informations du tournoi</h3>
                    
                    <div class="form-group">
                        <label for="name">Nom du tournoi *</label>
                        <input type="text" id="name" name="name" required maxlength="255"
                                value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>"
                                placeholder="Championship Series 2026">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" required rows="4"
                                placeholder="Décrivez votre tournoi, son format, ses règles..."><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="game_id">Jeu *</label>
                        <select id="game_id" name="game_id" required>
                            <option value="">Sélectionnez un jeu</option>
                            <?php foreach ($games as $game): ?>
                                <option value="<?= $game['id'] ?>" 
                                        <?= isset($_POST['game_id']) && $_POST['game_id'] == $game['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($game['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- ÉTAPE 2 : Dates -->
                <div class="form-step" id="step-2" style="display: none;">
                    <h3 class="step-title">Dates du tournoi</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tournament_start">Date de début *</label>
                            <input type="datetime-local" id="tournament_start" name="tournament_start" required
                                    value="<?= isset($_POST['tournament_start']) ? $_POST['tournament_start'] : '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="tournament_end">Date de fin *</label>
                            <input type="datetime-local" id="tournament_end" name="tournament_end"
                                    value="<?= isset($_POST['tournament_end']) ? $_POST['tournament_end'] : '' ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="registration_start">Début des inscriptions *</label>
                            <input type="datetime-local" id="registration_start" name="registration_start" required
                                    value="<?= isset($_POST['registration_start']) ? $_POST['registration_start'] : date('Y-m-d\TH:i') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="registration_end">Fin des inscriptions *</label>
                            <input type="datetime-local" id="registration_end" name="registration_end"
                                    value="<?= isset($_POST['registration_end']) ? $_POST['registration_end'] : '' ?>">
                            <small class="form-help">Si vide, sera fixée à 24h avant le début</small>
                        </div>
                    </div>
                </div>

                <!-- ÉTAPE 3 : Configuration -->
                <div class="form-step" id="step-3" style="display: none;">
                    <h3 class="step-title">Configuration du tournoi</h3>
                    
                    <div class="form-group">
                        <label for="prize_pool">Cashprize</label>
                        <input type="number" id="prize_pool" name="prize_pool" min="0" step="0.01"
                                value="<?= isset($_POST['prize_pool']) ? $_POST['prize_pool'] : '0' ?>"
                                placeholder="Montant du cashprize (optionnel)">
                        <small class="form-help">En euros (€)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="max_teams">Participants</label>
                        <input type="number" id="max_teams" name="max_teams" required min="2" max="128"
                                value="<?= isset($_POST['max_teams']) ? $_POST['max_teams'] : '16' ?>"
                                placeholder="Nombre maximum d'équipes">
                        <small class="form-help">Entre 2 et 128 équipes</small>
                    </div>
                </div>

                <!-- Navigation entre étapes -->
                <div class="form-navigation">
                    <button type="button" class="btn-secondary" id="prevBtn" onclick="changeStep(-1)" style="display: none;">
                        Précédent
                    </button>
                    <button type="button" class="btn-primary" id="nextBtn" onclick="changeStep(1)">
                        Suivant
                    </button>
                    <button type="submit" class="btn-success" id="submitBtn" style="display: none;">
                        Créer le tournoi
                    </button>
                </div>

                <!-- Indicateurs d'étape -->
                <div class="step-indicators">
                    <div class="step-indicator active" data-step="1">
                        <span class="step-number">1</span>
                        <span class="step-label">Informations</span>
                    </div>
                    <div class="step-indicator" data-step="2">
                        <span class="step-number">2</span>
                        <span class="step-label">Dates</span>
                    </div>
                    <div class="step-indicator" data-step="3">
                        <span class="step-number">3</span>
                        <span class="step-label">Configuration</span>
                    </div>
                </div>

                <p class="form-footer">*Champs obligatoires</p>
            </form>
        </div>
    </div>
</div>

<script src="../assets/js/create_tournament.js"></script>

<?php include '../includes/footer.php'; ?>