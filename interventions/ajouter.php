<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Vérifier que les variables de session sont définies
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    redirectWithMessage('../auth/login.php', 'Session expirée, veuillez vous reconnecter', 'error');
}

// Récupérer les variables de session
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Vérifier les permissions pour ajouter une intervention
if (!checkSpecificPermission('intervention_add')) {
    redirectWithMessage('index.php', 'Accès non autorisé - Vous n\'avez pas les droits pour ajouter une intervention', 'error');
}

$title = 'Ajouter une intervention - GMAO Hospitalière';
$page_title = 'Ajouter une intervention';

// Récupérer l'équipement pré-sélectionné si passé en paramètre
$equipement_preselected = $_GET['equipement_id'] ?? '';

// Récupérer les équipements pour la liste déroulante
$equipements = [];
try {
    $stmt = $pdo->query("SELECT id, nom, code FROM equipements WHERE statut != 'hors_service' ORDER BY nom");
    $equipements = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Erreur récupération équipements: " . $e->getMessage());
}

// Récupérer les techniciens pour assignation
$techniciens = [];
try {
    $stmt = $pdo->query("SELECT id, nom, prenom, role FROM utilisateurs WHERE role = 'technicien' ORDER BY nom");
    $techniciens = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Erreur récupération techniciens: " . $e->getMessage());
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $equipement_id = $_POST['equipement_id'] ?? '';
    $type = $_POST['type'] ?? '';
    $priorite = $_POST['priorite'] ?? '';
    $description = $_POST['description'] ?? '';
    $technicien_id = $_POST['technicien_id'] ?? '';
    
    $errors = [];
    
    // Validation
    if (empty($equipement_id) || !is_numeric($equipement_id)) {
        $errors[] = "Veuillez sélectionner un équipement";
    }
    
    if (empty($type)) {
        $errors[] = "Le type d'intervention est requis";
    }
    
    if (empty($priorite)) {
        $errors[] = "La priorité est requise";
    }
    
    if (empty($description)) {
        $errors[] = "La description est requise";
    }
    
    if (empty($technicien_id) || !is_numeric($technicien_id)) {
        $errors[] = "Veuillez sélectionner un technicien";
    }
    
    // Si pas d'erreurs, créer l'intervention
    if (empty($errors)) {
        try {
            // Générer un code unique pour l'intervention
            $stmt = $pdo->query("SELECT MAX(id) as max_id FROM interventions");
            $result = $stmt->fetch();
            $next_id = ($result['max_id'] ?? 0) + 1;
            $code = 'INT-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
            
            // Générer un titre basé sur le type et l'équipement
            $stmt_eq = $pdo->prepare("SELECT nom FROM equipements WHERE id = ?");
            $stmt_eq->execute([$equipement_id]);
            $equipement = $stmt_eq->fetch();
            $equipement_nom = $equipement['nom'] ?? 'Équipement';
            
            $titre = ucfirst($type) . ' - ' . $equipement_nom;
            
            $stmt = $pdo->prepare("
                INSERT INTO interventions (
                    code, titre, description, equipement_id, technicien_id, 
                    type, priorite, statut, date_demande
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', NOW())
            ");
            
            $success = $stmt->execute([
                $code,
                $titre,
                $description,
                $equipement_id,
                $technicien_id,
                $type,
                $priorite
            ]);
            
            if ($success) {
                redirectWithMessage('index.php', 'Intervention créée avec succès', 'success');
            } else {
                $errors[] = "Erreur lors de la création de l'intervention";
            }
            
        } catch (PDOException $e) {
            error_log("Erreur création intervention: " . $e->getMessage());
            $errors[] = "Erreur lors de la création de l'intervention: " . $e->getMessage();
        } catch (Exception $e) {
            error_log("Erreur générale création intervention: " . $e->getMessage());
            $errors[] = "Erreur générale: " . $e->getMessage();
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
                    <h1>🔧 Ajouter une Intervention</h1>
                    <div class="header-actions">
                        <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
                    </div>
                </div>
                
                <?php displayFlash(); ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <div class="form-container">
                    <form method="POST" class="form-grid">
                        <div class="form-section">
                            <h3>📋 Informations de base</h3>
                            
                            <div class="form-group">
                                <label for="equipement_id">Équipement concerné *</label>
                                <select name="equipement_id" id="equipement_id" class="form-control" required>
                                    <option value="">Sélectionner un équipement</option>
                                    <?php foreach ($equipements as $equipement): ?>
                                        <option value="<?= $equipement['id'] ?>" 
                                                <?php 
                                                $selected = '';
                                                if (isset($_POST['equipement_id']) && $_POST['equipement_id'] == $equipement['id']) {
                                                    $selected = 'selected';
                                                } elseif (!isset($_POST['equipement_id']) && $equipement_preselected == $equipement['id']) {
                                                    $selected = 'selected';
                                                }
                                                echo $selected;
                                                ?>>
                                            <?= htmlspecialchars($equipement['code']) ?> - <?= htmlspecialchars($equipement['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="type">Type d'intervention *</label>
                                <select name="type" id="type" class="form-control" required>
                                    <option value="">Sélectionner le type</option>
                                    <option value="corrective" <?= (isset($_POST['type']) && $_POST['type'] == 'corrective') ? 'selected' : '' ?>>
                                        🔧 Maintenance corrective
                                    </option>
                                    <option value="preventive" <?= (isset($_POST['type']) && $_POST['type'] == 'preventive') ? 'selected' : '' ?>>
                                        🛠️ Maintenance préventive
                                    </option>
                                    <option value="installation" <?= (isset($_POST['type']) && $_POST['type'] == 'installation') ? 'selected' : '' ?>>
                                        📦 Installation
                                    </option>
                                    <option value="reparation" <?= (isset($_POST['type']) && $_POST['type'] == 'reparation') ? 'selected' : '' ?>>
                                        🔨 Réparation
                                    </option>
                                    <option value="controle" <?= (isset($_POST['type']) && $_POST['type'] == 'controle') ? 'selected' : '' ?>>
                                        🔍 Contrôle qualité
                                    </option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="priorite">Priorité *</label>
                                <select name="priorite" id="priorite" class="form-control" required>
                                    <option value="">Sélectionner la priorité</option>
                                    <option value="basse" <?= (isset($_POST['priorite']) && $_POST['priorite'] == 'basse') ? 'selected' : '' ?>>
                                        🟢 Basse
                                    </option>
                                    <option value="normale" <?= (isset($_POST['priorite']) && $_POST['priorite'] == 'normale') ? 'selected' : '' ?>>
                                        🟡 Normale
                                    </option>
                                    <option value="haute" <?= (isset($_POST['priorite']) && $_POST['priorite'] == 'haute') ? 'selected' : '' ?>>
                                        🟠 Haute
                                    </option>
                                    <option value="urgente" <?= (isset($_POST['priorite']) && $_POST['priorite'] == 'urgente') ? 'selected' : '' ?>>
                                        🔴 Urgente
                                    </option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="technicien_id">Technicien assigné *</label>
                                <select name="technicien_id" id="technicien_id" class="form-control" required>
                                    <option value="">Sélectionner un technicien</option>
                                    <?php foreach ($techniciens as $technicien): ?>
                                        <option value="<?= $technicien['id'] ?>" 
                                                <?= (isset($_POST['technicien_id']) && $_POST['technicien_id'] == $technicien['id']) ? 'selected' : '' ?>>
                                            🔧 <?= htmlspecialchars($technicien['prenom'] . ' ' . $technicien['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (empty($techniciens)): ?>
                                    <small class="form-help text-warning">⚠️ Aucun technicien disponible trouvé</small>
                                <?php else: ?>
                                    <small class="form-help">Seuls les techniciens peuvent être assignés aux interventions</small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>📝 Description</h3>
                            
                            <div class="form-group">
                                <label for="description">Description du problème *</label>
                                <textarea name="description" id="description" class="form-control" rows="6" 
                                          placeholder="Décrivez le problème rencontré, les symptômes observés, etc." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                <small class="form-help">Soyez le plus précis possible pour faciliter le diagnostic</small>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Créer l'intervention
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Annuler
                            </a>
                        </div>
                    </form>
                </div>
                
                <div class="info-box">
                    <h4>ℹ️ Informations importantes</h4>
                    <ul>
                        <li>Une fois créée, l'intervention sera en statut "En attente"</li>
                        <li>Le technicien assigné recevra une notification</li>
                        <li>Vous pouvez suivre l'évolution dans la liste des interventions</li>
                        <li>Les interventions urgentes sont traitées en priorité</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
    
    <script>
        // Auto-sélection du technicien connecté si c'est un technicien
        document.addEventListener('DOMContentLoaded', function() {
            const userRole = '<?= $user_role ?>';
            const userId = '<?= $user_id ?>';
            
            if (userRole === 'technicien') {
                const technicienSelect = document.getElementById('technicien_id');
                const option = technicienSelect.querySelector(`option[value="${userId}"]`);
                if (option) {
                    option.selected = true;
                }
            }
        });
    </script>
</body>
</html>