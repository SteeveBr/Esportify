<?php
class Tournament {
    private $id;
    private $name;
    private $description;
    private $game_id;
    private $tournament_start;
    private $tournament_end;
    private $registration_start;
    private $registration_end;
    private $prize_pool;
    private $max_teams;
    private $current_teams;
    private $status;
    private $slug;
    private $organizer_id;
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    // GETTERS
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getDescription() { return $this->description; }
    public function getGameId() { return $this->game_id; }
    public function getTournamentStart() { return $this->tournament_start; }
    public function getTournamentEnd() { return $this->tournament_end; }
    public function getRegistrationStart() { return $this->registration_start; }
    public function getRegistrationEnd() { return $this->registration_end; }
    public function getPrizePool() { return $this->prize_pool; }
    public function getMaxTeams() { return $this->max_teams; }
    public function getCurrentTeams() { return $this->current_teams; }
    public function getStatus() { return $this->status; }
    public function getSlug() { return $this->slug; }
    public function getOrganizerId() { return $this->organizer_id; }
    
    // SETTERS
    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setDescription($description) { $this->description = $description; }
    public function setGameId($game_id) { $this->game_id = $game_id; }
    public function setTournamentStart($tournament_start) { $this->tournament_start = $tournament_start; }
    public function setTournamentEnd($tournament_end) { $this->tournament_end = $tournament_end; }
    public function setRegistrationStart($registration_start) { $this->registration_start = $registration_start; }
    public function setRegistrationEnd($registration_end) { $this->registration_end = $registration_end; }
    public function setPrizePool($prize_pool) { $this->prize_pool = $prize_pool; }
    public function setMaxTeams($max_teams) { $this->max_teams = $max_teams; }
    public function setCurrentTeams($current_teams) { $this->current_teams = $current_teams; }
    public function setStatus($status) { $this->status = $status; }
    public function setSlug($slug) { $this->slug = $slug; }
    public function setOrganizerId($organizer_id) { $this->organizer_id = $organizer_id; }
    
    // MÉTHODES UTILITAIRES
    public function getFormattedDate() {
        return date('d M Y - H:i', strtotime($this->tournament_start));
    }
    
    public function getFormattedPrize() {
        return number_format($this->prize_pool, 0, ',', ' ') . '€';
    }
    
    public function getAvailableSlots() {
        return $this->max_teams - $this->current_teams;
    }
    
    public function isRegistrationOpen() {
        return $this->status === 'open' && $this->getAvailableSlots() > 0;
    }
    
    // MÉTHODES D'ACCÈS AUX DONNÉES
    public static function getAllTournaments($pdo) {
        $stmt = $pdo->prepare("
            SELECT t.*, g.name as game_name, g.slug as game_slug 
            FROM tournaments t 
            LEFT JOIN games g ON t.game_id = g.id 
            WHERE t.status IN ('open', 'upcoming') 
            ORDER BY t.tournament_start ASC
        ");
        $stmt->execute();
        
        $tournaments = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tournament = new Tournament($pdo);
            $tournament->hydrate($row);
            $tournaments[] = $tournament;
        }
        
        return $tournaments;
    }
    
    public static function getTournamentById($pdo, $id) {
        $stmt = $pdo->prepare("
            SELECT t.*, g.name as game_name, g.slug as game_slug 
            FROM tournaments t 
            LEFT JOIN games g ON t.game_id = g.id 
            WHERE t.id = ?
        ");
        $stmt->execute([$id]);
        
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tournament = new Tournament($pdo);
            $tournament->hydrate($row);
            return $tournament;
        }
        
        return null;
    }
    
    public function save() {
        if ($this->id) {
            $stmt = $this->pdo->prepare("
                UPDATE tournaments 
                SET name = ?, slug = ?, description = ?, game_id = ?, organizer_id = ?, 
                    tournament_start = ?, tournament_end = ?, 
                    registration_start = ?, registration_end = ?, 
                    prize_pool = ?, max_teams = ?, current_teams = ?, 
                    status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            return $stmt->execute([
                $this->name, 
                $this->slug,
                $this->description, 
                $this->game_id, 
                $this->organizer_id,
                $this->tournament_start, 
                $this->tournament_end,
                $this->registration_start, 
                $this->registration_end,
                $this->prize_pool, 
                $this->max_teams, 
                $this->current_teams, 
                $this->status,
                $this->id
            ]);
        } else {
            // INSERT - Avec génération automatique du slug
            $this->generateSlug();
            
            $stmt = $this->pdo->prepare("
                INSERT INTO tournaments (
                    name, slug, description, game_id, organizer_id, 
                    tournament_start, tournament_end, 
                    registration_start, registration_end, 
                    prize_pool, max_teams, current_teams, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([
                $this->name, 
                $this->slug,
                $this->description, 
                $this->game_id, 
                $this->organizer_id,
                $this->tournament_start, 
                $this->tournament_end,
                $this->registration_start, 
                $this->registration_end,
                $this->prize_pool, 
                $this->max_teams, 
                $this->current_teams, 
                $this->status
            ]);
            
            if ($result) {
                $this->id = $this->pdo->lastInsertId();
            }
            
            return $result;
        }
    }
    
    private function hydrate($data) {
        $this->id = $data['id'];
        $this->name = $data['name'];
        $this->description = $data['description'];
        $this->game_id = $data['game_id'];
        $this->tournament_start = $data['tournament_start'];
        $this->tournament_end = $data['tournament_end'];
        $this->registration_start = $data['registration_start'];
        $this->registration_end = $data['registration_end'];
        $this->prize_pool = $data['prize_pool'];
        $this->max_teams = $data['max_teams'];
        $this->current_teams = $data['current_teams'];
        $this->status = $data['status'];
        $this->slug = $data['slug'];
        $this->organizer_id = $data['organizer_id'];
    }
    
    // Méthode pour générer automatiquement le slug
    private function generateSlug() {
        if (empty($this->slug) && !empty($this->name)) {
            $this->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $this->name), '-'));
            
            // Vérifier l'unicité du slug
            $originalSlug = $this->slug;
            $counter = 1;
            
            while ($this->slugExists($this->slug)) {
                $this->slug = $originalSlug . '-' . $counter;
                $counter++;
            }
        }
    }
    
    // Méthode pour vérifier si un slug existe déjà
    private function slugExists($slug) {
        $stmt = $this->pdo->prepare("SELECT id FROM tournaments WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $this->id ?? 0]);
        return $stmt->rowCount() > 0;
    }
}
?>