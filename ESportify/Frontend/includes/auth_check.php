<?php
// Vérifier si la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fonction pour vérifier si l'utilisateur est connecté
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../public/login.php');
        exit;
    }
}

// Fonction pour vérifier un rôle spécifique
function requireRole($required_role) {
    requireLogin();
    if ($_SESSION['role_id'] != $required_role) {
        // Rediriger vers la page appropriée selon le rôle actuel
        if ($_SESSION['role_id'] == 4) {
            header('Location: ../admin/dashboard.php');
        } else {
            header('Location: ../user/dashboard.php');
        }
        exit;
    }
}

// Bloquer les users de la zone admin
function blockUserFromAdmin() {
    if (isset($_SESSION['user_id']) && $_SESSION['role_id'] != 4) {
        $current_path = $_SERVER['PHP_SELF'];
        if (strpos($current_path, '/admin/') !== false) {
            header('Location: ../user/dashboard.php');
            exit;
        }
    }
}

// Fonction pour interdire l'accès aux connectés (pour login/register)
function requireGuest() {
    if (isset($_SESSION['user_id'])) {
        if ($_SESSION['role_id'] == 4) {
            header('Location: ../admin/dashboard.php');
        } else {
            header('Location: ../user/dashboard.php');
        }
        exit;
    }
}

// Vérifier si l'email est vérifié pour certaines actions
function requireEmailVerification() {
    if (isset($_SESSION['user_id']) && !$_SESSION['email_verified']) {
        $_SESSION['error'] = 'Vous devez d\'abord activer votre compte par email.';
        header('Location: ../public/email_verification.php');
        exit;
    }
}

// Auto-vérification selon le chemin
$current_path = $_SERVER['PHP_SELF'];

// Pages qui nécessitent d'être connecté
if (strpos($current_path, '/user/') !== false || strpos($current_path, '/admin/') !== false) {
    requireLogin();
}

// Pages admin qui nécessitent le rôle admin
if (strpos($current_path, '/admin/') !== false) {
    requireRole(4);
}


// Vérifier si l'utilisateur peut créer des tournois
function canCreateTournament() {
    return isset($_SESSION['role_id']) && ($_SESSION['role_id'] == 2 || $_SESSION['role_id'] == 4);
}

// Exiger le rôle organisateur OU admin pour créer des tournois
function requireOrganizerOrAdmin() {
    requireLogin(); // S'assurer que l'utilisateur est connecté
    
    if (!canCreateTournament()) {
        if (isset($_SESSION['role_id']) && $_SESSION['role_id'] == 4) {
            // Admin : erreur bizarre, rediriger vers admin dashboard
            $_SESSION['error'] = 'Erreur de session admin. Veuillez vous reconnecter.';
            header('Location: ../admin/dashboard.php');
        } else {
            // Utilisateur normal : rediriger vers demande organisateur
            $_SESSION['error'] = 'Vous devez être organisateur pour créer des tournois.';
            header('Location: request_organizer.php');
        }
        exit;
    }
}

?>