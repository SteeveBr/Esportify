<?php
// email_verification.php - PAGE D'ATTENTE UNIQUEMENT
require_once '../../Backend/includes/config.php';
require_once '../../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception; 

// Cette page ne s'affiche QUE si une inscription est en attente
if (!isset($_SESSION['pending_registration'])) {
    // Si pas d'inscription en attente, rediriger
    header('Location: login.php');
    exit;
}

$email = $_SESSION['pending_registration']['email'];
$first_name = $_SESSION['pending_registration']['first_name'];

// UNIQUEMENT gestion du renvoi d'email
$resend_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_email'])) {
    if (isset($_SESSION['pending_registration'])) {
        $user_id = $_SESSION['pending_registration']['user_id'];
        $email = $_SESSION['pending_registration']['email'];
        $first_name = $_SESSION['pending_registration']['first_name'];
        
        try {
            // Générer un nouveau token
            $new_token = bin2hex(random_bytes(32));
            $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Mettre à jour le token existant
            $stmt = $pdo->prepare("
                UPDATE email_verifications 
                SET token = ?, expires_at = ?, created_at = NOW() 
                WHERE user_id = ? AND used = 0
            ");
            $stmt->execute([$new_token, $token_expires, $user_id]);
            
            $verification_link = "http://localhost/TravauxPratique/ESportify/Frontend/public/verify_email.php?token=" . $new_token;
            
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            $mail->setFrom(FROM_EMAIL, FROM_NAME);
            $mail->addAddress($email, $first_name);
            
            $mail->isHTML(true);
            $mail->Subject = 'Nouveau lien d\'activation E-Sportify';
            $mail->Body = "
                <h2>Nouveau lien d'activation, $first_name !</h2>
                <p>Voici votre nouveau lien d'activation :</p>
                <p><a href='$verification_link' style='background: #6366f1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Activer mon compte</a></p>
                <p>Ce lien expire dans 24 heures.</p>
            ";

            $mail->send();
            $resend_message = '✅ Nouvel email d\'activation envoyé !';
            
        } catch (Exception $e) {
            $resend_message = '❌ Erreur lors de l\'envoi : ' . $e->getMessage();
        }
    }
}

$pageTitle = "Vérification email en attente - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <div class="verification-waiting">
            <div class="card text-center">
                <div class="card-body">
                    <div class="email-icon">📧</div>
                    <h2>Email en attente de vérification</h2>
                    
                    <p class="lead">
                        Nous avons envoyé un email d'activation à <strong><?= htmlspecialchars($email) ?></strong>
                    </p>
                    
                    <div class="verification-steps">
                        <h4>📋 Prochaines étapes :</h4>
                        <ol class="steps-list">
                            <li>📬 Consultez votre boîte de réception</li>
                            <li>🔍 Vérifiez aussi vos <strong>spams/indésirables</strong></li>
                            <li>🖱️ Cliquez sur le bouton <strong>"Activer mon compte"</strong></li>
                            <li>🎉 Vous serez automatiquement connecté !</li>
                        </ol>
                    </div>
                    
                    <?php if ($resend_message): ?>
                        <div class="alert <?= strpos($resend_message, '✅') !== false ? 'alert-success' : 'alert-error' ?>">
                            <?= $resend_message ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="resend-section">
                        <p>Vous n'avez pas reçu l'email ?</p>
                        <form method="POST">
                            <button type="submit" name="resend_email" class="btn btn-outline-primary">
                                🔄 Renvoyer l'email d'activation
                            </button>
                        </form>
                    </div>
                    
                    <div class="help-section">
                        <h5>❓ Besoin d'aide ?</h5>
                        <ul class="help-list">
                            <li>L'email peut mettre quelques minutes à arriver</li>
                            <li>Vérifiez l'orthographe de votre adresse email</li>
                            <li>Contactez le support si le problème persiste</li>
                        </ul>
                    </div>
                    
                    <div class="login-option">
                        <hr>
                        <p>Vous avez déjà un compte ?</p>
                        <a href="login.php" class="btn btn-secondary">
                            🔐 Se connecter
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>