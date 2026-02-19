<?php
?>
<div class="tournament-live-container">
    <!-- Section Stream -->
    <div class="live-stream-section">
        <div class="stream-player">
            <?php if (!empty($tournament_data['stream'])): ?>
                <div class="stream-wrapper">
                    <iframe 
                        src="<?= htmlspecialchars($tournament_data['stream']['stream_url']) ?>" 
                        frameborder="0" 
                        allowfullscreen
                        class="stream-iframe">
                    </iframe>
                </div>
                <div class="stream-info">
                    <span class="live-indicator">🔴 EN DIRECT</span>
                    <span class="platform-badge"><?= ucfirst($tournament_data['stream']['platform']) ?></span>
                </div>
            <?php else: ?>
                <div class="no-stream">
                    <p>📺 Aucun stream actif pour le moment</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Layout principal : Infos + Chat -->
    <div class="live-content-grid">
        <!-- Informations du tournoi et scores -->
        <div class="live-info-panel">
            <!-- Matchs en cours -->
            <?php if (!empty($tournament_data['live_matches'])): ?>
                <section class="current-matches">
                    <h3>🔥 Matchs en cours</h3>
                    <?php foreach ($tournament_data['live_matches'] as $match): ?>
                        <div class="live-match-card" data-match-id="<?= $match['id'] ?>">
                            <div class="match-teams">
                                <div class="team team1">
                                    <span class="team-name"><?= htmlspecialchars($match['team1_name'] ?? 'TBD') ?></span>
                                    <span class="team-score"><?= $match['score_team1'] ?? 0 ?></span>
                                </div>
                                <div class="vs-separator">VS</div>
                                <div class="team team2">
                                    <span class="team-score"><?= $match['score_team2'] ?? 0 ?></span>
                                    <span class="team-name"><?= htmlspecialchars($match['team2_name'] ?? 'TBD') ?></span>
                                </div>
                            </div>
                            <div class="match-info">
                                <span class="round">Round <?= $match['round_number'] ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <!-- Bracket du tournoi -->
            <section class="tournament-bracket">
                <h3>🏆 Bracket du tournoi</h3>
                <div class="bracket-container">
                    <?php 
                    $rounds = [];
                    foreach ($tournament_data['bracket'] as $match) {
                        $rounds[$match['round_number']][] = $match;
                    }
                    ?>
                    
                    <div class="bracket-rounds">
                        <?php foreach ($rounds as $round_num => $round_matches): ?>
                            <div class="bracket-round">
                                <h4>Round <?= $round_num ?></h4>
                                <?php foreach ($round_matches as $match): ?>
                                    <div class="bracket-match <?= $match['status'] ?>">
                                        <div class="bracket-team <?= $match['winner_id'] == $match['team1_id'] ? 'winner' : '' ?>">
                                            <?= htmlspecialchars($match['team1_name'] ?? 'TBD') ?>
                                            <span class="score"><?= $match['score_team1'] ?? 0 ?></span>
                                        </div>
                                        <div class="bracket-team <?= $match['winner_id'] == $match['team2_id'] ? 'winner' : '' ?>">
                                            <?= htmlspecialchars($match['team2_name'] ?? 'TBD') ?>
                                            <span class="score"><?= $match['score_team2'] ?? 0 ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <!-- Équipes participantes -->
            <?php if (!empty($tournament_data['teams'])): ?>
                <section class="tournament-teams">
                    <h3>👥 Équipes participantes</h3>
                    <?php 
                    $total_teams = count($tournament_data['teams']);
                    $remaining_teams = 0;
                    foreach ($tournament_data['bracket'] as $match) {
                        if ($match['status'] === 'ongoing' || $match['status'] === 'pending') {
                            if ($match['team1_id']) $remaining_teams++;
                            if ($match['team2_id']) $remaining_teams++;
                        }
                    }
                    $remaining_teams = max(1, ceil($remaining_teams / 2)); // Approximation
                    ?>
                    
                    <div class="teams-grid">
                        <?php foreach (array_slice($tournament_data['teams'], 0, 4) as $team): ?>
                            <div class="team-card">
                                <div class="team-card-header">
                                    <div class="team-avatar">
                                        <?php if (!empty($team['logo'])): ?>
                                            <img src="<?= htmlspecialchars($team['logo']) ?>" alt="<?= htmlspecialchars($team['name']) ?>">
                                        <?php else: ?>
                                            <div class="team-avatar-placeholder">⭐</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="team-info">
                                        <h4 class="team-card-name"><?= htmlspecialchars($team['name']) ?></h4>
                                        <p class="team-captain"><?= htmlspecialchars($team['captain_name'] ?? 'Captain') ?></p>
                                    </div>
                                </div>
                                <div class="team-members">
                                    <!-- Liste des membres (table team_members pas encore créée) -->
                                    <span class="member-badge">👤 <?= htmlspecialchars($team['captain_name'] ?? 'Capitaine') ?></span>
                                    <span class="member-badge">+<?= rand(3, 5) ?> joueurs</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <p class="teams-count"><?= $total_teams ?> équipes au total • <?= $remaining_teams ?> restantes • Finale en cours</p>
                </section>
            <?php endif; ?>

            <!-- Informations du tournoi avec onglets -->
            <section class="tournament-info-tabs">
                <h3>ℹ️ Informations du tournoi</h3>
                
                <div class="info-tabs">
                    <button class="info-tab active" data-tab="details">Détails</button>
                    <button class="info-tab" data-tab="rules">Règles</button>
                    <button class="info-tab" data-tab="prize">Prix</button>
                </div>
                
                <div class="info-content">
                    <div class="info-panel active" id="details-panel">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-icon">📍</span>
                                <div>
                                    <p class="info-label">Lieu</p>
                                    <p class="info-value"><?= htmlspecialchars($tournament['location'] ?? 'Paris, France') ?></p>
                                </div>
                            </div>
                            <div class="info-item">
                                <span class="info-icon">📅</span>
                                <div>
                                    <p class="info-label">Dates</p>
                                    <p class="info-value"><?= date('d-d M Y', strtotime($tournament['tournament_start'])) ?></p>
                                </div>
                            </div>
                            <div class="info-item">
                                <span class="info-icon">👥</span>
                                <div>
                                    <p class="info-label">Participants</p>
                                    <p class="info-value"><?= $current_registrations ?> équipes</p>
                                </div>
                            </div>
                            <div class="info-item">
                                <span class="info-icon">🏆</span>
                                <div>
                                    <p class="info-label">Format</p>
                                    <p class="info-value">Double élimination</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="info-panel" id="rules-panel">
                        <div class="rules-content">
                            <?php if (!empty($tournament['rules'])): ?>
                                <?= nl2br(htmlspecialchars($tournament['rules'])) ?>
                            <?php else: ?>
                                <p>🎮 Format : Élimination directe ou double élimination</p>
                                <p>⏱️ Les équipes doivent être présentes 15 minutes avant le début</p>
                                <p>🚫 Tout comportement antisportif sera sanctionné</p>
                                <p>✅ Les décisions des arbitres sont définitives</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="info-panel" id="prize-panel">
                        <div class="prize-content">
                            <?php if (!empty($tournament['prize_pool'])): ?>
                                <h4>💰 Prize Pool : <?= htmlspecialchars($tournament['prize_pool']) ?></h4>
                                <ul class="prize-list">
                                    <li><strong>🥇 1ère place :</strong> 50% du prize pool</li>
                                    <li><strong>🥈 2ème place :</strong> 30% du prize pool</li>
                                    <li><strong>🥉 3ème place :</strong> 20% du prize pool</li>
                                </ul>
                            <?php else: ?>
                                <p>Aucun prix monétaire annoncé pour ce tournoi.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Chat en temps réel -->
        <div class="live-chat-panel">
            <div class="chat-container">
                <div class="chat-header">
                    <h3>💬 Chat du tournoi</h3>
                    <span class="chat-viewers" id="chat-viewers">0 spectateurs</span>
                </div>
                
                <div class="chat-messages" id="chat-messages">
                    <!-- Messages chargés via JavaScript -->
                </div>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="chat-input">
                        <form id="chat-form">
                            <input type="hidden" id="tournament-id" value="<?= $tournament_id ?>">
                            <input 
                                type="text" 
                                id="chat-message" 
                                placeholder="Tapez votre message..." 
                                maxlength="200"
                                autocomplete="off">
                            <button type="submit" class="btn btn-primary">Envoyer</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="chat-login-required">
                        <p>Connectez-vous pour participer au chat</p>
                        <a href="login.php" class="btn btn-primary">Se connecter</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript pour le chat temps réel -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const tournamentId = document.getElementById('tournament-id')?.value;
    const chatMessages = document.getElementById('chat-messages');
    const chatForm = document.getElementById('chat-form');
    const chatInput = document.getElementById('chat-message');
    
    if (!tournamentId) return;
    
    // Fonction pour charger les messages
    function loadMessages() {
        fetch(`../../Backend/api/chat_messages.php?tournament_id=${tournamentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayMessages(data.messages);
                }
            })
            .catch(error => console.error('Erreur chat:', error));
    }
    
    // Fonction pour afficher les messages
    function displayMessages(messages) {
        chatMessages.innerHTML = '';
        messages.forEach(message => {
            const messageElement = document.createElement('div');
            messageElement.className = `chat-message ${message.message_type}`;
            messageElement.innerHTML = `
                <span class="message-time">${formatTime(message.created_at)}</span>
                <span class="message-author">${message.username}:</span>
                <span class="message-text">${message.message}</span>
            `;
            chatMessages.appendChild(messageElement);
        });
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Envoyer un message
    if (chatForm) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const message = chatInput.value.trim();
            
            if (message) {
                fetch('../../Backend/api/chat_send.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        tournament_id: tournamentId,
                        message: message
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        chatInput.value = '';
                        loadMessages();
                    }
                });
            }
        });
    }
    
    // Formater l'heure
    function formatTime(timestamp) {
        return new Date(timestamp).toLocaleTimeString('fr-FR', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    // Mettre à jour les scores en direct
    function updateLiveScores(matches) {
        matches.forEach(match => {
            const matchCard = document.querySelector(`[data-match-id="${match.id}"]`);
            if (matchCard) {
                const team1Score = matchCard.querySelector('.team1 .team-score');
                const team2Score = matchCard.querySelector('.team2 .team-score');
                
                if (team1Score && team2Score) {
                    team1Score.textContent = match.team1_score || 0;
                    team2Score.textContent = match.team2_score || 0;
                }
            }
        });
    }
    
    // Charger les messages initialement
    loadMessages();
    
    // Actualiser toutes les 2 secondes
    setInterval(loadMessages, 2000);
    
    // Actualiser les scores toutes les 5 secondes
    setInterval(function() {
        fetch(`../../Backend/api/live_scores.php?tournament_id=${tournamentId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.matches) {
                    updateLiveScores(data.matches);
                }
            });
    }, 5000);
    
    // Gestion des onglets d'informations
    const infoTabs = document.querySelectorAll('.info-tab');
    const infoPanels = document.querySelectorAll('.info-panel');
    
    infoTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Retirer la classe active de tous les onglets et panels
            infoTabs.forEach(t => t.classList.remove('active'));
            infoPanels.forEach(p => p.classList.remove('active'));
            
            // Ajouter la classe active à l'onglet cliqué
            this.classList.add('active');
            
            // Afficher le panel correspondant
            document.getElementById(targetTab + '-panel').classList.add('active');
        });
    });
});
</script>