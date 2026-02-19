<?php
require_once '../../Backend/includes/config.php'; 
require_once '../includes/auth_check.php'; 

$pageTitle = "E-Sportify - Accueil";
$pageDescription = "Plateforme française de tournois e-sport. Rejoignez nos compétitions gaming League of Legends, Valorant, CS:GO.";
$pageKeywords = "esport, tournoi, gaming, compétition, france, league of legends, valorant, counter strike";
include '../includes/header.php';
?>

<!-- Section Hero -->
<section id="hero">
    <div class="hero-content">
        <h1>Dominez la compétition E-Sport</h1>
        <p>Rejoignez les plus grands tournois et montrez vos talents gaming</p>
        <div class="hero-buttons">
            <a href="register.php" class="btn btn-primary">Commencer maintenant</a>
            <a href="#presentation" class="btn btn-secondary">En savoir plus</a>
        </div>
    </div>
    <div class="hero-overlay"></div>
</section>

<!-- Section Présentation -->
<section id="presentation">
    <div class="presentation-container">
        <article class="main-intro">
            <h2>Bienvenue sur E-Sportify</h2>
            <p class="intro-text">
                E-Sportify est une startup innovante spécialisée dans le domaine du e-sport, fondée le 17 mars 2021 en France. 
                Elle s'est rapidement fait un nom en organisant divers événements dédiés aux compétitions de jeux vidéo.
            </p>
            <p>
                Notre mission est de démocratiser l'accès aux compétitions e-sport en proposant des tournois accessibles à tous les niveaux, 
                du joueur amateur au professionnel confirmé.
            </p>
        </article>

        <div class="features-grid">
            <article class="feature-card">
                <div class="feature-icon">🏆</div>
                <h3>Tournois Réguliers</h3>
                <p>
                    Participez à nos tournois hebdomadaires et mensuels sur les jeux les plus populaires : 
                    League of Legends, Valorant, Counter-Strike, FIFA et bien d'autres.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">👥</div>
                <h3>Communauté Active</h3>
                <p>
                    Rejoignez une communauté de plus de 15 000 gamers passionnés. Échangez des stratégies, 
                    formez des équipes et créez des liens durables.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">🎮</div>
                <h3>Plateforme Intuitive</h3>
                <p>
                    Notre plateforme moderne vous permet de vous inscrire facilement aux tournois, 
                    suivre vos performances et consulter les classements en temps réel.
                </p>
            </article>

            <article class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Suivi des Performances</h3>
                <p>
                    Analysez vos statistiques détaillées, suivez votre progression et recevez des conseils 
                    personnalisés pour améliorer votre gameplay.
                </p>
            </article>
        </div>

        <article class="cta-section">
            <h3>Prêt à rejoindre l'aventure ?</h3>
            <p>
                Que vous soyez un joueur occasionnel ou un compétiteur aguerri, E-Sportify vous offre 
                l'opportunité de vivre votre passion du gaming à un niveau supérieur.
            </p>
            <div class="cta-buttons">
                <a href="register.php" class="btn btn-primary">S'inscrire maintenant</a>
                <a href="tournois.php" class="btn btn-secondary">Voir les tournois</a>
            </div>
        </article>
    </div>
</section>

<!-- Section Galerie (Diaporama) -->
<section id="galerie">
    <div class="container">
        <h2>Nos Meilleurs Moments</h2>
        <p class="gallery-subtitle">Revivez l'intensité de nos tournois e-sport</p>
        
        <div class="slideshow-container">
            <div class="slide active">
                <img src="https://via.placeholder.com/800x400/667eea/white?text=Championship+LoL+2025" alt="Championship League of Legends">
                <div class="slide-caption">
                    <h3>Championship League of Legends</h3>
                    <p>Finale épique entre les meilleures équipes françaises</p>
                </div>
            </div>
            
            <div class="slide">
                <img src="https://via.placeholder.com/800x400/764ba2/white?text=Valorant+Masters" alt="Valorant Masters">
                <div class="slide-caption">
                    <h3>Valorant Masters</h3>
                    <p>Moments intenses de stratégie et de précision</p>
                </div>
            </div>
            
            <div class="slide">
                <img src="https://via.placeholder.com/800x400/667eea/white?text=CS+GO+Championship" alt="CS:GO Championship">
                <div class="slide-caption">
                    <h3>CS:GO Championship</h3>
                    <p>L'adrénaline pure des compétitions FPS</p>
                </div>
            </div>
            
            <div class="slide">
                <img src="https://via.placeholder.com/800x400/764ba2/white?text=FIFA+Cup" alt="FIFA Cup">
                <div class="slide-caption">
                    <h3>FIFA 25 Cup</h3>
                    <p>Le football virtuel à son plus haut niveau</p>
                </div>
            </div>
            
            <div class="slide">
                <img src="https://via.placeholder.com/800x400/667eea/white?text=Communauté+E-Sport" alt="Communauté E-Sport">
                <div class="slide-caption">
                    <h3>Communauté E-Sportify</h3>
                    <p>Nos joueurs passionnés lors des événements</p>
                </div>
            </div>
            
            <!-- Boutons de navigation -->
            <button class="prev" onclick="changeSlide(-1)">&#10094;</button>
            <button class="next" onclick="changeSlide(1)">&#10095;</button>
        </div>
        
        <!-- Indicateurs -->
        <div class="slideshow-indicators">
            <span class="indicator active" onclick="currentSlide(1)"></span>
            <span class="indicator" onclick="currentSlide(2)"></span>
            <span class="indicator" onclick="currentSlide(3)"></span>
            <span class="indicator" onclick="currentSlide(4)"></span>
            <span class="indicator" onclick="currentSlide(5)"></span>
        </div>
    </div>
</section>

<?php include '../includes/footer.php'; ?>