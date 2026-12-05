<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Seuls les admins peuvent supprimer des utilisateurs
if ($_SESSION['user_role'] !== 'admin') {
    redirectWithMessage('index.php', 'Accès non autorisé', 'error');
}

$user_id_to_delete = $_GET['id'] ?? '';

if (!csrf_valid($_GET['token'] ?? '')) {
    redirectWithMessage('index.php', 'Lien de suppression invalide ou expiré, veuillez réessayer', 'error');
}

if (empty($user_id_to_delete) || !is_numeric($user_id_to_delete)) {
    redirectWithMessage('index.php', 'ID utilisateur invalide', 'error');
}

// Empêcher l'admin de se supprimer lui-même
if ($user_id_to_delete == $_SESSION['user_id']) {
    redirectWithMessage('index.php', 'Vous ne pouvez pas supprimer votre propre compte', 'error');
}

try {
    // Vérifier que l'utilisateur existe
    $stmt = $pdo->prepare("SELECT username, nom, prenom FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id_to_delete]);
    $user_to_delete = $stmt->fetch();
    
    if (!$user_to_delete) {
        redirectWithMessage('index.php', 'Utilisateur non trouvé', 'error');
    }
    
    // Supprimer l'utilisateur
    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
    $success = $stmt->execute([$user_id_to_delete]);
    
    if ($success) {
        $message = "Utilisateur {$user_to_delete['prenom']} {$user_to_delete['nom']} ({$user_to_delete['username']}) supprimé avec succès";
        redirectWithMessage('index.php', $message, 'success');
    } else {
        redirectWithMessage('index.php', 'Erreur lors de la suppression de l\'utilisateur', 'error');
    }
    
} catch (PDOException $e) {
    error_log("Erreur suppression utilisateur: " . $e->getMessage());
    redirectWithMessage('index.php', 'Erreur lors de la suppression de l\'utilisateur', 'error');
}
?>