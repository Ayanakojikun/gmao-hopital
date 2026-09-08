<?php
// install_simple.php - Installation en 1 clic
$title = "Installation Simple - GMAO Hospitalière";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 800px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 { 
            color: #2c3e50; 
            margin-bottom: 20px; 
            text-align: center;
        }
        .result {
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            font-family: monospace;
            font-size: 14px;
            line-height: 1.6;
        }
        .success { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb;
        }
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb;
        }
        .btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            display: block;
            width: 100%;
            margin: 20px 0;
            text-align: center;
            text-decoration: none;
        }
        .btn:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .btn-success { background: #2ecc71; }
        .btn-success:hover { background: #27ae60; }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #2196f3;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th { background: #f8f9fa; }
        code {
            background: #f8f9fa;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            color: #d63384;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>⚡ Installation Simple - GMAO Hospitalière</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
            echo "<div class='result'>";
            echo "<h3>🔧 Début de l'installation...</h3>";
            
            try {
                // 1. Tester la connexion MySQL
                $pdo = new PDO('mysql:host=localhost;port=3306;charset=utf8mb4', 'root', '');
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                echo "<p style='color: green;'>✅ Connexion MySQL réussie</p>";
                
                // 2. Créer la base
                $pdo->exec("DROP DATABASE IF EXISTS gmao_hopital");
                echo "<p>🗑️ Ancienne base supprimée...</p>";
                
                $pdo->exec("CREATE DATABASE gmao_hopital CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                echo "<p style='color: green;'>✅ Base 'gmao_hopital' créée</p>";
                
                $pdo->exec("USE gmao_hopital");
                
                // 3. Créer les tables
                echo "<p>📋 Création des tables...</p>";
                
                // Table utilisateurs
                $pdo->exec("CREATE TABLE utilisateurs (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    username VARCHAR(50) UNIQUE NOT NULL,
                    mot_de_passe VARCHAR(255) NOT NULL,
                    nom VARCHAR(100) NOT NULL,
                    prenom VARCHAR(100) NOT NULL,
                    email VARCHAR(150) NOT NULL,
                    role VARCHAR(50) DEFAULT 'utilisateur',
                    service VARCHAR(100),
                    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
                echo "<p style='color: green;'>✅ Table 'utilisateurs' créée</p>";
                
                // Table équipements
                $pdo->exec("CREATE TABLE equipements (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    code VARCHAR(50) UNIQUE NOT NULL,
                    nom VARCHAR(150) NOT NULL,
                    marque VARCHAR(100),
                    modele VARCHAR(100),
                    numero_serie VARCHAR(100),
                    categorie VARCHAR(100),
                    service_id INT,
                    localisation VARCHAR(200),
                    date_acquisition DATE,
                    statut VARCHAR(50) DEFAULT 'actif',
                    observations TEXT,
                    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
                echo "<p style='color: green;'>✅ Table 'equipements' créée</p>";
                
                // Table interventions
                $pdo->exec("CREATE TABLE interventions (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    code VARCHAR(50) UNIQUE NOT NULL,
                    titre VARCHAR(200) NOT NULL,
                    description TEXT,
                    equipement_id INT,
                    technicien_id INT,
                    type VARCHAR(50),
                    priorite VARCHAR(50) DEFAULT 'moyenne',
                    statut VARCHAR(50) DEFAULT 'en_attente',
                    date_demande TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    date_debut DATETIME,
                    date_fin DATETIME,
                    actions_realisees TEXT
                )");
                echo "<p style='color: green;'>✅ Table 'interventions' créée</p>";
                
                // Table services
                $pdo->exec("CREATE TABLE services (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    nom VARCHAR(100) NOT NULL,
                    description TEXT,
                    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
                echo "<p style='color: green;'>✅ Table 'services' créée</p>";
                
                // Table alertes
                $pdo->exec("CREATE TABLE alertes (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    titre VARCHAR(200) NOT NULL,
                    message TEXT NOT NULL,
                    type VARCHAR(50),
                    statut VARCHAR(50) DEFAULT 'non_lu',
                    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )");
                echo "<p style='color: green;'>✅ Table 'alertes' créée</p>";
                
                // 4. Insérer les données de test
                echo "<p>📝 Insertion des données de test...</p>";
                
                // Hash pour "password123"
                $password_hash = password_hash('password123', PASSWORD_DEFAULT);
                
                // Services
                $pdo->exec("INSERT INTO services (nom, description) VALUES
                    ('Radiologie', 'Service de radiologie et imagerie médicale'),
                    ('Chirurgie', 'Blocs opératoires'),
                    ('Urgences', 'Service des urgences'),
                    ('Cardiologie', 'Unité de soins cardiologiques'),
                    ('Laboratoire', 'Laboratoire d''analyses médicales'),
                    ('Maternité', 'Service de maternité et gynécologie'),
                    ('Pédiatrie', 'Service de pédiatrie'),
                    ('Réanimation', 'Unité de soins intensifs')");
                echo "<p style='color: green;'>✅ Services insérés</p>";
                
                // Utilisateurs
                $pdo->exec("INSERT INTO utilisateurs (username, mot_de_passe, nom, prenom, email, role, service) VALUES
                    ('admin', '$password_hash', 'Alami', 'Mohammed', 'admin@hospital.ma', 'admin', 'Direction'),
                    ('technicien1', '$password_hash', 'Benali', 'Fatima', 'f.benali@hospital.ma', 'technicien', 'Maintenance'),
                    ('technicien2', '$password_hash', 'Tazi', 'Ahmed', 'a.tazi@hospital.ma', 'technicien', 'Maintenance'),
                    ('ingenieur1', '$password_hash', 'Fassi', 'Aicha', 'a.fassi@hospital.ma', 'ingenieur', 'Ingénierie'),
                    ('financier1', '$password_hash', 'Berrada', 'Khadija', 'k.berrada@hospital.ma', 'financier', 'Finance'),
                    ('medecin1', '$password_hash', 'Idrissi', 'Youssef', 'y.idrissi@hospital.ma', 'medecin', 'Chirurgie'),
                    ('infirmier1', '$password_hash', 'Lahlou', 'Zineb', 'z.lahlou@hospital.ma', 'infirmier', 'Urgences'),
                    ('responsable1', '$password_hash', 'Bennani', 'Omar', 'o.bennani@hospital.ma', 'responsable', 'Logistique')");
                echo "<p style='color: green;'>✅ Utilisateurs insérés</p>";
                
                // Équipements
                $pdo->exec("INSERT INTO equipements (code, nom, marque, modele, categorie, service_id, localisation, statut) VALUES
                    ('SCAN-001', 'Scanner IRM', 'Siemens', 'Magnetom Aera', 'Imagerie', 1, 'Salle IRM 1', 'actif'),
                    ('MONIT-001', 'Moniteur patient', 'Philips', 'IntelliVue MX800', 'Monitoring', 3, 'Urgences Box 1', 'actif'),
                    ('VENT-001', 'Ventilateur', 'Dräger', 'Evita V800', 'Réanimation', 2, 'Bloc opératoire', 'maintenance'),
                    ('CHIR-001', 'Table opératoire', 'Maquet', 'Alphamaxx', 'Chirurgie', 2, 'Bloc 2', 'actif'),
                    ('LAB-001', 'Analyseur biochimique', 'Roche', 'Cobas 8000', 'Laboratoire', 5, 'Laboratoire A', 'actif'),
                    ('ECHO-001', 'Échographe', 'GE Healthcare', 'Voluson E10', 'Imagerie', 6, 'Maternité', 'actif'),
                    ('DEFIB-001', 'Défibrillateur', 'Zoll', 'X Series', 'Urgences', 3, 'Urgences', 'actif')");
                echo "<p style='color: green;'>✅ Équipements insérés</p>";
                
                // Interventions
                $pdo->exec("INSERT INTO interventions (code, titre, equipement_id, technicien_id, priorite, statut, date_demande) VALUES
                    ('INT-001', 'Maintenance préventive IRM', 1, 2, 'moyenne', 'termine', '2024-01-15 09:00:00'),
                    ('INT-002', 'Réparation ventilateur', 3, 3, 'urgente', 'en_cours', '2024-01-18 11:30:00'),
                    ('INT-003', 'Calibration analyseur', 5, 2, 'haute', 'planifiee', '2024-01-20 10:00:00'),
                    ('INT-004', 'Maintenance échographe', 6, 2, 'moyenne', 'en_attente', '2024-01-22 14:00:00')");
                echo "<p style='color: green;'>✅ Interventions insérées</p>";
                
                // Alertes
                $pdo->exec("INSERT INTO alertes (titre, message, type, statut) VALUES
                    ('Maintenance en retard', 'La maintenance IRM est en retard', 'maintenance', 'non_lu'),
                    ('Stock bas', 'Pièces de rechange en stock bas', 'stock', 'non_lu')");
                echo "<p style='color: green;'>✅ Alertes insérées</p>";
                
                // 5. Créer le fichier de configuration
                $config_content = "<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'gmao_hopital');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Connexion PDO
try {
    \$dsn = \"mysql:host=\" . DB_HOST . \";port=\" . DB_PORT . \";dbname=\" . DB_NAME . \";charset=\" . DB_CHARSET;
    
    \$options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    \$pdo = new PDO(\$dsn, DB_USER, DB_PASS, \$options);
    return \$pdo;
    
} catch (PDOException \$e) {
    die(\"Erreur de connexion à la base de données: \" . \$e->getMessage());
}
?>";
                
                // Créer le dossier config s'il n'existe pas
                if (!file_exists('config')) {
                    mkdir('config', 0777, true);
                }
                
                file_put_contents('config/db.php', $config_content);
                echo "<p style='color: green;'>✅ Fichier de configuration créé</p>";
                
                // 6. Vérification finale
                echo "<hr>";
                echo "<h3>🎉 Installation terminée avec succès !</h3>";
                
                // Afficher le résumé
                $tables = ['utilisateurs', 'equipements', 'interventions', 'services', 'alertes'];
                
                echo "<table>";
                echo "<tr><th>Table</th><th>Nombre d'enregistrements</th></tr>";
                
                foreach ($tables as $table) {
                    $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
                    $count = $stmt->fetch()['count'];
                    echo "<tr><td>$table</td><td>$count</td></tr>";
                }
                
                echo "</table>";
                
                // Afficher les comptes
                echo "<h4>🔑 Comptes créés :</h4>";
                echo "<p><strong>Tous les comptes ont le mot de passe :</strong> <code>password123</code></p>";
                
                $stmt = $pdo->query("SELECT username, role, email FROM utilisateurs ORDER BY role");
                echo "<table>";
                echo "<tr><th>Username</th><th>Rôle</th><th>Email</th></tr>";
                
                while ($user = $stmt->fetch()) {
                    echo "<tr>";
                    echo "<td><strong>" . htmlspecialchars($user['username']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($user['role']) . "</td>";
                    echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
                
            } catch (Exception $e) {
                echo "<div class='error'>";
                echo "<h3>❌ Erreur lors de l'installation</h3>";
                echo "<p><strong>Message :</strong> " . $e->getMessage() . "</p>";
                echo "<p><strong>Solution :</strong></p>";
                echo "<ol>";
                echo "<li>Vérifiez que MySQL est démarré (WAMP/XAMPP/MAMP)</li>";
                echo "<li>Vérifiez les identifiants MySQL (root/root ou root/vide)</li>";
                echo "<li>Vérifiez que le port 3306 est ouvert</li>";
                echo "</ol>";
                echo "</div>";
            }
            
            echo "</div>";
            
            if (!isset($e)) {
                echo "<div class='info-box'>";
                echo "<h3>✅ Prêt à utiliser !</h3>";
                echo "<p>L'application est maintenant installée et prête à être utilisée.</p>";
                echo "</div>";
                
                echo "<a href='auth/login.php' class='btn btn-success'>";
                echo "➡️ Se connecter maintenant";
                echo "</a>";
            }
            
        } else {
            ?>
            <div class="info-box">
                <h3>⚠️ Attention !</h3>
                <p>Cette installation va :</p>
                <ol>
                    <li>Créer la base de données <code>gmao_hopital</code></li>
                    <li>Créer toutes les tables nécessaires</li>
                    <li>Insérer des données de test</li>
                    <li>Créer le fichier de configuration</li>
                    <li><strong>Supprimer toute base existante du même nom</strong></li>
                </ol>
                <p><strong>Configuration MySQL requise :</strong></p>
                <ul>
                    <li>Hôte : <code>localhost</code></li>
                    <li>Port : <code>3306</code></li>
                    <li>Utilisateur : <code>root</code></li>
                    <li>Mot de passe : <code>[vide]</code></li>
                </ul>
            </div>
            
            <form method="POST" action="">
                <button type="submit" name="install" class="btn btn-danger" 
                        onclick="return confirm('⚠️ Êtes-vous sûr de vouloir installer ? Cette action est irréversible.')">
                    🔧 Lancer l'installation complète
                </button>
            </form>
            
            <div style="text-align: center; margin-top: 30px;">
                <p><strong>Alternatives :</strong></p>
                <a href="install.php" class="btn">⚙️ Installation avancée</a>
                <a href="test_mysql.php" class="btn">🔍 Tester la connexion MySQL</a>
            </div>
            <?php
        }
        ?>
    </div>
</body>
</html>