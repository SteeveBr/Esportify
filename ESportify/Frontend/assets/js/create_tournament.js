/**
 * Script de gestion du formulaire de création de tournoi multi-étapes
 * E-Sportify Tournament Creation Form Handler
 */

let currentStep = 1;
const totalSteps = 3;

/**
 * Change l'étape du formulaire
 * @param {number} direction - Direction du changement (-1 pour précédent, 1 pour suivant)
 */
function changeStep(direction) {
    // Validation avant de passer à l'étape suivante
    if (direction === 1 && !validateCurrentStep()) {
        return;
    }

    // Calculer la nouvelle étape
    const newStep = currentStep + direction;

    // Vérifier que la nouvelle étape est valide
    if (newStep < 1 || newStep > totalSteps) {
        return;
    }

    // Masquer l'étape actuelle
    document.getElementById(`step-${currentStep}`).style.display = 'none';
    
    // Marquer l'étape comme complétée
    if (direction === 1) {
        document.querySelector(`.step-indicator[data-step="${currentStep}"]`).classList.add('completed');
    }
    
    // Mettre à jour l'indicateur d'étape actif
    document.querySelector(`.step-indicator[data-step="${currentStep}"]`).classList.remove('active');

    // Mettre à jour le numéro d'étape
    currentStep = newStep;

    // Afficher la nouvelle étape
    document.getElementById(`step-${currentStep}`).style.display = 'block';
    document.querySelector(`.step-indicator[data-step="${currentStep}"]`).classList.add('active');

    // Gérer l'affichage des boutons
    updateNavigationButtons();

    // Scroll vers le haut du formulaire
    document.querySelector('.auth-card').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/**
 * Met à jour l'affichage des boutons de navigation
 */
function updateNavigationButtons() {
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const submitBtn = document.getElementById('submitBtn');

    // Bouton précédent : visible sauf à l'étape 1
    prevBtn.style.display = currentStep === 1 ? 'none' : 'block';

    // Bouton suivant : visible sauf à la dernière étape
    nextBtn.style.display = currentStep === totalSteps ? 'none' : 'block';

    // Bouton soumettre : visible uniquement à la dernière étape
    submitBtn.style.display = currentStep === totalSteps ? 'block' : 'none';
}

/**
 * Valide l'étape actuelle avant de passer à la suivante
 * @returns {boolean} - true si l'étape est valide, false sinon
 */
function validateCurrentStep() {
    switch (currentStep) {
        case 1:
            return validateStep1();
        case 2:
            return validateStep2();
        case 3:
            return validateStep3();
        default:
            return true;
    }
}

/**
 * Validation de l'étape 1 : Informations du tournoi
 * @returns {boolean}
 */
function validateStep1() {
    const name = document.getElementById('name').value.trim();
    const description = document.getElementById('description').value.trim();
    const gameId = document.getElementById('game_id').value;

    if (!name) {
        showError('name', 'Le nom du tournoi est obligatoire');
        return false;
    }

    if (name.length < 3) {
        showError('name', 'Le nom doit contenir au moins 3 caractères');
        return false;
    }

    if (!description) {
        showError('description', 'La description est obligatoire');
        return false;
    }

    if (description.length < 10) {
        showError('description', 'La description doit contenir au moins 10 caractères');
        return false;
    }

    if (!gameId) {
        showError('game_id', 'Veuillez sélectionner un jeu');
        return false;
    }

    return true;
}

/**
 * Validation de l'étape 2 : Dates du tournoi
 * @returns {boolean}
 */
function validateStep2() {
    const tournamentStart = document.getElementById('tournament_start').value;
    const tournamentEnd = document.getElementById('tournament_end').value;
    const registrationStart = document.getElementById('registration_start').value;
    const registrationEnd = document.getElementById('registration_end').value;

    if (!tournamentStart) {
        showError('tournament_start', 'La date de début du tournoi est obligatoire');
        return false;
    }

    // Vérifier que le tournoi commence dans le futur
    const startDate = new Date(tournamentStart);
    const now = new Date();
    
    if (startDate <= now) {
        showError('tournament_start', 'Le tournoi doit commencer dans le futur');
        return false;
    }

    // Vérifier que la date de fin est après la date de début
    if (tournamentEnd) {
        const endDate = new Date(tournamentEnd);
        if (endDate <= startDate) {
            showError('tournament_end', 'La date de fin doit être après la date de début');
            return false;
        }
    }

    // Vérifier que les inscriptions commencent avant le tournoi
    if (registrationStart) {
        const regStart = new Date(registrationStart);
        if (regStart >= startDate) {
            showError('registration_start', 'Les inscriptions doivent commencer avant le tournoi');
            return false;
        }
    }

    // Vérifier que les inscriptions se terminent avant le tournoi
    if (registrationEnd) {
        const regEnd = new Date(registrationEnd);
        if (regEnd >= startDate) {
            showError('registration_end', 'Les inscriptions doivent se terminer avant le début du tournoi');
            return false;
        }

        // Vérifier que la fin des inscriptions est après le début
        if (registrationStart) {
            const regStart = new Date(registrationStart);
            if (regEnd <= regStart) {
                showError('registration_end', 'La fin des inscriptions doit être après le début');
                return false;
            }
        }
    }

    return true;
}

/**
 * Validation de l'étape 3 : Configuration
 * @returns {boolean}
 */
function validateStep3() {
    const maxTeams = document.getElementById('max_teams').value;
    const prizePool = document.getElementById('prize_pool').value;

    if (!maxTeams) {
        showError('max_teams', 'Le nombre maximum d\'équipes est obligatoire');
        return false;
    }

    const maxTeamsInt = parseInt(maxTeams);
    if (maxTeamsInt < 2) {
        showError('max_teams', 'Le tournoi doit accueillir au minimum 2 équipes');
        return false;
    }

    if (maxTeamsInt > 128) {
        showError('max_teams', 'Le nombre maximum d\'équipes ne peut pas dépasser 128');
        return false;
    }

    if (prizePool && parseFloat(prizePool) < 0) {
        showError('prize_pool', 'Le cashprize ne peut pas être négatif');
        return false;
    }

    return true;
}

/**
 * Affiche un message d'erreur pour un champ
 * @param {string} fieldId - ID du champ
 * @param {string} message - Message d'erreur
 */
function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    alert(message);
    field.focus();
    
    // Ajouter une classe d'erreur temporaire
    field.style.borderColor = '#ef4444';
    setTimeout(() => {
        field.style.borderColor = '';
    }, 3000);
}

/**
 * Validation en temps réel des champs
 */
document.addEventListener('DOMContentLoaded', function() {
    // Validation du nom en temps réel
    const nameInput = document.getElementById('name');
    if (nameInput) {
        nameInput.addEventListener('input', function() {
            if (this.value.length >= 3) {
                this.style.borderColor = '#10b981';
            } else {
                this.style.borderColor = '';
            }
        });
    }

    // Validation de la description
    const descriptionInput = document.getElementById('description');
    if (descriptionInput) {
        descriptionInput.addEventListener('input', function() {
            if (this.value.length >= 10) {
                this.style.borderColor = '#10b981';
            } else {
                this.style.borderColor = '';
            }
        });
    }

    // Validation du nombre d'équipes
    const maxTeamsInput = document.getElementById('max_teams');
    if (maxTeamsInput) {
        maxTeamsInput.addEventListener('input', function() {
            const value = parseInt(this.value);
            if (value >= 2 && value <= 128) {
                this.style.borderColor = '#10b981';
            } else {
                this.style.borderColor = '#ef4444';
            }
        });
    }

    // Initialiser l'affichage des boutons
    updateNavigationButtons();
});

/**
 * Validation finale avant soumission du formulaire
 */
document.getElementById('tournamentForm')?.addEventListener('submit', function(e) {
    // Valider toutes les étapes
    for (let step = 1; step <= totalSteps; step++) {
        currentStep = step;
        if (!validateCurrentStep()) {
            e.preventDefault();
            
            // Retourner à l'étape avec l'erreur
            for (let i = 1; i <= totalSteps; i++) {
                document.getElementById(`step-${i}`).style.display = i === step ? 'block' : 'none';
                const indicator = document.querySelector(`.step-indicator[data-step="${i}"]`);
                if (i === step) {
                    indicator.classList.add('active');
                } else {
                    indicator.classList.remove('active');
                }
            }
            updateNavigationButtons();
            return false;
        }
    }
    
    return true;
});
