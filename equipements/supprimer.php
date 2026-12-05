<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Vérifier les permissions pour supprimer un équipement
if (!checkSpecificPermission('equipement_delete')) {
    redirectWithMessage('index.php', 'Accès non autorisé - Vous n\'avez pas les droits pour supprimer un équipement', 'error');
}

$equipement_id = $_GET['id'] ?? '';

if (!csrf_valid($_GET['token'] ?? '')) {
    redirectWithMessage('index.php', 'Lien de suppression invalide ou expiré, veuillez réessayer', 'error');
}

if (empty($equipement_id) || !is_numeric($equipement_id)) {
    redirectWithMessage('index.php', 'ID d\'équipement invalide', 'error');
}

try {
    // Vérifier que l'équipement existe
    $stmt = $pdo->prepare("SELECT * FROM equipements WHERE id = ?");
    $stmt->execute([$equipement_id]);
    $equipement = $stmt->fetch();
    
    if (!$equipement) {
        redirectWithMessage('index.php', 'Équipement non trouvé', 'error');
    }
    
    // Compter les interventions liées pour information
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM interventions WHERE equipement_id = ?");
    $stmt->execute([$equipement_id]);
    $interventions_count = $stmt->fetch()['count'];
    
    // Supprimer l'équipement (les interventions seront supprimées automatiquement grâce à ON DELETE CASCADE)
    $stmt = $pdo->prepare("DELETE FROM equipements WHERE id = ?");
    $success = $stmt->execute([$equipement_id]);
    
    if ($success) {
        $message = 'Équipement supprimé avec succès';
        if ($interventions_count > 0) {
            $message .= " (ainsi que $interventions_count intervention(s) associée(s))";
        }
        redirectWithMessage('index.php', $message, 'success');
    } else {
        redirectWithMessage('index.php', 'Erreur lors de la suppression de l\'équipement', 'error');
    }
    
} catch (PDOException $e) {
    error_log("Erreur suppression équipement: " . $e->getMessage());
    
    // Vérifier si c'est une erreur de contrainte de clé étrangère
    if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        redirectWithMessage('index.php', 'Impossible de supprimer cet équipement car il est référencé par d\'autres données', 'error');
    } else {
        redirectWithMessage('index.php', 'Erreur lors de la suppression de l\'équipement: ' . $e->getMessage(), 'error');
    }
}
?>