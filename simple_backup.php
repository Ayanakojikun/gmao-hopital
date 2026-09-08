<?php
require_once('auth/check_session.php');
require_once('includes/functions.php');

// Vérifier que l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard/index.php');
    exit();
}

$title = 'Sauvegarde Simple - GMAO Hospitalière';
$message = '';
$error = '';

// Traitement de la sauvegarde de base de données
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['backup_db'])) {
    try {
        // Créer le dossier de sauvegarde s'il n'existe pas
        $backupDir = 'backups';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        // Connexion à la base de données
        $pdo = new PDO("mysql:host=localhost;dbname=gmao_hopital;charset=utf8", "root", "");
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
        $message = "✅ Sauvegarde créée avec succès !<br>";
        $message .= "📁 Fichier : " . basename($backupFile) . "<br>";
        $message .= "📊 Tables : " . count($tables) . "<br>";
        $message .= "💾 Taille : {$fileSize} KB";
        
    } catch (Exception $e) {
        $error = "❌ Erreur : " . $e->getMessage();
    }
}

// Lister les sauvegardes existantes
$existingBackups = [];
if (is_dir('backups')) {
    $files = scandir('backups');
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && strpos($file, '.sql') !== false) {
            $filePath = 'backups/' . $file;
            $existingBackups[] = [
                'name' => $file,
                'size' => round(filesize($filePath) / 1024, 2) . ' KB',
                'date' => date('Y-m-d H:i:s', filemtime($filePath))
            ];
        }
    }
    
    // Trier par date (plus récent en premier)
    usort($existingBackups, function($a, $b) {
        return strcmp($b['date'], $a['date']);
    });
}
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
        .simple-backup {
            max-width: 800px;
            margin: 0 auto;
        }

        .backup-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }

        .backup-card i {
            font-size: 4rem;
            color: #3498db;
            margin-bottom: 20px;
        }

        .backup-card h2 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .backup-card p {
            color: #6c757d;
            margin-bottom: 25px;
        }

        .btn-backup-large {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-backup-large:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.3);
        }

        .backup-list {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .backup-list h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .backup-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .backup-item:hover {
            background: #f8f9fa;
            border-color: #3498db;
        }

        .backup-info {
            flex: 1;
        }

        .backup-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .backup-details {
            font-size: 0.9rem;
            color: #6c757d;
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
    </style>
</head>
<body>
    <?php include('includes/header.php'); ?>
    
    <div class="container">
        <?php include('includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1><i class="fas fa-download"></i> Sauvegarde Simple</h1>
                </div>

                <div class="simple-backup">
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

                    <!-- Sauvegarde de base de données -->
                    <div class="backup-card">
                        <i class="fas fa-database"></i>
                        <h2>Sauvegarde de la Base de Données</h2>
                        <p>Créer une sauvegarde complète de toutes les données de l'application GMAO</p>
                        
                        <form method="POST">
                            <button type="submit" name="backup_db" class="btn-backup-large">
                                <i class="fas fa-download"></i>
                                Créer la Sauvegarde
                            </button>
                        </form>
                    </div>

                    <!-- Liste des sauvegardes -->
                    <?php if (!empty($existingBackups)): ?>
                        <div class="backup-list">
                            <h3>
                                <i class="fas fa-history"></i>
                                Sauvegardes Disponibles
                            </h3>
                            
                            <?php foreach ($existingBackups as $backup): ?>
                                <div class="backup-item">
                                    <div class="backup-info">
                                        <div class="backup-name">
                                            <i class="fas fa-file-code"></i>
                                            <?= htmlspecialchars($backup['name']) ?>
                                        </div>
                                        <div class="backup-details">
                                            📅 <?= $backup['date'] ?> • 💾 <?= $backup['size'] ?>
                                        </div>
                                    </div>
                                    <div>
                                        <a href="backups/<?= $backup['name'] ?>" class="btn btn-sm btn-info" download>
                                            <i class="fas fa-download"></i>
                                            Télécharger
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Instructions -->
                    <div class="backup-card">
                        <i class="fas fa-info-circle"></i>
                        <h2>Instructions</h2>
                        <div style="text-align: left; max-width: 600px; margin: 0 auto;">
                            <p><strong>📋 Cette sauvegarde inclut :</strong></p>
                            <ul style="margin: 15px 0; padding-left: 30px;">
                                <li>Tous les utilisateurs et leurs paramètres</li>
                                <li>Tous les équipements médicaux</li>
                                <li>Toutes les interventions de maintenance</li>
                                <li>La structure complète de la base de données</li>
                            </ul>
                            
                            <p><strong>💡 Pour restaurer :</strong></p>
                            <ol style="margin: 15px 0; padding-left: 30px;">
                                <li>Téléchargez le fichier .sql</li>
                                <li>Importez-le dans phpMyAdmin ou MySQL</li>
                                <li>Ou utilisez la commande : <code>mysql -u root -p gmao_hopital < fichier.sql</code></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include('includes/footer.php'); ?>

    <script>
        // Animation d'apparition
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.backup-card, .backup-list');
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