<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Titre pour le header
$title = 'Équipements - GMAO Hospitalière';
$page_title = 'Équipements';

// Vérifier les permissions
if (!checkSpecificPermission('equipement_view')) {
    redirectWithMessage('../dashboard/index.php', 'Accès non autorisé', 'error');
}

// Gestion des filtres
$statut_filter = $_GET['statut'] ?? '';
$service_filter = $_GET['service'] ?? '';

// Construire la requête SQL
$sql = "SELECT e.*, s.nom as service_nom 
        FROM equipements e 
        LEFT JOIN services s ON e.service_id = s.id 
        WHERE 1=1";

$params = [];

if (!empty($statut_filter)) {
    $sql .= " AND e.statut = ?";
    $params[] = $statut_filter;
}

if (!empty($service_filter) && is_numeric($service_filter)) {
    $sql .= " AND e.service_id = ?";
    $params[] = $service_filter;
}

$sql .= " ORDER BY e.date_acquisition DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $equipements = $stmt->fetchAll();
} catch (PDOException $e) {
    $equipements = [];
    error_log("Erreur SQL equipements: " . $e->getMessage());
}

// Récupérer les services pour le filtre
$services = [];
try {
    $services_stmt = $pdo->query("SELECT id, nom FROM services ORDER BY nom");
    $services = $services_stmt->fetchAll();
} catch (Exception $e) {
    // Ignorer l'erreur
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
                <h1>🩺 Équipements Médicaux</h1>
                
                <div class="actions-bar">
                    <?php if (checkSpecificPermission('equipement_add')): ?>
                        <a href="ajouter.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Ajouter un équipement
                        </a>
                    <?php endif; ?>
                    
                    <div class="filters">
                        <form method="GET" class="filter-form">
                            <select name="statut" class="form-control" onchange="this.form.submit()">
                                <option value="">Tous les statuts</option>
                                <option value="actif" <?= $statut_filter == 'actif' ? 'selected' : '' ?>>Actif</option>
                                <option value="maintenance" <?= $statut_filter == 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                                <option value="hors_service" <?= $statut_filter == 'hors_service' ? 'selected' : '' ?>>Hors service</option>
                            </select>
                            
                            <select name="service" class="form-control" onchange="this.form.submit()">
                                <option value="">Tous les services</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?= $service['id'] ?>" <?= $service_filter == $service['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($service['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <?php if ($statut_filter || $service_filter): ?>
                                <a href="index.php" class="btn btn-warning">
                                    <i class="fas fa-times"></i> Réinitialiser
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
                
                <?php if (empty($equipements)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Aucun équipement trouvé avec ces critères.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Nom</th>
                                    <th>Marque/Modèle</th>
                                    <th>Service</th>
                                    <th>Localisation</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($equipements as $equipement): 
                                    $statut_class = '';
                                    switch ($equipement['statut']) {
                                        case 'actif': $statut_class = 'badge-success'; break;
                                        case 'maintenance': $statut_class = 'badge-warning'; break;
                                        case 'hors_service': $statut_class = 'badge-error'; break;
                                        default: $statut_class = 'badge-info';
                                    }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($equipement['code']) ?></strong>
                                        <div class="text-muted small"><?= htmlspecialchars($equipement['categorie'] ?? '') ?></div>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold"><?= htmlspecialchars($equipement['nom']) ?></div>
                                        <small class="text-muted">Série: <?= htmlspecialchars($equipement['numero_serie'] ?? 'N/A') ?></small>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($equipement['marque'] ?? '') ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($equipement['modele'] ?? '') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($equipement['service_nom'] ?? 'Non assigné') ?></td>
                                    <td><?= htmlspecialchars($equipement['localisation'] ?? 'Non spécifiée') ?></td>
                                    <td>
                                        <span class="badge <?= $statut_class ?>">
                                            <?= htmlspecialchars($equipement['statut']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="voir.php?id=<?= $equipement['id'] ?>" 
                                               class="btn btn-info btn-sm" 
                                               title="Voir les détails">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if (checkSpecificPermission('equipement_edit')): ?>
                                            <a href="modifier.php?id=<?= $equipement['id'] ?>" 
                                               class="btn btn-warning btn-sm"
                                               title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                            <?php if (checkSpecificPermission('intervention_add')): ?>
                                            <a href="../interventions/ajouter.php?equipement_id=<?= $equipement['id'] ?>" 
                                               class="btn btn-success btn-sm"
                                               title="Créer une intervention">
                                                <i class="fas fa-wrench"></i>
                                            </a>
                                            <?php endif; ?>
                                            
                                            <?php if (checkSpecificPermission('equipement_delete')): ?>
                                            <a href="supprimer.php?id=<?= $equipement['id'] ?>" 
                                               class="btn btn-danger btn-sm"
                                               title="Supprimer"
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet équipement ?')">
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
                    // Compter les équipements par statut
                    $stats = ['total' => 0, 'actifs' => 0, 'maintenance' => 0, 'hors_service' => 0];
                    try {
                        $stats_stmt = $pdo->query("
                            SELECT 
                                COUNT(*) as total,
                                SUM(CASE WHEN statut = 'actif' THEN 1 ELSE 0 END) as actifs,
                                SUM(CASE WHEN statut = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                                SUM(CASE WHEN statut = 'hors_service' THEN 1 ELSE 0 END) as hors_service
                            FROM equipements
                        ");
                        $stats = $stats_stmt->fetch() ?: $stats;
                    } catch (Exception $e) {
                        // Utiliser les valeurs par défaut
                    }
                    ?>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-hospital"></i></div>
                        <div class="stat-number"><?= $stats['total'] ?? 0 ?></div>
                        <h3>Total Équipements</h3>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-number"><?= $stats['actifs'] ?? 0 ?></div>
                        <h3>Actifs</h3>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-tools"></i></div>
                        <div class="stat-number"><?= $stats['maintenance'] ?? 0 ?></div>
                        <h3>En Maintenance</h3>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-number"><?= $stats['hors_service'] ?? 0 ?></div>
                        <h3>Hors Service</h3>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>