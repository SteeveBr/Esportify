<?php
// filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\admin\user_management.php
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireRole(4); // Nécessite le rôle admin

// Vérifier que l'utilisateur est admin
if ($_SESSION['role_id'] != 4) {
    header('Location: ../public/index.php');
    exit;
}

// Traitement des actions (bloquer, débloquer, supprimer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['action'])) {
    $user_id = (int)$_POST['user_id'];
    if ($_POST['action'] === 'block') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
        $stmt->execute([$user_id]);
    } elseif ($_POST['action'] === 'unblock') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
        $stmt->execute([$user_id]);
    } elseif ($_POST['action'] === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
    }
}

// Récupérer tous les utilisateurs sauf l'admin
$stmt = $pdo->query("SELECT id, email, first_name, last_name, role_id, status, email_verified FROM users WHERE role_id != 4 ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$pageTitle = "Gestion des utilisateurs";
include '../includes/header.php';
?>

<main class="admin-content">
    <div class="container">
        <h1>👥 Gestion des utilisateurs</h1>
        <?php if (empty($users)): ?>
            <p>Aucun utilisateur trouvé.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Email vérifié</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <?php
                            switch ($user['role_id']) {
                                case 1: echo 'Utilisateur'; break;
                                case 2: echo 'Organisateur'; break;
                                default: echo 'Autre';
                            }
                            ?>
                        </td>
                        <td><?= htmlspecialchars($user['status']) ?></td>
                        <td><?= $user['email_verified'] ? '✅' : '❌' ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <?php if ($user['status'] === 'active'): ?>
                                    <button type="submit" name="action" value="block" class="btn btn-warning">Bloquer</button>
                                <?php else: ?>
                                    <button type="submit" name="action" value="unblock" class="btn btn-success">Débloquer</button>
                                <?php endif; ?>
                                <button type="submit" name="action" value="delete" class="btn btn-danger" onclick="return confirm('Supprimer cet utilisateur ?')">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <a href="dashboard.php" class="btn btn-secondary">⬅️ Retour au dashboard admin</a>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
                <a href="organizer_requests.php" class="btn btn-secondary">Gérer les demandes</a>
            </div>
        </div>
    </div>