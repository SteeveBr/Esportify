<?php
// filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\user\request_organizer.php 
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireLogin(); // Nécessite d'être connecté
blockUserFromAdmin(); // Empêche les users d'accéder à l'admin

// Vérifier que l'utilisateur n'est pas déjà organisateur
if ($_SESSION['role_id'] == 2) {
    header('Location: dashboard.php');
    exit;
}

// Vérifier s'il y a déjà une demande en cours
$stmt = $pdo->prepare("SELECT status FROM organizer_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$existing_request = $stmt->fetch();

if ($existing_request && $existing_request['status'] == 'pending') {
    $error = "Vous avez déjà une demande en cours d'examen.";
}

// Récupérer la liste des jeux
$stmt = $pdo->query("SELECT id, name FROM games ORDER BY name");
$games = $stmt->fetchAll();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($error)) {
    $selected_games = $_POST['games'] ?? [];
    $experience = trim($_POST['experience']);
    $motivation = trim($_POST['motivation']);
    $discord_username = trim($_POST['discord_username']);
    $twitch_channel = trim($_POST['twitch_channel']);
    $previous_tournaments = trim($_POST['previous_tournaments']);
    
    // Validation
    if (empty($selected_games)) {
        $error = 'Veuillez sélectionner au moins un jeu';
    } elseif (empty($motivation)) {
        $error = 'La motivation est obligatoire';
    } elseif (strlen($motivation) < 50) {
        $error = 'La motivation doit contenir au moins 50 caractères';
    } else {
        try {
            $games_str = implode(',', $selected_games);
            
            $stmt = $pdo->prepare("
                INSERT INTO organizer_requests (
                    user_id, games, experience, motivation, 
                    discord_username, twitch_channel, previous_tournaments
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $games_str,
                $experience,
                $motivation,
                $discord_username,
                $twitch_channel,
                $previous_tournaments
            ]);
            
            $success = "✅ Votre demande a été envoyée ! Un administrateur l'examinera prochainement.";
            
        } catch (Exception $e) {
            $error = "Erreur lors de l'envoi : " . $e->getMessage();
        }
    }
}

$pageTitle = "Demande de rôle organisateur - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <h1>🔗 Demande de rôle organisateur</h1>
        <p>Vous souhaitez organiser des tournois sur E-Sportify ? Remplissez ce formulaire détaillé pour que notre équipe puisse évaluer votre candidature.</p>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?= $success ?>
                <br><a href="dashboard.php" class="btn btn-primary">Retour au dashboard</a>
            </div>
        <?php elseif (isset($error)): ?>
            <div class="alert alert-error">
                <strong>Erreur :</strong> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!isset($success)): ?>
            <form method="POST" class="organizer-request-form">
                <div class="form-section">
                    <h3>📝 Informations personnelles</h3>
                    <div class="form-group">
                        <label>Nom complet</label>
                        <input type="text" value="<?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?>" readonly>
                        <small>Ces informations proviennent de votre profil</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?= htmlspecialchars($_SESSION['email']) ?>" readonly>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>🎮 Jeux concernés</h3>
                    <div class="form-group">
                        <label for="games">Sélectionnez les jeux que vous souhaitez organiser *</label>
                        <div class="checkbox-grid">
                            <?php foreach ($games as $game): ?>
                                <label class="checkbox-item">
                                    <input type="checkbox" name="games[]" value="<?= $game['id'] ?>" 
                                        <?= isset($_POST['games']) && in_array($game['id'], $_POST['games']) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars($game['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>💬 Informations de contact</h3>
                    <div class="form-group">
                        <label for="discord_username">Nom d'utilisateur Discord</label>
                        <input type="text" id="discord_username" name="discord_username" 
                                value="<?= htmlspecialchars($_POST['discord_username'] ?? '') ?>" 
                                placeholder="VotreNom#1234">
                        <small>Recommandé pour la communication avec les participants</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="twitch_channel">Chaîne Twitch (optionnel)</label>
                        <input type="text" id="twitch_channel" name="twitch_channel" 
                                value="<?= htmlspecialchars($_POST['twitch_channel'] ?? '') ?>" 
                                placeholder="https://twitch.tv/votre_chaine">
                        <small>Pour diffuser les tournois en direct</small>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>🏆 Expérience</h3>
                    <div class="form-group">
                        <label for="experience">Votre expérience dans l'e-sport</label>
                        <textarea id="experience" name="experience" rows="4" 
                                placeholder="Décrivez votre expérience : participation à des tournois, niveau de jeu, connaissance des règles..."><?= htmlspecialchars($_POST['experience'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="previous_tournaments">Tournois déjà organisés (optionnel)</label>
                        <textarea id="previous_tournaments" name="previous_tournaments" rows="3" 
                                placeholder="Listez les tournois que vous avez déjà organisés, même informels..."><?= htmlspecialchars($_POST['previous_tournaments'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3>💡 Motivation</h3>
                    <div class="form-group">
                        <label for="motivation">Pourquoi voulez-vous devenir organisateur ? *</label>
                        <textarea id="motivation" name="motivation" rows="6" required
                                placeholder="Expliquez vos motivations, vos idées de tournois, comment vous comptez contribuer à la communauté... (minimum 50 caractères)"><?= htmlspecialchars($_POST['motivation'] ?? '') ?></textarea>
                        <small>Minimum 50 caractères. Soyez précis et détaillé.</small>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">📤 Envoyer ma demande</button>
                    <a href="dashboard.php" class="btn btn-secondary">❌ Annuler</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>