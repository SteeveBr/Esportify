// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    initSlideshow();
    initTabs();
});

// Variables globales pour le diaporama
let currentSlideIndex = 0;
let slides = [];
let indicators = [];
let slideInterval;

// Initialiser le diaporama
function initSlideshow() {
    slides = document.querySelectorAll('.slide');
    indicators = document.querySelectorAll('.indicator');
    
    if (slides.length === 0) return; // Pas de diaporama sur cette page
    
    // Démarrer le diaporama automatique
    startAutoSlide();
    
    // Ajouter les événements pour les boutons
    const prevBtn = document.querySelector('.prev');
    const nextBtn = document.querySelector('.next');
    
    if (prevBtn) prevBtn.addEventListener('click', () => changeSlide(-1));
    if (nextBtn) nextBtn.addEventListener('click', () => changeSlide(1));
    
    // Ajouter les événements pour les indicateurs
    indicators.forEach((indicator, index) => {
        indicator.addEventListener('click', () => goToSlide(index));
    });
    
    // Pauser le diaporama au survol
    const slideshowContainer = document.querySelector('.slideshow-container');
    if (slideshowContainer) {
        slideshowContainer.addEventListener('mouseenter', stopAutoSlide);
        slideshowContainer.addEventListener('mouseleave', startAutoSlide);
    }
}

// Fonction pour changer de slide
function changeSlide(direction) {
    if (slides.length === 0) return;
    
    // Retirer la classe active
    slides[currentSlideIndex].classList.remove('active');
    indicators[currentSlideIndex].classList.remove('active');
    
    // Calculer le nouvel index
    currentSlideIndex += direction;
    
    if (currentSlideIndex >= slides.length) {
        currentSlideIndex = 0;
    } else if (currentSlideIndex < 0) {
        currentSlideIndex = slides.length - 1;
    }
    
    // Ajouter la classe active
    slides[currentSlideIndex].classList.add('active');
    indicators[currentSlideIndex].classList.add('active');
}

// Fonction pour aller à une slide spécifique
function goToSlide(index) {
    if (slides.length === 0 || index < 0 || index >= slides.length) return;
    
    slides[currentSlideIndex].classList.remove('active');
    indicators[currentSlideIndex].classList.remove('active');
    
    currentSlideIndex = index;
    
    slides[currentSlideIndex].classList.add('active');
    indicators[currentSlideIndex].classList.add('active');
}

// Démarrer le diaporama automatique
function startAutoSlide() {
    stopAutoSlide(); // Arrêter le précédent interval
    slideInterval = setInterval(() => {
        changeSlide(1);
    }, 5000); // Change toutes les 5 secondes
}

// Arrêter le diaporama automatique
function stopAutoSlide() {
    if (slideInterval) {
        clearInterval(slideInterval);
    }
}

// Système d'onglets pour les autres pages
function initTabs() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.ranking-content, .account-content, .gallery-content');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Retirer la classe active de tous les boutons et contenus
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(content => content.classList.add('hidden'));
            
            // Ajouter la classe active au bouton cliqué
            this.classList.add('active');
            
            // Afficher le contenu correspondant
            const targetContent = document.getElementById(targetTab);
            if (targetContent) {
                targetContent.classList.remove('hidden');
            }
        });
    });
}

// Fonctions globales pour les boutons HTML (onclick)
function currentSlide(index) {
    goToSlide(index - 1); // -1 car l'index commence à 0
}

// Smooth scroll pour les liens d'ancrage
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});