<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

$title = 'Paramètres - GMAO Hospitalière';
$success = '';
$error = '';

// Récupérer les informations de l'utilisateur actuel
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Vérifier si la colonne theme_preference existe et l'ajouter si nécessaire
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'theme_preference'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE utilisateurs ADD COLUMN theme_preference VARCHAR(10) DEFAULT 'light'");
        $pdo->exec("UPDATE utilisateurs SET theme_preference = 'light' WHERE theme_preference IS NULL");
        // Recharger les données utilisateur
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
} catch (Exception $e) {
    // Si erreur, utiliser valeur par défaut
    if (!isset($user['theme_preference'])) {
        $user['theme_preference'] = 'light';
    }
}

// Définir le thème en session
$_SESSION['theme'] = $user['theme_preference'] ?? 'light';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $new_username = trim($_POST['username'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Vérifier le mot de passe actuel
        if (!password_verify($current_password, $user['mot_de_passe'])) {
            $error = "Mot de passe actuel incorrect";
        } else {
            // Vérifier l'unicité du nom d'utilisateur
            if ($new_username !== $user['username']) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE username = ? AND id != ?");
                $stmt->execute([$new_username, $_SESSION['user_id']]);
                if ($stmt->fetchColumn() > 0) {
                    $error = "Ce nom d'utilisateur existe déjà. Veuillez en choisir un autre.";
                }
            }
            
            if (empty($error)) {
                // Préparer les données à mettre à jour
                $updates = [];
                $params = [];
                
                // Nom d'utilisateur
                if ($new_username !== $user['username']) {
                    $updates[] = "username = ?";
                    $params[] = $new_username;
                    $_SESSION['username'] = $new_username;
                }
                
                // Mot de passe
                if (!empty($new_password)) {
                    if ($new_password !== $confirm_password) {
                        $error = "Les nouveaux mots de passe ne correspondent pas";
                    } elseif (strlen($new_password) < 6) {
                        $error = "Le nouveau mot de passe doit contenir au moins 6 caractères";
                    } else {
                        $updates[] = "mot_de_passe = ?";
                        $params[] = password_hash($new_password, PASSWORD_DEFAULT);
                    }
                }
                
                if (empty($error) && !empty($updates)) {
                    $params[] = $_SESSION['user_id'];
                    $sql = "UPDATE utilisateurs SET " . implode(', ', $updates) . " WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    
                    if ($stmt->execute($params)) {
                        $success = "Profil mis à jour avec succès";
                        // Recharger les données utilisateur
                        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $user = $stmt->fetch();
                    } else {
                        $error = "Erreur lors de la mise à jour";
                    }
                } elseif (empty($updates)) {
                    $error = "Aucune modification détectée";
                }
            }
        }
    }
    
    if ($action === 'update_theme') {
        $theme = $_POST['theme'] ?? 'light';
        
        try {
            // Sauvegarder le thème dans la base de données
            $stmt = $pdo->prepare("UPDATE utilisateurs SET theme_preference = ? WHERE id = ?");
            $stmt->execute([$theme, $_SESSION['user_id']]);
            
            $_SESSION['theme'] = $theme;
            $success = "Thème mis à jour avec succès";
            
            // Recharger les données utilisateur
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
        } catch (Exception $e) {
            $error = "Erreur lors de la mise à jour du thème : " . $e->getMessage();
        }
    }
}

// Récupérer le thème actuel
$current_theme = $_SESSION['theme'] ?? 'light';
?>

<!DOCTYPE html>
<html lang="fr" data-theme="<?= $current_theme ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="../public/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Styles pour le changement de thème */
        :root {
            --bg-primary: #f5f7fa;
            --bg-secondary: #ffffff;
            --text-primary: #2c3e50;
            --text-secondary: #6c757d;
            --border-color: #dee2e6;
            --shadow: rgba(0,0,0,0.1);
        }

        [data-theme="dark"] {
            --bg-primary: #1a1a1a;
            --bg-secondary: #2d2d2d;
            --text-primary: #e0e0e0;
            --text-secondary: #a0a0a0;
            --border-color: #444;
            --shadow: rgba(0,0,0,0.3);
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .settings-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .settings-section {
            background: var(--bg-secondary);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px var(--shadow);
            border: 1px solid var(--border-color);
        }

        .settings-section h2 {
            color: var(--text-primary);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #3498db;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .settings-section h2 i {
            color: #3498db;
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            background: var(--bg-secondary);
            color: var(--text-primary);
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
            outline: none;
        }

        .theme-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 15px;
        }

        .theme-option {
            position: relative;
            cursor: pointer;
        }

        .theme-option input[type="radio"] {
            position: absolute;
            opacity: 0;
        }

        .theme-card {
            border: 3px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            background: var(--bg-secondary);
        }

        .theme-option input[type="radio"]:checked + .theme-card {
            border-color: #3498db;
            background: rgba(52, 152, 219, 0.1);
        }

        .theme-preview {
            width: 100%;
            height: 80px;
            border-radius: 8px;
            margin-bottom: 15px;
            position: relative;
            overflow: hidden;
        }

        .theme-preview.light {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .theme-preview.dark {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
        }

        .theme-preview::after {
            content: '';
            position: absolute;
            top: 10px;
            left: 10px;
            right: 10px;
            height: 20px;
            background: rgba(52, 152, 219, 0.3);
            border-radius: 4px;
        }

        .theme-name {
            font-weight: 600;
            color: var(--text-primary);
        }

        .theme-description {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-top: 5px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }

        .security-info {
            background: rgba(52, 152, 219, 0.1);
            border: 1px solid rgba(52, 152, 219, 0.3);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .security-info i {
            color: #3498db;
            margin-right: 10px;
        }

        .password-strength {
            margin-top: 10px;
        }

        .strength-bar {
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
            margin-top: 5px;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: #e74c3c; width: 25%; }
        .strength-fair { background: #f39c12; width: 50%; }
        .strength-good { background: #f1c40f; width: 75%; }
        .strength-strong { background: #27ae60; width: 100%; }

        .user-info-card {
            background: rgba(46, 204, 113, 0.1);
            border: 1px solid rgba(46, 204, 113, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .user-info-card h3 {
            color: #27ae60;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 5px;
        }

        .info-value {
            font-weight: 600;
            color: var(--text-primary);
        }

        @media (max-width: 768px) {
            .theme-selector {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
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
                    <h1><i class="fas fa-cog"></i> Paramètres du compte</h1>
                </div>

                <div class="settings-container">
                    <?php if (!empty($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?= htmlspecialchars($success) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Informations utilisateur -->
                    <div class="user-info-card">
                        <h3>
                            <i class="fas fa-user-circle"></i>
                            Informations du compte
                        </h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">Nom complet</span>
                                <span class="info-value"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Rôle</span>
                                <span class="info-value">
                                    <?= getRoleEmoji($user['role']) ?> <?= ucfirst($user['role']) ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Dernière connexion</span>
                                <span class="info-value">
                                    <?= isset($user['derniere_connexion']) && $user['derniere_connexion'] ? date('d/m/Y H:i', strtotime($user['derniere_connexion'])) : 'Jamais' ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Paramètres de sécurité -->
                    <div class="settings-section">
                        <h2>
                            <i class="fas fa-shield-alt"></i>
                            Sécurité du compte
                        </h2>

                        <div class="security-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Sécurité :</strong> Votre nom d'utilisateur doit être unique dans le système. 
                            Si quelqu'un d'autre a déjà choisi le même identifiant, vous devrez en choisir un autre.
                        </div>

                        <form method="POST" action="" id="profileForm">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="form-group">
                                <label for="username">
                                    <i class="fas fa-user"></i>
                                    Nom d'utilisateur
                                </label>
                                <input type="text" 
                                       id="username" 
                                       name="username" 
                                       class="form-control" 
                                       value="<?= htmlspecialchars($user['username']) ?>"
                                       required
                                       minlength="3"
                                       maxlength="50"
                                       pattern="[a-zA-Z0-9._-]+"
                                       title="Seuls les lettres, chiffres, points, tirets et underscores sont autorisés">
                                <small class="form-text">
                                    Minimum 3 caractères. Seuls les lettres, chiffres, points, tirets et underscores sont autorisés.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="current_password">
                                    <i class="fas fa-lock"></i>
                                    Mot de passe actuel
                                </label>
                                <input type="password" 
                                       id="current_password" 
                                       name="current_password" 
                                       class="form-control" 
                                       required
                                       placeholder="Entrez votre mot de passe actuel">
                            </div>

                            <div class="form-group">
                                <label for="new_password">
                                    <i class="fas fa-key"></i>
                                    Nouveau mot de passe (optionnel)
                                </label>
                                <input type="password" 
                                       id="new_password" 
                                       name="new_password" 
                                       class="form-control" 
                                       minlength="6"
                                       placeholder="Laissez vide pour conserver le mot de passe actuel">
                                <div class="password-strength" id="passwordStrength" style="display: none;">
                                    <small id="strengthText">Force du mot de passe</small>
                                    <div class="strength-bar">
                                        <div class="strength-fill" id="strengthBar"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">
                                    <i class="fas fa-key"></i>
                                    Confirmer le nouveau mot de passe
                                </label>
                                <input type="password" 
                                       id="confirm_password" 
                                       name="confirm_password" 
                                       class="form-control" 
                                       placeholder="Confirmez votre nouveau mot de passe">
                            </div>

                            <div class="btn-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Mettre à jour le profil
                                </button>
                                <a href="../dashboard/index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Retour au tableau de bord
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Paramètres d'apparence -->
                    <div class="settings-section">
                        <h2>
                            <i class="fas fa-palette"></i>
                            Apparence
                        </h2>

                        <form method="POST" action="" id="themeForm">
                            <input type="hidden" name="action" value="update_theme">
                            
                            <div class="form-group">
                                <label>Choisissez votre thème préféré</label>
                                <div class="theme-selector">
                                    <div class="theme-option">
                                        <input type="radio" 
                                               id="theme_light" 
                                               name="theme" 
                                               value="light" 
                                               <?= $current_theme === 'light' ? 'checked' : '' ?>>
                                        <label for="theme_light" class="theme-card">
                                            <div class="theme-preview light"></div>
                                            <div class="theme-name">Mode Clair</div>
                                            <div class="theme-description">Interface claire et lumineuse</div>
                                        </label>
                                    </div>
                                    
                                    <div class="theme-option">
                                        <input type="radio" 
                                               id="theme_dark" 
                                               name="theme" 
                                               value="dark" 
                                               <?= $current_theme === 'dark' ? 'checked' : '' ?>>
                                        <label for="theme_dark" class="theme-card">
                                            <div class="theme-preview dark"></div>
                                            <div class="theme-name">Mode Sombre</div>
                                            <div class="theme-description">Interface sombre pour les yeux</div>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="btn-group">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-paint-brush"></i>
                                    Appliquer le thème
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php include('../includes/footer.php'); ?>

    <script>
        // Vérification de la force du mot de passe
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
            if (password.length === 0) {
                strengthDiv.style.display = 'none';
                return;
            }
            
            strengthDiv.style.display = 'block';
            
            let strength = 0;
            let text = '';
            
            // Critères de force
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            // Définir la classe et le texte
            strengthBar.className = 'strength-fill';
            switch (strength) {
                case 0:
                case 1:
                    strengthBar.classList.add('strength-weak');
                    text = 'Très faible';
                    break;
                case 2:
                    strengthBar.classList.add('strength-fair');
                    text = 'Faible';
                    break;
                case 3:
                    strengthBar.classList.add('strength-good');
                    text = 'Moyen';
                    break;
                case 4:
                case 5:
                    strengthBar.classList.add('strength-strong');
                    text = 'Fort';
                    break;
            }
            
            strengthText.textContent = `Force du mot de passe: ${text}`;
        });

        // Vérification de la correspondance des mots de passe
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword && confirmPassword) {
                if (newPassword === confirmPassword) {
                    this.style.borderColor = '#27ae60';
                } else {
                    this.style.borderColor = '#e74c3c';
                }
            }
        });

        // Changement de thème en temps réel
        document.querySelectorAll('input[name="theme"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.documentElement.setAttribute('data-theme', this.value);
            });
        });

        // Validation du nom d'utilisateur
        document.getElementById('username').addEventListener('input', function() {
            const username = this.value;
            const pattern = /^[a-zA-Z0-9._-]+$/;
            
            if (username && !pattern.test(username)) {
                this.style.borderColor = '#e74c3c';
            } else {
                this.style.borderColor = '#27ae60';
            }
        });
    </script>
</body>
</html>