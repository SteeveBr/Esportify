<?php
// manage_tournament.php - Gestion d'un tournoi par l'organisateur
require_once '../../Backend/includes/config.php';
require_once '../includes/auth_check.php';

requireLogin();

$tournament_id = $_GET['id'] ?? 0;

// Vérifier que l'utilisateur est bien l'organisateur de ce tournoi
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name
    FROM tournaments t
    JOIN games g ON t.game_id = g.id
    WHERE t.id = ?
");
$stmt->execute([$tournament_id]);
$tournament = $stmt->fetch();

if (!$tournament) {
    $_SESSION['error'] = 'Tournoi introuvable';
    header('Location: organizer_dashboard.php');
    exit;
}

// Vérifier que l'utilisateur connecté est bien l'organisateur
if ($tournament['organizer_id'] != $_SESSION['user_id']) {
    $_SESSION['error'] = 'Vous n\'êtes pas autorisé à gérer ce tournoi';
    header('Location: organizer_dashboard.php');
    exit;
}

// Récupérer les équipes inscrites
$stmt = $pdo->prepare("
    SELECT DISTINCT 
        t.*, 
        r.id as registration_id, 
        r.status as registration_status,
        r.registration_date,
        u.username as captain_username,
        u.first_name as captain_first_name,
        u.last_name as captain_last_name
    FROM teams t
    JOIN registrations r ON r.team_id = t.id
    LEFT JOIN users u ON t.captain_id = u.id
    WHERE r.tournament_id = ?
    ORDER BY r.registration_date ASC
");
$stmt->execute([$tournament_id]);
$registered_teams = $stmt->fetchAll();

// Récupérer tous les matchs
$stmt = $pdo->prepare("
    SELECT m.*, 
           t1.name as team1_name, 
           t2.name as team2_name,
           tw.name as winner_name
    FROM matches m
    LEFT JOIN teams t1 ON m.team1_id = t1.id
    LEFT JOIN teams t2 ON m.team2_id = t2.id
    LEFT JOIN teams tw ON m.winner_id = tw.id
    WHERE m.tournament_id = ?
    ORDER BY m.round_number, m.match_number
");
$stmt->execute([$tournament_id]);
$matches = $stmt->fetchAll();

// Organiser les matchs par rounds
$matches_by_round = [];
foreach ($matches as $match) {
    $matches_by_round[$match['round_number']][] = $match;
}

$pageTitle = "Gérer : " . htmlspecialchars($tournament['name']);
include '../includes/header.php';
?>

<!-- DEBUG INFO -->
<!--
    Tournoi ID: <?= $tournament_id ?>
    Équipes inscrites: <?= count($registered_teams) ?>
    Matchs créés: <?= count($matches) ?>
    Rounds: <?= count($matches_by_round) ?>
-->

<main class="page-content">
    <div class="container">
        <div class="manage-tournament">
            <!-- Header -->
            <header class="tournament-manage-header">
                <div class="header-top">
                    <a href="organizer_dashboard.php" class="btn-back">← Retour au dashboard</a>
                    <div class="tournament-status-badge status-<?= $tournament['status'] ?>">
                        <?= strtoupper($tournament['status']) ?>
                    </div>
                </div>
                <h1><?= htmlspecialchars($tournament['name']) ?></h1>
                <p class="tournament-meta">
                    🎮 <?= htmlspecialchars($tournament['game_name']) ?> | 
                    📅 <?= date('d/m/Y', strtotime($tournament['tournament_start'])) ?> |
                    👥 <?= count($registered_teams) ?>/<?= $tournament['max_teams'] ?> équipes
                </p>
            </header>

            <!-- Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?= $_SESSION['success'] ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <?= $_SESSION['error'] ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Onglets -->
            <div class="manage-tabs">
                <button class="tab-btn active" data-tab="details">📋 Détails</button>
                <button class="tab-btn" data-tab="matches">⚔️ Matchs</button>
                <button class="tab-btn" data-tab="teams">👥 Inscrits (<?= count($registered_teams) ?>)</button>
            </div>

            <!-- Contenu des onglets -->
            <div class="tab-content">
                <!-- Onglet Détails -->
                <div class="tab-panel active" id="details-panel">
                    <p style="color: lime; font-weight: bold;">✅ DEBUG: Onglet Détails chargé</p>
                    <div class="details-grid">
                        <div class="detail-card">
                            <h3>ℹ️ Informations générales</h3>
                            <ul class="info-list">
                                <li><strong>Format :</strong> <?= ucfirst($tournament['format']) ?></li>
                                <li><strong>Taille d'équipe :</strong> <?= $tournament['team_size'] ?> joueur(s)</li>
                                <li><strong>Prix :</strong> <?= $tournament['prize_pool'] ? $tournament['prize_pool'] . ' €' : 'Aucun' ?></li>
                                <li><strong>Statut :</strong> <span class="badge-<?= $tournament['status'] ?>"><?= $tournament['status'] ?></span></li>
                            </ul>
                        </div>

                        <div class="detail-card">
                            <h3>📅 Dates importantes</h3>
                            <ul class="info-list">
                                <li><strong>Inscription :</strong> <?= date('d/m/Y', strtotime($tournament['registration_start'])) ?> → <?= date('d/m/Y', strtotime($tournament['registration_end'])) ?></li>
                                <li><strong>Début tournoi :</strong> <?= date('d/m/Y à H:i', strtotime($tournament['tournament_start'])) ?></li>
                                <?php if ($tournament['tournament_end']): ?>
                                    <li><strong>Fin prévue :</strong> <?= date('d/m/Y à H:i', strtotime($tournament['tournament_end'])) ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>

                        <div class="detail-card full-width">
                            <h3>📝 Description</h3>
                            <p><?= nl2br(htmlspecialchars($tournament['description'] ?? 'Aucune description')) ?></p>
                        </div>

                        <?php if ($tournament['rules']): ?>
                            <div class="detail-card full-width">
                                <h3>📜 Règlement</h3>
                                <p><?= nl2br(htmlspecialchars($tournament['rules'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="actions-section">
                        <h3>⚙️ Actions</h3>
                        <div class="action-buttons">
                            <a href="edit_tournament.php?id=<?= $tournament_id ?>" class="btn btn-secondary">
                                ✏️ Modifier le tournoi
                            </a>
                            <?php if ($tournament['status'] === 'open' && count($registered_teams) > 0): ?>
                                <form method="POST" action="process_tournament_action.php" style="display: inline;">
                                    <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
                                    <input type="hidden" name="action" value="start">
                                    <button type="submit" class="btn btn-primary" onclick="return confirm('Démarrer le tournoi maintenant ?')">
                                        🚀 Démarrer le tournoi
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Onglet Matchs -->
                <div class="tab-panel" id="matches-panel">
                    <p style="color: lime; font-weight: bold;">✅ DEBUG: Onglet Matchs chargé (<?= count($matches) ?> matchs)</p>
                    <?php if (empty($matches)): ?>
                        <!-- Aucun match n'existe -->
                        <div class="empty-state">
                            <div class="empty-icon">⚔️</div>
                            <h3>Aucun match créé</h3>
                            <p>Générez automatiquement le bracket ou ajoutez des matchs manuellement.</p>
                            
                            <?php if (count($registered_teams) >= 2): ?>
                                <button class="btn btn-primary" id="generate-bracket-btn">
                                    🎲 Générer le bracket automatiquement
                                </button>
                                <p class="help-text">
                                    <?= count($registered_teams) ?> équipes inscrites → <?= count($registered_teams) - 1 ?> matchs seront créés
                                </p>
                            <?php else: ?>
                                <p class="text-warning">⚠️ Il faut au moins 2 équipes inscrites pour générer un bracket.</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Liste des matchs par rounds -->
                        <div class="matches-header">
                            <h3>🏆 Bracket du tournoi (<?= count($matches) ?> matchs)</h3>
                        </div>

                        <?php foreach ($matches_by_round as $round_num => $round_matches): ?>
                            <div class="round-section">
                                <h4 class="round-title">Round <?= $round_num ?></h4>
                                <div class="matches-grid">
                                    <?php foreach ($round_matches as $match): ?>
                                        <div class="match-card" data-match-id="<?= $match['id'] ?>">
                                            <div class="match-header">
                                                <span class="match-number">Match #<?= $match['match_number'] ?></span>
                                                <span class="match-status status-<?= $match['status'] ?>">
                                                    <?php
                                                    $status_labels = [
                                                        'pending' => '⏸️ En attente',
                                                        'ongoing' => '🔥 En cours',
                                                        'completed' => '✅ Terminé',
                                                        'forfeit' => '🚫 Forfait'
                                                    ];
                                                    echo $status_labels[$match['status']] ?? $match['status'];
                                                    ?>
                                                </span>
                                            </div>

                                            <div class="match-teams">
                                                <div class="team <?= $match['winner_id'] == $match['team1_id'] ? 'winner' : '' ?>">
                                                    <span class="team-name"><?= htmlspecialchars($match['team1_name'] ?? 'TBD') ?></span>
                                                    <input type="number" 
                                                           class="score-input" 
                                                           value="<?= $match['score_team1'] ?? 0 ?>"
                                                           data-team="team1"
                                                           min="0"
                                                           <?= $match['status'] === 'completed' ? 'disabled' : '' ?>>
                                                </div>
                                                <div class="vs-divider">VS</div>
                                                <div class="team <?= $match['winner_id'] == $match['team2_id'] ? 'winner' : '' ?>">
                                                    <input type="number" 
                                                           class="score-input" 
                                                           value="<?= $match['score_team2'] ?? 0 ?>"
                                                           data-team="team2"
                                                           min="0"
                                                           <?= $match['status'] === 'completed' ? 'disabled' : '' ?>>
                                                    <span class="team-name"><?= htmlspecialchars($match['team2_name'] ?? 'TBD') ?></span>
                                                </div>
                                            </div>

                                            <div class="match-actions">
                                                <select class="status-select" <?= $match['status'] === 'completed' ? 'disabled' : '' ?>>
                                                    <option value="pending" <?= $match['status'] === 'pending' ? 'selected' : '' ?>>En attente</option>
                                                    <option value="ongoing" <?= $match['status'] === 'ongoing' ? 'selected' : '' ?>>En cours</option>
                                                    <option value="completed" <?= $match['status'] === 'completed' ? 'selected' : '' ?>>Terminé</option>
                                                    <option value="forfeit" <?= $match['status'] === 'forfeit' ? 'selected' : '' ?>>Forfait</option>
                                                </select>
                                                <?php if ($match['status'] !== 'completed'): ?>
                                                    <button class="btn btn-primary btn-sm save-match-btn">
                                                        💾 Enregistrer
                                                    </button>
                                                <?php endif; ?>
                                            </div>

                                            <?php if ($match['scheduled_time']): ?>
                                                <div class="match-time">
                                                    🕐 <?= date('d/m/Y à H:i', strtotime($match['scheduled_time'])) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Onglet Inscrits -->
                <div class="tab-panel" id="teams-panel">
                    <p style="color: lime; font-weight: bold;">✅ DEBUG: Onglet Inscrits chargé (<?= count($registered_teams) ?> équipes)</p>
                    <?php if (empty($registered_teams)): ?>
                        <div class="empty-state">
                            <div class="empty-icon">👥</div>
                            <h3>Aucune inscription</h3>
                            <p>Aucune équipe n'est encore inscrite à ce tournoi.</p>
                        </div>
                    <?php else: ?>
                        <div class="teams-header" style="margin-bottom: 1.5rem;">
                            <h3>📋 Équipes inscrites (<?= count($registered_teams) ?>)</h3>
                            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                                <span class="badge-confirmed" style="padding: 0.5rem 1rem;">
                                    ✅ <?= count(array_filter($registered_teams, fn($t) => $t['registration_status'] === 'confirmed')) ?> Confirmées
                                </span>
                                <span class="badge-pending" style="padding: 0.5rem 1rem;">
                                    ⏳ <?= count(array_filter($registered_teams, fn($t) => $t['registration_status'] === 'pending')) ?> En attente
                                </span>
                            </div>
                        </div>
                        
                        <div class="teams-list">
                            <?php foreach ($registered_teams as $team): ?>
                                <div class="team-item" style="flex-direction: column; align-items: stretch;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                                        <div class="team-info">
                                            <?php if ($team['logo']): ?>
                                                <img src="<?= htmlspecialchars($team['logo']) ?>" alt="<?= htmlspecialchars($team['name']) ?>" class="team-logo">
                                            <?php else: ?>
                                                <div class="team-logo-placeholder">⭐</div>
                                            <?php endif; ?>
                                            <div>
                                                <h4><?= htmlspecialchars($team['name']) ?></h4>
                                                <?php if ($team['tag']): ?>
                                                    <span class="team-tag">[<?= htmlspecialchars($team['tag']) ?>]</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="team-status">
                                            <span class="badge-<?= $team['registration_status'] ?>">
                                                <?php
                                                switch($team['registration_status']) {
                                                    case 'confirmed': echo '✅ Confirmée'; break;
                                                    case 'pending': echo '⏳ En attente'; break;
                                                    case 'cancelled': echo '🚫 Annulée'; break;
                                                    case 'disqualified': echo '❌ Disqualifiée'; break;
                                                    default: echo ucfirst($team['registration_status']);
                                                }
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.75rem; padding: 0.75rem; background: rgba(0,0,0,0.2); border-radius: 8px; font-size: 0.9rem;">
                                        <?php if ($team['captain_username']): ?>
                                            <div>
                                                <strong style="color: rgba(255,255,255,0.6);">👤 Capitaine:</strong><br>
                                                <span><?= htmlspecialchars($team['captain_first_name'] . ' ' . $team['captain_last_name']) ?></span>
                                                <span style="color: rgba(255,255,255,0.5);"> (@<?= htmlspecialchars($team['captain_username']) ?>)</span>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <strong style="color: rgba(255,255,255,0.6);">📅 Inscrit le:</strong><br>
                                            <span><?= date('d/m/Y à H:i', strtotime($team['registration_date'])) ?></span>
                                        </div>
                                        <?php if ($team['description']): ?>
                                            <div style="grid-column: 1 / -1;">
                                                <strong style="color: rgba(255,255,255,0.6);">📝 Description:</strong><br>
                                                <span><?= htmlspecialchars($team['description']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tournamentId = <?= $tournament_id ?>;
    
    console.log('🔧 Script chargé, tournament_id:', tournamentId);

    // Gestion des onglets
    const tabs = document.querySelectorAll('.tab-btn');
    const panels = document.querySelectorAll('.tab-panel');
    
    console.log('📋 Onglets trouvés:', tabs.length);
    console.log('📄 Panels trouvés:', panels.length);

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            console.log('🖱️ Clic sur onglet:', targetTab);
            
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            
            this.classList.add('active');
            const targetPanel = document.getElementById(targetTab + '-panel');
            console.log('🎯 Panel cible:', targetPanel);
            
            if (targetPanel) {
                targetPanel.classList.add('active');
                console.log('✅ Panel activé:', targetTab + '-panel');
            } else {
                console.error('❌ Panel introuvable:', targetTab + '-panel');
            }
        });
    });

    // Génération du bracket
    const generateBtn = document.getElementById('generate-bracket-btn');
    if (generateBtn) {
        generateBtn.addEventListener('click', function() {
            if (!confirm('Générer automatiquement le bracket ? Cette action créera tous les matchs.')) {
                return;
            }

            this.disabled = true;
            this.textContent = '⏳ Génération en cours...';

            fetch('../../Backend/api/bracket_generate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tournament_id: tournamentId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Erreur : ' + data.error);
                    this.disabled = false;
                    this.textContent = '🎲 Générer le bracket';
                }
            })
            .catch(error => {
                alert('Erreur réseau : ' + error);
                this.disabled = false;
                this.textContent = '🎲 Générer le bracket';
            });
        });
    }

    // Sauvegarde des matchs
    const matchCards = document.querySelectorAll('.match-card');
    matchCards.forEach(card => {
        const saveBtn = card.querySelector('.save-match-btn');
        if (!saveBtn) return;

        saveBtn.addEventListener('click', function() {
            const matchId = card.getAttribute('data-match-id');
            const scoreTeam1 = card.querySelector('.score-input[data-team="team1"]').value;
            const scoreTeam2 = card.querySelector('.score-input[data-team="team2"]').value;
            const status = card.querySelector('.status-select').value;

            saveBtn.disabled = true;
            saveBtn.textContent = '⏳...';

            fetch('../../Backend/api/match_update.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    match_id: matchId,
                    score_team1: parseInt(scoreTeam1),
                    score_team2: parseInt(scoreTeam2),
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    saveBtn.textContent = '✅ Enregistré !';
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else {
                    alert('Erreur : ' + data.error);
                    saveBtn.disabled = false;
                    saveBtn.textContent = '💾 Enregistrer';
                }
            })
            .catch(error => {
                alert('Erreur réseau : ' + error);
                saveBtn.disabled = false;
                saveBtn.textContent = '💾 Enregistrer';
            });
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>