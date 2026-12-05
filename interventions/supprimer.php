<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Vérifier les permissions pour supprimer une intervention
if (!checkSpecificPermission('intervention_delete')) {
    redirectWithMessage('index.php', 'Accès non autorisé - Vous n\'avez pas les droits pour supprimer une intervention', 'error');
}

$intervention_id = $_GET['id'] ?? '';

if (!csrf_valid($_GET['token'] ?? '')) {
    redirectWithMessage('index.php', 'Lien de suppression invalide ou expiré, veuillez réessayer', 'error');
}

if (empty($intervention_id) || !is_numeric($intervention_id)) {
    redirectWithMessage('index.php', 'ID d\'intervention invalide', 'error');
}

try {
    // Vérifier que l'intervention existe
    $stmt = $pdo->prepare("SELECT * FROM interventions WHERE id = ?");
    $stmt->execute([$intervention_id]);
    $intervention = $stmt->fetch();
    
    if (!$intervention) {
        redirectWithMessage('index.php', 'Intervention non trouvée', 'error');
    }
    
    // Supprimer l'intervention
    $stmt = $pdo->prepare("DELETE FROM interventions WHERE id = ?");
    $success = $stmt->execute([$intervention_id]);
    
    if ($success) {
        redirectWithMessage('index.php', 'Intervention supprimée avec succès', 'success');
    } else {
        redirectWithMessage('index.php', 'Erreur lors de la suppression de l\'intervention', 'error');
    }
    
} catch (PDOException $e) {
    error_log("Erreur suppression intervention: " . $e->getMessage());
    redirectWithMessage('index.php', 'Erreur lors de la suppression de l\'intervention', 'error');
}
?>