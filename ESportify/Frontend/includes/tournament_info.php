<?php
?>
<div class="tournament-info-container">
    <div class="tournament-content-info">
        <section class="description">
            <h3>📋 Description</h3>
            <p><?= nl2br(htmlspecialchars($tournament['description'])) ?></p>
        </section>

        <section class="details">
            <h3>ℹ️ Informations</h3>
            <ul>
                <li><strong>Organisateur :</strong> <?= htmlspecialchars($tournament['first_name'] . ' ' . $tournament['last_name']) ?></li>
                <li><strong>Participants :</strong> <?= $current_registrations ?>/<?= $tournament['max_teams'] ?></li>
                <li><strong>Date de début :</strong> <?= date('d/m/Y à H:i', strtotime($tournament['tournament_start'])) ?></li>
                <?php if ($tournament['status'] === 'completed'): ?>
                    <li><strong>Date de fin :</strong> <?= date('d/m/Y à H:i', strtotime($tournament['tournament_end'])) ?></li>
                <?php endif; ?>
                <?php if ($tournament['entry_fee'] > 0): ?>
                    <li><strong>Frais d'inscription :</strong> <?= $tournament['entry_fee'] ?>€</li>
                <?php endif; ?>
                <?php if ($tournament['prize_pool']): ?>
                    <li><strong>Récompenses :</strong> <?= htmlspecialchars($tournament['prize_pool']) ?></li>
                <?php endif; ?>
            </ul>
        </section>

        <?php if ($tournament['status'] === 'completed'): ?>
            <!-- Résultats finaux -->
            <section class="tournament-results">
                <h3>🏆 Résultats</h3>
                <?php
                $stmt = $pdo->prepare("
                    SELECT tt.team_name, tr.final_position, tr.prize_amount
                    FROM tournament_results tr
                    JOIN tournament_teams tt ON tr.team_id = tt.id
                    WHERE tr.tournament_id = ?
                    ORDER BY tr.final_position ASC
                ");
                $stmt->execute([$tournament_id]);
                $results = $stmt->fetchAll();
                ?>
                
                <?php if ($results): ?>
                    <div class="results-podium">
                        <?php foreach ($results as $index => $result): ?>
                            <div class="podium-position position-<?= $result['final_position'] ?>">
                                <div class="position-medal">
                                    <?php
                                    switch($result['final_position']) {
                                        case 1: echo '🥇'; break;
                                        case 2: echo '🥈'; break;
                                        case 3: echo '🥉'; break;
                                        default: echo '#' . $result['final_position'];
                                    }
                                    ?>
                                </div>
                                <div class="team-name"><?= htmlspecialchars($result['team_name']) ?></div>
                                <?php if ($result['prize_amount']): ?>
                                    <div class="prize-amount"><?= $result['prize_amount'] ?>€</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Les résultats ne sont pas encore disponibles.</p>
                <?php endif; ?>
            </section>

            <!-- Statistiques du tournoi -->
            <section class="tournament-stats">
                <h3>📊 Statistiques</h3>
                <?php
                $stmt = $pdo->prepare("
                    SELECT 
                        COUNT(*) as total_matches,
                        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_matches,
                        AVG(TIMESTAMPDIFF(MINUTE, actual_start, end_time)) as avg_match_duration
                    FROM tournament_matches 
                    WHERE tournament_id = ?
                ");
                $stmt->execute([$tournament_id]);
                $stats = $stmt->fetch();
                ?>
                
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-number"><?= $current_registrations ?></div>
                        <div class="stat-label">Participants</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?= $stats['total_matches'] ?? 0 ?></div>
                        <div class="stat-label">Matchs joués</div>
                    </div>
                    <?php if ($stats['avg_match_duration']): ?>
                        <div class="stat-item">
                            <div class="stat-number"><?= round($stats['avg_match_duration']) ?>min</div>
                            <div class="stat-label">Durée moyenne</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tournament['status'] === 'draft'): ?>
            <!-- Information pour tournoi en attente -->
            <section class="draft-info">
                <h3>⏳ Tournoi en attente</h3>
                <div class="draft-notice">
                    <p>Ce tournoi est actuellement en attente de validation par un administrateur.</p>
                    <p>Les inscriptions s'ouvriront dès que le tournoi sera approuvé.</p>
                    <?php if (!empty($tournament['registration_start'])): ?>
                        <p><strong>Ouverture prévue :</strong> <?= date('d/m/Y à H:i', strtotime($tournament['registration_start'])) ?></p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tournament['status'] === 'cancelled'): ?>
            <!-- Information pour tournoi annulé -->
            <section class="cancelled-info">
                <h3>❌ Tournoi annulé</h3>
                <div class="cancelled-notice">
                    <p>Ce tournoi a été annulé par l'organisateur.</p>
                    <?php if (!empty($tournament['cancellation_reason'])): ?>
                        <p><strong>Raison :</strong> <?= htmlspecialchars($tournament['cancellation_reason']) ?></p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (in_array($tournament['status'], ['draft', 'open']) && strtotime($tournament['tournament_start']) > time()): ?>
            <!-- Compte à rebours jusqu'au début -->
            <section class="tournament-countdown">
                <h3>⏰ Début du tournoi dans</h3>
                <div class="countdown-timer" data-target="<?= date('c', strtotime($tournament['tournament_start'])) ?>">
                    <div class="countdown-item">
                        <span class="countdown-number" id="days">00</span>
                        <span class="countdown-label">Jours</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-number" id="hours">00</span>
                        <span class="countdown-label">Heures</span>
                    </div>
                    <div class="countdown-item">
                        <span class="countdown-number" id="minutes">00</span>
                        <span class="countdown-label">Minutes</span>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($tournament['rules']): ?>
            <section class="rules">
                <h3>📜 Règlement</h3>
                <div class="rules-content">
                    <?= nl2br(htmlspecialchars($tournament['rules'])) ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <!-- Sidebar avec actions -->
    <div class="tournament-sidebar">
        <?php if ($tournament['status'] === 'open'): ?>
            <div class="registration-cta">
                <h4>Rejoindre le tournoi</h4>
                <p>Les inscriptions sont ouvertes !</p>
                <a href="?id=<?= $tournament_id ?>" class="btn btn-primary btn-large">
                    📝 S'inscrire maintenant
                </a>
            </div>
        <?php endif; ?>

        <?php if ($tournament['status'] === 'ongoing'): ?>
            <div class="live-cta">
                <h4>Tournoi en cours</h4>
                <p>Suivez les matchs en direct !</p>
                <a href="?id=<?= $tournament_id ?>" class="btn btn-success btn-large">
                    🔴 Regarder en direct
                </a>
            </div>
        <?php endif; ?>

        <!-- Contact organisateur -->
        <div class="organizer-contact">
            <h4>Contact</h4>
            <div class="organizer-info">
                <p><strong><?= htmlspecialchars($tournament['first_name'] . ' ' . $tournament['last_name']) ?></strong></p>
                <p>Organisateur</p>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="contact.php?organizer=<?= $tournament['organizer_id'] ?>" class="btn btn-outline btn-small">
                        Contacter
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Partage -->
        <div class="tournament-share">
            <h4>Partager</h4>
            <div class="share-buttons">
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode('Regardez ce tournoi : ' . $tournament['name']) ?>&url=<?= urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" 
                    target="_blank" class="btn btn-outline btn-small">
                    🐦 Twitter
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']) ?>" 
                    target="_blank" class="btn btn-outline btn-small">
                    📘 Facebook
                </a>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript pour le compte à rebours -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const countdownTimer = document.querySelector('.countdown-timer');
    if (!countdownTimer) return;
    
    const targetDate = new Date(countdownTimer.dataset.target).getTime();
    
    function updateCountdown() {
        const now = new Date().getTime();
        const timeLeft = targetDate - now;
        
        if (timeLeft > 0) {
            const days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
            const hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
            
            document.getElementById('days').textContent = days.toString().padStart(2, '0');
            document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
            document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
        } else {
            countdownTimer.innerHTML = '<p class="countdown-expired">🏁 Le tournoi a commencé !</p>';
        }
    }
    
    updateCountdown();
    setInterval(updateCountdown, 1000);
});
</script>