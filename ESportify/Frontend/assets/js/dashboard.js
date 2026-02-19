/**
 * Dashboard User - Gestion des onglets
 * E-Sportify
 */

// Variable pour suivre l'onglet actif
let activeTab = 'overview';

/**
 * Change l'onglet actif
 * @param {string} tabName - Nom de l'onglet à afficher
 */
function switchTab(tabName) {
    console.log('Changement d\'onglet vers:', tabName);
    
    // Masquer tous les contenus
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    
    // Désactiver tous les boutons
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Activer le contenu demandé
    const targetContent = document.getElementById(tabName + '-tab');
    if (targetContent) {
        targetContent.classList.add('active');
    }
    
    // Activer le bouton correspondant
    const targetButton = document.querySelector(`[data-tab="${tabName}"]`);
    if (targetButton) {
        targetButton.classList.add('active');
    }
    
    // Mettre à jour la variable active
    activeTab = tabName;
    
    // Sauvegarder dans le sessionStorage
    sessionStorage.setItem('dashboardActiveTab', tabName);
    
    console.log('Onglet actif:', activeTab);
}

// Initialisation au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    console.log('Dashboard chargé');
    
    // Récupérer l'onglet sauvegardé
    const savedTab = sessionStorage.getItem('dashboardActiveTab');
    
    if (savedTab) {
        console.log('Onglet sauvegardé trouvé:', savedTab);
        switchTab(savedTab);
    } else {
        // Par défaut, afficher Vue d'ensemble
        switchTab('overview');
    }
});
