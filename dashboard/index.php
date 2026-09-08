<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
require_once('../includes/alertes_auto.php');
$pdo = require_once('../config/db.php');

// Rediriger les financiers vers la page de statistiques
if ($_SESSION['user_role'] === 'financier') {
    header('Location: statistiques.php');
    exit();
}

// Générer les alertes automatiques
genererAlertesAutomatiques($pdo);
nettoyerAnciennesAlertes($pdo);

// Récupérer les statistiques pour les graphiques
$stats_equipements = $pdo->query("SELECT statut, COUNT(*) as count FROM equipements GROUP BY statut")->fetchAll();
$stats_interventions = $pdo->query("SELECT statut, COUNT(*) as count FROM interventions GROUP BY statut")->fetchAll();
$stats_mensuelles = $pdo->query("
    SELECT 
        DATE_FORMAT(date_demande, '%Y-%m') as mois,
        COUNT(*) as interventions
    FROM interventions 
    WHERE date_demande >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date_demande, '%Y-%m')
    ORDER BY mois
")->fetchAll();

// Récupérer les alertes récentes
$alertes_recentes = getAlertesRecentes($pdo, 3);
$nb_alertes_non_lues = getNombreAlertesNonLues($pdo);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - GMAO Hospitalière</title>
    <link rel="stylesheet" href="../public/css/style.css">
    <style>
        /* Style sobre et professionnel */
        .main-content {
            padding: 20px;
        }

        .welcome-box {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .welcome-box h2 {
            margin: 0 0 8px 0;
            font-size: 1.8rem;
            font-weight: 600;
        }

        .welcome-box p {
            margin: 0;
            opacity: 0.9;
            font-size: 1rem;
        }

        /* Statistiques en grille simple */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .stat-card:nth-child(2) {
            border-left-color: #f39c12;
        }

        .stat-card:nth-child(3) {
            border-left-color: #e74c3c;
        }

        .stat-card h3 {
            color: #2c3e50;
            font-size: 1rem;
            margin: 0 0 15px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin: 10px 0 15px 0;
            line-height: 1;
        }

        .stat-card a {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: color 0.2s ease;
        }

        .stat-card a:hover {
            color: #2980b9;
        }

        /* Section activité récente */
        .recent-activity {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .recent-activity h2 {
            color: #2c3e50;
            font-size: 1.4rem;
            margin: 0 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }

        /* Table simple et propre */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .data-table th {
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
            font-size: 0.9rem;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            color: #495057;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        /* Badges simples */
        .badge-en-cours {
            background: #fff3cd;
            color: #856404;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-termine {
            background: #d4edda;
            color: #155724;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-attente {
            background: #cce5ff;
            color: #004085;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .welcome-box h2 {
                font-size: 1.5rem;
            }
            
            .data-table {
                font-size: 0.9rem;
            }
            
            .data-table th,
            .data-table td {
                padding: 8px;
            }
        }

        /* Styles pour les alertes récentes */
        .alerts-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .alert-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            transition: all 0.2s ease;
        }

        .alert-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transform: translateY(-1px);
        }

        .alert-unread {
            border-left: 4px solid #e74c3c;
            background: #fff5f5;
        }

        .alert-read {
            border-left: 4px solid #27ae60;
            background: #f8f9fa;
        }

        .alert-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .alert-type {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .alert-type-maintenance { background: #fff3cd; color: #856404; }
        .alert-type-equipement { background: #f8d7da; color: #721c24; }
        .alert-type-intervention { background: #cce5ff; color: #004085; }
        .alert-type-stock { background: #d1ecf1; color: #0c5460; }
        .alert-type-critique { background: #f8d7da; color: #721c24; }
        .alert-type-info { background: #e2e3e5; color: #383d41; }

        .alert-date {
            color: #6c757d;
            font-size: 0.85rem;
        }

        .alert-content h4 {
            margin: 0 0 8px 0;
            color: #2c3e50;
            font-size: 1rem;
        }

        .alert-content p {
            margin: 0;
            color: #495057;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .btn-view-all {
            display: inline-block;
            padding: 8px 16px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
            transition: background 0.2s ease;
        }

        .btn-view-all:hover {
            background: #2980b9;
            color: white;
        }
    </style>
</head>
<body>
    <?php include('../includes/header.php'); ?>
    
    <div class="container">
        <?php include('../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="welcome-box">
                <h2>Bonjour, <?= htmlspecialchars($user_prenom) ?> !</h2>
                <p>Bienvenue sur le système de gestion de maintenance hospitalière.</p>
            </div>
            
            <!-- Statistiques -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Équipements</h3>
                    <p class="stat-number">
                        <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM equipements");
                        echo $stmt->fetch()['total'];
                        ?>
                    </p>
                    <a href="../equipements/index.php">Voir tous →</a>
                </div>
                
                <div class="stat-card">
                    <h3>Interventions en cours</h3>
                    <p class="stat-number">
                        <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM interventions WHERE statut = 'en_cours'");
                        echo $stmt->fetch()['total'];
                        ?>
                    </p>
                    <a href="../interventions/index.php">Gérer →</a>
                </div>
                
                <div class="stat-card">
                    <h3>Alertes actives</h3>
                    <p class="stat-number">
                        <?= $nb_alertes_non_lues ?>
                    </p>
                    <a href="alertes.php">Voir alertes →</a>
                </div>
            </div>
            
            <!-- Activité récente -->
            <div class="recent-activity">
                <h2>Interventions récentes</h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Équipement</th>
                            <th>Description</th>
                            <th>Statut</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->query("
                            SELECT i.*, e.nom as equipement_nom 
                            FROM interventions i 
                            LEFT JOIN equipements e ON i.equipement_id = e.id 
                            ORDER BY i.date_demande DESC 
                            LIMIT 5
                        ");
                        
                        while ($intervention = $stmt->fetch()):
                        ?>
                        <tr>
                            <td>INT-<?= str_pad($intervention['id'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($intervention['equipement_nom'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars(substr($intervention['description'] ?? '', 0, 50)) ?>...</td>
                            <td>
                                <?php
                                $badge_class = '';
                                switch ($intervention['statut']) {
                                    case 'en_cours': $badge_class = 'badge-en-cours'; break;
                                    case 'termine': $badge_class = 'badge-termine'; break;
                                    default: $badge_class = 'badge-attente';
                                }
                                ?>
                                <span class="<?= $badge_class ?>">
                                    <?= htmlspecialchars($intervention['statut']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($intervention['date_demande'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Alertes récentes -->
            <?php if (!empty($alertes_recentes)): ?>
            <div class="recent-activity" style="margin-top: 30px;">
                <h2>🚨 Alertes Récentes</h2>
                <div class="alerts-container">
                    <?php foreach ($alertes_recentes as $alerte): ?>
                        <div class="alert-item <?= $alerte['statut'] === 'non_lu' ? 'alert-unread' : 'alert-read' ?>">
                            <div class="alert-header">
                                <span class="alert-type alert-type-<?= $alerte['type'] ?>">
                                    <?php
                                    $type_icons = [
                                        'maintenance' => '🔧',
                                        'equipement' => '🩺',
                                        'intervention' => '⚡',
                                        'stock' => '📦',
                                        'critique' => '🚨',
                                        'info' => 'ℹ️'
                                    ];
                                    echo $type_icons[$alerte['type']] ?? '📋';
                                    ?>
                                    <?= ucfirst($alerte['type']) ?>
                                </span>
                                <span class="alert-date"><?= date('d/m/Y H:i', strtotime($alerte['date_creation'])) ?></span>
                            </div>
                            <div class="alert-content">
                                <h4><?= htmlspecialchars($alerte['titre']) ?></h4>
                                <p><?= htmlspecialchars($alerte['message']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="alertes.php" class="btn-view-all">Voir toutes les alertes →</a>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>