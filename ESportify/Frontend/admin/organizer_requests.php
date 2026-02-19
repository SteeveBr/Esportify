<?php
// filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\admin\organizer_requests.php
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireRole(4); // Nécessite le rôle admin

// Traitement des actions (approuver/rejeter)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = (int)$_POST['request_id'];
    $action = $_POST['action'];
    $admin_comment = trim($_POST['admin_comment'] ?? '');
    
    if ($action === 'approve') {
        try {
            $pdo->beginTransaction();
            
            // Récupérer l'utilisateur de la demande
            $stmt = $pdo->prepare("SELECT user_id FROM organizer_requests WHERE id = ?");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();
            
            if ($request) {
                // Mettre à jour le rôle de l'utilisateur (2 = organisateur)
                $stmt = $pdo->prepare("UPDATE users SET role_id = 2 WHERE id = ?");
                $stmt->execute([$request['user_id']]);
                
                // Mettre à jour le statut de la demande
                $stmt = $pdo->prepare("
                    UPDATE organizer_requests 
                    SET status = 'approved', admin_comment = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$admin_comment, $request_id]);
                
                $pdo->commit();
                $success = "✅ Demande approuvée ! L'utilisateur est maintenant organisateur.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur lors de l'approbation : " . $e->getMessage();
        }
    } elseif ($action === 'reject') {
        try {
            $stmt = $pdo->prepare("
                UPDATE organizer_requests 
                SET status = 'rejected', admin_comment = ? 
                WHERE id = ?
            ");
            $stmt->execute([$admin_comment, $request_id]);
            $success = "❌ Demande rejetée.";
        } catch (Exception $e) {
            $error = "Erreur lors du rejet : " . $e->getMessage();
        }
    }
}

// Récupérer toutes les demandes organisateur 
$stmt = $pdo->prepare("
    SELECT 
        or_req.*,
        u.first_name, u.last_name, u.email, u.created_at as user_created_at,
        GROUP_CONCAT(g.name SEPARATOR ', ') as game_names
    FROM organizer_requests or_req
    JOIN users u ON or_req.user_id = u.id
    LEFT JOIN games g ON FIND_IN_SET(g.id, or_req.games)
    GROUP BY or_req.id
    ORDER BY 
        CASE or_req.status 
            WHEN 'pending' THEN 1 
            WHEN 'approved' THEN 2 
            WHEN 'rejected' THEN 3 
        END,
        or_req.created_at DESC
");
$stmt->execute();
$requests = $stmt->fetchAll();

$pageTitle = "Demandes Organisateur - E-Sportify Admin";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <h1>🔗 Demandes de rôle organisateur</h1>
        <p>Gérez les demandes d'accès au rôle organisateur des utilisateurs.</p>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if (empty($requests)): ?>
            <div class="no-requests">
                <p>📭 Aucune demande d'organisateur pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="requests-grid">
                <?php foreach ($requests as $request): ?>
                    <div class="request-card status-<?= $request['status'] ?>">
                        <div class="request-header">
                            <h3><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></h3>
                            <span class="status-badge status-<?= $request['status'] ?>">
                                <?= ucfirst($request['status']) ?>
                            </span>
                        </div>
                        
                        <div class="request-info">
                            <p><strong>📧 Email :</strong> <?= htmlspecialchars($request['email']) ?></p>
                            <p><strong>📅 Demande faite le :</strong> <?= date('d/m/Y H:i', strtotime($request['created_at'])) ?></p>
                            <p><strong>🎮 Jeux concernés :</strong> <?= htmlspecialchars($request['game_names'] ?: 'Non spécifié') ?></p>
                            
                            <?php if ($request['discord_username']): ?>
                                <p><strong>💬 Discord :</strong> <?= htmlspecialchars($request['discord_username']) ?></p>
                            <?php endif; ?>
                            
                            <?php if ($request['twitch_channel']): ?>
                                <p><strong>📺 Twitch :</strong> <?= htmlspecialchars($request['twitch_channel']) ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="request-details">
                            <?php if ($request['experience']): ?>
                                <div class="detail-section">
                                    <h4>🏆 Expérience :</h4>
                                    <p><?= nl2br(htmlspecialchars($request['experience'])) ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="detail-section">
                                <h4>💡 Motivation :</h4>
                                <p><?= nl2br(htmlspecialchars($request['motivation'])) ?></p>
                            </div>
                            
                            <?php if ($request['previous_tournaments']): ?>
                                <div class="detail-section">
                                    <h4>🏅 Tournois organisés :</h4>
                                    <p><?= nl2br(htmlspecialchars($request['previous_tournaments'])) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($request['admin_comment']): ?>
                            <div class="admin-comment">
                                <h4>📝 Commentaire admin :</h4>
                                <p><?= nl2br(htmlspecialchars($request['admin_comment'])) ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($request['status'] === 'pending'): ?>
                            <div class="request-actions">
                                <h4>Actions :</h4>
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                    
                                    <div class="form-group">
                                        <label for="admin_comment_<?= $request['id'] ?>">Commentaire (optionnel) :</label>
                                        <textarea id="admin_comment_<?= $request['id'] ?>" name="admin_comment" rows="2" 
                                                    placeholder="Commentaire pour l'utilisateur..."></textarea>
                                    </div>
                                    
                                    <div class="action-buttons">
                                        <button type="submit" name="action" value="approve" class="btn btn-success"
                                                onclick="return confirm('Approuver cette demande ?')">
                                            ✅ Approuver
                                        </button>
                                        <button type="submit" name="action" value="reject" class="btn btn-danger"
                                                onclick="return confirm('Rejeter cette demande ?')">
                                            ❌ Rejeter
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>