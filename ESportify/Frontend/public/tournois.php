<?php
require_once '../../Backend/includes/config.php'; 
require_once '../includes/auth_check.php'; 

// tournois.php - Page publique - Liste des tournois avec filtres et recherche
$pageTitle = "Tournois E-Sport - E-Sportify";
$pageDescription = "Découvrez tous nos tournois e-sport : League of Legends, Valorant, CS:GO. Inscriptions ouvertes, prix attractifs.";
$pageKeywords = "tournoi, esport, league of legends, valorant, counter strike, inscription, prix";

// Filtres
$tab_filter = isset($_GET['tab']) ? $_GET['tab'] : 'all'; // all, live, registrations, upcoming
$game_filter = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Récupérer les jeux pour le filtre
$stmt = $pdo->prepare("SELECT id, name FROM games ORDER BY name");
$stmt->execute();
$games = $stmt->fetchAll();

// Construire la requête avec filtres selon l'onglet
$where_conditions = ["t.status != 'draft'"];
$params = [];

// Filtre par onglet
switch ($tab_filter) {
    case 'live':
        $where_conditions[] = "t.status = 'ongoing'";
        break;
    case 'registrations':
        $where_conditions[] = "t.status = 'open'";
        break;
    case 'upcoming':
        $where_conditions[] = "t.status IN ('open', 'full')";
        $where_conditions[] = "t.tournament_start > NOW()";
        break;
    case 'all':
    default:
        // Tous les tournois sauf draft
        break;
}

if ($game_filter > 0) {
    $where_conditions[] = "t.game_id = ?";
    $params[] = $game_filter;
}

if ($search) {
    $where_conditions[] = "(t.name LIKE ? OR t.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = implode(' AND ', $where_conditions);

// Récupérer les tournois avec comptage des inscriptions
$stmt = $pdo->prepare("
    SELECT t.*, g.name as game_name, g.description as game_description,
           COUNT(DISTINCT tr.id) as current_registrations
    FROM tournaments t 
    LEFT JOIN games g ON t.game_id = g.id 
    LEFT JOIN tournament_registrations tr ON t.id = tr.tournament_id AND tr.status IN ('confirmed', 'pending')
    WHERE $where_clause
    GROUP BY t.id
    ORDER BY 
        CASE 
            WHEN t.status = 'ongoing' THEN 1
            WHEN t.status = 'open' THEN 2
            ELSE 3
        END,
        t.tournament_start ASC
");
$stmt->execute($params);
$tournaments = $stmt->fetchAll();

include '../includes/header.php';
?>

<main class="tournaments-page">
    <div class="container">
        <!-- Header + Barre de recherche -->
        <div class="tournaments-header">
            <h1>Tournois</h1>
            
            <div class="search-bar">
                <form method="GET" action="tournois.php" class="search-form">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab_filter) ?>">
                    <?php if ($game_filter): ?>
                        <input type="hidden" name="game" value="<?= $game_filter ?>">
                    <?php endif; ?>
                    
                    <div class="search-input-wrapper">
                        <span class="search-icon">🔍</span>
                        <input 
                            type="text" 
                            name="search" 
                            placeholder="Rechercher un tournoi ou un jeu..."
                            value="<?= htmlspecialchars($search) ?>"
                            class="search-input">
                    </div>
                    
                    <button type="button" class="btn-filters" onclick="toggleFilters()">
                        Filtres
                    </button>
                </form>
            </div>
            
            <!-- Panel filtres (masqué par défaut) -->
            <div class="filters-panel" id="filtersPanel" style="display: none;">
                <form method="GET" action="tournois.php" class="filters-form">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab_filter) ?>">
                    <?php if ($search): ?>
                        <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                    <?php endif; ?>
                    
                    <div class="filter-group">
                        <label for="game">🎮 Jeu</label>
                        <select id="game" name="game" onchange="this.form.submit()">
                            <option value="">Tous les jeux</option>
                            <?php foreach ($games as $game): ?>
                                <option value="<?= $game['id'] ?>" 
                                        <?= $game_filter == $game['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($game['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($game_filter || $search): ?>
                        <a href="tournois.php?tab=<?= htmlspecialchars($tab_filter) ?>" class="btn-reset">
                            🔄 Réinitialiser
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- Navigation par onglets -->
        <div class="tournaments-tabs">
            <a href="?tab=all<?= $search ? '&search=' . urlencode($search) : '' ?><?= $game_filter ? '&game=' . $game_filter : '' ?>" 
               class="tab-btn <?= $tab_filter === 'all' ? 'active' : '' ?>">
                Tous
            </a>
            <a href="?tab=live<?= $search ? '&search=' . urlencode($search) : '' ?><?= $game_filter ? '&game=' . $game_filter : '' ?>" 
               class="tab-btn <?= $tab_filter === 'live' ? 'active' : '' ?>">
                En direct
            </a>
            <a href="?tab=registrations<?= $search ? '&search=' . urlencode($search) : '' ?><?= $game_filter ? '&game=' . $game_filter : '' ?>" 
               class="tab-btn <?= $tab_filter === 'registrations' ? 'active' : '' ?>">
                Inscriptions
            </a>
            <a href="?tab=upcoming<?= $search ? '&search=' . urlencode($search) : '' ?><?= $game_filter ? '&game=' . $game_filter : '' ?>" 
               class="tab-btn <?= $tab_filter === 'upcoming' ? 'active' : '' ?>">
                À venir
            </a>
        </div>
        </div>

        <!-- Grille des tournois -->
        <?php if (!empty($tournaments)): ?>
            <div class="tournaments-list-grid">
                <?php foreach ($tournaments as $tournament): 
                    // Calculer progression des inscriptions
                    $progress_percent = $tournament['max_teams'] > 0 
                        ? min(100, ($tournament['current_registrations'] / $tournament['max_teams']) * 100) 
                        : 0;
                    
                    // Déterminer le badge et le bouton selon le statut
                    $badge_class = '';
                    $badge_text = '';
                    $button_text = '';
                    $button_class = '';
                    $button_link = '';
                    
                    switch ($tournament['status']) {
                        case 'ongoing':
                            $badge_class = 'badge-live';
                            $badge_text = '🔴 En direct';
                            $button_text = 'Regarder';
                            $button_class = 'btn-watch';
                            $button_link = 'tournament_details.php?id=' . $tournament['id'];
                            break;
                        case 'open':
                            $badge_class = 'badge-game';
                            $badge_text = htmlspecialchars($tournament['game_name']);
                            $button_text = 'S\'inscrire';
                            $button_class = 'btn-register';
                            $button_link = 'tournament_register.php?id=' . $tournament['id'];
                            break;
                        case 'full':
                            $badge_class = 'badge-game';
                            $badge_text = htmlspecialchars($tournament['game_name']);
                            $button_text = 'Voir les détails';
                            $button_class = 'btn-details';
                            $button_link = 'tournament_details.php?id=' . $tournament['id'];
                            break;
                        case 'completed':
                            $badge_class = 'badge-completed';
                            $badge_text = 'Terminé';
                            $button_text = 'Voir les détails';
                            $button_class = 'btn-details';
                            $button_link = 'tournament_details.php?id=' . $tournament['id'];
                            break;
                        default:
                            $badge_class = 'badge-game';
                            $badge_text = htmlspecialchars($tournament['game_name']);
                            $button_text = 'Voir les détails';
                            $button_class = 'btn-details';
                            $button_link = 'tournament_details.php?id=' . $tournament['id'];
                    }
                ?>
                    <article class="tournament-card">
                        <div class="tournament-card-image">
                            <!-- Image de fond avec gradient overlay -->
                            <div class="tournament-bg" style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.8), rgba(236, 72, 153, 0.8)), url('https://images.unsplash.com/photo-1542751371-adc38448a05e?w=400&h=300&fit=crop') center/cover;">
                                <span class="tournament-badge <?= $badge_class ?>">
                                    <?= $badge_text ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="tournament-card-content">
                            <h3 class="tournament-title"><?= htmlspecialchars($tournament['name']) ?></h3>
                            
                            <div class="tournament-meta">
                                <div class="meta-item">
                                    <span class="meta-value"><?= $tournament['current_registrations'] ?>/<?= $tournament['max_teams'] ?></span>
                                </div>
                                <div class="meta-item">
                                    <span class="meta-value"><?= number_format($tournament['prize_pool'], 0, ',', ' ') ?>€</span>
                                </div>
                            </div>
                            
                            <!-- Barre de progression -->
                            <div class="progress-bar-container">
                                <div class="progress-bar" style="width: <?= $progress_percent ?>%"></div>
                            </div>
                            
                            <a href="<?= $button_link ?>" class="tournament-btn <?= $button_class ?>">
                                <?= $button_text ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-tournaments">
                <div class="no-tournaments-content">
                    <h2>🔍 Aucun tournoi trouvé</h2>
                    <?php if ($search || $game_filter): ?>
                        <p>Aucun tournoi ne correspond à vos critères de recherche.</p>
                        <p>Essayez de modifier vos filtres ou de faire une nouvelle recherche.</p>
                        <a href="tournois.php" class="btn btn-primary">Voir tous les tournois</a>
                    <?php else: ?>
                        <p>Aucun tournoi disponible dans cette catégorie.</p>
                        <p>Consultez les autres onglets pour découvrir nos tournois !</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function toggleFilters() {
    const panel = document.getElementById('filtersPanel');
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php include '../includes/footer.php'; ?>