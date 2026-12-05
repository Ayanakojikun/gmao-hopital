<?php
/**
 * Configuration de la base de données.
 *
 * Les valeurs se règlent par variables d'environnement (GMAO_DB_HOST, GMAO_DB_PORT,
 * GMAO_DB_NAME, GMAO_DB_USER, GMAO_DB_PASS). Sans elles, les valeurs par défaut
 * de XAMPP sont utilisées (root sans mot de passe, en local uniquement).
 */
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('GMAO_DB_HOST') ?: 'localhost');
    define('DB_PORT', getenv('GMAO_DB_PORT') ?: '3306');
    define('DB_NAME', getenv('GMAO_DB_NAME') ?: 'gmao_hopital');
    define('DB_USER', getenv('GMAO_DB_USER') ?: 'root');
    define('DB_PASS', getenv('GMAO_DB_PASS') !== false ? getenv('GMAO_DB_PASS') : '');
    define('DB_CHARSET', 'utf8mb4');
}

if (!function_exists('db')) {
    /**
     * Connexion PDO unique, partagée par toute l'application.
     * $withDatabase = false : connexion au serveur seul (utilisé par l'installation).
     */
    function db(bool $withDatabase = true): PDO
    {
        static $pdo = null;
        if ($withDatabase && $pdo !== null) {
            return $pdo;
        }
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT
             . ($withDatabase ? ";dbname=" . DB_NAME : "") . ";charset=" . DB_CHARSET;
        $conn = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        if ($withDatabase) {
            $pdo = $conn;
        }
        return $conn;
    }
}

if (defined('GMAO_NO_AUTOCONNECT')) {
    return null; // installation : la base n'existe pas encore
}

try {
    return db();
} catch (PDOException $e) {
    error_log("Connexion BD impossible : " . $e->getMessage());
    http_response_code(500);
    die("Erreur de connexion à la base de données. Vérifiez la configuration (config/db.php).");
}
