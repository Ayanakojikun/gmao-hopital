<?php
// Déterminer le menu selon le rôle
$menu_items = [];

// Récupérer le thème de l'utilisateur (simple, sans DB supplémentaire)
$current_theme = $_SESSION['theme'] ?? 'light';

if (isset($user_id)) {
    switch (strtolower($user_role)) {
        case 'admin':
            $menu_items = [
                ['url' => '../dashboard/index.php', 'icon' => '📊', 'label' => 'Tableau de bord'],
                ['url' => '../equipements/index.php', 'icon' => '🩺', 'label' => 'Équipements'],
                ['url' => '../interventions/index.php', 'icon' => '🔧', 'label' => 'Interventions'],
                ['url' => '../users/index.php', 'icon' => '👥', 'label' => 'Utilisateurs'],
                ['url' => '../dashboard/statistiques.php', 'icon' => '📈', 'label' => 'Statistiques'],
                ['url' => '../dashboard/alertes.php', 'icon' => '🚨', 'label' => 'Alertes'],
                ['url' => '../users/diagrammes.php', 'icon' => '📋', 'label' => 'Diagrammes UML'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres'],
                ['url' => '../users/debug.php', 'icon' => '🐛', 'label' => 'Débogage']
            ];
            break;
        case 'responsable':
            $menu_items = [
                ['url' => '../dashboard/index.php', 'icon' => '📊', 'label' => 'Tableau de bord'],
                ['url' => '../equipements/index.php', 'icon' => '🩺', 'label' => 'Équipements'],
                ['url' => '../interventions/index.php', 'icon' => '🔧', 'label' => 'Interventions'],
                ['url' => '../dashboard/statistiques.php', 'icon' => '📈', 'label' => 'Statistiques'],
                ['url' => '../dashboard/alertes.php', 'icon' => '🚨', 'label' => 'Alertes'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres']
            ];
            break;
        case 'ingenieur':
            $menu_items = [
                ['url' => '../dashboard/index.php', 'icon' => '📊', 'label' => 'Tableau de bord'],
                ['url' => '../equipements/index.php', 'icon' => '🩺', 'label' => 'Équipements'],
                ['url' => '../interventions/index.php', 'icon' => '🔧', 'label' => 'Interventions'],
                ['url' => '../dashboard/statistiques.php', 'icon' => '📈', 'label' => 'Statistiques'],
                ['url' => '../dashboard/alertes.php', 'icon' => '🚨', 'label' => 'Alertes'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres']
            ];
            break;
        case 'technicien':
            $menu_items = [
                ['url' => '../dashboard/index.php', 'icon' => '📊', 'label' => 'Tableau de bord'],
                ['url' => '../equipements/index.php', 'icon' => '🩺', 'label' => 'Équipements'],
                ['url' => '../interventions/index.php', 'icon' => '🔧', 'label' => 'Interventions'],
                ['url' => '../dashboard/alertes.php', 'icon' => '🚨', 'label' => 'Alertes'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres']
            ];
            break;
        case 'financier':
            $menu_items = [
                ['url' => '../dashboard/statistiques.php', 'icon' => '📈', 'label' => 'Statistiques'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres']
            ];
            break;
        case 'medecin':
        case 'infirmier':
            $menu_items = [
                ['url' => '../dashboard/index.php', 'icon' => '📊', 'label' => 'Tableau de bord'],
                ['url' => '../equipements/index.php', 'icon' => '🩺', 'label' => 'Équipements'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres']
            ];
            break;
        default:
            $menu_items = [
                ['url' => '../dashboard/index.php', 'icon' => '📊', 'label' => 'Tableau de bord'],
                ['url' => '../users/parametres.php', 'icon' => '⚙️', 'label' => 'Paramètres']
            ];
    }
}
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? htmlspecialchars($title) : 'GMAO Hospitalière' ?></title>
    <link rel="stylesheet" href="../public/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../public/css/simple-theme.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../public/css/layout-fix.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../public/css/force-order.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../public/css/spacing-fix.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <h1>🏥 GMAO Hospitalière</h1>
            <p class="subtitle">Système de Gestion de Maintenance</p>
        </div>
        
        <div class="header-right">
            <?php if (isset($user_id)): ?>
                <div class="user-info">
                    <span class="user-name">
                        <i class="fas fa-user"></i>
                        <?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?>
                    </span>
                    <span class="user-role badge badge-role-<?= strtolower($user_role) ?>">
                        <?php
                        $role_emojis = [
                            'admin' => '👑', 'responsable' => '📋', 'ingenieur' => '⚙️', 
                            'technicien' => '🔧', 'financier' => '💰', 'medecin' => '👨‍⚕️', 'infirmier' => '👩‍⚕️'
                        ];
                        echo ($role_emojis[$user_role] ?? '👤') . ' ' . htmlspecialchars($user_role);
                        ?>
                    </span>
                    <a href="../auth/logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            <?php else: ?>
                <a href="../auth/login.php" class="btn-login">Connexion</a>
            <?php endif; ?>
        </div>
    </header>