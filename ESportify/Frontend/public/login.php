<?php
// login.php - Page publique - Connexion d'un utilisateur
require_once '../../Backend/includes/config.php';

// Rediriger si déjà connecté 
if (isset($_SESSION['user_id'])) {
    // Rediriger selon le rôle
    if ($_SESSION['role_id'] == 4) {
        header('Location: ../admin/dashboard.php');
    } else {
        header('Location: ../user/dashboard.php');
    }
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT u.*, r.name as role_name 
                FROM users u 
                LEFT JOIN roles r ON u.role_id = r.id 
                WHERE u.email = ? AND u.status = 'active'
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Connexion réussie
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['role_name'] = $user['role_name'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                
                // Mettre à jour la dernière connexion
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                // Gestion de la redirection
                if (isset($_GET['redirect'])) {
                    $redirect_url = $_GET['redirect'];
                    $redirect_params = '';
                    if (isset($_GET['id'])) {
                        $redirect_params = '?id=' . (int)$_GET['id'];
                    }
                    header('Location: ' . $redirect_url . $redirect_params);
                    exit;
                }
                
                // Redirection par défaut selon le rôle 
                if ($user['role_id'] == 4) { // Admin
                    header('Location: ../admin/dashboard.php');
                } else { // Tous les autres utilisateurs
                    header('Location: ../user/dashboard.php');
                }
                exit;
            } else {
                $error = 'Email ou mot de passe incorrect';
            }
        } catch (Exception $e) {
            $error = 'Erreur lors de la connexion : ' . $e->getMessage();
        }
    }
}

$pageTitle = "Connexion - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Bienvenue sur E-Sportify</h1>
                <p>Participez aux plus grands tournois e-sport et découvrez une immense communauté</p>
            </div>
            
            <div class="form-steps">
                <div class="form-step active">
                    <h3>Informations de connexion</h3>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <?= htmlspecialchars($success) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="login.php" class="register-form">
                        <div class="form-group">
                            <label for="email">Adresse email <span class="required">*</span></label>
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   placeholder="votre@email.com"
                                   required 
                                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Mot de passe <span class="required">*</span></label>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   placeholder="••••••••••••"
                                   required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="auth-footer">
                <p>Vous n'avez pas de compte ? <a href="register.php">Inscrivez-vous gratuitement</a></p>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>