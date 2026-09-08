<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');

// Vérifier que l'utilisateur est admin
if ($_SESSION['user_role'] !== 'admin') {
    header('Location: ../dashboard/index.php');
    exit();
}

$title = 'Débogage Système - GMAO Hospitalière';

// Fonction pour obtenir des informations système
function getSystemInfo() {
    return [
        'php_version' => phpversion(),
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Non disponible',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Non disponible',
        'server_name' => $_SERVER['SERVER_NAME'] ?? 'Non disponible',
        'server_port' => $_SERVER['SERVER_PORT'] ?? 'Non disponible',
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'memory_usage' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB',
        'memory_peak' => round(memory_get_peak_usage() / 1024 / 1024, 2) . ' MB'
    ];
}

// Fonction pour tester la connexion à la base de données
function testDatabaseConnection() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=gmao_hopital;charset=utf8", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Test de connexion
        $stmt = $pdo->query("SELECT 1");
        $connection_status = "✅ Connexion réussie";
        
        // Obtenir des informations sur la base
        $stmt = $pdo->query("SELECT DATABASE() as db_name");
        $db_info = $stmt->fetch();
        
        $stmt = $pdo->query("SELECT VERSION() as version");
        $version_info = $stmt->fetch();
        
        return [
            'status' => 'success',
            'message' => $connection_status,
            'database_name' => $db_info['db_name'],
            'mysql_version' => $version_info['version']
        ];
    } catch (Exception $e) {
        return [
            'status' => 'error',
            'message' => "❌ Erreur de connexion : " . $e->getMessage()
        ];
    }
}

// Fonction pour obtenir les statistiques des tables
function getTableStats() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=gmao_hopital;charset=utf8", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $tables = ['utilisateurs', 'equipements', 'interventions'];
        $stats = [];
        
        foreach ($tables as $table) {
            try {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                $result = $stmt->fetch();
                $stats[$table] = $result['count'];
            } catch (Exception $e) {
                $stats[$table] = "Erreur : " . $e->getMessage();
            }
        }
        
        return $stats;
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

// Fonction pour vérifier les extensions PHP
function checkPHPExtensions() {
    $required_extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'session'];
    $extensions = [];
    
    foreach ($required_extensions as $ext) {
        $extensions[$ext] = extension_loaded($ext);
    }
    
    return $extensions;
}

// Fonction pour obtenir les informations de session
function getSessionInfo() {
    return [
        'session_id' => session_id(),
        'session_name' => session_name(),
        'session_status' => session_status(),
        'session_save_path' => session_save_path(),
        'session_cookie_lifetime' => ini_get('session.cookie_lifetime'),
        'session_gc_maxlifetime' => ini_get('session.gc_maxlifetime'),
        'user_data' => [
            'user_id' => $_SESSION['user_id'] ?? 'Non défini',
            'username' => $_SESSION['username'] ?? 'Non défini',
            'user_role' => $_SESSION['user_role'] ?? 'Non défini',
            'login_time' => isset($_SESSION['login_time']) ? date('Y-m-d H:i:s', $_SESSION['login_time']) : 'Non défini'
        ]
    ];
}

// Collecter toutes les informations
$system_info = getSystemInfo();
$db_test = testDatabaseConnection();
$table_stats = getTableStats();
$php_extensions = checkPHPExtensions();
$session_info = getSessionInfo();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="../public/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .debug-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .debug-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .debug-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .debug-section h2 i {
            color: #3498db;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
        }

        .info-value {
            color: #2c3e50;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }

        .status-success {
            color: #27ae60;
            font-weight: bold;
        }

        .status-error {
            color: #e74c3c;
            font-weight: bold;
        }

        .status-warning {
            color: #f39c12;
            font-weight: bold;
        }

        .extension-status {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .extension-loaded {
            background: #d4edda;
            color: #155724;
        }

        .extension-missing {
            background: #f8d7da;
            color: #721c24;
        }

        .table-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .debug-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .btn-debug {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-debug:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .session-data {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }

        .session-data pre {
            margin: 0;
            font-size: 0.9rem;
            color: #495057;
        }

        .alert-info {
            background: linear-gradient(135deg, #d1ecf1, #bee5eb);
            color: #0c5460;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #17a2b8;
        }
    </style>
</head>
<body>
    <?php include('../includes/header.php'); ?>
    
    <div class="container">
        <?php include('../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1><i class="fas fa-bug"></i> Débogage Système</h1>
                </div>

                <div class="alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Page de débogage système</strong> - Cette page est accessible uniquement aux administrateurs et fournit des informations détaillées sur l'état du système.
                </div>

                <div class="debug-container">
                    <!-- Informations système -->
                    <div class="debug-section">
                        <h2>
                            <i class="fas fa-server"></i>
                            Informations Système
                        </h2>
                        <div class="info-grid">
                            <?php foreach ($system_info as $key => $value): ?>
                                <div class="info-item">
                                    <span class="info-label"><?= ucfirst(str_replace('_', ' ', $key)) ?></span>
                                    <span class="info-value"><?= htmlspecialchars($value) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Test de base de données -->
                    <div class="debug-section">
                        <h2>
                            <i class="fas fa-database"></i>
                            Base de Données
                        </h2>
                        <div class="info-item">
                            <span class="info-label">Statut de connexion</span>
                            <span class="info-value <?= $db_test['status'] === 'success' ? 'status-success' : 'status-error' ?>">
                                <?= $db_test['message'] ?>
                            </span>
                        </div>
                        
                        <?php if ($db_test['status'] === 'success'): ?>
                            <div class="info-grid" style="margin-top: 15px;">
                                <div class="info-item">
                                    <span class="info-label">Nom de la base</span>
                                    <span class="info-value"><?= htmlspecialchars($db_test['database_name']) ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Version MySQL</span>
                                    <span class="info-value"><?= htmlspecialchars($db_test['mysql_version']) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Statistiques des tables -->
                    <div class="debug-section">
                        <h2>
                            <i class="fas fa-table"></i>
                            Statistiques des Tables
                        </h2>
                        <div class="table-stats">
                            <?php foreach ($table_stats as $table => $count): ?>
                                <div class="stat-card">
                                    <div class="stat-number"><?= is_numeric($count) ? $count : '❌' ?></div>
                                    <div class="stat-label"><?= ucfirst($table) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Extensions PHP -->
                    <div class="debug-section">
                        <h2>
                            <i class="fab fa-php"></i>
                            Extensions PHP
                        </h2>
                        <div class="info-grid">
                            <?php foreach ($php_extensions as $ext => $loaded): ?>
                                <div class="info-item">
                                    <span class="info-label"><?= strtoupper($ext) ?></span>
                                    <span class="extension-status <?= $loaded ? 'extension-loaded' : 'extension-missing' ?>">
                                        <?= $loaded ? '✅ Chargée' : '❌ Manquante' ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Informations de session -->
                    <div class="debug-section">
                        <h2>
                            <i class="fas fa-user-clock"></i>
                            Session Utilisateur
                        </h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">ID de session</span>
                                <span class="info-value"><?= htmlspecialchars($session_info['session_id']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Nom de session</span>
                                <span class="info-value"><?= htmlspecialchars($session_info['session_name']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Statut de session</span>
                                <span class="info-value status-success">
                                    <?= $session_info['session_status'] === PHP_SESSION_ACTIVE ? '✅ Active' : '❌ Inactive' ?>
                                </span>
                            </div>
                        </div>

                        <div class="session-data">
                            <h4>Données utilisateur en session :</h4>
                            <pre><?= json_encode($session_info['user_data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?></pre>
                        </div>
                    </div>

                    <!-- Actions de débogage -->
                    <div class="debug-section">
                        <h2>
                            <i class="fas fa-tools"></i>
                            Actions de Débogage
                        </h2>
                        <div class="debug-actions">
                            <a href="../install_simple.php" class="btn-debug">
                                <i class="fas fa-database"></i>
                                Réinstaller la DB
                            </a>
                            <a href="../simple_backup.php" class="btn-debug">
                                <i class="fas fa-download"></i>
                                Sauvegarde simple
                            </a>
                            <a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn-debug">
                                <i class="fas fa-sync-alt"></i>
                                Actualiser les infos
                            </a>
                            <a href="../dashboard/index.php" class="btn-debug">
                                <i class="fas fa-arrow-left"></i>
                                Retour au dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include('../includes/footer.php'); ?>

    <script>
        // Auto-refresh toutes les 30 secondes
        setTimeout(() => {
            location.reload();
        }, 30000);

        // Animation d'apparition des sections
        document.addEventListener('DOMContentLoaded', function() {
            const sections = document.querySelectorAll('.debug-section');
            sections.forEach((section, index) => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(20px)';
                section.style.transition = 'all 0.5s ease';
                
                setTimeout(() => {
                    section.style.opacity = '1';
                    section.style.transform = 'translateY(0)';
                }, index * 150);
            });
        });
    </script>
</body>
</html>