<?php
require_once('../auth/check_session.php');
$pdo = require_once('../config/db.php');

// Seuls les admins peuvent gérer les utilisateurs
if ($_SESSION['user_role'] !== 'admin') {
    header('Location: ../dashboard/index.php');
    exit();
}

$pageTitle = "Utilisateurs - GMAO Hospitalière";
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">👥 Gestion des Utilisateurs</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <a href="ajouter.php" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i> Ajouter un utilisateur
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">📋 Liste des Utilisateurs</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Nom complet</th>
                                    <th>Nom d'utilisateur</th>
                                    <th>Email</th>
                                    <th>Rôle</th>
                                    <th>Date création</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY nom, prenom");
                                
                                while ($user = $stmt->fetch()):
                                    $role_emojis = [
                                        'admin' => '👑', 'responsable' => '📋', 'ingenieur' => '⚙️', 
                                        'technicien' => '🔧', 'financier' => '💰', 'medecin' => '👨‍⚕️', 'infirmier' => '👩‍⚕️'
                                    ];
                                    $role_emoji = $role_emojis[$user['role']] ?? '👤';
                                ?>
                                <tr>
                                    <td><?= $user['id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></strong>
                                    </td>
                                    <td>
                                        <code><?= htmlspecialchars($user['username']) ?></code>
                                    </td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <span class="badge badge-role-<?= $user['role'] ?>">
                                            <?= $role_emoji ?> <?= htmlspecialchars($user['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= isset($user['date_creation']) ? date('d/m/Y', strtotime($user['date_creation'])) : 'N/A' ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="modifier.php?id=<?= $user['id'] ?>" 
                                               class="btn btn-outline-warning btn-sm" 
                                               title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $user_id): // Ne pas permettre de se supprimer soi-même ?>
                                            <a href="supprimer.php?id=<?= $user['id'] ?>" 
                                               class="btn btn-outline-danger btn-sm" 
                                               title="Supprimer"
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>