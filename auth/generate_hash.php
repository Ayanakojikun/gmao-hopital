<?php
// Générer un hash pour les mots de passe de test
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>🔐 Génération de Hash</h2>";
echo "<p><strong>Mot de passe :</strong> $password</p>";
echo "<p><strong>Hash généré :</strong> $hash</p>";
echo "<p><strong>Test de vérification :</strong> " . (password_verify($password, $hash) ? '✅ OK' : '❌ FAIL') . "</p>";

// Hashes pour les comptes de test
echo "<hr><h3>Hashes pour la base de données :</h3>";
echo "<pre>";
echo "admin: " . password_hash('password123', PASSWORD_DEFAULT) . "\n";
echo "technicien1: " . password_hash('password123', PASSWORD_DEFAULT) . "\n";
echo "medecin1: " . password_hash('password123', PASSWORD_DEFAULT) . "\n";
echo "</pre>";
?>