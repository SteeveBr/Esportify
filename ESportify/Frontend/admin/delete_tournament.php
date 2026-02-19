<?php
// delete_tournament.php
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireRole(4); // Nécessite le rôle admin

// Vérifier si l'utilisateur est admin (role_id = 4)
if ($_SESSION['role_id'] != 4) {
    header('Location: ../public/index.php');
    exit;
}

// Vérifier si un ID de tournoi est fourni
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'Tournoi non trouvé';
    header('Location: dashboard.php');
    exit;
}

$tournament_id = (int)$_GET['id'];

// Récupérer le tournoi avec les informations du créateur
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name, u.first_name, u.last_name, u.username
    FROM tournaments t 
    LEFT JOIN games g ON t.game_id = g.id 
    LEFT JOIN users u ON t.created_by = u.id
    WHERE t.id = ?
");
$stmt->execute([$tournament_id]);
$tournament = $stmt->fetch();

if (!$tournament) {
    $_SESSION['error'] = 'Tournoi non trouvé';
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

// Traitement de la suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['confirm_delete']) || $_POST['confirm_delete'] !== 'DELETE') {
        $error = 'Veuillez taper "DELETE" pour confirmer la suppression';
    } elseif (!isset($_POST['final_confirm'])) {
        $error = 'Veuillez cocher la case de confirmation finale';
    } else {
        try {
            // Commencer une transaction
            $pdo->beginTransaction();
            
            // Supprimer le tournoi
            $stmt = $pdo->prepare("DELETE FROM tournaments WHERE id = ?");
            $deleted = $stmt->execute([$tournament_id]);
            
            if ($deleted && $stmt->rowCount() > 0) {
                $pdo->commit();
                $_SESSION['success'] = 'Tournoi "' . $tournament['name'] . '" supprimé avec succès';
                
                // Log de l'action pour l'audit
                error_log("TOURNAMENT_DELETED: Tournament ID {$tournament_id} '{$tournament['name']}' deleted by admin {$_SESSION['user_id']}");
                
                header('Location: dashboard.php');
                exit;
            } else {
                $pdo->rollback();
                $error = 'Erreur lors de la suppression du tournoi';
            }
        } catch (Exception $e) {
            $pdo->rollback();
            $error = 'Erreur lors de la suppression : ' . $e->getMessage();
            error_log("TOURNAMENT_DELETE_ERROR: " . $e->getMessage());
        }
    }
}

$pageTitle = "Supprimer le tournoi - E-Sportify";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <div class="delete-tournament-header">
            <h1>🗑️ Supprimer le tournoi (Admin)</h1>
            <p class="warning-text">⚠️ <strong>ATTENTION :</strong> Cette action est irréversible !</p>
        </div>
        
        <!-- Informations du tournoi à supprimer -->
        <div class="tournament-info-card">
            <h2>Tournoi à supprimer :</h2>
            <div class="tournament-details">
                <div class="detail-row">
                    <span class="label">📋 Nom :</span>
                    <span class="value"><?= htmlspecialchars($tournament['name']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">🎮 Jeu :</span>
                    <span class="value"><?= htmlspecialchars($tournament['game_name']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">📅 Date :</span>
                    <span class="value"><?= date('d/m/Y H:i', strtotime($tournament['tournament_date'])) ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">👤 Créé par :</span>
                    <span class="value"><?= htmlspecialchars($tournament['first_name'] . ' ' . $tournament['last_name']) ?> (<?= htmlspecialchars($tournament['username']) ?>)</span>
                </div>
                <div class="detail-row">
                    <span class="label">👥 Participants max :</span>
                    <span class="value"><?= $tournament['max_participants'] ?></span>
                </div>
                <div class="detail-row">
                    <span class="label">📊 Statut :</span>
                    <span class="value status-<?= $tournament['status'] ?>">
                        <?php
                        switch($tournament['status']) {
                            case 'pending': echo '⏳ En attente de validation'; break;
                            case 'approved': echo '✅ Approuvé'; break;
                            case 'rejected': echo '❌ Rejeté'; break;
                            default: echo ucfirst($tournament['status']);
                        }
                        ?>
                    </span>
                </div>
                <?php if ($tournament['prize_pool'] > 0): ?>
                <div class="detail-row">
                    <span class="label">💰 Prix :</span>
                    <span class="value"><?= number_format($tournament['prize_pool'], 0, ',', ' ') ?>€</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Avertissements -->
        <div class="warnings-section">
            <h3>⚠️ Conséquences de la suppression :</h3>
            <ul class="warning-list">
                <li>🗑️ <strong>Le tournoi sera définitivement supprimé</strong></li>
                <li>👥 <strong>Tous les participants inscrits seront désinscris</strong></li>
                <li>📊 <strong>Toutes les données seront perdues</strong></li>
                <li>🏆 <strong>Les résultats et classements seront effacés</strong></li>
                <li>📧 <strong>Le créateur ne sera PAS notifié automatiquement</strong></li>
            </ul>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <strong>Erreur :</strong> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire de suppression -->
        <form method="POST" action="delete_tournament.php?id=<?= $tournament_id ?>" class="delete-form" id="deleteForm">
            <div class="confirmation-steps">
                <div class="step">
                    <h4>📝 Étape 1 : Confirmation textuelle</h4>
                    <p>Pour confirmer la suppression, tapez exactement <code>DELETE</code> dans le champ ci-dessous :</p>
                    <div class="form-group">
                        <input type="text" id="confirm_delete" name="confirm_delete" 
                                placeholder="Tapez DELETE pour confirmer" 
                                class="confirm-input" required>
                    </div>
                </div>
                
                <div class="step">
                    <h4>✅ Étape 2 : Confirmation finale</h4>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="final_confirm" name="final_confirm" required>
                            <span class="checkmark"></span>
                            Je comprends que cette action est irréversible et je veux supprimer définitivement ce tournoi
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-danger" id="deleteBtn" disabled>
                    🗑️ SUPPRIMER DÉFINITIVEMENT
                </button>
                <a href="dashboard.php" class="btn btn-secondary">
                    ↩️ Retour au dashboard admin
                </a>
                <a href="tournament_validation.php" class="btn btn-outline">
                    🏆 Retour aux validations
                </a>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmInput = document.getElementById('confirm_delete');
    const finalCheckbox = document.getElementById('final_confirm');
    const deleteBtn = document.getElementById('deleteBtn');
    const deleteForm = document.getElementById('deleteForm');
    
    // Fonction pour vérifier si on peut activer le bouton
    function checkFormValidity() {
        const textConfirm = confirmInput.value.trim() === 'DELETE';
        const checkboxConfirm = finalCheckbox.checked;
        
        if (textConfirm && checkboxConfirm) {
            deleteBtn.disabled = false;
            deleteBtn.classList.add('enabled');
        } else {
            deleteBtn.disabled = true;
            deleteBtn.classList.remove('enabled');
        }
    }
    
    // Écouter les changements
    confirmInput.addEventListener('input', checkFormValidity);
    finalCheckbox.addEventListener('change', checkFormValidity);
    
    // Confirmation finale avant soumission
    deleteForm.addEventListener('submit', function(e) {
        if (!confirm('DERNIÈRE CONFIRMATION : Êtes-vous absolument sûr de vouloir supprimer ce tournoi ?')) {
            e.preventDefault();
            return false;
        }
        
        if (!confirm('Cette action supprimera définitivement le tournoi et toutes les données associées. Continuer ?')) {
            e.preventDefault();
            return false;
        }
        
        // Désactiver le bouton pour éviter les doubles clics
        deleteBtn.disabled = true;
        deleteBtn.textContent = '🔄 Suppression en cours...';
    });
    
    // Validation en temps réel de la saisie
    confirmInput.addEventListener('input', function() {
        if (this.value.trim() === 'DELETE') {
            this.classList.add('valid');
            this.classList.remove('invalid');
        } else {
            this.classList.add('invalid');
            this.classList.remove('valid');
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>