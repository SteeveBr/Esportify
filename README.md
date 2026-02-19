# 🎮 E-Sportify - Plateforme de Tournois E-Sport

Plateforme web complète de gestion de tournois e-sport avec inscription, live streaming et chat en temps réel.

## 🚀 Fonctionnalités

### 👤 Utilisateurs
- ✅ Inscription avec vérification email
- ✅ Connexion sécurisée
- ✅ Dashboard personnalisé
- ✅ Historique des tournois
- ✅ Inscription aux tournois

### 🏆 Tournois
- ✅ Création de tournois (organisateurs)
- ✅ Page de détails avec inscription
- ✅ Page live avec stream vidéo
- ✅ Bracket de matchs en temps réel
- ✅ Chat live pour les spectateurs
- ✅ Système de statuts (draft, open, ongoing, completed)

### 👨‍💼 Organisateurs
- ✅ Demande de statut organisateur
- ✅ Gestion des tournois créés
- ✅ Validation des inscriptions

### 🛡️ Administration
- ✅ Dashboard admin
- ✅ Validation des tournois
- ✅ Gestion des utilisateurs
- ✅ Gestion des demandes organisateur

## 🛠️ Technologies

- **Backend** : PHP 8.x, MySQL
- **Frontend** : HTML5, CSS3 (architecture modulaire), JavaScript Vanilla
- **Email** : PHPMailer (via Composer)
- **Streaming** : Intégration YouTube/Twitch
- **Chat** : Temps réel avec polling AJAX

## 📋 Prérequis

- PHP >= 8.0
- MySQL >= 5.7
- Composer
- Serveur web (Apache/Nginx)

## 🔧 Installation

### 1. Cloner le projet
```bash
git clone https://github.com/ton-username/esportify.git
cd esportify
```

### 2. Installer les dépendances
```bash
composer install
```

### 3. Configuration de la base de données

1. Créer une base de données MySQL :
```sql
CREATE DATABASE esportify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Importer la structure :
```bash
mysql -u root -p esportify < ESportify/database/esportify.sql
```

3. (Optionnel) Importer les tables du live :
```bash
mysql -u root -p esportify < ESportify/database/tournament_live_tables.sql
```

### 4. Configuration PHP

Créer le fichier `ESportify/Backend/includes/config.php` :

```php
<?php
// Configuration de la base de données
$host = 'localhost';
$dbname = 'esportify';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
```

### 5. Configuration Email (PHPMailer)

Modifier les identifiants SMTP dans les fichiers utilisant PHPMailer :
- `ESportify/Frontend/public/register.php`
- `ESportify/Frontend/public/verify_email.php`

```php
$mail->Host = 'smtp.gmail.com';
$mail->Username = 'votre-email@gmail.com';
$mail->Password = 'votre-mot-de-passe-app';
```

## 🚀 Lancement

### En local (XAMPP/WAMP)
1. Placer le projet dans `htdocs/TravauxPratique/`
2. Démarrer Apache et MySQL
3. Accéder à : `http://localhost/TravauxPratique/ESportify/Frontend/public/index.php`

### Comptes par défaut
- **Admin** : (créer manuellement dans la base avec `role_id = 4`)
- **User** : S'inscrire via `/register.php`

## 📁 Structure du projet

```
TravauxPratique/
├── ESportify/
│   ├── Backend/
│   │   ├── api/              # API REST (chat, scores, tournois)
│   │   ├── includes/         # Configuration et fonctions
│   │   └── models/           # Modèles de données
│   ├── database/             # Scripts SQL
│   ├── Frontend/
│   │   ├── admin/            # Zone administration
│   │   ├── assets/           # CSS, JS, images
│   │   ├── includes/         # Composants réutilisables
│   │   ├── public/           # Pages publiques
│   │   └── user/             # Zone utilisateur/organisateur
│   └── Doc/                  # Documentation
├── vendor/                   # Dépendances Composer
└── composer.json
```

## 🎨 Système de Design

Architecture CSS modulaire :
- `base/` - Reset, variables, typographie
- `components/` - Boutons, cards, forms
- `layouts/` - Header, footer, grilles
- `pages/` - Styles spécifiques par page

## 🔐 Sécurité

- ✅ Mots de passe hashés (password_hash)
- ✅ Protection CSRF (tokens de session)
- ✅ Requêtes préparées (PDO)
- ✅ Validation email obligatoire
- ✅ Sanitization des inputs
- ✅ Chat accessible uniquement aux connectés

## 📊 Base de données

Principales tables :
- `users` - Utilisateurs avec rôles
- `tournaments` - Tournois
- `registrations` - Inscriptions aux tournois
- `teams` - Équipes
- `matches` - Matchs et brackets
- `tournament_streams` - Liens streaming
- `tournament_chat` - Messages du chat live

## 🤝 Contribution

Projet réalisé dans le cadre d'un travail pratique.

## 📝 License

Ce projet est un projet éducatif.

## 👨‍💻 Auteur

Développé dans le cadre d'un projet académique - 2026
