<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Vérifier les permissions
if (!checkSpecificPermission('equipement_add')) {
    redirectWithMessage('../dashboard/index.php', 'Accès non autorisé - Seuls les administrateurs, responsables et ingénieurs peuvent ajouter des équipements', 'error');
}

$title = 'Ajouter un équipement - GMAO Hospitalière';
$page_title = 'Ajouter un équipement';

$error = '';
$success = '';

// Récupérer les services
$services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services ORDER BY nom");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur SQL services: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $marque = trim($_POST['marque'] ?? '');
    $modele = trim($_POST['modele'] ?? '');
    $numero_serie = trim($_POST['numero_serie'] ?? '');
    $categorie = trim($_POST['categorie'] ?? '');
    $service_id = $_POST['service_id'] ?? '';
    $localisation = trim($_POST['localisation'] ?? '');
    $date_acquisition = $_POST['date_acquisition'] ?? '';
    $statut = $_POST['statut'] ?? 'actif';
    $observations = trim($_POST['observations'] ?? '');
    
    // Validation
    if (empty($code) || empty($nom)) {
        $error = "Le code et le nom sont obligatoires";
    } else {
        try {
            // Vérifier si le code existe déjà
            $stmt = $pdo->prepare("SELECT id FROM equipements WHERE code = ?");
            $stmt->execute([$code]);
            
            if ($stmt->fetch()) {
                $error = "Ce code d'équipement existe déjà";
            } else {
                // Insérer l'équipement
                $sql = "INSERT INTO equipements (code, nom, marque, modele, numero_serie, categorie, service_id, localisation, date_acquisition, statut, observations) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $code, $nom, $marque, $modele, $numero_serie, $categorie,
                    !empty($service_id) ? $service_id : null,
                    $localisation, 
                    !empty($date_acquisition) ? $date_acquisition : null,
                    $statut, $observations
                ]);
                
                $success = "Équipement ajouté avec succès !";
                
                // Rediriger après 2 secondes
                header("refresh:2;url=index.php");
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'ajout : " . $e->getMessage();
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
                    <h1>🔧 Ajouter un équipement</h1>
                    <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                        <p>Redirection en cours...</p>
                    </div>
                <?php endif; ?>
                
                <div class="form-container">
                    <form method="POST" action="" class="equipment-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="code">Code équipement *</label>
                                <input type="text" id="code" name="code" value="<?= htmlspecialchars($_POST['code'] ?? '') ?>" required>
                                <small>Ex: SCAN-001, MONIT-002</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="nom">Nom de l'équipement *</label>
                                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="marque">Marque</label>
                                <input type="text" id="marque" name="marque" value="<?= htmlspecialchars($_POST['marque'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="modele">Modèle</label>
                                <input type="text" id="modele" name="modele" value="<?= htmlspecialchars($_POST['modele'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="numero_serie">Numéro de série</label>
                                <input type="text" id="numero_serie" name="numero_serie" value="<?= htmlspecialchars($_POST['numero_serie'] ?? '') ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="categorie">Catégorie</label>
                                <select id="categorie" name="categorie">
                                    <option value="">Sélectionner une catégorie</option>
                                    <option value="Imagerie" <?= ($_POST['categorie'] ?? '') === 'Imagerie' ? 'selected' : '' ?>>Imagerie</option>
                                    <option value="Monitoring" <?= ($_POST['categorie'] ?? '') === 'Monitoring' ? 'selected' : '' ?>>Monitoring</option>
                                    <option value="Réanimation" <?= ($_POST['categorie'] ?? '') === 'Réanimation' ? 'selected' : '' ?>>Réanimation</option>
                                    <option value="Chirurgie" <?= ($_POST['categorie'] ?? '') === 'Chirurgie' ? 'selected' : '' ?>>Chirurgie</option>
                                    <option value="Laboratoire" <?= ($_POST['categorie'] ?? '') === 'Laboratoire' ? 'selected' : '' ?>>Laboratoire</option>
                                    <option value="Autre" <?= ($_POST['categorie'] ?? '') === 'Autre' ? 'selected' : '' ?>>Autre</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="service_id">Service</label>
                                <select id="service_id" name="service_id">
                                    <option value="">Aucun service</option>
                                    <?php foreach ($services as $service): ?>
                                        <option value="<?= $service['id'] ?>" <?= ($_POST['service_id'] ?? '') == $service['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($service['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="localisation">Localisation</label>
                                <input type="text" id="localisation" name="localisation" value="<?= htmlspecialchars($_POST['localisation'] ?? '') ?>">
                                <small>Ex: Salle IRM 1, Bloc opératoire 2</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="date_acquisition">Date d'acquisition</label>
                                <input type="date" id="date_acquisition" name="date_acquisition" value="<?= $_POST['date_acquisition'] ?? '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="statut">Statut</label>
                                <select id="statut" name="statut">
                                    <option value="actif" <?= ($_POST['statut'] ?? 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
                                    <option value="maintenance" <?= ($_POST['statut'] ?? '') === 'maintenance' ? 'selected' : '' ?>>En maintenance</option>
                                    <option value="hors_service" <?= ($_POST['statut'] ?? '') === 'hors_service' ? 'selected' : '' ?>>Hors service</option>
                                    <option value="reforme" <?= ($_POST['statut'] ?? '') === 'reforme' ? 'selected' : '' ?>>Réformé</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group full-width">
                            <label for="observations">Observations</label>
                            <textarea id="observations" name="observations" rows="4"><?= htmlspecialchars($_POST['observations'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Enregistrer l'équipement
                            </button>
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