<?php
require_once '../../Backend/includes/config.php'; 
require_once '../includes/auth_check.php'; 

$pageTitle = "Classements E-Sport - E-Sportify";
$pageDescription = "Consultez les classements des joueurs et équipes e-sport. Statistiques détaillées, rankings par jeu.";
$pageKeywords = "classements, rankings, statistiques, joueurs, équipes, esport, leaderboard";
include '../includes/header.php';
?>

<main class="page-content">
    <section class="page-header">
        <h1>Classements</h1>
        <p>Découvrez les meilleurs joueurs et équipes</p>
    </section>

    <section id="classements">
        <div class="container">
            <div class="ranking-tabs">
                <button class="tab-btn active" data-tab="overall">Général</button>
                <button class="tab-btn" data-tab="lol">League of Legends</button>
                <button class="tab-btn" data-tab="valorant">Valorant</button>
                <button class="tab-btn" data-tab="csgo">CS:GO</button>
            </div>

            <div class="ranking-content" id="overall">
                <div class="ranking-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Joueur</th>
                                <th>Points</th>
                                <th>Victoires</th>
                                <th>Tournois</th>
                                <th>Gains</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="top-rank">
                                <td>🥇 1</td>
                                <td>
                                    <div class="player-info">
                                        <img src="https://via.placeholder.com/40x40/667eea/white?text=P1" alt="ProGamer123">
                                        <span>ProGamer123</span>
                                    </div>
                                </td>
                                <td>2450</td>
                                <td>15</td>
                                <td>8</td>
                                <td>12 500€</td>
                            </tr>
                            <tr class="top-rank">
                                <td>🥈 2</td>
                                <td>
                                    <div class="player-info">
                                        <img src="https://via.placeholder.com/40x40/764ba2/white?text=P2" alt="ESportMaster">
                                        <span>ESportMaster</span>
                                    </div>
                                </td>
                                <td>2100</td>
                                <td>12</td>
                                <td>7</td>
                                <td>8 700€</td>
                            </tr>
                            <tr class="top-rank">
                                <td>🥉 3</td>
                                <td>
                                    <div class="player-info">
                                        <img src="https://via.placeholder.com/40x40/667eea/white?text=P3" alt="GamingLegend">
                                        <span>GamingLegend</span>
                                    </div>
                                </td>
                                <td>1980</td>
                                <td>11</td>
                                <td>6</td>
                                <td>6 200€</td>
                            </tr>
                            <tr>
                                <td>4</td>
                                <td>
                                    <div class="player-info">
                                        <img src="https://via.placeholder.com/40x40/764ba2/white?text=P4" alt="SkillMaster">
                                        <span>SkillMaster</span>
                                    </div>
                                </td>
                                <td>1850</td>
                                <td>10</td>
                                <td>5</td>
                                <td>4 100€</td>
                            </tr>
                            <tr>
                                <td>5</td>
                                <td>
                                    <div class="player-info">
                                        <img src="https://via.placeholder.com/40x40/667eea/white?text=P5" alt="ElitePlayer">
                                        <span>ElitePlayer</span>
                                    </div>
                                </td>
                                <td>1720</td>
                                <td>9</td>
                                <td>4</td>
                                <td>2 800€</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ranking-content hidden" id="lol">
                <div class="ranking-table">
                    <h3>Classement League of Legends</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Équipe</th>
                                <th>Points</th>
                                <th>Victoires</th>
                                <th>Ratio V/D</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="top-rank">
                                <td>🥇 1</td>
                                <td>Team Alpha</td>
                                <td>3200</td>
                                <td>18</td>
                                <td>85%</td>
                            </tr>
                            <tr class="top-rank">
                                <td>🥈 2</td>
                                <td>Gaming Squad</td>
                                <td>2950</td>
                                <td>16</td>
                                <td>82%</td>
                            </tr>
                            <tr class="top-rank">
                                <td>🥉 3</td>
                                <td>Elite Five</td>
                                <td>2700</td>
                                <td>14</td>
                                <td>78%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ranking-content hidden" id="valorant">
                <div class="ranking-table">
                    <h3>Classement Valorant</h3>
                    <p>Classements Valorant à venir...</p>
                </div>
            </div>

            <div class="ranking-content hidden" id="csgo">
                <div class="ranking-table">
                    <h3>Classement CS:GO</h3>
                    <p>Classements CS:GO à venir...</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>