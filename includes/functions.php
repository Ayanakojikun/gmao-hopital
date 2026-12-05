<?php
/**
 * Fonctions utilitaires pour GMAO Hospitalière
 */

/**
 * Vérifier si l'utilisateur a la permission nécessaire
 */
function checkPermission($requiredRole) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $user_role = strtolower($_SESSION['user_role'] ?? '');
    $requiredRole = strtolower($requiredRole);
    
    // Hiérarchie des rôles
    $hierarchy = [
        'admin' => 100,
        'responsable' => 90,
        'ingenieur' => 80,
        'medecin' => 70,
        'technicien' => 60,
        'infirmier' => 50,
        'financier' => 40,
        'utilisateur' => 20
    ];
    
    $userLevel = $hierarchy[$user_role] ?? 0;
    $requiredLevel = $hierarchy[$requiredRole] ?? 0;
    
    return $userLevel >= $requiredLevel;
}

/**
 * Vérifier les permissions spécifiques par action
 */
function checkSpecificPermission($action) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    
    $user_role = strtolower($_SESSION['user_role'] ?? '');
    
    // Permissions spécifiques par action
    $permissions = [
        // Gestion des équipements
        'equipement_add' => ['admin', 'responsable', 'ingenieur'],
        'equipement_edit' => ['admin', 'responsable', 'ingenieur'],
        'equipement_delete' => ['admin', 'responsable'],
        'equipement_view' => ['admin', 'responsable', 'ingenieur', 'technicien', 'medecin'],
        
        // Gestion des interventions
        'intervention_add' => ['admin', 'responsable', 'ingenieur', 'technicien'],
        'intervention_edit' => ['admin', 'responsable', 'ingenieur', 'technicien'],
        'intervention_delete' => ['admin', 'responsable', 'ingenieur'],
        'intervention_view' => ['admin', 'responsable', 'ingenieur', 'technicien', 'medecin'],
        
        // Gestion des utilisateurs
        'user_add' => ['admin'],
        'user_edit' => ['admin'],
        'user_delete' => ['admin'],
        'user_view' => ['admin', 'responsable'],
        
        // Statistiques et rapports
        'stats_view' => ['admin', 'responsable', 'ingenieur', 'financier'],
        'reports_financial' => ['admin', 'responsable', 'financier'],
        'reports_technical' => ['admin', 'responsable', 'ingenieur', 'technicien'],
        
        // Dashboard
        'dashboard_full' => ['admin', 'responsable', 'ingenieur'],
        'dashboard_limited' => ['technicien', 'medecin', 'infirmier'],
        'dashboard_stats_only' => ['financier']
    ];
    
    return in_array($user_role, $permissions[$action] ?? []);
}

/**
 * Rediriger avec message flash
 */
function redirectWithMessage($url, $message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit();
}

/**
 * Afficher un message flash
 */
function displayFlash() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        
        $colors = [
            'success' => 'alert-success',
            'error' => 'alert-error',
            'warning' => 'alert-warning',
            'info' => 'alert-info'
        ];
        
        $class = $colors[$type] ?? 'alert-info';
        
        echo "<div class='alert $class'>";
        echo "<button type='button' class='close' data-dismiss='alert'>&times;</button>";
        echo htmlspecialchars($message);
        echo "</div>";
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Formater une date
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
        return '';
    }
    return date($format, strtotime($date));
}

/**
 * Générer un code unique
 */
function generateCode($prefix = '') {
    return $prefix . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
}

/**
 * Jeton anti-CSRF lié à la session (protège les actions de suppression).
 */
function csrf_token() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_valid($token) {
    return is_string($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Échapper les données pour sécurité
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Vérifier si une table existe
 */
function tableExists($pdo, $tableName) {
    try {
        $result = $pdo->query("SELECT 1 FROM $tableName LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Obtenir le nom du rôle avec emoji
 */
function getRoleEmoji($role) {
    $emojis = [
        'admin' => '👑',
        'responsable' => '📋',
        'ingenieur' => '⚙️',
        'technicien' => '🔧',
        'medecin' => '👨‍⚕️',
        'infirmier' => '👩‍⚕️',
        'financier' => '💰',
        'utilisateur' => '👤'
    ];
    return $emojis[$role] ?? '👤';
}

/**
 * Valider un email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Tronquer un texte
 */
function truncateText($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}
?>