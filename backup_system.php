<?php
require_once('auth/check_session.php');
require_once('includes/functions.php');
require_once('config/db.php');

// Vérifier que l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard/index.php');
    exit();
}

// Téléchargement d'une sauvegarde (le dossier backups/ n'est pas accessible directement)
if (isset($_GET['download'])) {
    $name = basename((string) $_GET['download']);
    $path = __DIR__ . '/backups/' . $name;
    if (!preg_match('/^gmao_(backup|files)_[0-9_-]+\.(sql|zip)$/', $name) || !is_file($path)) {
        http_response_code(404);
        exit('Sauvegarde introuvable');
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit();
}

$title = 'Système de Sauvegarde - GMAO Hospitalière';
$message = '';
$error = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'backup_database') {
        try {
            // Créer le dossier de sauvegarde s'il n'existe pas
            $backupDir = 'backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            // Connexion à la base de données
            $pdo = db();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Nom du fichier de sauvegarde
            $backupFile = $backupDir . '/gmao_backup_' . date('Y-m-d_H-i-s') . '.sql';
            
            // Obtenir la liste des tables
            $tables = [];
            $result = $pdo->query("SHOW TABLES");
            while ($row = $result->fetch(PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }
            
            // Créer le contenu de sauvegarde
            $backup = "-- Sauvegarde de la base de données GMAO Hospitalière\n";
            $backup .= "-- Généré le : " . date('Y-m-d H:i:s') . "\n";
            $backup .= "-- Base de données : gmao_hopital\n\n";
            $backup .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
            
            foreach ($tables as $table) {
                // Structure de la table
                $backup .= "-- Structure de la table `$table`\n";
                $backup .= "DROP TABLE IF EXISTS `$table`;\n";
                
                $result = $pdo->query("SHOW CREATE TABLE `$table`");
                $row = $result->fetch(PDO::FETCH_NUM);
                $backup .= $row[1] . ";\n\n";
                
                // Données de la table
                $backup .= "-- Données de la table `$table`\n";
                $result = $pdo->query("SELECT * FROM `$table`");
                
                while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                    $backup .= "INSERT INTO `$table` (";
                    $backup .= implode(', ', array_map(function($col) { return "`$col`"; }, array_keys($row)));
                    $backup .= ") VALUES (";
                    
                    $values = [];
                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                        } else {
                            $values[] = $pdo->quote($value);
                        }
                    }
                    $backup .= implode(', ', $values);
                    $backup .= ");\n";
                }
                $backup .= "\n";
            }
            
            $backup .= "SET FOREIGN_KEY_CHECKS = 1;\n";
            
            // Écrire le fichier
            file_put_contents($backupFile, $backup);
            
            $fileSize = round(filesize($backupFile) / 1024, 2);
            $message = "✅ Sauvegarde de la base de données créée avec succès !<br>";
            $message .= "📁 Fichier : " . basename($backupFile) . "<br>";
            $message .= "📊 Tables sauvegardées : " . count($tables) . "<br>";
            $message .= "💾 Taille : {$fileSize} KB";
            
        } catch (Exception $e) {
            $error = "❌ Erreur lors de la sauvegarde : " . $e->getMessage();
        }
    }
    
    if ($action === 'backup_files') {
        try {
            // Vérifier si l'extension ZIP est disponible
            if (!class_exists('ZipArchive')) {
                throw new Exception("L'extension PHP ZIP n'est pas installée. Veuillez l'activer dans votre configuration PHP.");
            }
            
            // Créer le dossier de sauvegarde s'il n'existe pas
            $backupDir = 'backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }
            
            $zipFile = $backupDir . '/gmao_files_' . date('Y-m-d_H-i-s') . '.zip';
            $zip = new ZipArchive();
            
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
                throw new Exception("Impossible de créer l'archive ZIP");
            }
            
            // Fichiers et dossiers à sauvegarder
            $itemsToBackup = [
                // Fichiers principaux
                'index.php',
                'install_simple.php',
                'backup_system.php',
                // Dossiers
                'auth',
                'config', 
                'dashboard',
                'equipements',
                'interventions',
                'users',
                'includes',
                'public',
                'sql'
            ];
            
            $fileCount = 0;
            
            foreach ($itemsToBackup as $item) {
                if (is_file($item)) {
                    // C'est un fichier
                    $zip->addFile($item, $item);
                    $fileCount++;
                } elseif (is_dir($item)) {
                    // C'est un dossier
                    $iterator = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($item),
                        RecursiveIteratorIterator::LEAVES_ONLY
                    );
                    
                    foreach ($iterator as $file) {
                        if ($file->isFile()) {
                            $filePath = $file->getRealPath();
                            $relativePath = str_replace('\\', '/', substr($filePath, strlen(realpath('.')) + 1));
                            $zip->addFile($filePath, $relativePath);
                            $fileCount++;
                        }
                    }
                }
            }
            
            $zip->close();
            
            $fileSize = round(filesize($zipFile) / 1024 / 1024, 2);
            $message = "✅ Sauvegarde des fichiers créée avec succès !<br>";
            $message .= "📁 Fichier : " . basename($zipFile) . "<br>";
            $message .= "📊 Fichiers sauvegardés : $fileCount<br>";
            $message .= "💾 Taille : {$fileSize} MB";
            
        } catch (Exception $e) {
            $error = "❌ Erreur lors de la sauvegarde des fichiers : " . $e->getMessage();
        }
    }
}

// Lister les sauvegardes existantes
$existingBackups = [];
if (is_dir('backups')) {
    $files = scandir('backups');
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && (strpos($file, '.sql') !== false || strpos($file, '.zip') !== false)) {
            $filePath = 'backups/' . $file;
            $existingBackups[] = [
                'name' => $file,
                'size' => round(filesize($filePath) / 1024, 2) . ' KB',
                'date' => date('Y-m-d H:i:s', filemtime($filePath)),
                'type' => strpos($file, '.sql') !== false ? 'Base de données' : 'Fichiers'
            ];
        }
    }
    
    // Trier par date (plus récent en premier)
    usort($existingBackups, function($a, $b) {
        return strcmp($b['date'], $a['date']);
    });
}

// Vérifier les extensions PHP nécessaires
$zipAvailable = class_exists('ZipArchive');
$pdoAvailable = class_exists('PDO');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="public/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .backup-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .backup-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .backup-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .backup-section h2 i {
            color: #3498db;
            font-size: 1.5rem;
        }

        .backup-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .backup-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            border: 2px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .backup-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-color: #3498db;
        }

        .backup-card i {
            font-size: 3rem;
            color: #3498db;
            margin-bottom: 15px;
        }

        .backup-card h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .backup-card p {
            color: #6c757d;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .btn-backup {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-backup:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-backup:active {
            transform: translateY(0);
        }

        .backup-list {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .backup-list table {
            width: 100%;
            border-collapse: collapse;
        }

        .backup-list th {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
        }

        .backup-list td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .backup-list tr:hover {
            background: #f8f9fa;
        }

        .backup-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .backup-type.database {
            background: #d4edda;
            color: #155724;
        }

        .backup-type.files {
            background: #d1ecf1;
            color: #0c5460;
        }

        .message-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #28a745;
        }

        .message-error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 4px solid #dc3545;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>
    
    <div class="container">
        <?php include('includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1><i class="fas fa-download"></i> Système de Sauvegarde</h1>
                </div>

                <div class="backup-container">
                    <?php if (!empty($message)): ?>
                        <div class="message-success">
                            <i class="fas fa-check-circle"></i>
                            <?= $message ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error)): ?>
                        <div class="message-error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <!-- Vérification des extensions -->
                    <?php if (!$zipAvailable || !$pdoAvailable): ?>
                        <div class="backup-section">
                            <h2>
                                <i class="fas fa-exclamation-triangle"></i>
                                Extensions PHP Manquantes
                            </h2>
                            <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                                <p><strong>⚠️ Attention :</strong> Certaines extensions PHP nécessaires ne sont pas disponibles :</p>
                                <ul style="margin: 10px 0; padding-left: 30px;">
                                    <?php if (!$zipAvailable): ?>
                                        <li><strong>ZIP Extension</strong> - Nécessaire pour créer des archives de fichiers</li>
                                    <?php endif; ?>
                                    <?php if (!$pdoAvailable): ?>
                                        <li><strong>PDO Extension</strong> - Nécessaire pour la sauvegarde de base de données</li>
                                    <?php endif; ?>
                                </ul>
                                <p><strong>Solution :</strong> Activez ces extensions dans votre fichier php.ini ou contactez votre administrateur système.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Options de sauvegarde -->
                    <div class="backup-section">
                        <h2>
                            <i class="fas fa-save"></i>
                            Créer une Sauvegarde
                        </h2>
                        
                        <div class="backup-options">
                            <div class="backup-card">
                                <i class="fas fa-database"></i>
                                <h3>Base de Données</h3>
                                <p>Sauvegarde complète de toutes les données (utilisateurs, équipements, interventions)</p>
                                <?php if ($pdoAvailable): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="backup_database">
                                        <button type="submit" class="btn-backup">
                                            <i class="fas fa-download"></i>
                                            Sauvegarder la DB
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn-backup" disabled style="opacity: 0.5; cursor: not-allowed;">
                                        <i class="fas fa-times"></i>
                                        Extension PDO manquante
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="backup-card">
                                <i class="fas fa-folder"></i>
                                <h3>Fichiers du Projet</h3>
                                <p>Archive ZIP de tous les fichiers PHP, CSS, JS et de configuration</p>
                                <?php if ($zipAvailable): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="backup_files">
                                        <button type="submit" class="btn-backup">
                                            <i class="fas fa-file-archive"></i>
                                            Sauvegarder les fichiers
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button class="btn-backup" disabled style="opacity: 0.5; cursor: not-allowed;">
                                        <i class="fas fa-times"></i>
                                        Extension ZIP manquante
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Liste des sauvegardes existantes -->
                    <div class="backup-section">
                        <h2>
                            <i class="fas fa-history"></i>
                            Sauvegardes Existantes
                        </h2>
                        
                        <?php if (empty($existingBackups)): ?>
                            <p style="text-align: center; color: #6c757d; padding: 40px;">
                                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; display: block;"></i>
                                Aucune sauvegarde trouvée. Créez votre première sauvegarde ci-dessus.
                            </p>
                        <?php else: ?>
                            <div class="backup-list">
                                <table>
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-file"></i> Nom du fichier</th>
                                            <th><i class="fas fa-tag"></i> Type</th>
                                            <th><i class="fas fa-weight"></i> Taille</th>
                                            <th><i class="fas fa-calendar"></i> Date de création</th>
                                            <th><i class="fas fa-cog"></i> Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($existingBackups as $backup): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-<?= $backup['type'] === 'Base de données' ? 'database' : 'file-archive' ?>"></i>
                                                    <?= htmlspecialchars($backup['name']) ?>
                                                </td>
                                                <td>
                                                    <span class="backup-type <?= $backup['type'] === 'Base de données' ? 'database' : 'files' ?>">
                                                        <?= $backup['type'] ?>
                                                    </span>
                                                </td>
                                                <td><?= $backup['size'] ?></td>
                                                <td><?= $backup['date'] ?></td>
                                                <td>
                                                    <a href="backup_system.php?download=<?= urlencode($backup['name']) ?>" class="btn btn-sm btn-info">
                                                        <i class="fas fa-download"></i>
                                                        Télécharger
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="loading" id="loading">
                    <div class="spinner"></div>
                    <p>Création de la sauvegarde en cours...</p>
                </div>
            </div>
        </main>
    </div>

    <?php include('includes/footer.php'); ?>

    <script>
        // Afficher le loading lors de la soumission
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function() {
                document.getElementById('loading').style.display = 'block';
                document.querySelector('.backup-container').style.opacity = '0.5';
            });
        });

        // Animation des cartes
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.backup-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>