/**
 * Script de gestion du formulaire d'inscription multi-étapes
 * E-Sportify Registration Form Handler
 */

let currentStep = 1;

// Navigation entre les étapes
function nextStep(step) {
    console.log('Tentative passage à l\'étape', step, 'depuis étape', currentStep);
    
    // ✅ VALIDATION OBLIGATOIRE AVANT PROGRESSION
    
    // Validation étape 1 → 2
    if (currentStep === 1 && step === 2) {
        const email = document.getElementById('email').value.trim();
        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        // Vérifications obligatoires
        if (!email) {
            alert('L\'adresse email est obligatoire');
            document.getElementById('email').focus();
            return;
        }
        
        if (!username) {
            alert('Le nom d\'utilisateur est obligatoire');
            document.getElementById('username').focus();
            return;
        }
        
        if (!password) {
            alert('Le mot de passe est obligatoire');
            document.getElementById('password').focus();
            return;
        }
        
        if (password.length < 8) {
            alert('Le mot de passe doit contenir au moins 8 caractères');
            document.getElementById('password').focus();
            return;
        }
        
        if (!confirmPassword) {
            alert('La confirmation du mot de passe est obligatoire');
            document.getElementById('confirm_password').focus();
            return;
        }
        
        if (password !== confirmPassword) {
            alert('Les mots de passe ne correspondent pas');
            document.getElementById('confirm_password').focus();
            return;
        }
        
        // Vérifier validation email
        const emailFeedback = document.getElementById('email-feedback');
        if (emailFeedback && emailFeedback.classList.contains('error')) {
            alert('Veuillez corriger l\'adresse email');
            document.getElementById('email').focus();
            return;
        }
        
        // Vérifier validation username
        const usernameFeedback = document.getElementById('username-feedback');
        if (usernameFeedback && usernameFeedback.classList.contains('error')) {
            alert('Veuillez corriger le nom d\'utilisateur');
            document.getElementById('username').focus();
            return;
        }
        
        console.log('✅ Étape 1 validée - passage à l\'étape 2');
    }
    
    // Validation étape 2 → 3
    if (currentStep === 2 && step === 3) {
        const firstName = document.getElementById('first_name').value.trim();
        const lastName = document.getElementById('last_name').value.trim();
        const birthDate = document.getElementById('date_of_birth').value;
        
        // Vérifications obligatoires
        if (!firstName) {
            alert('Le prénom est obligatoire');
            document.getElementById('first_name').focus();
            return;
        }
        
        if (!lastName) {
            alert('Le nom de famille est obligatoire');
            document.getElementById('last_name').focus();
            return;
        }
        
        if (!birthDate) {
            alert('La date de naissance est obligatoire');
            document.getElementById('date_of_birth').focus();
            return;
        }
        
        // Vérifier l'âge minimum
        const today = new Date();
        const birth = new Date(birthDate);
        const age = Math.floor((today - birth) / (365.25 * 24 * 60 * 60 * 1000));
        
        console.log('Âge calculé:', age);
        
        if (age < 13) {
            alert('Vous devez avoir au moins 13 ans pour vous inscrire');
            document.getElementById('date_of_birth').focus();
            return;
        }
        
        console.log('✅ Étape 2 validée - passage à l\'étape 3');
        
        // Mettre à jour le récapitulatif
        updateSummary();
    }
    
    // ✅ PROGRESSION AUTORISÉE - Changer d'étape
    
    // Masquer toutes les étapes
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.progress-step').forEach(s => s.classList.remove('active'));
    
    // Afficher l'étape demandée
    document.getElementById('step' + step).classList.add('active');
    document.querySelector(`[data-step="${step}"]`).classList.add('active');
    
    // Mettre à jour currentStep
    currentStep = step;
    
    console.log('✅ Passage réussi à l\'étape', step, '- currentStep mis à jour:', currentStep);
}

function prevStep(step) {
    // Masquer toutes les étapes
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.progress-step').forEach(s => s.classList.remove('active'));
    
    // Afficher l'étape demandée
    document.getElementById('step' + step).classList.add('active');
    document.querySelector(`[data-step="${step}"]`).classList.add('active');
    
    // Mettre à jour currentStep
    currentStep = step;
    
    console.log('Retour à l\'étape', step, '- currentStep mis à jour:', currentStep);
}

function showStep(step) {
    // Masquer toutes les étapes
    document.querySelectorAll('.form-step').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.progress-step').forEach(s => s.classList.remove('active'));
    
    // Afficher l'étape active
    document.getElementById(`step${step}`).classList.add('active');
    document.querySelector(`[data-step="${step}"]`).classList.add('active');
    
    currentStep = step;
}

function validateCurrentStep() {
    switch (currentStep) {
        case 1:
            const email = document.getElementById('email').value.trim();
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (!email || !username || !password || !confirm) {
                alert('Veuillez remplir tous les champs obligatoires');
                return false;
            }
            
            if (password.length < 8) {
                alert('Le mot de passe doit contenir au moins 8 caractères');
                return false;
            }
            
            if (password !== confirm) {
                alert('Les mots de passe ne correspondent pas');
                return false;
            }
            
            // Vérifier les validations des champs
            const emailFeedback = document.getElementById('email-feedback');
            const usernameFeedback = document.getElementById('username-feedback');
            
            if (emailFeedback.classList.contains('error') || usernameFeedback.classList.contains('error')) {
                alert('Veuillez corriger les erreurs signalées');
                return false;
            }
            
            return true;
            
        case 2:
            const firstName = document.getElementById('first_name').value.trim();
            const lastName = document.getElementById('last_name').value.trim();
            
            if (!firstName || !lastName) {
                alert('Veuillez remplir votre prénom et nom');
                return false;
            }
            
            return true;
            
        case 3:
            const acceptTerms = document.querySelector('input[name="accept_terms"]').checked;
            
            if (!acceptTerms) {
                alert('Vous devez accepter les conditions d\'utilisation pour continuer');
                return false;
            }
            
            return true;
            
        default:
            return true;
    }
}

function updateSummary() {
    // Mettre à jour le récapitulatif étape 3
    const email = document.getElementById('email').value || '-';
    const username = document.getElementById('username').value || '-';
    const firstName = document.getElementById('first_name').value || '';
    const lastName = document.getElementById('last_name').value || '';
    const fullName = (firstName + ' ' + lastName).trim() || '-';
    
    document.getElementById('summary-email').textContent = email;
    document.getElementById('summary-username').textContent = username;
    document.getElementById('summary-name').textContent = fullName;
}

// Fonction pour garder l'étape 3 active si erreur CAPTCHA
function keepOnStep3() {
    console.log('keepOnStep3 appelée');
    showStep(3);
    updateSummary();
    
    // Réactiver le bouton s'il était désactivé
    const submitBtn = document.getElementById('submitBtn');
    if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '🎮 Créer mon compte';
        console.log('Bouton réactivé dans keepOnStep3');
    }
}

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, stayOnStep3:', window.stayOnStep3);
    
    // Vérifier si on doit rester sur l'étape 3 (erreur CAPTCHA)
    if (window.stayOnStep3) {
        keepOnStep3();
    }
    
    // Validation email
    const emailInput = document.getElementById('email');
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            validateEmail(this.value);
        });
    }
    
    // Validation nom d'utilisateur  
    const usernameInput = document.getElementById('username');
    if (usernameInput) {
        usernameInput.addEventListener('blur', function() {
            validateUsername(this.value);
        });
    }
    
    // Validation mot de passe
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
        });
    }
    
    // Confirmation mot de passe
    const confirmInput = document.getElementById('confirm_password');
    if (confirmInput) {
        confirmInput.addEventListener('input', function() {
            checkPasswordMatch();
        });
    }
    
    // Gestion de la soumission du formulaire
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            console.log('=== TENTATIVE DE SOUMISSION ===');
            
            // Vérifier que nous sommes à l'étape 3
            if (currentStep !== 3) {
                console.log('ERREUR: Pas à l\'étape 3, currentStep:', currentStep);
                e.preventDefault();
                alert('Veuillez compléter toutes les étapes de l\'inscription');
                return false;
            }
            
            // Validation finale
            if (!validateCurrentStep()) {
                console.log('ERREUR: Validation étape 3 échouée');
                e.preventDefault();
                return false;
            }
            
            // Vérifier le CAPTCHA côté client
            const recaptchaResponse = document.querySelector('[name="g-recaptcha-response"]');
            if (!recaptchaResponse || !recaptchaResponse.value) {
                console.log('ERREUR: CAPTCHA non validé');
                e.preventDefault();
                alert('Veuillez valider le CAPTCHA pour continuer.');
                return false;
            }
            
            console.log('CAPTCHA Response:', recaptchaResponse.value.substring(0, 20) + '...');
            
            // Confirmation finale
            if (!confirm('Confirmer la création de votre compte E-Sportify ?')) {
                e.preventDefault();
                return false;
            }
            
            // Désactiver le bouton et changer le texte
            const submitBtn = document.getElementById('submitBtn');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '🔄 Création en cours...';
                
                // IMPORTANT : Réactiver le bouton si erreur serveur
                setTimeout(function() {
                    if (submitBtn.disabled) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '🎮 Créer mon compte';
                        console.log('Bouton réactivé après timeout');
                    }
                }, 10000); // 10 secondes de timeout
            }
            
            console.log('Formulaire soumis avec succès');
            return true;
        });
    }
    
    // Initialiser le formulaire au chargement
    console.log('Page chargée, initialisation...');
    
    // Si on doit rester sur l'étape 3 après erreur
    if (window.stayOnStep3) {
        console.log('Rester sur étape 3');
        nextStep(3);
    }
    
    // Mettre à jour le récapitulatif si on revient avec des données
    updateSummary();
});

// Validation email temps réel
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const emailInput = document.getElementById('email');
    const feedback = document.getElementById('email-feedback');
    
    if (!email) {
        emailInput.classList.remove('is-valid', 'is-invalid');
        if (feedback) feedback.textContent = '';
        return false;
    }
    
    if (emailRegex.test(email)) {
        emailInput.classList.remove('is-invalid');
        emailInput.classList.add('is-valid');
        if (feedback) {
            feedback.textContent = '✅ Email valide';
            feedback.className = 'form-feedback valid';
        }
        return true;
    } else {
        emailInput.classList.remove('is-valid');
        emailInput.classList.add('is-invalid');
        if (feedback) {
            feedback.textContent = '❌ Format email invalide';
            feedback.className = 'form-feedback error';
        }
        return false;
    }
}

// Validation username temps réel
function validateUsername(username) {
    const usernameInput = document.getElementById('username');
    const feedback = document.getElementById('username-feedback');
    
    if (!username) {
        usernameInput.classList.remove('is-valid', 'is-invalid');
        if (feedback) feedback.textContent = '';
        return false;
    }
    
    if (username.length < 3) {
        usernameInput.classList.remove('is-valid');
        usernameInput.classList.add('is-invalid');
        if (feedback) {
            feedback.textContent = '❌ Minimum 3 caractères';
            feedback.className = 'form-feedback error';
        }
        return false;
    }
    
    usernameInput.classList.remove('is-invalid');
    usernameInput.classList.add('is-valid');
    if (feedback) {
        feedback.textContent = '✅ Nom d\'utilisateur valide';
        feedback.className = 'form-feedback valid';
    }
    return true;
}

// Validation mot de passe temps réel
function checkPasswordStrength(password) {
    const passwordInput = document.getElementById('password');
    const feedback = document.getElementById('password-feedback');
    
    if (!password) {
        passwordInput.classList.remove('is-valid', 'is-invalid');
        if (feedback) feedback.textContent = '';
        return false;
    }
    
    if (password.length < 8) {
        passwordInput.classList.remove('is-valid');
        passwordInput.classList.add('is-invalid');
        if (feedback) {
            feedback.textContent = '❌ Minimum 8 caractères';
            feedback.className = 'form-feedback error';
        }
        return false;
    }
    
    passwordInput.classList.remove('is-invalid');
    passwordInput.classList.add('is-valid');
    if (feedback) {
        feedback.textContent = '✅ Mot de passe valide';
        feedback.className = 'form-feedback valid';
    }
    
    // Vérifier confirmation si elle existe
    checkPasswordMatch();
    return true;
}

// Vérification correspondance mots de passe
function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const confirmInput = document.getElementById('confirm_password');
    const feedback = document.getElementById('confirm-password-feedback');
    
    if (!confirmPassword) {
        confirmInput.classList.remove('is-valid', 'is-invalid');
        if (feedback) feedback.textContent = '';
        return false;
    }
    
    if (password === confirmPassword) {
        confirmInput.classList.remove('is-invalid');
        confirmInput.classList.add('is-valid');
        if (feedback) {
            feedback.textContent = '✅ Mots de passe identiques';
            feedback.className = 'form-feedback valid';
        }
        return true;
    } else {
        confirmInput.classList.remove('is-valid');
        confirmInput.classList.add('is-invalid');
        if (feedback) {
            feedback.textContent = '❌ Mots de passe différents';
            feedback.className = 'form-feedback error';
        }
        return false;
    }
}