<footer>
    <div class="footer-container">
        <div class="footer-section">
            <div class="footer-logo">
                <?php 
                // Détecter le role pour ajuster le chemin
                $indexPath = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false || 
                            strpos($_SERVER['PHP_SELF'], '/user/') !== false) 
                            ? '../public/index.php' : 'index.php';
                ?>
                <a href="<?= $indexPath ?>" class="footer-logo-link">
                    <div class="logo">E</div>
                    <h3>E-Sportify</h3>
                </a>
            </div>
            <p>La plateforme de référence pour les compétitions e-sport en France.</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook">📘</a>
                <a href="#" aria-label="Twitter">🐦</a>
                <a href="#" aria-label="Instagram">📷</a>
                <a href="#" aria-label="Discord">🎮</a>
            </div>
        </div>

        <div class="footer-section">
            <h4>Navigation</h4>
            <ul>
                <?php 
                $basePath = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false || 
                            strpos($_SERVER['PHP_SELF'], '/user/') !== false) 
                            ? '../public/' : '';
                ?>
                <li><a href="<?= $basePath ?>tournois.php">Tournois</a></li>
                <li><a href="<?= $basePath ?>classements.php">Classements</a></li>
                <li><a href="<?= $basePath ?>contact.php">Contact</a></li>
                <li><a href="<?= $basePath ?>compte.php">Mon compte</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Support</h4>
            <ul>
                <li><a href="<?= $basePath ?>contact.php">Contact</a></li>
                <li><a href="#faq">FAQ</a></li>
                <li><a href="#aide">Centre d'aide</a></li>
                <li><a href="#reglement">Règlement</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Légal</h4>
            <ul>
                <li><a href="#mentions">Mentions légales</a></li>
                <li><a href="#confidentialite">Politique de confidentialité</a></li>
                <li><a href="#cookies">Gestion des cookies</a></li>
                <li><a href="#cgu">CGU</a></li>
            </ul>
        </div>

        <div class="footer-section">
            <h4>Newsletter</h4>
            <p>Restez informé des derniers tournois</p>
            <form class="newsletter-form">
                <input type="email" placeholder="Votre email" required>
                <button type="submit">S'abonner</button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2025 E-Sportify. Tous droits réservés.</p>
        <p>SIRET: 123 456 789 00012 | Contact: contact@esportify.fr</p>
    </div>
</footer>

</body>
</html>