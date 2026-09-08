<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

$title = 'Détails équipement - GMAO Hospitalière';
$page_title = 'Détails de l\'équipement';

// Récupérer l'ID de l'équipement
$id = $_GET['id'] ?? 0;

if (!$id || !is_numeric($id)) {
    redirectWithMessage('index.php', 'Équipement non trouvé', 'error');
}

// Récupérer les détails de l'équipement
try {
    $sql = "SELECT e.*, s.nom as service_nom 
            FROM equipements e
            LEFT JOIN services s ON e.service_id = s.id
            WHERE e.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $equipement = $stmt->fetch();
    
    if (!$equipement) {
        redirectWithMessage('index.php', 'Équipement non trouvé', 'error');
    }
} catch (PDOException $e) {
    redirectWithMessage('index.php', 'Erreur lors de la récupération des données', 'error');
}

// Récupérer les interventions liées à cet équipement
$interventions = [];
try {
    $sql = "SELECT i.*, u.nom as technicien_nom, u.prenom as technicien_prenom
            FROM interventions i
            LEFT JOIN utilisateurs u ON i.technicien_id = u.id
            WHERE i.equipement_id = ?
            ORDER BY i.date_demande DESC
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $interventions = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur SQL interventions: " . $e->getMessage());
}

// Fonction pour obtenir la couleur du statut
function getStatutColor($statut) {
    switch ($statut) {
        case 'actif': return 'success';
        case 'maintenance': return 'warning';
        case 'hors_service': return 'danger';
        case 'reforme': return 'secondary';
        default: return 'secondary';
    }
}

// Fonction pour obtenir l'icône du statut
function getStatutIcon($statut) {
    switch ($statut) {
        case 'actif': return '✅';
        case 'maintenance': return '🔧';
        case 'hors_service': return '❌';
        case 'reforme': return '📦';
        default: return '❓';
    }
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
                <div class="page-header">
                    <h1>⚙️ <?= htmlspecialchars($equipement['nom']) ?></h1>
                    <div class="header-actions">
                        <?php if (checkSpecificPermission('equipement_edit')): ?>
                        <a href="modifier.php?id=<?= $equipement['id'] ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Modifier
                        </a>
                        <?php endif; ?>
                        
                        <?php if (checkSpecificPermission('intervention_add')): ?>
                        <a href="../interventions/ajouter.php?equipement_id=<?= $equipement['id'] ?>" class="btn btn-success">
                            <i class="fas fa-wrench"></i> Créer intervention
                        </a>
                        <?php endif; ?>
                        
                        <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
                    </div>
                </div>
                
                <div class="details-container">
                    <div class="details-grid">
                        <!-- Informations générales -->
                        <div class="detail-card">
                            <h3>📋 Informations générales</h3>
                            <div class="detail-row">
                                <span class="label">Code :</span>
                                <span class="value"><strong><?= htmlspecialchars($equipement['code']) ?></strong></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Nom :</span>
                                <span class="value"><?= htmlspecialchars($equipement['nom']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Catégorie :</span>
                                <span class="value"><?= htmlspecialchars($equipement['categorie'] ?? 'Non spécifiée') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Statut :</span>
                                <span class="badge badge-<?= getStatutColor($equipement['statut']) ?>">
                                    <?= getStatutIcon($equipement['statut']) ?> <?= htmlspecialchars($equipement['statut']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Caractéristiques techniques -->
                        <div class="detail-card">
                            <h3>🔧 Caractéristiques techniques</h3>
                            <div class="detail-row">
                                <span class="label">Marque :</span>
                                <span class="value"><?= htmlspecialchars($equipement['marque'] ?? 'Non spécifiée') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Modèle :</span>
                                <span class="value"><?= htmlspecialchars($equipement['modele'] ?? 'Non spécifié') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">N° de série :</span>
                                <span class="value"><?= htmlspecialchars($equipement['numero_serie'] ?? 'Non spécifié') ?></span>
                            </div>
                        </div>
                        
                        <!-- Localisation -->
                        <div class="detail-card">
                            <h3>📍 Localisation</h3>
                            <div class="detail-row">
                                <span class="label">Service :</span>
                                <span class="value"><?= htmlspecialchars($equipement['service_nom'] ?? 'Non assigné') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Localisation :</span>
                                <span class="value"><?= htmlspecialchars($equipement['localisation'] ?? 'Non spécifiée') ?></span>
                            </div>
                        </div>
                        
                        <!-- Informations administratives -->
                        <div class="detail-card">
                            <h3>📅 Informations administratives</h3>
                            <div class="detail-row">
                                <span class="label">Date d'acquisition :</span>
                                <span class="value">
                                    <?= $equipement['date_acquisition'] ? date('d/m/Y', strtotime($equipement['date_acquisition'])) : 'Non spécifiée' ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Date de création :</span>
                                <span class="value">
                                    <?= date('d/m/Y H:i', strtotime($equipement['date_creation'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Observations -->
                    <?php if ($equipement['observations']): ?>
                    <div class="detail-card full-width">
                        <h3>📝 Observations</h3>
                        <div class="description-content">
                            <?= nl2br(htmlspecialchars($equipement['observations'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Historique des interventions -->
                    <div class="detail-card full-width">
                        <h3>🔧 Historique des interventions</h3>
                        
                        <?php if (empty($interventions)): ?>
                            <p class="text-muted">Aucune intervention enregistrée pour cet équipement.</p>
                        <?php else: ?>
                            <div class="interventions-list">
                                <?php foreach ($interventions as $intervention): ?>
                                    <div class="intervention-item">
                                        <div class="intervention-header">
                                            <h4>
                                                <a href="../interventions/voir.php?id=<?= $intervention['id'] ?>">
                                                    <?= htmlspecialchars($intervention['code']) ?> - <?= htmlspecialchars($intervention['titre']) ?>
                                                </a>
                                            </h4>
                                            <span class="badge badge-<?= getStatutColor($intervention['statut']) ?>">
                                                <?= htmlspecialchars($intervention['statut']) ?>
                                            </span>
                                        </div>
                                        <div class="intervention-details">
                                            <span class="intervention-date">
                                                📅 <?= date('d/m/Y', strtotime($intervention['date_demande'])) ?>
                                            </span>
                                            <?php if ($intervention['technicien_nom']): ?>
                                                <span class="intervention-tech">
                                                    👨‍🔧 <?= htmlspecialchars($intervention['technicien_prenom'] . ' ' . $intervention['technicien_nom']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="intervention-priority priority-<?= $intervention['priorite'] ?>">
                                                🔥 <?= htmlspecialchars($intervention['priorite']) ?>
                                            </span>
                                        </div>
                                        <?php if ($intervention['description']): ?>
                                            <p class="intervention-description">
                                                <?= htmlspecialchars(substr($intervention['description'], 0, 150)) ?>
                                                <?= strlen($intervention['description']) > 150 ? '...' : '' ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="mt-3">
                                <a href="../interventions/index.php?equipement=<?= $equipement['id'] ?>" class="btn btn-info">
                                    Voir toutes les interventions
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>