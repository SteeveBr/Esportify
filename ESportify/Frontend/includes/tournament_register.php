<?php
?>
<div class="tournament-register-container">
    <div class="tournament-info">
        <section class="description">
            <h3>📋 Description</h3>
            <p><?= nl2br(htmlspecialchars($tournament['description'])) ?></p>
        </section>

        <section class="details">
            <h3>ℹ️ Informations</h3>
            <ul>
                <li><strong>Organisateur :</strong> <?= htmlspecialchars($tournament['first_name'] . ' ' . $tournament['last_name']) ?></li>
                <li><strong>Places disponibles :</strong> <?= $tournament['max_teams'] - $current_registrations ?></li>
                <li><strong>Date limite d'inscription :</strong> <?= date('d/m/Y', strtotime($tournament['registration_end'])) ?></li>
                <?php if ($tournament['entry_fee'] > 0): ?>
                    <li><strong>Frais d'inscription :</strong> <?= $tournament['entry_fee'] ?>€</li>
                <?php endif; ?>
                <?php if ($tournament['prize_pool']): ?>
                    <li><strong>Récompenses :</strong> <?= htmlspecialchars($tournament['prize_pool']) ?></li>
                <?php endif; ?>
            </ul>
        </section>

        <!-- Compte à rebours -->
        <section class="countdown-section">
            <h3>⏰ Temps restant pour s'inscrire</h3>
            <div class="countdown-timer" data-target="<?= date('c', strtotime($tournament['registration_end'])) ?>">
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
                <div class="countdown-item">
                    <span class="countdown-number" id="seconds">00</span>
                    <span class="countdown-label">Secondes</span>
                </div>
            </div>
        </section>

        <!-- Liste des participants -->
        <section class="participants-list">
            <h3>👥 Participants inscrits (<?= $current_registrations ?>/<?= $tournament['max_teams'] ?>)</h3>
            <div class="participants-grid">
                <?php
                $stmt = $pdo->prepare("
                    SELECT tr.team_name, u.username, tr.created_at 
                    FROM tournament_registrations tr 
                    JOIN users u ON tr.user_id = u.id 
                    WHERE tr.tournament_id = ? AND tr.status != 'cancelled' 
                    ORDER BY tr.created_at ASC
                ");
                $stmt->execute([$tournament_id]);
                $participants = $stmt->fetchAll();
                ?>
                
                <?php foreach ($participants as $participant): ?>
                    <div class="participant-card">
                        <div class="participant-info">
                            <strong><?= htmlspecialchars($participant['team_name'] ?: $participant['username']) ?></strong>
                            <small>Inscrit le <?= date('d/m/Y', strtotime($participant['created_at'])) ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Slots vides -->
                <?php for ($i = $current_registrations; $i < $tournament['max_teams']; $i++): ?>
                    <div class="participant-card empty">
                        <div class="participant-info">
                            <span class="empty-slot">Slot libre</span>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </section>

        <?php if ($tournament['rules']): ?>
            <section class="rules">
                <h3>📜 Règlement</h3>
                <div class="rules-content">
                    <?= nl2br(htmlspecialchars($tournament['rules'])) ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <div class="registration-panel">
        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="registration-required">
                <h3>🔐 Connexion requise</h3>
                <p>Vous devez être connecté pour vous inscrire à ce tournoi.</p>
                <div class="auth-buttons">
                    <a href="login.php" class="btn btn-primary">Se connecter</a>
                    <a href="register.php" class="btn btn-secondary">Créer un compte</a>
                </div>
            </div>
        <?php elseif ($current_registrations >= $tournament['max_teams']): ?>
            <div class="registration-full">
                <h3>❌ Tournoi complet</h3>
                <p>Ce tournoi a atteint sa capacité maximale.</p>
                <div class="waitlist-info">
                    <p><small>Les inscriptions se rouvriront en cas de désistement.</small></p>
                </div>
            </div>
        <?php elseif (strtotime($tournament['registration_end']) < time()): ?>
            <div class="registration-closed">
                <h3>⏰ Inscriptions fermées</h3>
                <p>La date limite d'inscription est dépassée.</p>
            </div>
        <?php elseif ($tournament_data['is_registered']): ?>
            <div class="registration-confirmed">
                <h3>✅ Vous êtes inscrit</h3>
                <p>Vous participez à ce tournoi !</p>
                <?php if ($tournament_data['user_registration']['team_name']): ?>
                    <div class="registration-details">
                        <p><strong>Nom d'équipe :</strong> <?= htmlspecialchars($tournament_data['user_registration']['team_name']) ?></p>
                        <?php if ($tournament_data['user_registration']['player_notes']): ?>
                            <p><strong>Notes :</strong> <?= htmlspecialchars($tournament_data['user_registration']['player_notes']) ?></p>
                        <?php endif; ?>
                        <p><strong>Inscrit le :</strong> <?= date('d/m/Y à H:i', strtotime($tournament_data['user_registration']['created_at'])) ?></p>
                    </div>
                <?php endif; ?>
                <form method="POST" class="unregister-form">
                    <button type="submit" name="unregister" class="btn btn-danger" 
                            onclick="return confirm('Êtes-vous sûr de vouloir vous désinscrire ?')">
                        Se désinscrire
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="registration-form">
                <h3>📝 S'inscrire au tournoi</h3>
                <div class="registration-status">
                    <p class="status-message"><?= $tournament_data['registration_message'] ?></p>
                </div>
                
                <?php if ($tournament_data['can_register']): ?>
                    <form method="POST" class="tournament-registration-form">
                        <div class="form-group">
                            <label for="team_name">Nom d'équipe / Pseudonyme *</label>
                            <input type="text" 
                                   id="team_name" 
                                   name="team_name" 
                                   maxlength="100" 
                                   required
                                   placeholder="Votre nom d'équipe ou pseudonyme">
                            <small class="form-help">Ce nom sera affiché publiquement</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="player_notes">Notes (optionnel)</label>
                            <textarea id="player_notes" 
                                      name="player_notes" 
                                      rows="3" 
                                      maxlength="500"
                                      placeholder="Informations supplémentaires, niveau de jeu, disponibilités..."></textarea>
                            <small class="form-help">Maximum 500 caractères</small>
                        </div>
                        
                        <?php if ($tournament['entry_fee'] > 0): ?>
                            <div class="fee-notice">
                                <p><strong>⚠️ Frais d'inscription :</strong> <?= $tournament['entry_fee'] ?>€</p>
                                <p><small>Le paiement sera demandé après validation de votre inscription.</small></p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" required>
                                <span class="checkbox-text">
                                    J'accepte le <a href="#rules" onclick="toggleRules()">règlement du tournoi</a> 
                                    et je m'engage à respecter les règles.
                                </span>
                            </label>
                        </div>
                        
                        <button type="submit" name="register" class="btn btn-success btn-large">
                            🎯 Confirmer l'inscription
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- JavaScript pour le compte à rebours -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const countdownTimer = document.querySelector('.countdown-timer');
    const targetDate = new Date(countdownTimer.dataset.target).getTime();
    
    function updateCountdown() {
        const now = new Date().getTime();
        const timeLeft = targetDate - now;
        
        if (timeLeft > 0) {
            const days = Math.floor(timeLeft / (1000 * 60 * 60 * 24));
            const hours = Math.floor((timeLeft % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((timeLeft % (1000 * 60)) / 1000);
            
            document.getElementById('days').textContent = days.toString().padStart(2, '0');
            document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
            document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
            document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
        } else {
            // Temps écoulé
            countdownTimer.innerHTML = '<p class="countdown-expired">⏰ Inscriptions fermées</p>';
        }
    }
    
    updateCountdown();
    setInterval(updateCountdown, 1000);
});

function toggleRules() {
    const rulesSection = document.querySelector('.rules');
    if (rulesSection) {
        rulesSection.scrollIntoView({ behavior: 'smooth' });
    }
}
</script>