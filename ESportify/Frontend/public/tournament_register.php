<?php
/* filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\public\tournament_register.php */

require_once '../includes/header.php';
require_once '../../Backend/includes/config.php';

// Récupérer les infos du tournoi
$tournament_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$tournament_id) {
    header('Location: tournois.php');
    exit;
}

// Récupérer les détails du tournoi
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name 
    FROM tournaments t
    LEFT JOIN games g ON t.game_id = g.id 
    WHERE t.id = ?
");
$stmt->execute([$tournament_id]);
$tournament = $stmt->fetch();

if (!$tournament) {
    header('Location: tournois.php');
    exit;
}

// Vérifier si l'utilisateur est déjà inscrit
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT status FROM tournament_registrations 
        WHERE tournament_id = ? AND user_id = ? AND status != 'cancelled'
    ");
    $stmt->execute([$tournament_id, $_SESSION['user_id']]);
    $existing_registration = $stmt->fetch();
    
    if ($existing_registration) {
        $error_message = '';
        switch ($existing_registration['status']) {
            case 'pending':
                $error_message = 'Vous avez déjà une inscription en attente pour ce tournoi.';
                break;
            case 'confirmed':
                $error_message = 'Vous êtes déjà inscrit et confirmé pour ce tournoi.';
                break;
            case 'rejected':
                $error_message = 'Votre inscription à ce tournoi a été refusée. Contactez l\'organisateur.';
                break;
        }
    }
}

// Déterminer le type d'inscription
$is_team_tournament = in_array($tournament['game_name'], ['CS2', 'League of Legends', 'Valorant', 'Rocket League']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - <?php echo htmlspecialchars($tournament['name']); ?> | E-Sportify</title>
    <link rel="stylesheet" href="../assets/css/main.css">
</head>
<body>
    <div class="page-content">
        <div class="auth-container">
            <div class="auth-card">
                <!-- Header tournoi -->
                <div class="auth-header">
                    <h1>🎮 Inscription Tournoi</h1>
                    <p><?php echo htmlspecialchars($tournament['name']); ?></p>
                    <div class="tournament-info">
                        <span class="tournament-game">🎯 <?php echo htmlspecialchars($tournament['game_name']); ?></span>
                        <span class="tournament-date">📅 <?php echo date('d/m/Y', strtotime($tournament['tournament_start'])); ?></span>
                        <span class="tournament-prize">💰 <?php echo htmlspecialchars($tournament['prize_pool']); ?>€</span>
                    </div>
                </div>

                <!-- ✅ ALERTE INSCRIPTION EXISTANTE - BIEN PLACÉE -->
                <?php if (!empty($existing_registration)): ?>
                    <div class="alert alert-warning">
                        <h3>⚠️ Inscription existante</h3>
                        <p><?= htmlspecialchars($error_message) ?></p>
                        <div class="alert-actions">
                            <a href="user/dashboard.php" class="btn btn-primary">Voir mes inscriptions</a>
                            <a href="tournois.php" class="btn btn-secondary">Autres tournois</a>
                        </div>
                    </div>
                    
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const form = document.getElementById('tournamentRegistrationForm');
                        const progress = document.querySelector('.progress-indicator');
                        if (form) form.style.display = 'none';
                        if (progress) progress.style.display = 'none';
                    });
                    </script>
                    
                <?php else: ?>
                    <!-- ✅ FORMULAIRE AFFICHÉ SEULEMENT SI PAS DÉJÀ INSCRIT -->

                    <!-- Progress Indicator Dynamique -->
                    <div class="progress-indicator">
                        <?php if ($is_team_tournament): ?>
                            <!-- 4 étapes pour équipes -->
                            <div class="progress-step active" data-step="1">
                                <div class="step-number">1</div>
                                <div class="step-label">Équipe</div>
                            </div>
                            <div class="progress-step" data-step="2">
                                <div class="step-number">2</div>
                                <div class="step-label">Membres</div>
                            </div>
                            <div class="progress-step" data-step="3">
                                <div class="step-number">3</div>
                                <div class="step-label">Détails</div>
                            </div>
                            <div class="progress-step" data-step="4">
                                <div class="step-number">4</div>
                                <div class="step-label">Confirmation</div>
                            </div>
                        <?php else: ?>
                            <!-- 3 étapes pour solo -->
                            <div class="progress-step active" data-step="1">
                                <div class="step-number">1</div>
                                <div class="step-label">Joueur</div>
                            </div>
                            <div class="progress-step" data-step="2">
                                <div class="step-number">2</div>
                                <div class="step-label">Détails</div>
                            </div>
                            <div class="progress-step" data-step="3">
                                <div class="step-number">3</div>
                                <div class="step-label">Confirmation</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Formulaire -->
                    <form id="tournamentRegistrationForm" method="POST" action="process_tournament_registration.php">
                        <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                        <input type="hidden" name="tournament_type" value="<?php echo $is_team_tournament ? 'team' : 'solo'; ?>">

                        <?php if ($is_team_tournament): ?>
                            <!-- FORMULAIRE ÉQUIPE -->
                            
                            <!-- Étape 1: Informations équipe -->
                            <div class="form-step active" id="step1">
                                <h3>⚔️ Informations de l'équipe</h3>
                                
                                <div class="form-group">
                                    <label for="team_name" class="required">Nom de l'équipe</label>
                                    <input type="text" id="team_name" name="team_name" 
                                        placeholder="Ex: Dragons Gaming" required>
                                    <div class="form-help">Le nom de votre équipe pour ce tournoi</div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="captain_pseudo">Capitaine (votre pseudo)</label>
                                        <input type="text" id="captain_pseudo" name="captain_pseudo" 
                                            value="<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>" readonly>
                                    </div>
                                    <div class="form-group">
                                        <label for="team_level">Niveau de l'équipe</label>
                                        <select id="team_level" name="team_level" required>
                                            <option value="">Sélectionner...</option>
                                            <option value="beginner">🌱 Débutant</option>
                                            <option value="intermediate">⚡ Intermédiaire</option>
                                            <option value="advanced">🔥 Avancé</option>
                                            <option value="pro">👑 Professionnel</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="team_description">Description équipe (optionnel)</label>
                                    <textarea id="team_description" name="team_description" 
                                            placeholder="Décrivez votre équipe, votre style de jeu..."></textarea>
                                </div>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                        Suivant →
                                    </button>
                                </div>
                            </div>

                            <!-- Étape 2: Membres équipe -->
                            <div class="form-step" id="step2">
                                <h3>👥 Membres de l'équipe</h3>
                                
                                <div class="team-members-container">
                                    <!-- Membres requis selon le jeu -->
                                    <?php 
                                    $required_players = [
                                        'CS2' => 5,
                                        'League of Legends' => 5,
                                        'Valorant' => 5,
                                        'Rocket League' => 3
                                    ];
                                    $player_count = $required_players[$tournament['game']] ?? 5;
                                    ?>
                                    
                                    <div class="players-info">
                                        <h4>Joueurs requis: <?php echo $player_count; ?> + 1 remplaçant</h4>
                                    </div>

                                    <?php for ($i = 1; $i <= $player_count; $i++): ?>
                                    <div class="player-row">
                                        <h5>🎮 Joueur <?php echo $i; ?> <?php echo $i === 1 ? '(Capitaine)' : ''; ?></h5>
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="player_<?php echo $i; ?>_pseudo" class="required">Pseudo</label>
                                                <input type="text" id="player_<?php echo $i; ?>_pseudo" 
                                                    name="players[<?php echo $i; ?>][pseudo]" 
                                                    <?php echo $i === 1 ? 'value="' . htmlspecialchars($_SESSION['username'] ?? '') . '" readonly' : 'required'; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label for="player_<?php echo $i; ?>_role">Rôle</label>
                                                <select id="player_<?php echo $i; ?>_role" name="players[<?php echo $i; ?>][role]">
                                                    <option value="">Sélectionner...</option>
                                                    <?php if ($tournament['game'] === 'CS2'): ?>
                                                        <option value="igl">IGL</option>
                                                        <option value="entry">Entry Fragger</option>
                                                        <option value="support">Support</option>
                                                        <option value="awper">AWPer</option>
                                                        <option value="lurker">Lurker</option>
                                                    <?php elseif ($tournament['game'] === 'League of Legends'): ?>
                                                        <option value="top">Top</option>
                                                        <option value="jungle">Jungle</option>
                                                        <option value="mid">Mid</option>
                                                        <option value="adc">ADC</option>
                                                        <option value="support">Support</option>
                                                    <?php else: ?>
                                                        <option value="dps">DPS</option>
                                                        <option value="tank">Tank</option>
                                                        <option value="support">Support</option>
                                                        <option value="flex">Flex</option>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endfor; ?>

                                    <!-- Remplaçant -->
                                    <div class="player-row substitute">
                                        <h5>🔄 Remplaçant</h5>
                                        <div class="form-row">
                                            <div class="form-group">
                                                <label for="substitute_pseudo">Pseudo remplaçant</label>
                                                <input type="text" id="substitute_pseudo" name="substitute_pseudo" 
                                                    placeholder="Pseudo du remplaçant (optionnel)">
                                            </div>
                                            <div class="form-group">
                                                <label for="substitute_role">Rôle remplaçant</label>
                                                <select id="substitute_role" name="substitute_role">
                                                    <option value="">Polyvalent</option>
                                                    <!-- Mêmes options que ci-dessus -->
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                        ← Précédent
                                    </button>
                                    <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                                        Suivant →
                                    </button>
                                </div>
                            </div>

                            <!-- Étape 3: Détails techniques -->
                            <div class="form-step" id="step3">
                                <h3>⚙️ Informations techniques</h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="platform">Plateforme</label>
                                        <select id="platform" name="platform" required>
                                            <option value="">Sélectionner...</option>
                                            <option value="pc">🖥️ PC</option>
                                            <option value="ps5">🎮 PlayStation 5</option>
                                            <option value="xbox">🎮 Xbox Series</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="region">Région</label>
                                        <select id="region" name="region" required>
                                            <option value="">Sélectionner...</option>
                                            <option value="eu-west">🇪🇺 Europe Ouest</option>
                                            <option value="eu-east">🇪🇺 Europe Est</option>
                                            <option value="na">🇺🇸 Amérique du Nord</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="availability">Créneaux de disponibilité</label>
                                    <div class="checkbox-group">
                                        <div class="form-check">
                                            <input type="checkbox" id="morning" name="availability[]" value="morning">
                                            <label for="morning">🌅 Matin (8h-12h)</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" id="afternoon" name="availability[]" value="afternoon">
                                            <label for="afternoon">☀️ Après-midi (12h-18h)</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" id="evening" name="availability[]" value="evening">
                                            <label for="evening">🌙 Soir (18h-23h)</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="experience">Expérience en tournoi</label>
                                    <textarea id="experience" name="experience" 
                                            placeholder="Décrivez votre expérience en compétition..."></textarea>
                                </div>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                                        ← Précédent
                                    </button>
                                    <button type="button" class="btn btn-primary" onclick="nextStep(4)">
                                        Suivant →
                                    </button>
                                </div>
                            </div>

                            <!-- Étape 4: Confirmation équipe -->
                            <div class="form-step" id="step4">
                                <h3>✅ Confirmation d'inscription</h3>
                                
                                <div class="registration-summary">
                                    <h4>📋 Récapitulatif de l'inscription</h4>
                                    
                                    <div class="summary-section">
                                        <h5>🏆 Tournoi</h5>
                                        <div class="summary-item">
                                            <span class="summary-label">Nom:</span>
                                            <span class="summary-value"><?php echo htmlspecialchars($tournament['name']); ?></span>
                                        </div>
                                        <div class="summary-item">
                                            <span class="summary-label">Jeu:</span>
                                            <span class="summary-value"><?php echo htmlspecialchars($tournament['game_name']); ?></span>
                                        </div>
                                        <div class="summary-item">
                                            <span class="summary-label">Date:</span>
                                            <span class="summary-value"><?php echo date('d/m/Y à H:i', strtotime($tournament['tournament_start'])); ?></span>
                                        </div>
                                    </div>

                                    <div class="summary-section">
                                        <h5>⚔️ Votre équipe</h5>
                                        <div id="team-summary">
                                            <!-- Rempli par JavaScript -->
                                        </div>
                                    </div>
                                </div>

                                <div class="form-checkboxes">
                                    <div class="form-check">
                                        <input type="checkbox" id="accept_rules" name="accept_rules" required>
                                        <label for="accept_rules">
                                            J'accepte le <a href="/tournament-rules" target="_blank">règlement du tournoi</a> 
                                            et les <a href="/terms" target="_blank">conditions d'utilisation</a> *
                                        </label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input type="checkbox" id="team_confirmation" name="team_confirmation" required>
                                        <label for="team_confirmation">
                                            Je confirme que tous les membres de mon équipe sont d'accord pour participer *
                                        </label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" id="notifications" name="notifications" value="1">
                                        <label for="notifications">
                                            Recevoir les notifications concernant ce tournoi
                                        </label>
                                    </div>
                                </div>

                                <?php if ($tournament['entry_fee'] > 0): ?>
                                <div class="payment-info">
                                    <h5>💳 Frais d'inscription</h5>
                                    <p>Montant: <strong><?php echo $tournament['entry_fee']; ?>€</strong> par équipe</p>
                                    <p class="text-muted">Le paiement sera traité après validation de l'inscription</p>
                                </div>
                                <?php endif; ?>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-secondary" onclick="prevStep(3)">
                                        ← Précédent
                                    </button>
                                    <button type="submit" class="btn btn-success btn-create-account">
                                        🚀 Inscrire l'équipe
                                    </button>
                                </div>
                            </div>

                        <?php else: ?>
                            <!-- FORMULAIRE SOLO (plus court) -->
                            
                            <!-- Étape 1: Informations joueur -->
                            <div class="form-step active" id="step1">
                                <h3>🎮 Informations joueur</h3>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="game_pseudo" class="required">Pseudo de jeu</label>
                                        <input type="text" id="game_pseudo" name="game_pseudo" 
                                            placeholder="Votre pseudo dans le jeu" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="current_rank">Rang/Niveau actuel</label>
                                        <input type="text" id="current_rank" name="current_rank" 
                                            placeholder="Ex: Gold 2, 1500 ELO...">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="experience_level">Niveau d'expérience</label>
                                        <select id="experience_level" name="experience_level" required>
                                            <option value="">Sélectionner...</option>
                                            <option value="beginner">🌱 Débutant</option>
                                            <option value="intermediate">⚡ Intermédiaire</option>
                                            <option value="advanced">🔥 Avancé</option>
                                            <option value="pro">👑 Professionnel</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="platform">Plateforme</label>
                                        <select id="platform" name="platform" required>
                                            <option value="">Sélectionner...</option>
                                            <option value="pc">🖥️ PC</option>
                                            <option value="mobile">📱 Mobile</option>
                                            <option value="console">🎮 Console</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                        Suivant →
                                    </button>
                                </div>
                            </div>

                            <!-- Étape 2: Détails et disponibilités -->
                            <div class="form-step" id="step2">
                                <h3>⚙️ Disponibilités et préférences</h3>
                                
                                <div class="form-group">
                                    <label for="availability">Créneaux de disponibilité</label>
                                    <div class="checkbox-group">
                                        <div class="form-check">
                                            <input type="checkbox" id="morning" name="availability[]" value="morning">
                                            <label for="morning">🌅 Matin (8h-12h)</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" id="afternoon" name="availability[]" value="afternoon">
                                            <label for="afternoon">☀️ Après-midi (12h-18h)</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="checkbox" id="evening" name="availability[]" value="evening">
                                            <label for="evening">🌙 Soir (18h-23h)</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="motivation">Motivation/Objectifs</label>
                                    <textarea id="motivation" name="motivation" 
                                            placeholder="Pourquoi souhaitez-vous participer à ce tournoi ?"></textarea>
                                </div>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                        ← Précédent
                                    </button>
                                    <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                                        Suivant →
                                    </button>
                                </div>
                            </div>

                            <!-- Étape 3: Confirmation solo -->
                            <div class="form-step" id="step3">
                                <h3>✅ Confirmation d'inscription</h3>
                                
                                <div class="registration-summary">
                                    <h4>📋 Récapitulatif de l'inscription</h4>
                                    
                                    <div class="summary-section">
                                        <h5>🏆 Tournoi</h5>
                                        <div class="summary-item">
                                            <span class="summary-label">Nom:</span>
                                            <span class="summary-value"><?php echo htmlspecialchars($tournament['name']); ?></span>
                                        </div>
                                        <div class="summary-item">
                                            <span class="summary-label">Jeu:</span>
                                            <span class="summary-value"><?php echo htmlspecialchars($tournament['game_name']); ?></span>
                                        </div>
                                        <div class="summary-item">
                                            <span class="summary-label">Date:</span>
                                            <span class="summary-value"><?php echo date('d/m/Y à H:i', strtotime($tournament['tournament_start'])); ?></span>
                                        </div>
                                    </div>

                                    <div class="summary-section">
                                        <h5>🎮 Vos informations</h5>
                                        <div id="player-summary">
                                            <!-- Rempli par JavaScript -->
                                        </div>
                                    </div>
                                </div>

                                <div class="form-checkboxes">
                                    <div class="form-check">
                                        <input type="checkbox" id="accept_rules" name="accept_rules" required>
                                        <label for="accept_rules">
                                            J'accepte le <a href="/tournament-rules" target="_blank">règlement du tournoi</a> 
                                            et les <a href="/terms" target="_blank">conditions d'utilisation</a> *
                                        </label>
                                    </div>

                                    <div class="form-check">
                                        <input type="checkbox" id="notifications" name="notifications" value="1">
                                        <label for="notifications">
                                            Recevoir les notifications concernant ce tournoi
                                        </label>
                                    </div>
                                </div>

                                <?php if ($tournament['entry_fee'] > 0): ?>
                                <div class="payment-info">
                                    <h5>💳 Frais d'inscription</h5>
                                    <p>Montant: <strong><?php echo $tournament['entry_fee']; ?>€</strong></p>
                                    <p class="text-muted">Le paiement sera traité après validation de l'inscription</p>
                                </div>
                                <?php endif; ?>

                                <div class="form-navigation">
                                    <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                                        ← Précédent
                                    </button>
                                    <button type="submit" class="btn btn-success btn-create-account">
                                        🚀 Confirmer l'inscription
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </form>
                    
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="../assets/js/tournament_register.js"></script>
</body>
</html>

