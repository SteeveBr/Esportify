<?php
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';
requireRole(4); // Nécessite le rôle admin

$message = '';
$filter = $_GET['filter'] ?? 'draft'; 

// Traitement des actions admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tournament_id = (int)$_POST['tournament_id'];
    $action = $_POST['action'];
    $admin_notes = trim($_POST['admin_notes'] ?? '');
    
    try {
        $pdo->beginTransaction();
        
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE tournaments SET status = 'open', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$tournament_id]);
            $message = '✅ Tournoi approuvé et ouvert aux inscriptions !';
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE tournaments SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$tournament_id]);
            $message = '❌ Tournoi rejeté et annulé.';
        }
        
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollback();
        $message = '🚨 Erreur : ' . $e->getMessage();
    }
}

// Récupérer les tournois selon le filtre 
$where_clause = "WHERE 1=1";
$params = [];

switch ($filter) {
    case 'draft':
        $where_clause .= " AND t.status = 'draft'";
        break;
    case 'open':
        $where_clause .= " AND t.status = 'open'";
        break;
    case 'cancelled':
        $where_clause .= " AND t.status = 'cancelled'";
        break;
    case 'all':
    default:
        // Tous les tournois
        break;
}


$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name, 
    u.first_name, u.last_name, u.email
    FROM tournaments t 
    LEFT JOIN games g ON t.game_id = g.id 
    LEFT JOIN users u ON t.organizer_id = u.id
    {$where_clause}
    ORDER BY t.created_at DESC
");
$stmt->execute($params);
$tournaments = $stmt->fetchAll();

// Compter les tournois en attente (draft)
$stmt = $pdo->query("SELECT COUNT(*) FROM tournaments WHERE status = 'draft'");
$pending_count = $stmt->fetchColumn();

$pageTitle = "Validation des Tournois - E-Sportify";
include '../includes/header.php';
?>

<main class="admin-content">
    <div class="container">
        <div class="admin-header">
            <h1>🏆 Validation des Tournois</h1>
            <p>Gérer les demandes de création de tournois</p>
            <?php if ($pending_count > 0): ?>
                <div class="urgent-badge">
                    ⏳ <?= $pending_count ?> tournoi(s) en attente de validation
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-info">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>
        
        <!-- Filtres -->
        <div class="filter-tabs">
            <a href="tournament_validation.php?filter=draft" 
                class="filter-tab <?= $filter === 'draft' ? 'active' : '' ?>">
                ⏳ En attente (<?= $pending_count ?>)
            </a>
            <a href="tournament_validation.php?filter=open" 
                class="filter-tab <?= $filter === 'open' ? 'active' : '' ?>">
                ✅ Approuvés
            </a>
            <a href="tournament_validation.php?filter=cancelled" 
                class="filter-tab <?= $filter === 'cancelled' ? 'active' : '' ?>">
                ❌ Annulés
            </a>
            <a href="tournament_validation.php?filter=all" 
                class="filter-tab <?= $filter === 'all' ? 'active' : '' ?>">
                📋 Tous
            </a>
        </div>
        
        <!-- Liste des tournois -->
        <div class="tournaments-list">
            <?php if (empty($tournaments)): ?>
                <div class="no-results">
                    <h3>📭 Aucun tournoi trouvé</h3>
                    <p>Il n'y a pas de tournois dans cette catégorie.</p>
                </div>
            <?php else: ?>
                <?php foreach ($tournaments as $tournament): ?>
                    <div class="tournament-card status-<?= $tournament['status'] ?>">
                        <div class="tournament-header">
                            <h3><?= htmlspecialchars($tournament['name']) ?></h3>
                            <div class="status-badge status-<?= $tournament['status'] ?>">
                                <?php
                                switch($tournament['status']) {
                                    case 'draft': echo '⏳ En attente'; break;
                                    case 'open': echo '✅ Ouvert'; break;
                                    case 'cancelled': echo '❌ Annulé'; break;
                                    case 'ongoing': echo '🔥 En cours'; break;
                                    case 'completed': echo '🏆 Terminé'; break;
                                }
                                ?>
                            </div>
                        </div>
                        
                        <div class="tournament-details">
                            <div class="detail-row">
                                <span class="label">🎮 Jeu :</span>
                                <span class="value"><?= htmlspecialchars($tournament['game_name']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">📅 Début :</span>
                                <span class="value"><?= date('d/m/Y H:i', strtotime($tournament['tournament_start'])) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">📅 Fin :</span>
                                <span class="value"><?= $tournament['tournament_end'] ? date('d/m/Y H:i', strtotime($tournament['tournament_end'])) : 'Non définie' ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">👤 Créé par :</span>
                                <span class="value"><?= htmlspecialchars($tournament['first_name'] . ' ' . $tournament['last_name']) ?> (<?= htmlspecialchars($tournament['email']) ?>)</span>
                            </div>
                            <div class="detail-row">
                                <span class="label">🎯 Équipes max :</span>
                                <span class="value"><?= $tournament['max_teams'] ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">👥 Équipes actuelles :</span>
                                <span class="value"><?= $tournament['current_teams'] ?></span>
                            </div>
                            <?php if ($tournament['entry_fee'] > 0): ?>
                            <div class="detail-row">
                                <span class="label">💳 Frais :</span>
                                <span class="value"><?= number_format($tournament['entry_fee'], 2, ',', ' ') ?>€</span>
                            </div>
                            <?php endif; ?>
                            <?php if ($tournament['prize_pool'] > 0): ?>
                            <div class="detail-row">
                                <span class="label">🏆 Prix :</span>
                                <span class="value"><?= number_format($tournament['prize_pool'], 2, ',', ' ') ?>€</span>
                            </div>
                            <?php endif; ?>
                            <div class="detail-row">
                                <span class="label">📝 Description :</span>
                                <span class="value"><?= nl2br(htmlspecialchars($tournament['description'])) ?></span>
                            </div>
                        </div>
                        
                        <?php if ($tournament['status'] === 'draft'): ?>
                            <div class="tournament-actions">
                                <form method="POST" class="action-form">
                                    <input type="hidden" name="tournament_id" value="<?= $tournament['id'] ?>">
                                    
                                    <div class="action-buttons">
                                        <button type="submit" name="action" value="approve" class="btn btn-success" 
                                                onclick="return confirm('Approuver ce tournoi ?')">
                                            ✅ Approuver et ouvrir
                                        </button>
                                        <button type="submit" name="action" value="reject" class="btn btn-danger" 
                                                onclick="return confirm('Rejeter et annuler ce tournoi ?')">
                                            ❌ Rejeter
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="review-info">
                                <p><strong>Statut :</strong> <?= ucfirst($tournament['status']) ?></p>
                                <p><strong>Modifié le :</strong> <?= date('d/m/Y H:i', strtotime($tournament['updated_at'])) ?></p>
                                
                                <div class="post-actions">
                                    <a href="../public/tournament_details.php?id=<?= $tournament['id'] ?>" 
                                        class="btn btn-small btn-outline">
                                        👁️ Voir les détails
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="admin-nav">
            <a href="dashboard.php" class="btn btn-secondary">
                ⬅️ Retour au dashboard admin
            </a>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>