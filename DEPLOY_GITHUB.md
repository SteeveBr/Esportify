# 🚀 Guide de Déploiement GitHub - E-Sportify

## Étape 1 : Créer le fichier config.example.php

Avant de commit, crée un exemple de fichier de config (sans les vrais identifiants) :

**Fichier : `ESportify/Backend/includes/config.example.php`**

```php
<?php
/**
 * Fichier de configuration - EXEMPLE
 * Copier ce fichier en config.php et remplir avec vos identifiants
 */

// Configuration de la base de données
$host = 'localhost';
$dbname = 'esportify';
$username = 'root';
$password = ''; // Votre mot de passe MySQL

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>
```

## Étape 2 : Commandes Git (à exécuter dans PowerShell)

### 1. Ouvrir PowerShell dans le dossier du projet
```powershell
cd C:\xampp\htdocs\TravauxPratique
```

### 2. Initialiser Git
```powershell
git init
```

### 3. Ajouter tous les fichiers
```powershell
git add .
```

### 4. Faire le premier commit
```powershell
git commit -m "🎮 Initial commit - E-Sportify platform"
```

## Étape 3 : Créer le repository sur GitHub

1. Va sur https://github.com
2. Clique sur **"New repository"** (bouton vert)
3. Nom du repo : `esportify` ou `e-sportify-platform`
4. Description : "Plateforme de gestion de tournois e-sport avec live streaming et chat"
5. **Visibilité** : 
   - ✅ **Public** (si tu veux le partager dans ton portfolio)
   - 🔒 **Private** (si c'est juste pour le prof)
6. **NE PAS** cocher "Initialize with README" (on l'a déjà créé)
7. Clique sur **"Create repository"**

## Étape 4 : Connecter ton projet local à GitHub

GitHub va te donner des commandes. Copie l'URL de ton repo, puis dans PowerShell :

```powershell
# Ajouter le remote (remplace TON-USERNAME et TON-REPO)
git remote add origin https://github.com/TON-USERNAME/esportify.git

# Renommer la branche en main (si nécessaire)
git branch -M main

# Pousser le code
git push -u origin main
```

## Étape 5 : Vérifier

Retourne sur GitHub, rafraîchis la page → ton code devrait être en ligne ! 🎉

## 🔄 Mises à jour futures

Quand tu modifies ton code :

```powershell
# Voir les fichiers modifiés
git status

# Ajouter les modifications
git add .

# Committer avec un message
git commit -m "✨ Add new feature"

# Pousser vers GitHub
git push
```

## ⚠️ Sécurité - Fichiers à NE JAMAIS commit

Le `.gitignore` bloque déjà :
- ✅ `config.php` (identifiants de base de données)
- ✅ Scripts de test (`test_data_*.sql`)
- ✅ Fichiers temporaires

**Si tu as déjà commit config.php par erreur :**
```powershell
git rm --cached ESportify/Backend/includes/config.php
git commit -m "Remove sensitive config file"
git push
```

## 📝 Messages de commit recommandés

- `✨ feat: Add tournament live page`
- `🐛 fix: Correct registration bug`
- `💄 style: Update tournament cards design`
- `♻️ refactor: Clean up database queries`
- `📝 docs: Update README`
- `🔒 security: Add CSRF protection`

## 🌐 Pour partager ton travail

Une fois en ligne sur GitHub :
1. **URL du repo** : `https://github.com/TON-USERNAME/esportify`
2. **Pour le prof** : Ajoute-le comme collaborateur (Settings > Collaborators)
3. **Portfolio** : Ajoute le lien dans ton CV/LinkedIn

---

**Besoin d'aide ?** Les commandes sont dans ce fichier ! 🚀
