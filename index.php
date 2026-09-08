<?php
// Redirection vers la page de login
header('Location: auth/login.php');
exit();

// Code original commenté pour debug
/*
require_once('auth/check_session.php');
require_once('includes/functions.php');

if (!checkPermission('admin')) {
    redirectWithMessage('dashboard/index.php', 'Accès non autorisé', 'error');
}
*/

require_once('config/db.php');
$pdo = require_once('config/db.php');

$title = 'Utilisateurs - GMAO Hospitalière';
$page_title = 'Utilisateurs';

// Récupérer tous les utilisateurs
try {
    $stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY role, nom, prenom");
    $utilisateurs = $stmt->fetchAll();
} catch (PDOException $e) {
    $utilisateurs = [];
    error_log("Erreur SQL utilisateurs: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <?php include('includes/header.php'); ?>
    
    <div class="container">
        <?php include('includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <h1>👥 Gestion des Utilisateurs</h1>
                
                <div class="actions-bar">
                    <?php if (checkPermission('admin')): ?>
                        <a href="ajouter.php" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Ajouter un utilisateur
                        </a>
                    <?php endif; ?>
                </div>
                
                <?php if (empty($utilisateurs)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Aucun utilisateur trouvé.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom complet</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Rôle</th>
                                    <th>Service</th>
                                    <th>Date création</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($utilisateurs as $utilisateur): 
                                    $role_emoji = getRoleEmoji($utilisateur['role']);
                                ?>
                                <tr>
                                    <td><?= $utilisateur['id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($utilisateur['username']) ?></td>
                                    <td><?= htmlspecialchars($utilisateur['email']) ?></td>
                                    <td>
                                        <span class="badge badge-role-<?= strtolower($utilisateur['role']) ?>">
                                            <?= $role_emoji ?> <?= htmlspecialchars($utilisateur['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($utilisateur['service'] ?? 'Non assigné') ?></td>
                                    <td><?= date('d/m/Y', strtotime($utilisateur['date_creation'])) ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <?php if (checkPermission('admin')): ?>
                                                <a href="modifier.php?id=<?= $utilisateur['id'] ?>" 
                                                   class="btn btn-warning btn-sm"
                                                   title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                
                <!-- Statistiques -->
                <div class="stats-grid mt-4">
                    <?php
                    // Compter les utilisateurs par rôle
                    $roles = $pdo->query("
                        SELECT role, COUNT(*) as count 
                        FROM utilisateurs 
                        GROUP BY role 
                        ORDER BY COUNT(*) DESC
                    ")->fetchAll();
                    ?>
                    
                    <?php foreach ($roles as $role): ?>
                    <div class="stat-card">
                        <div class="stat-icon"><?= getRoleEmoji($role['role']) ?></div>
                        <div class="stat-number"><?= $role['count'] ?></div>
                        <h3><?= htmlspecialchars($role['role']) ?></h3>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('includes/footer.php'); ?>
</body>
</html>