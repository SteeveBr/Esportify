<?php
require_once '../../Backend/includes/config.php'; 
require_once '../includes/auth_check.php'; 

// contact.php - Page publique - Formulaire de contact
$pageTitle = "Contact - E-Sportify";
$pageDescription = "Contactez l'équipe E-Sportify pour toute question ou demande d'information.";
include '../includes/header.php';
?>

<main class="page-content">
    <div class="container">
        <div class="contact-header">
            <h1>📧 Contactez-nous</h1>
            <p>Une question ? Une suggestion ? N'hésitez pas à nous contacter !</p>
        </div>
        
        <div class="contact-content">
            <div class="contact-info">
                <h3>Informations de contact</h3>
                <p><strong>Email :</strong> contact@esportify.com</p>
                <p><strong>Téléphone :</strong> +33 1 23 45 67 89</p>
                <p><strong>Adresse :</strong> 123 Rue du Gaming, 75000 Paris</p>
            </div>
            
            <div class="contact-form">
                <h3>Formulaire de contact</h3>
                <form method="POST" action="contact.php">
                    <div class="form-group">
                        <label for="name">Nom complet *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Sujet *</label>
                        <input type="text" id="subject" name="subject" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="5" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Envoyer le message</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>