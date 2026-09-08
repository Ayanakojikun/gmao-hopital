<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Vérifier les permissions
if (!checkPermission('technicien')) {
    redirectWithMessage('../dashboard/index.php', 'Accès non autorisé', 'error');
}

$title = 'Modifier intervention - GMAO Hospitalière';
$page_title = 'Modifier l\'intervention';

$error = '';
$success = '';

// Récupérer l'ID de l'intervention
$id = $_GET['id'] ?? 0;

if (!$id || !is_numeric($id)) {
    redirectWithMessage('index.php', 'Intervention non trouvée', 'error');
}

// Récupérer les données de l'intervention
try {
    $stmt = $pdo->prepare("SELECT * FROM interventions WHERE id = ?");
    $stmt->execute([$id]);
    $intervention = $stmt->fetch();
    
    if (!$intervention) {
        redirectWithMessage('index.php', 'Intervention non trouvée', 'error');
    }
} catch (PDOException $e) {
    redirectWithMessage('index.php', 'Erreur lors de la récupération des données', 'error');
}

// Récupérer les équipements
$equipements = [];
try {
    $stmt = $pdo->query("SELECT id, code, nom FROM equipements ORDER BY code");
    $equipements = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur SQL équipements: " . $e->getMessage());
}

// Récupérer les techniciens
$techniciens = [];
try {
    $stmt = $pdo->query("SELECT id, nom, prenom FROM utilisateurs WHERE role IN ('technicien', 'responsable', 'admin') ORDER BY nom, prenom");
    $techniciens = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur SQL techniciens: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $equipement_id = $_POST['equipement_id'] ?? '';
    $technicien_id = $_POST['technicien_id'] ?? '';
    $type = $_POST['type'] ?? '';
    $priorite = $_POST['priorite'] ?? 'moyenne';
    $statut = $_POST['statut'] ?? 'en_attente';
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $actions_realisees = trim($_POST['actions_realisees'] ?? '');
    
    // Validation
    if (empty($titre)) {
        $error = "Le titre est obligatoire";
    } else {
        try {
            $sql = "UPDATE interventions SET 
                        titre = ?, description = ?, equipement_id = ?, technicien_id = ?, 
                        type = ?, priorite = ?, statut = ?, date_debut = ?, date_fin = ?, 
                        actions_realisees = ?
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $titre, $description,
                !empty($equipement_id) ? $equipement_id : null,
                !empty($technicien_id) ? $technicien_id : null,
                $type, $priorite, $statut,
                !empty($date_debut) ? $date_debut : null,
                !empty($date_fin) ? $date_fin : null,
                $actions_realisees,
                $id
            ]);
            
            $success = "Intervention modifiée avec succès !";
            
            // Recharger les données
            $stmt = $pdo->prepare("SELECT * FROM interventions WHERE id = ?");
            $stmt->execute([$id]);
            $intervention = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification : " . $e->getMessage();
        }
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
                    <h1>✏️ Modifier l'intervention</h1>
                    <div class="header-actions">
                        <a href="voir.php?id=<?= $intervention['id'] ?>" class="btn btn-info">👁️ Voir les détails</a>
                        <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
                    </div>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-container">
                    <form method="POST" action="" class="intervention-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="code">Code intervention</label>
                                <input type="text" id="code" value="<?= htmlspecialchars($intervention['code']) ?>" readonly>
                                <small>Le code ne peut pas être modifié</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="titre">Titre *</label>
                                <input type="text" id="titre" name="titre" value="<?= htmlspecialchars($intervention['titre']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="equipement_id">Équipement</label>
                                <select id="equipement_id" name="equipement_id">
                                    <option value="">Aucun équipement</option>
                                    <?php foreach ($equipements as $equipement): ?>
                                        <option value="<?= $equipement['id'] ?>" <?= $intervention['equipement_id'] == $equipement['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($equipement['code'] . ' - ' . $equipement['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="technicien_id">Technicien assigné</label>
                                <select id="technicien_id" name="technicien_id">
                                    <option value="">Aucun technicien</option>
                                    <?php foreach ($techniciens as $technicien): ?>
                                        <option value="<?= $technicien['id'] ?>" <?= $intervention['technicien_id'] == $technicien['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($technicien['prenom'] . ' ' . $technicien['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="type">Type d'intervention</label>
                                <select id="type" name="type">
                                    <option value="">Sélectionner un type</option>
                                    <option value="maintenance_preventive" <?= $intervention['type'] === 'maintenance_preventive' ? 'selected' : '' ?>>Maintenance préventive</option>
                                    <option value="maintenance_corrective" <?= $intervention['type'] === 'maintenance_corrective' ? 'selected' : '' ?>>Maintenance corrective</option>
                                    <option value="reparation" <?= $intervention['type'] === 'reparation' ? 'selected' : '' ?>>Réparation</option>
                                    <option value="installation" <?= $intervention['type'] === 'installation' ? 'selected' : '' ?>>Installation</option>
                                    <option value="calibration" <?= $intervention['type'] === 'calibration' ? 'selected' : '' ?>>Calibration</option>
                                    <option value="autre" <?= $intervention['type'] === 'autre' ? 'selected' : '' ?>>Autre</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="priorite">Priorité</label>
                                <select id="priorite" name="priorite">
                                    <option value="basse" <?= $intervention['priorite'] === 'basse' ? 'selected' : '' ?>>Basse</option>
                                    <option value="moyenne" <?= $intervention['priorite'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                                    <option value="haute" <?= $intervention['priorite'] === 'haute' ? 'selected' : '' ?>>Haute</option>
                                    <option value="urgente" <?= $intervention['priorite'] === 'urgente' ? 'selected' : '' ?>>Urgente</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="statut">Statut</label>
                                <select id="statut" name="statut">
                                    <option value="en_attente" <?= $intervention['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                    <option value="planifiee" <?= $intervention['statut'] === 'planifiee' ? 'selected' : '' ?>>Planifiée</option>
                                    <option value="en_cours" <?= $intervention['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                    <option value="termine" <?= $intervention['statut'] === 'termine' ? 'selected' : '' ?>>Terminée</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="date_debut">Date de début</label>
                                <input type="datetime-local" id="date_debut" name="date_debut" 
                                       value="<?= $intervention['date_debut'] ? date('Y-m-d\TH:i', strtotime($intervention['date_debut'])) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_fin">Date de fin</label>
                                <input type="datetime-local" id="date_fin" name="date_fin" 
                                       value="<?= $intervention['date_fin'] ? date('Y-m-d\TH:i', strtotime($intervention['date_fin'])) : '' ?>">
                            </div>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="4"><?= htmlspecialchars($intervention['description']) ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="actions_realisees">Actions réalisées</label>
                            <textarea id="actions_realisees" name="actions_realisees" rows="4"><?= htmlspecialchars($intervention['actions_realisees']) ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer les modifications
                            </button>
                            <a href="voir.php?id=<?= $intervention['id'] ?>" class="btn btn-info">Voir les détails</a>
                            <a href="index.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>