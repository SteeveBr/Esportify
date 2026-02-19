<?php
// register.php - Page publique - Inscription d'un nouvel utilisateur
require_once '../../Backend/includes/config.php';
require_once '../../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Rediriger si déjà connecté 
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role_id'] == 4) {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../user/dashboard.php');
    }
    exit;
}

$error = '';
$success = '';

// === INITIALISATION DES VARIABLES === 
$email = '';
$password = '';
$confirm_password = '';
$first_name = '';
$last_name = '';
$username = '';
$phone = '';
$date_of_birth = '';
$accept_terms = false;
$newsletter = false;

// Traitement du formulaire d'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer TOUTES les données du formulaire D'ABORD
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';  // ✅ CRITIQUE
    $accept_terms = isset($_POST['accept_terms']);
    $newsletter = isset($_POST['newsletter']);
    
    // Récupérer les paramètres de redirection du formulaire
    $redirect_after = $_POST['redirect_after'] ?? '';
    $redirect_id = $_POST['redirect_id'] ?? '';
    
    // Validation du CAPTCHA en premier
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    if (!validateRecaptcha($recaptcha_response)) {
        $error = 'Veuillez valider le CAPTCHA pour continuer.';
        // Variable pour rester sur l'étape 3
        $stay_on_step_3 = true;
    }
    
function validateAge($birth_date) {
    if (empty($birth_date)) {
        return false;
    }
    
    try {
        $today = new DateTime();
        $birth = new DateTime($birth_date);
        $age = $today->diff($birth)->y;
        
        return $age >= 13;
    } catch (Exception $e) {
        return false;
    }
}

    // Si pas d'erreur CAPTCHA, continuer la validation normale
    if (empty($error)) {  
        // Validation des données 
        if (empty($email) || empty($password) || empty($first_name) || empty($last_name) || empty($username)) {
            $error = 'Veuillez remplir tous les champs obligatoires';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Adresse email invalide';
        } elseif (strlen($password) < 8) {
            $error = 'Le mot de passe doit contenir au moins 8 caractères';
        } elseif ($password !== $confirm_password) {
            $error = 'Les mots de passe ne correspondent pas';
        } elseif (strlen($username) < 3) {
            $error = 'Le nom d\'utilisateur doit contenir au moins 3 caractères';
        } elseif (empty($date_of_birth)) {                    
            $error = 'La date de naissance est obligatoire';
        } elseif (!validateAge($date_of_birth)) {             
            $error = 'Vous devez avoir au moins 13 ans pour vous inscrire';    
        } elseif (!$accept_terms) {
            $error = 'Vous devez accepter les conditions d\'utilisation';
        } else {
            try {
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Cette adresse email est déjà utilisée';
                } else {
                    // Vérifier si le nom d'utilisateur existe déjà
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    if ($stmt->fetch()) {
                        $error = 'Ce nom d\'utilisateur est déjà pris';
                    } else {
                        // Commencer une transaction
                        $pdo->beginTransaction();
                        
                        // Insérer l'utilisateur
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            INSERT INTO users (email, password, first_name, last_name, username, phone, date_of_birth, role_id, created_at) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                        ");
                        $stmt->execute([
                            $email, 
                            $hashed_password, 
                            $first_name, 
                            $last_name, 
                            $username, 
                            $phone ?: null, 
                            $date_of_birth ?: null
                        ]);
                        
                        $user_id = $pdo->lastInsertId();
                        
                        // Créer le profil joueur
                        $stmt = $pdo->prepare("
                            INSERT INTO players (user_id, newsletter_subscription, created_at) 
                            VALUES (?, ?, NOW())
                        ");
                        $stmt->execute([$user_id, $newsletter ? 1 : 0]);
                        
                        $pdo->commit();
                        
                        // Générer un token de vérification
                        $verification_token = bin2hex(random_bytes(32));
                        $token_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
                        
                        // Insérer le token de vérification
                        $stmt = $pdo->prepare("
                            INSERT INTO email_verifications (user_id, token, expires_at, created_at) 
                            VALUES (?, ?, ?, NOW())
                        ");
                        $stmt->execute([$user_id, $verification_token, $token_expires]);
                        
                        // Envoyer l'email de vérification
                        $verification_link = "http://localhost/TravauxPratique/ESportify/Frontend/public/verify_email.php?token=" . $verification_token;
                        
                        // Envoi de l'email avec PHPMailer
                        $mail = new PHPMailer(true);
                        try {
                            $mail->isSMTP();
                            $mail->Host = SMTP_HOST;
                            $mail->SMTPAuth = true;
                            $mail->Username = SMTP_USERNAME;
                            $mail->Password = SMTP_PASSWORD;
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port = SMTP_PORT;

                            $mail->setFrom(FROM_EMAIL, FROM_NAME);
                            $mail->addAddress($email, "$first_name $last_name");
                            
                            $mail->isHTML(true);
                            $mail->Subject = 'Vérifiez votre compte E-Sportify';
                            $mail->Body = "
                                <h2>Bienvenue sur E-Sportify, $first_name !</h2>
                                <p>Cliquez sur le lien ci-dessous pour activer votre compte :</p>
                                <p><a href='$verification_link' style='background: #6366f1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Activer mon compte</a></p>
                                <p>Ce lien expire dans 24 heures.</p>
                            ";

                            $mail->send();
                            
                            // Email envoyé avec succès
                            error_log("EMAIL_SENT: Verification email sent to $email");
                            
                        } catch (Exception $e) {
                            error_log("EMAIL_ERROR: Could not send verification email to $email. Error: " . $mail->ErrorInfo);
                            // Continuer sans bloquer l'inscription
                        }
                        
                        // NE PAS connecter automatiquement - attendre validation email
                        // Stocker temporairement les infos pour la page de confirmation
                        $_SESSION['pending_registration'] = [
                            'user_id' => $user_id,
                            'email' => $email,
                            'first_name' => $first_name,
                            'verification_token' => $verification_token
                        ];
                        
                        // Redirection vers la page d'attente
                        header('Location: email_verification.php');
                        exit;
                    }
                }
            } catch (Exception $e) {
                $pdo->rollback();
                $error = 'Erreur lors de l\'inscription : ' . $e->getMessage();
                error_log("REGISTRATION_ERROR: " . $e->getMessage());
            }
        }
    }
}

// Déterminer le contexte d'inscription
$redirect_context = '';
$tournament_name = '';
if (isset($_GET['redirect']) && $_GET['redirect'] === 'tournament_details.php' && isset($_GET['id'])) {
    $tournament_id = (int)$_GET['id'];
    
    // Récupérer le nom du tournoi pour affichage
    $stmt = $pdo->prepare("SELECT name FROM tournaments WHERE id = ?");
    $stmt->execute([$tournament_id]);
    $tournament = $stmt->fetch();
    
    if ($tournament) {
        $tournament_name = $tournament['name'];
        $redirect_context = "pour participer au tournoi \"$tournament_name\"";
    }
}

$pageTitle = "Inscription - E-Sportify";
$pageDescription = "Créez votre compte E-Sportify et participez aux tournois e-sport";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>🎮 Rejoignez E-Sportify</h1>
                <?php if ($redirect_context): ?>
                    <p class="highlight-message">
                        Créez votre compte <strong><?= htmlspecialchars($redirect_context) ?></strong>
                    </p>
                <?php else: ?>
                    <p>Créez votre compte et participez aux plus grands tournois e-sport</p>
                <?php endif; ?>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <strong>Erreur :</strong> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="register.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) . '&id=' . (int)($_GET['id'] ?? 0) : '' ?>" class="auth-form" id="registerForm">
                <!-- Champs cachés pour la redirection -->
                <?php if (isset($_GET['redirect'])): ?>
                    <input type="hidden" name="redirect_after" value="<?= htmlspecialchars($_GET['redirect']) ?>">
                    <?php if (isset($_GET['id'])): ?>
                        <input type="hidden" name="redirect_id" value="<?= (int)$_GET['id'] ?>">
                    <?php endif; ?>
                <?php endif; ?>
                
                <div class="form-steps">
                    <!-- Étape 1: Informations de connexion -->
                    <div class="form-step active" id="step1">
                        <h3>🔐 Informations de connexion</h3>
                        
                        <div class="form-group">
                            <label for="email">📧 Adresse email *</label>
                            <input type="email" id="email" name="email" required 
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                    placeholder="votre@email.com">
                            <div class="input-feedback" id="email-feedback"></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="username">👤 Nom d'utilisateur *</label>
                            <input type="text" id="username" name="username" required minlength="3" maxlength="50"
                                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                    placeholder="Votre pseudonyme unique">
                            <small class="form-help">3-50 caractères, visible par les autres joueurs</small>
                            <div class="input-feedback" id="username-feedback"></div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">🔒 Mot de passe *</label>
                                <input type="password" id="password" name="password" required minlength="8"
                                        placeholder="Minimum 8 caractères">
                                <div class="password-strength" id="password-strength"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">🔒 Confirmer le mot de passe *</label>
                                <input type="password" id="confirm_password" name="confirm_password" required
                                        placeholder="Retapez votre mot de passe">
                                <div class="input-feedback" id="confirm-feedback"></div>
                            </div>
                        </div>
                        
                        <div class="form-navigation">
                            <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                Suivant →
                            </button>
                        </div>
                    </div>
                    
                    <!-- Étape 2: Informations personnelles -->
                    <div class="form-step" id="step2">
                        <h3>👨‍💼 Informations personnelles</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">👤 Prénom *</label>
                                <input type="text" id="first_name" name="first_name" required maxlength="100"
                                        value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                                        placeholder="Votre prénom">
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">👤 Nom de famille *</label>
                                <input type="text" id="last_name" name="last_name" required maxlength="100"
                                        value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                                        placeholder="Votre nom">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">📱 Téléphone (optionnel)</label>
                                <input type="tel" id="phone" name="phone" maxlength="20"
                                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                        placeholder="+33 6 12 34 56 78">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_of_birth" class="required">📅 Date de naissance *</label>
                                <input type="date" 
                                       id="date_of_birth" 
                                       name="date_of_birth" 
                                       value="<?php echo htmlspecialchars($date_of_birth ?? ''); ?>"
                                       max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>"
                                       required
                                       class="<?php echo $error && (strpos($error, 'naissance') !== false || strpos($error, '13 ans') !== false) ? 'is-invalid' : ''; ?>">
                                <div class="form-help">Vous devez avoir au moins 13 ans pour vous inscrire</div>
                                <?php if ($error && (strpos($error, 'naissance') !== false || strpos($error, '13 ans') !== false)): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($error); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-navigation">
                            <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                ← Précédent
                            </button>
                            <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                                Suivant →
                            </button>
                        </div>
                    </div>
                    
                    <!-- Étape 3: Finalisation -->
                    <div class="form-step" id="step3">
                        <h3>✅ Finalisation de l'inscription</h3>
                        
                        <div class="form-group">
                            <div class="form-checkboxes">
                                <div class="form-check">
                                    <input type="checkbox" id="accept_terms" name="accept_terms" required>
                                    <label for="accept_terms">
                                        J'accepte les <a href="/terms" target="_blank">conditions d'utilisation</a> 
                                        et la <a href="/privacy" target="_blank">politique de confidentialité</a> *
                                    </label>
                                </div>
                                
                                <div class="form-check">
                                    <input type="checkbox" id="newsletter" name="newsletter" value="1">
                                    <label for="newsletter">
                                        Je souhaite recevoir la newsletter et les informations sur les tournois
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="g-recaptcha" data-sitekey="<?= RECAPTCHA_SITE_KEY ?>"></div>
                        </div>
                        
                        <!-- Récapitulatif -->
                        <div class="registration-summary">
                            <h4>📋 Récapitulatif de votre inscription</h4>
                            <div class="summary-content">
                                <div class="summary-item">
                                    <span class="summary-label">Email :</span>
                                    <span class="summary-value" id="summary-email">-</span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Nom d'utilisateur :</span>
                                    <span class="summary-value" id="summary-username">-</span>
                                </div>
                                <div class="summary-item">
                                    <span class="summary-label">Nom complet :</span>
                                    <span class="summary-value" id="summary-name">-</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-navigation">
                            <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                                ← Précédent
                            </button>
                            <button type="submit" class="btn btn-success btn-large" id="submitBtn">
                                🎮 Créer mon compte
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Indicateur de progression -->
                <div class="progress-indicator">
                    <div class="progress-step active" data-step="1">
                        <span class="step-number">1</span>
                        <span class="step-label">Connexion</span>
                    </div>
                    <div class="progress-step" data-step="2">
                        <span class="step-number">2</span>
                        <span class="step-label">Profil</span>
                    </div>
                    <div class="progress-step" data-step="3">
                        <span class="step-number">3</span>
                        <span class="step-label">Finalisation</span>
                    </div>
                </div>
            </form>
            
            <div class="auth-footer">
                <p>Vous avez déjà un compte ? 
                    <a href="login.php" class="auth-link">Connectez-vous ici</a>
                </p>
            </div>
        </div>
        
        <!-- Sidebar adaptée au contexte -->
        <div class="benefits-card">
            <?php if ($tournament_name): ?>
                <h3>🏆 Inscription au tournoi</h3>
                <div class="tournament-context">
                    <p><strong><?= htmlspecialchars($tournament_name) ?></strong></p>
                    <p>Créez votre compte pour vous inscrire à ce tournoi exclusif !</p>
                </div>
                <hr style="margin: 1.5rem 0; border-color: rgba(255,255,255,0.3);">
            <?php endif; ?>
            

            
            <?php if ($tournament_name): ?>
                <div class="quick-login">
                    <p>Vous avez déjà un compte ?</p>
                    <a href="login.php?redirect=tournament_details.php&id=<?= $_GET['id'] ?? '' ?>" class="btn btn-outline-light">
                        🔐 Se connecter
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Scripts JavaScript -->
<script>
    // Variable pour indiquer si on doit rester sur l'étape 3
    <?php if (isset($stay_on_step_3)): ?>
        window.stayOnStep3 = true;
        
        // Réinitialiser le CAPTCHA après erreur
        document.addEventListener('DOMContentLoaded', function() {
            // Attendre que reCAPTCHA soit chargé
            setTimeout(function() {
                if (typeof grecaptcha !== 'undefined') {
                    try {
                        grecaptcha.reset();
                        console.log('CAPTCHA réinitialisé après erreur');
                    } catch (e) {
                        console.log('Erreur reset CAPTCHA:', e);
                    }
                }
            }, 1000);
        });
    <?php endif; ?>
</script>

<!-- Script de gestion du formulaire -->
<script src="../assets/js/register.js"></script>

<!-- Script reCAPTCHA -->
<script src="https://www.google.com/recaptcha/api.js" async defer></script>

<?php include '../includes/footer.php'; ?>