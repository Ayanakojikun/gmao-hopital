<?php
require_once('auth/check_session.php');

// Vérifier que l'utilisateur est admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard/index.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=gmao_hopital;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔧 Correction des Contraintes de Clés Étrangères</h2>";
    
    // Vérifier les contraintes existantes
    echo "<h3>📋 Vérification des contraintes actuelles</h3>";
    
    $stmt = $pdo->query("
        SELECT 
            CONSTRAINT_NAME,
            TABLE_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME,
            DELETE_RULE,
            UPDATE_RULE
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE REFERENCED_TABLE_SCHEMA = 'gmao_hopital' 
        AND TABLE_NAME = 'interventions'
        AND COLUMN_NAME = 'equipement_id'
    ");
    
    $constraints = $stmt->fetchAll();
    
    if (empty($constraints)) {
        echo "<p style='color: orange;'>⚠️ Aucune contrainte de clé étrangère trouvée pour equipement_id</p>";
        
        // Ajouter la contrainte manquante
        echo "<p>➕ Ajout de la contrainte ON DELETE CASCADE...</p>";
        
        $pdo->exec("
            ALTER TABLE interventions 
            ADD CONSTRAINT fk_interventions_equipement 
            FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE CASCADE
        ");
        
        echo "<p style='color: green;'>✅ Contrainte ajoutée avec succès !</p>";
        
    } else {
        foreach ($constraints as $constraint) {
            echo "<p>📌 Contrainte trouvée: {$constraint['CONSTRAINT_NAME']}</p>";
            echo "<p>   - Règle de suppression: {$constraint['DELETE_RULE']}</p>";
            echo "<p>   - Règle de mise à jour: {$constraint['UPDATE_RULE']}</p>";
            
            if ($constraint['DELETE_RULE'] !== 'CASCADE') {
                echo "<p style='color: orange;'>⚠️ La règle de suppression n'est pas CASCADE</p>";
                
                // Supprimer l'ancienne contrainte
                echo "<p>🗑️ Suppression de l'ancienne contrainte...</p>";
                $pdo->exec("ALTER TABLE interventions DROP FOREIGN KEY {$constraint['CONSTRAINT_NAME']}");
                
                // Ajouter la nouvelle contrainte avec CASCADE
                echo "<p>➕ Ajout de la nouvelle contrainte avec CASCADE...</p>";
                $pdo->exec("
                    ALTER TABLE interventions 
                    ADD CONSTRAINT fk_interventions_equipement 
                    FOREIGN KEY (equipement_id) REFERENCES equipements(id) ON DELETE CASCADE
                ");
                
                echo "<p style='color: green;'>✅ Contrainte corrigée avec succès !</p>";
            } else {
                echo "<p style='color: green;'>✅ La contrainte CASCADE est déjà correctement configurée !</p>";
            }
        }
    }
    
    // Vérifier aussi la contrainte pour technicien_id
    echo "<h3>📋 Vérification de la contrainte technicien_id</h3>";
    
    $stmt = $pdo->query("
        SELECT 
            CONSTRAINT_NAME,
            DELETE_RULE
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE REFERENCED_TABLE_SCHEMA = 'gmao_hopital' 
        AND TABLE_NAME = 'interventions'
        AND COLUMN_NAME = 'technicien_id'
    ");
    
    $tech_constraints = $stmt->fetchAll();
    
    if (empty($tech_constraints)) {
        echo "<p style='color: orange;'>⚠️ Aucune contrainte trouvée pour technicien_id</p>";
        
        $pdo->exec("
            ALTER TABLE interventions 
            ADD CONSTRAINT fk_interventions_technicien 
            FOREIGN KEY (technicien_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
        ");
        
        echo "<p style='color: green;'>✅ Contrainte technicien_id ajoutée !</p>";
    } else {
        echo "<p style='color: green;'>✅ Contrainte technicien_id existe déjà</p>";
    }
    
    echo "<h3>🧪 Test de la suppression en cascade</h3>";
    echo "<p>Pour tester, vous pouvez maintenant :</p>";
    echo "<ol>";
    echo "<li>Créer un équipement de test</li>";
    echo "<li>Créer une intervention pour cet équipement</li>";
    echo "<li>Supprimer l'équipement</li>";
    echo "<li>Vérifier que l'intervention a été automatiquement supprimée</li>";
    echo "</ol>";
    
    echo "<p><a href='dashboard/index.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Retour au Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . $e->getMessage() . "</p>";
}
?>