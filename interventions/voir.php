<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

$title = 'Détails intervention - GMAO Hospitalière';
$page_title = 'Détails de l\'intervention';

// Récupérer l'ID de l'intervention
$id = $_GET['id'] ?? 0;

if (!$id || !is_numeric($id)) {
    redirectWithMessage('index.php', 'Intervention non trouvée', 'error');
}

// Récupérer les détails de l'intervention
try {
    $sql = "SELECT i.*, 
                   e.nom as equipement_nom, e.code as equipement_code,
                   u.nom as technicien_nom, u.prenom as technicien_prenom
            FROM interventions i
            LEFT JOIN equipements e ON i.equipement_id = e.id
            LEFT JOIN utilisateurs u ON i.technicien_id = u.id
            WHERE i.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $intervention = $stmt->fetch();
    
    if (!$intervention) {
        redirectWithMessage('index.php', 'Intervention non trouvée', 'error');
    }
} catch (PDOException $e) {
    redirectWithMessage('index.php', 'Erreur lors de la récupération des données', 'error');
}

// Fonction pour obtenir la couleur du statut
function getStatutColor($statut) {
    switch ($statut) {
        case 'termine': return 'success';
        case 'en_cours': return 'warning';
        case 'planifiee': return 'info';
        case 'en_attente': return 'secondary';
        default: return 'secondary';
    }
}

// Fonction pour obtenir la couleur de la priorité
function getPrioriteColor($priorite) {
    switch ($priorite) {
        case 'urgente': return 'danger';
        case 'haute': return 'warning';
        case 'moyenne': return 'info';
        case 'basse': return 'secondary';
        default: return 'secondary';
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
                    <h1>🔧 Intervention <?= htmlspecialchars($intervention['code']) ?></h1>
                    <div class="header-actions">
                        <a href="modifier.php?id=<?= $intervention['id'] ?>" class="btn btn-warning">
                            <i class="fas fa-edit"></i> Modifier
                        </a>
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
                                <span class="value"><?= htmlspecialchars($intervention['code']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Titre :</span>
                                <span class="value"><?= htmlspecialchars($intervention['titre']) ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Type :</span>
                                <span class="value"><?= htmlspecialchars($intervention['type'] ?? 'Non spécifié') ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Statut :</span>
                                <span class="badge badge-<?= getStatutColor($intervention['statut']) ?>">
                                    <?= htmlspecialchars($intervention['statut']) ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Priorité :</span>
                                <span class="badge badge-<?= getPrioriteColor($intervention['priorite']) ?>">
                                    <?= htmlspecialchars($intervention['priorite']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Équipement concerné -->
                        <div class="detail-card">
                            <h3>⚙️ Équipement concerné</h3>
                            <?php if ($intervention['equipement_nom']): ?>
                                <div class="detail-row">
                                    <span class="label">Code :</span>
                                    <span class="value"><?= htmlspecialchars($intervention['equipement_code']) ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="label">Nom :</span>
                                    <span class="value"><?= htmlspecialchars($intervention['equipement_nom']) ?></span>
                                </div>
                                <div class="detail-row">
                                    <a href="../equipements/voir.php?id=<?= $intervention['equipement_id'] ?>" class="btn btn-sm btn-info">
                                        Voir l'équipement
                                    </a>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">Aucun équipement associé</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Technicien assigné -->
                        <div class="detail-card">
                            <h3>👨‍🔧 Technicien assigné</h3>
                            <?php if ($intervention['technicien_nom']): ?>
                                <div class="detail-row">
                                    <span class="label">Nom :</span>
                                    <span class="value">
                                        <?= htmlspecialchars($intervention['technicien_prenom'] . ' ' . $intervention['technicien_nom']) ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">Aucun technicien assigné</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Dates -->
                        <div class="detail-card">
                            <h3>📅 Planning</h3>
                            <div class="detail-row">
                                <span class="label">Date de demande :</span>
                                <span class="value">
                                    <?= $intervention['date_demande'] ? date('d/m/Y H:i', strtotime($intervention['date_demande'])) : 'Non spécifiée' ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Date de début :</span>
                                <span class="value">
                                    <?= $intervention['date_debut'] ? date('d/m/Y H:i', strtotime($intervention['date_debut'])) : 'Non planifiée' ?>
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="label">Date de fin :</span>
                                <span class="value">
                                    <?= $intervention['date_fin'] ? date('d/m/Y H:i', strtotime($intervention['date_fin'])) : 'Non terminée' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Description -->
                    <?php if ($intervention['description']): ?>
                    <div class="detail-card full-width">
                        <h3>📝 Description</h3>
                        <div class="description-content">
                            <?= nl2br(htmlspecialchars($intervention['description'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Actions réalisées -->
                    <?php if ($intervention['actions_realisees']): ?>
                    <div class="detail-card full-width">
                        <h3>✅ Actions réalisées</h3>
                        <div class="description-content">
                            <?= nl2br(htmlspecialchars($intervention['actions_realisees'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>