-- Créer la base de données
CREATE DATABASE IF NOT EXISTS esportify CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE esportify;

-- Table des rôles (pour la gestion des permissions)
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des utilisateurs (structure principale)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    phone VARCHAR(20),
    date_of_birth DATE,
    avatar VARCHAR(255),
    role_id INT DEFAULT 1,
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_token_expires DATETIME,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Table des organisateurs d'événements
CREATE TABLE organizers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    company_name VARCHAR(100),
    company_description TEXT,
    website VARCHAR(255),
    experience_years INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_events_organized INT DEFAULT 0,
    verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    verification_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table des administrateurs
CREATE TABLE administrators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    admin_level ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
    permissions JSON,
    assigned_by INT,
    assigned_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_activity DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id)
);

-- Table des jeux
CREATE TABLE games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    genre VARCHAR(50),
    platform VARCHAR(100),
    max_players_per_team INT DEFAULT 1,
    min_players_per_team INT DEFAULT 1,
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des tournois
CREATE TABLE tournaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    description TEXT,
    game_id INT NOT NULL,
    organizer_id INT NOT NULL,
    
    -- Informations sur le tournoi
    format ENUM('single_elimination', 'double_elimination', 'round_robin', 'swiss') DEFAULT 'single_elimination',
    team_size INT DEFAULT 1,
    max_teams INT NOT NULL,
    current_teams INT DEFAULT 0,
    
    -- Dates et horaires
    registration_start DATETIME NOT NULL,
    registration_end DATETIME NOT NULL,
    tournament_start DATETIME NOT NULL,
    tournament_end DATETIME,
    
    -- Financier
    entry_fee DECIMAL(10,2) DEFAULT 0.00,
    prize_pool DECIMAL(10,2) DEFAULT 0.00,
    prize_distribution JSON, -- {"1st": 50, "2nd": 30, "3rd": 20} (pourcentages)
    
    -- Règles et restrictions
    rules TEXT,
    age_restriction INT DEFAULT 0,
    skill_level ENUM('beginner', 'intermediate', 'advanced', 'professional', 'all') DEFAULT 'all',
    
    -- Statut et paramètres
    status ENUM('draft', 'open', 'full', 'ongoing', 'completed', 'cancelled') DEFAULT 'draft',
    is_featured BOOLEAN DEFAULT FALSE,
    banner_image VARCHAR(255),
    
    -- Métadonnées
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (game_id) REFERENCES games(id),
    FOREIGN KEY (organizer_id) REFERENCES organizers(id)
);

-- Table des équipes
CREATE TABLE teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    tag VARCHAR(10),
    captain_id INT NOT NULL,
    description TEXT,
    logo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (captain_id) REFERENCES users(id)
);

-- Table des membres d'équipe
CREATE TABLE team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('captain', 'player', 'substitute') DEFAULT 'player',
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_team_user (team_id, user_id)
);

-- Table des inscriptions aux tournois
CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    team_id INT,
    user_id INT,
    registration_type ENUM('solo', 'team') NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'disqualified') DEFAULT 'pending',
    payment_status ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    payment_reference VARCHAR(100),
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    confirmed_date DATETIME,
    notes TEXT,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table des matchs
CREATE TABLE matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tournament_id INT NOT NULL,
    round_number INT NOT NULL,
    match_number INT NOT NULL,
    team1_id INT,
    team2_id INT,
    winner_id INT,
    score_team1 INT DEFAULT 0,
    score_team2 INT DEFAULT 0,
    status ENUM('pending', 'ongoing', 'completed', 'forfeit') DEFAULT 'pending',
    scheduled_time DATETIME,
    started_at DATETIME,
    completed_at DATETIME,
    details JSON, -- Détails spécifiques au match
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
    FOREIGN KEY (team1_id) REFERENCES teams(id),
    FOREIGN KEY (team2_id) REFERENCES teams(id),
    FOREIGN KEY (winner_id) REFERENCES teams(id)
);

-- Table des statistiques des joueurs
CREATE TABLE player_statistics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    game_id INT NOT NULL,
    tournaments_played INT DEFAULT 0,
    tournaments_won INT DEFAULT 0,
    matches_played INT DEFAULT 0,
    matches_won INT DEFAULT 0,
    total_prize_money DECIMAL(10,2) DEFAULT 0.00,
    rating DECIMAL(6,2) DEFAULT 1000.00,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games(id),
    UNIQUE KEY unique_user_game (user_id, game_id)
);

-- Table des notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    data JSON,
    read_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Table des logs d'activité
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insertion des données par défaut
INSERT INTO roles (name, description) VALUES 
('user', 'Utilisateur standard'),
('organizer', 'Organisateur d\'événements'),
('admin', 'Administrateur'),
('super_admin', 'Super administrateur');

INSERT INTO games (name, slug, description, genre, platform, max_players_per_team, min_players_per_team, image) VALUES 
('League of Legends', 'league-of-legends', 'MOBA développé par Riot Games', 'MOBA', 'PC', 5, 5, 'lol.jpg'),
('Valorant', 'valorant', 'FPS tactique développé par Riot Games', 'FPS', 'PC', 5, 5, 'valorant.jpg'),
('Counter-Strike: Global Offensive', 'cs-go', 'FPS compétitif développé par Valve', 'FPS', 'PC', 5, 5, 'csgo.jpg'),
('FIFA 25', 'fifa-25', 'Simulation de football développée par EA Sports', 'Sport', 'PC/Console', 1, 1, 'fifa25.jpg'),
('Rocket League', 'rocket-league', 'Football avec des voitures', 'Sport', 'PC/Console', 3, 1, 'rocketleague.jpg');

-- Création des index pour les performances
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_tournaments_status ON tournaments(status);
CREATE INDEX idx_tournaments_game ON tournaments(game_id);
CREATE INDEX idx_tournaments_dates ON tournaments(registration_start, registration_end, tournament_start);
CREATE INDEX idx_registrations_tournament ON registrations(tournament_id);
CREATE INDEX idx_matches_tournament ON matches(tournament_id);
CREATE INDEX idx_notifications_user ON notifications(user_id, read_at);
CREATE INDEX idx_activity_logs_user ON activity_logs(user_id, created_at);

-- Création de vues utiles
CREATE VIEW tournament_summary AS
SELECT 
    t.id,
    t.name,
    t.slug,
    g.name as game_name,
    t.max_teams,
    t.current_teams,
    t.prize_pool,
    t.registration_start,
    t.registration_end,
    t.tournament_start,
    t.status,
    u.username as organizer_name,
    COUNT(r.id) as total_registrations
FROM tournaments t
JOIN games g ON t.game_id = g.id
JOIN organizers o ON t.organizer_id = o.id
JOIN users u ON o.user_id = u.id
LEFT JOIN registrations r ON t.id = r.tournament_id AND r.status = 'confirmed'
GROUP BY t.id;

CREATE VIEW player_rankings AS
SELECT 
    u.id,
    u.username,
    u.first_name,
    u.last_name,
    g.name as game_name,
    ps.rating,
    ps.tournaments_played,
    ps.tournaments_won,
    ps.total_prize_money,
    CASE 
        WHEN ps.tournaments_played > 0 THEN 
            ROUND((ps.tournaments_won / ps.tournaments_played) * 100, 2) 
        ELSE 0 
    END as win_rate
FROM users u
JOIN player_statistics ps ON u.id = ps.user_id
JOIN games g ON ps.game_id = g.id
WHERE u.status = 'active'
ORDER BY ps.rating DESC;