<?php
// verify_email.php - ACTIVATION DU COMPTE
require_once '../../Backend/includes/config.php';

$message = '';
$success = false;
$user_info = null;

if (!isset($_GET['token'])) {
    header('Location: login.php');
    exit;
}

$token = $_GET['token'];

try {
    // Vérifier le token
    $stmt = $pdo->prepare("
        SELECT ev.user_id, ev.expires_at, u.email, u.first_name, u.last_name, u.email_verified
        FROM email_verifications ev
        JOIN users u ON ev.user_id = u.id
        WHERE ev.token = ? AND ev.used = 0
    ");
    $stmt->execute([$token]);
    $verification = $stmt->fetch();
    
    if (!$verification) {
        $message = '❌ Token de vérification invalide ou déjà utilisé.';
    } elseif (new DateTime() > new DateTime($verification['expires_at'])) {
        $message = '⏰ Ce lien d\'activation a expiré.';
    } elseif ($verification['email_verified']) {
        // Déjà activé, connecter quand même
        $success = true;
        $user_info = $verification;
        $message = '✅ Compte déjà activé ! Connexion en cours...';
    } else {
        // ACTIVER LE COMPTE
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("UPDATE users SET email_verified = 1, email_verified_at = NOW() WHERE id = ?");
        $stmt->execute([$verification['user_id']]);
        
        $stmt = $pdo->prepare("UPDATE email_verifications SET used = 1, used_at = NOW() WHERE token = ?");
        $stmt->execute([$token]);
        
        $pdo->commit();
        
        $success = true;
        $user_info = $verification;
        $message = '🎉 Compte activé avec succès !';
        
        error_log("EMAIL_VERIFIED: User {$verification['user_id']} activated successfully");
    }
    
    if ($success) {
        // CONNECTER AUTOMATIQUEMENT
        $_SESSION['user_id'] = $verification['user_id'];
        $_SESSION['email'] = $verification['email'];
        $_SESSION['first_name'] = $verification['first_name'];
        $_SESSION['last_name'] = $verification['last_name'];
        $_SESSION['role_id'] = 1;
        $_SESSION['role_name'] = 'Joueur';
        $_SESSION['email_verified'] = true;
        
        // NETTOYER la session d'inscription
        unset($_SESSION['pending_registration']);
        
        // REDIRECTION AUTOMATIQUE après 3 secondes
        header("Refresh: 3; url=../user/dashboard.php");
    }
    
} catch (Exception $e) {
    $message = '❌ Erreur lors de l\'activation : ' . $e->getMessage();
}

$pageTitle = "Activation du compte - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <div class="verification-result">
            <div class="card text-center">
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="success-icon">🎉</div>
                        <h2>Bienvenue <?= htmlspecialchars($user_info['first_name']) ?> !</h2>
                        <p class="lead"><?= $message ?></p>
                        
                        <div class="welcome-message">
                            <h4>Votre compte est maintenant actif !</h4>
                            <p>Email : <strong><?= htmlspecialchars($user_info['email']) ?></strong></p>
                        </div>
                        
                        <div class="auto-redirect">
                            <p>Redirection automatique vers votre tableau de bord dans <span id="countdown">3</span> secondes...</p>
                            <a href="../user/dashboard.php" class="btn btn-primary btn-large">
                                🏠 Aller au tableau de bord maintenant
                            </a>
                        </div>
                        
                    <?php else: ?>
                        <div class="error-icon">❌</div>
                        <h2>Activation échouée</h2>
                        <p class="lead"><?= $message ?></p>
                        
                        <div class="action-buttons">
                            <a href="register.php" class="btn btn-primary">📝 Créer un nouveau compte</a>
                            <a href="login.php" class="btn btn-secondary">🔐 Se connecter</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php if ($success): ?>
<script>
let countdown = 3;
const countdownElement = document.getElementById('countdown');

const timer = setInterval(function() {
    countdown--;
    if (countdownElement) countdownElement.textContent = countdown;
    
    if (countdown <= 0) {
        clearInterval(timer);
        window.location.href = '../user/dashboard.php';
    }
}, 1000);
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>