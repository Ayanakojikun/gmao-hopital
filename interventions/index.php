<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

$title = 'Interventions - GMAO Hospitalière';
$page_title = 'Interventions';

// Gestion des filtres
$statut_filter = $_GET['statut'] ?? '';
$priorite_filter = $_GET['priorite'] ?? '';

// Construire la requête SQL
$sql = "SELECT i.*, e.nom as equipement_nom, u.prenom as technicien_prenom, u.nom as technicien_nom 
        FROM interventions i 
        LEFT JOIN equipements e ON i.equipement_id = e.id 
        LEFT JOIN utilisateurs u ON i.technicien_id = u.id 
        WHERE 1=1";

$params = [];

if (!empty($statut_filter)) {
    $sql .= " AND i.statut = ?";
    $params[] = $statut_filter;
}

if (!empty($priorite_filter)) {
    $sql .= " AND i.priorite = ?";
    $params[] = $priorite_filter;
}

$sql .= " ORDER BY i.date_demande DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $interventions = $stmt->fetchAll();
} catch (PDOException $e) {
    $interventions = [];
    error_log("Erreur SQL interventions: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="../public/css/style.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>
    
    <div class="container">
        <?php include('../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <h1>🔧 Interventions de Maintenance</h1>
                
                <div class="actions-bar">
                    <?php if (checkSpecificPermission('intervention_add')): ?>
                        <a href="ajouter.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Nouvelle intervention
                        </a>
                    <?php endif; ?>
                    
                    <div class="filters">
                        <form method="GET" class="filter-form">
                            <select name="statut" class="form-control" onchange="this.form.submit()">
                                <option value="">Tous les statuts</option>
                                <option value="en_attente" <?= $statut_filter == 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                <option value="planifiee" <?= $statut_filter == 'planifiee' ? 'selected' : '' ?>>Planifiée</option>
                                <option value="en_cours" <?= $statut_filter == 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                <option value="termine" <?= $statut_filter == 'termine' ? 'selected' : '' ?>>Terminée</option>
                                <option value="annulee" <?= $statut_filter == 'annulee' ? 'selected' : '' ?>>Annulée</option>
                            </select>
                            
                            <select name="priorite" class="form-control" onchange="this.form.submit()">
                                <option value="">Toutes les priorités</option>
                                <option value="basse" <?= $priorite_filter == 'basse' ? 'selected' : '' ?>>Basse</option>
                                <option value="moyenne" <?= $priorite_filter == 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                                <option value="haute" <?= $priorite_filter == 'haute' ? 'selected' : '' ?>>Haute</option>
                                <option value="urgente" <?= $priorite_filter == 'urgente' ? 'selected' : '' ?>>Urgente</option>
                            </select>
                            
                            <?php if ($statut_filter || $priorite_filter): ?>
                                <a href="index.php" class="btn btn-warning">
                                    <i class="fas fa-times"></i> Réinitialiser
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <?php if (empty($interventions)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Aucune intervention trouvée avec ces critères.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Titre</th>
                                    <th>Équipement</th>
                                    <th>Priorité</th>
                                    <th>Statut</th>
                                    <th>Technicien</th>
                                    <th>Date demande</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($interventions as $intervention): 
                                    // Classes pour les badges
                                    $priorite_class = 'badge-priorite-' . $intervention['priorite'];
                                    $statut_class = 'badge-statut-' . $intervention['statut'];
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($intervention['code']) ?></td>
                                    <td><?= htmlspecialchars($intervention['titre']) ?></td>
                                    <td><?= htmlspecialchars($intervention['equipement_nom'] ?? 'N/A') ?></td>
                                    <td>
                                        <span class="badge <?= $priorite_class ?>">
                                            <?= htmlspecialchars($intervention['priorite']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $statut_class ?>">
                                            <?= htmlspecialchars($intervention['statut']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($intervention['technicien_prenom']): ?>
                                            <?= htmlspecialchars($intervention['technicien_prenom'] . ' ' . $intervention['technicien_nom']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Non assigné</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($intervention['date_demande'])) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="voir.php?id=<?= $intervention['id'] ?>" 
                                               class="btn btn-info btn-sm"
                                               title="Voir les détails">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if (checkSpecificPermission('intervention_edit')): ?>
                                                <a href="modifier.php?id=<?= $intervention['id'] ?>" 
                                                   class="btn btn-warning btn-sm"
                                                   title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if (checkSpecificPermission('intervention_delete')): ?>
                                                <a href="supprimer.php?id=<?= $intervention['id'] ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   title="Supprimer"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette intervention ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                
                <!-- Statistiques -->
                <div class="stats-grid mt-4">
                    <?php
                    // Compter les interventions par statut
                    $stats = $pdo->query("
                        SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
                            SUM(CASE WHEN statut = 'planifiee' THEN 1 ELSE 0 END) as planifiee,
                            SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
                            SUM(CASE WHEN statut = 'termine' THEN 1 ELSE 0 END) as termine
                        FROM interventions
                    ")->fetch();
                    ?>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                        <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
                        <h3>Total Interventions</h3>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-number"><?= $stats['en_attente'] ?? 0 ?></div>
                        <h3>En attente</h3>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-play-circle"></i></div>
                        <div class="stat-number"><?= $stats['en_cours'] ?? 0 ?></div>
                        <h3>En cours</h3>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-number"><?= $stats['termine'] ?? 0 ?></div>
                        <h3>Terminées</h3>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>