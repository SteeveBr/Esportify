/* filepath: c:\xampp\htdocs\TravauxPratique\ESportify\Frontend\assets\js\tournament_register.js */

/**
 * Script de gestion du formulaire d'inscription aux tournois
 * E-Sportify Tournament Registration Handler
 */

// Variables globales
let currentStep = 1;
let maxSteps = 3; // Par défaut solo, sera mis à jour pour équipe
let isTeamTournament = false;

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎮 Initialisation formulaire inscription tournoi');
    
    // Détecter le type de tournoi
    const tournamentTypeInput = document.querySelector('input[name="tournament_type"]');
    isTeamTournament = tournamentTypeInput && tournamentTypeInput.value === 'team';
    maxSteps = isTeamTournament ? 4 : 3;
    
    console.log('Type tournoi:', isTeamTournament ? 'Équipe' : 'Solo', '- Étapes:', maxSteps);
    
    // Initialiser les validations temps réel
    initializeValidations();
    
    // Mettre à jour le récapitulatif initial
    updateSummary();
});

/**
 * Navigation vers l'étape suivante avec validation
 */
function nextStep(step) {
    console.log('🚀 Tentative passage étape', currentStep, '→', step);
    
    // Validation avant progression
    if (!validateCurrentStep()) {
        console.log('❌ Validation échouée pour l\'étape', currentStep);
        return;
    }
    
    // Vérifier que l'étape est valide
    if (step > maxSteps) {
        console.log('❌ Étape invalide:', step, '> max:', maxSteps);
        return;
    }
    
    // Mettre à jour l'affichage
    showStep(step);
    
    // Mettre à jour le récapitulatif si on arrive à la dernière étape
    if (step === maxSteps) {
        updateSummary();
    }
    
    console.log('✅ Passage réussi à l\'étape', step);
}

/**
 * Navigation vers l'étape précédente
 */
function prevStep(step) {
    console.log('🔙 Retour à l\'étape', step);
    
    if (step < 1) return;
    
    showStep(step);
}

/**
 * Afficher une étape spécifique
 */
function showStep(step) {
    // Masquer toutes les étapes
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.progress-step').forEach(s => s.classList.remove('active'));
    
    // Afficher l'étape demandée
    const stepElement = document.getElementById('step' + step);
    const progressElement = document.querySelector(`[data-step="${step}"]`);
    
    if (stepElement) stepElement.classList.add('active');
    if (progressElement) progressElement.classList.add('active');
    
    // Mettre à jour currentStep
    currentStep = step;
    
    // Faire défiler vers le haut
    document.querySelector('.auth-card').scrollIntoView({ 
        behavior: 'smooth', 
        block: 'start' 
    });
}

/**
 * Validation de l'étape courante
 */
function validateCurrentStep() {
    console.log('🔍 Validation étape', currentStep);
    
    if (isTeamTournament) {
        return validateTeamStep(currentStep);
    } else {
        return validateSoloStep(currentStep);
    }
}

/**
 * Validation étapes formulaire équipe
 */
function validateTeamStep(step) {
    switch (step) {
        case 1: // Informations équipe
            return validateTeamInfo();
        case 2: // Membres équipe
            return validateTeamMembers();
        case 3: // Détails techniques
            return validateTechnicalDetails();
        case 4: // Confirmation - pas de validation supplémentaire
            return true;
        default:
            return true;
    }
}

/**
 * Validation étapes formulaire solo
 */
function validateSoloStep(step) {
    switch (step) {
        case 1: // Informations joueur
            return validatePlayerInfo();
        case 2: // Détails et disponibilités
            return validateSoloDetails();
        case 3: // Confirmation - pas de validation supplémentaire
            return true;
        default:
            return true;
    }
}

/**
 * Validation informations équipe (Étape 1)
 */
function validateTeamInfo() {
    const teamName = document.getElementById('team_name').value.trim();
    const teamLevel = document.getElementById('team_level').value;
    
    if (!teamName) {
        showError('team_name', 'Le nom de l\'équipe est obligatoire');
        return false;
    }
    
    if (teamName.length < 3) {
        showError('team_name', 'Le nom de l\'équipe doit contenir au moins 3 caractères');
        return false;
    }
    
    if (!teamLevel) {
        showError('team_level', 'Le niveau de l\'équipe est obligatoire');
        return false;
    }
    
    console.log('✅ Informations équipe validées');
    return true;
}

/**
 * Validation membres équipe (Étape 2)
 */
function validateTeamMembers() {
    // Récupérer le nombre de joueurs requis
    const playersInfo = document.querySelector('.players-info h4');
    const requiredPlayers = playersInfo ? parseInt(playersInfo.textContent.match(/\d+/)[0]) : 5;
    
    let validPlayers = 0;
    
    // Valider chaque joueur requis
    for (let i = 1; i <= requiredPlayers; i++) {
        const pseudoInput = document.getElementById(`player_${i}_pseudo`);
        if (pseudoInput) {
            const pseudo = pseudoInput.value.trim();
            
            if (!pseudo) {
                showError(`player_${i}_pseudo`, `Le pseudo du joueur ${i} est obligatoire`);
                return false;
            }
            
            if (pseudo.length < 2) {
                showError(`player_${i}_pseudo`, `Le pseudo doit contenir au moins 2 caractères`);
                return false;
            }
            
            validPlayers++;
        }
    }
    
    // Vérifier les doublons
    const pseudos = [];
    for (let i = 1; i <= requiredPlayers; i++) {
        const pseudo = document.getElementById(`player_${i}_pseudo`).value.trim().toLowerCase();
        if (pseudos.includes(pseudo)) {
            showError(`player_${i}_pseudo`, 'Ce pseudo est déjà utilisé par un autre joueur');
            return false;
        }
        pseudos.push(pseudo);
    }
    
    console.log('✅ Membres équipe validés:', validPlayers, 'joueurs');
    return true;
}

/**
 * Validation informations joueur solo (Étape 1)
 */
function validatePlayerInfo() {
    const gamePseudo = document.getElementById('game_pseudo').value.trim();
    const experienceLevel = document.getElementById('experience_level').value;
    const platform = document.getElementById('platform').value;
    
    if (!gamePseudo) {
        showError('game_pseudo', 'Votre pseudo de jeu est obligatoire');
        return false;
    }
    
    if (gamePseudo.length < 2) {
        showError('game_pseudo', 'Le pseudo doit contenir au moins 2 caractères');
        return false;
    }
    
    if (!experienceLevel) {
        showError('experience_level', 'Le niveau d\'expérience est obligatoire');
        return false;
    }
    
    if (!platform) {
        showError('platform', 'La plateforme est obligatoire');
        return false;
    }
    
    console.log('✅ Informations joueur validées');
    return true;
}

/**
 * Validation détails techniques
 */
function validateTechnicalDetails() {
    const platform = document.getElementById('platform').value;
    const region = document.getElementById('region');
    
    if (!platform) {
        showError('platform', 'La plateforme est obligatoire');
        return false;
    }
    
    if (region && !region.value) {
        showError('region', 'La région est obligatoire');
        return false;
    }
    
    // Vérifier qu'au moins une disponibilité est cochée
    const availabilities = document.querySelectorAll('input[name="availability[]"]:checked');
    if (availabilities.length === 0) {
        alert('Veuillez sélectionner au moins un créneau de disponibilité');
        return false;
    }
    
    console.log('✅ Détails techniques validés');
    return true;
}

/**
 * Validation détails solo (Étape 2)
 */
function validateSoloDetails() {
    // Vérifier qu'au moins une disponibilité est cochée
    const availabilities = document.querySelectorAll('input[name="availability[]"]:checked');
    if (availabilities.length === 0) {
        alert('Veuillez sélectionner au moins un créneau de disponibilité');
        return false;
    }
    
    console.log('✅ Détails solo validés');
    return true;
}

/**
 * Afficher une erreur sur un champ
 */
function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    // Retirer les classes de validation précédentes
    field.classList.remove('is-valid');
    field.classList.add('is-invalid');
    
    // Chercher ou créer le feedback
    let feedback = field.parentNode.querySelector('.invalid-feedback');
    if (!feedback) {
        feedback = document.createElement('div');
        feedback.className = 'invalid-feedback';
        field.parentNode.appendChild(feedback);
    }
    
    feedback.textContent = message;
    field.focus();
    
    console.log('❌ Erreur:', fieldId, '-', message);
}

/**
 * Supprimer l'erreur d'un champ
 */
function clearError(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    
    field.classList.remove('is-invalid');
    field.classList.add('is-valid');
    
    const feedback = field.parentNode.querySelector('.invalid-feedback');
    if (feedback) {
        feedback.remove();
    }
}

/**
 * Initialiser les validations temps réel
 */
function initializeValidations() {
    console.log('🔧 Initialisation validations temps réel');
    
    // Validation nom équipe
    const teamNameInput = document.getElementById('team_name');
    if (teamNameInput) {
        teamNameInput.addEventListener('input', function() {
            if (this.value.trim().length >= 3) {
                clearError('team_name');
            }
        });
    }
    
    // Validation pseudo joueur
    const gamePseudoInput = document.getElementById('game_pseudo');
    if (gamePseudoInput) {
        gamePseudoInput.addEventListener('input', function() {
            if (this.value.trim().length >= 2) {
                clearError('game_pseudo');
            }
        });
    }
    
    // Validation pseudos équipe
    for (let i = 1; i <= 5; i++) {
        const playerInput = document.getElementById(`player_${i}_pseudo`);
        if (playerInput) {
            playerInput.addEventListener('input', function() {
                if (this.value.trim().length >= 2) {
                    clearError(`player_${i}_pseudo`);
                }
            });
        }
    }
    
    // Validation selects
    const selects = document.querySelectorAll('select[required]');
    selects.forEach(select => {
        select.addEventListener('change', function() {
            if (this.value) {
                clearError(this.id);
            }
        });
    });
}

/**
 * Mettre à jour le récapitulatif (dernière étape)
 */
function updateSummary() {
    console.log('📋 Mise à jour récapitulatif');
    
    if (isTeamTournament) {
        updateTeamSummary();
    } else {
        updatePlayerSummary();
    }
}

/**
 * Récapitulatif équipe
 */
function updateTeamSummary() {
    const summaryContainer = document.getElementById('team-summary');
    if (!summaryContainer) return;
    
    const teamName = document.getElementById('team_name')?.value || '-';
    const teamLevel = document.getElementById('team_level')?.selectedOptions[0]?.textContent || '-';
    const platform = document.getElementById('platform')?.selectedOptions[0]?.textContent || '-';
    
    let html = `
        <div class="summary-item">
            <span class="summary-label">Nom équipe:</span>
            <span class="summary-value">${escapeHtml(teamName)}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Niveau:</span>
            <span class="summary-value">${escapeHtml(teamLevel)}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Plateforme:</span>
            <span class="summary-value">${escapeHtml(platform)}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Membres:</span>
            <div class="team-members-summary">
    `;
    
    // Lister les membres
    for (let i = 1; i <= 5; i++) {
        const pseudoInput = document.getElementById(`player_${i}_pseudo`);
        const roleSelect = document.getElementById(`player_${i}_role`);
        
        if (pseudoInput && pseudoInput.value.trim()) {
            const pseudo = pseudoInput.value.trim();
            const role = roleSelect?.selectedOptions[0]?.textContent || 'Non défini';
            const isCaptain = i === 1 ? ' (Capitaine)' : '';
            
            html += `
                <div class="member-summary">
                    🎮 ${escapeHtml(pseudo)} - ${escapeHtml(role)}${isCaptain}
                </div>
            `;
        }
    }
    
    html += `
            </div>
        </div>
    `;
    
    summaryContainer.innerHTML = html;
}

/**
 * Récapitulatif joueur solo
 */
function updatePlayerSummary() {
    const summaryContainer = document.getElementById('player-summary');
    if (!summaryContainer) return;
    
    const gamePseudo = document.getElementById('game_pseudo')?.value || '-';
    const currentRank = document.getElementById('current_rank')?.value || 'Non spécifié';
    const experienceLevel = document.getElementById('experience_level')?.selectedOptions[0]?.textContent || '-';
    const platform = document.getElementById('platform')?.selectedOptions[0]?.textContent || '-';
    
    const html = `
        <div class="summary-item">
            <span class="summary-label">Pseudo:</span>
            <span class="summary-value">${escapeHtml(gamePseudo)}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Rang:</span>
            <span class="summary-value">${escapeHtml(currentRank)}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Niveau:</span>
            <span class="summary-value">${escapeHtml(experienceLevel)}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Plateforme:</span>
            <span class="summary-value">${escapeHtml(platform)}</span>
        </div>
    `;
    
    summaryContainer.innerHTML = html;
}

/**
 * Échapper les caractères HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Validation finale du formulaire avant soumission
 */
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('tournamentRegistrationForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            console.log('📤 Tentative soumission formulaire');
            
            // Vérifier qu'on est à la dernière étape
            if (currentStep !== maxSteps) {
                e.preventDefault();
                alert('Veuillez compléter toutes les étapes du formulaire');
                return false;
            }
            
            // Vérifier les checkboxes obligatoires
            const acceptRules = document.getElementById('accept_rules');
            if (acceptRules && !acceptRules.checked) {
                e.preventDefault();
                alert('Vous devez accepter le règlement du tournoi');
                acceptRules.focus();
                return false;
            }
            
            if (isTeamTournament) {
                const teamConfirmation = document.getElementById('team_confirmation');
                if (teamConfirmation && !teamConfirmation.checked) {
                    e.preventDefault();
                    alert('Vous devez confirmer l\'accord de tous les membres de l\'équipe');
                    teamConfirmation.focus();
                    return false;
                }
            }
            
            console.log('✅ Formulaire valide - soumission autorisée');
            return true;
        });
    }
});

/**
 * Fonction de debug pour les tests
 */
function debugFormState() {
    console.log('=== ÉTAT DU FORMULAIRE ===');
    console.log('Type:', isTeamTournament ? 'Équipe' : 'Solo');
    console.log('Étape courante:', currentStep, '/', maxSteps);
    console.log('Éléments visibles:', document.querySelectorAll('.form-step.active').length);
    console.log('Progress actif:', document.querySelectorAll('.progress-step.active').length);
}

// Exposer les fonctions globalement pour les boutons HTML
window.nextStep = nextStep;
window.prevStep = prevStep;
window.debugFormState = debugFormState;

console.log('🚀 Tournament Registration Script chargé !');