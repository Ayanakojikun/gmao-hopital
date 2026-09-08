<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
require_once('../includes/validation.php');
$pdo = require_once('../config/db.php');

// Seuls les admins peuvent modifier des utilisateurs
if ($_SESSION['user_role'] !== 'admin') {
    redirectWithMessage('index.php', 'Accès non autorisé', 'error');
}

$title = 'Modifier un utilisateur - GMAO Hospitalière';
$page_title = 'Modifier un utilisateur';

$user_id = $_GET['id'] ?? '';
$error = '';
$success = '';

if (empty($user_id) || !is_numeric($user_id)) {
    redirectWithMessage('index.php', 'ID utilisateur invalide', 'error');
}

// Récupérer l'utilisateur à modifier
try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_to_edit = $stmt->fetch();
    
    if (!$user_to_edit) {
        redirectWithMessage('index.php', 'Utilisateur non trouvé', 'error');
    }
} catch (Exception $e) {
    redirectWithMessage('index.php', 'Erreur lors de la récupération de l\'utilisateur', 'error');
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $nouveau_password = trim($_POST['nouveau_password'] ?? '');
    
    $errors = [];
    
    // Validation
    if (empty($username)) {
        $errors[] = "Le nom d'utilisateur est requis";
    }
    
    if (empty($nom)) {
        $errors[] = "Le nom est requis";
    }
    
    if (empty($prenom)) {
        $errors[] = "Le prénom est requis";
    }
    
    if (empty($email) || !isValidMoroccanEmail($email)) {
        $errors[] = "Email marocain valide requis (se terminant par .ma)";
    }
    
    if (empty($role)) {
        $errors[] = "Le rôle est requis";
    }
    
    // Vérifier l'unicité du username et email (sauf pour l'utilisateur actuel)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $user_id]);
            if ($stmt->fetch()) {
                $errors[] = "Ce nom d'utilisateur ou cet email existe déjà";
            }
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la vérification";
        }
    }
    
    // Si pas d'erreurs, mettre à jour l'utilisateur
    if (empty($errors)) {
        try {
            if (!empty($nouveau_password)) {
                // Mettre à jour avec nouveau mot de passe
                $password_hash = password_hash($nouveau_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE utilisateurs 
                    SET username = ?, nom = ?, prenom = ?, email = ?, role = ?, mot_de_passe = ?
                    WHERE id = ?
                ");
                $stmt->execute([$username, $nom, $prenom, $email, $role, $password_hash, $user_id]);
            } else {
                // Mettre à jour sans changer le mot de passe
                $stmt = $pdo->prepare("
                    UPDATE utilisateurs 
                    SET username = ?, nom = ?, prenom = ?, email = ?, role = ?
                    WHERE id = ?
                ");
                $stmt->execute([$username, $nom, $prenom, $email, $role, $user_id]);
            }
            
            $success = "Utilisateur modifié avec succès";
            
            // Recharger les données de l'utilisateur
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_to_edit = $stmt->fetch();
            
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification : " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="../public/css/style.css">
</head>
<body>
    <?php include('../includes/header.php'); ?>
    
    <div class="container">
        <?php include('../includes/sidebar.php'); ?>
        
        <main class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>✏️ Modifier l'utilisateur</h1>
                    <div class="header-actions">
                        <a href="index.php" class="btn btn-secondary">← Retour à la liste</a>
                    </div>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-error">
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <?= $success ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-container">
                    <form method="POST" class="form-grid">
                        <div class="form-section">
                            <h3>👤 Informations personnelles</h3>
                            
                            <div class="form-group">
                                <label for="username">Nom d'utilisateur *</label>
                                <input type="text" name="username" id="username" class="form-control" 
                                       value="<?= htmlspecialchars($user_to_edit['username']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="prenom">Prénom *</label>
                                <input type="text" name="prenom" id="prenom" class="form-control" 
                                       value="<?= htmlspecialchars($user_to_edit['prenom']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="nom">Nom *</label>
                                <input type="text" name="nom" id="nom" class="form-control" 
                                       value="<?= htmlspecialchars($user_to_edit['nom']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?= htmlspecialchars($user_to_edit['email']) ?>" required>
                                <small class="form-help">Doit se terminer par .ma (format marocain)</small>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>🔐 Sécurité et rôle</h3>
                            
                            <div class="form-group">
                                <label for="role">Rôle *</label>
                                <select name="role" id="role" class="form-control" required>
                                    <option value="">Sélectionner un rôle</option>
                                    <option value="admin" <?= $user_to_edit['role'] == 'admin' ? 'selected' : '' ?>>
                                        👑 Administrateur
                                    </option>
                                    <option value="responsable" <?= $user_to_edit['role'] == 'responsable' ? 'selected' : '' ?>>
                                        📋 Responsable
                                    </option>
                                    <option value="ingenieur" <?= $user_to_edit['role'] == 'ingenieur' ? 'selected' : '' ?>>
                                        ⚙️ Ingénieur
                                    </option>
                                    <option value="technicien" <?= $user_to_edit['role'] == 'technicien' ? 'selected' : '' ?>>
                                        🔧 Technicien
                                    </option>
                                    <option value="financier" <?= $user_to_edit['role'] == 'financier' ? 'selected' : '' ?>>
                                        💰 Financier
                                    </option>
                                    <option value="medecin" <?= $user_to_edit['role'] == 'medecin' ? 'selected' : '' ?>>
                                        👨‍⚕️ Médecin
                                    </option>
                                    <option value="infirmier" <?= $user_to_edit['role'] == 'infirmier' ? 'selected' : '' ?>>
                                        👩‍⚕️ Infirmier
                                    </option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="nouveau_password">Nouveau mot de passe</label>
                                <input type="password" name="nouveau_password" id="nouveau_password" class="form-control">
                                <small class="form-help">Laissez vide pour conserver le mot de passe actuel</small>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Modifier l'utilisateur
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Annuler
                            </a>
                        </div>
                    </form>
                </div>
                
                <div class="info-box">
                    <h4>ℹ️ Informations importantes</h4>
                    <ul>
                        <li>Seuls les administrateurs peuvent modifier les utilisateurs</li>
                        <li>Le nom d'utilisateur et l'email doivent être uniques</li>
                        <li>Les emails doivent être au format marocain (.ma)</li>
                        <li>Laissez le mot de passe vide pour le conserver</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>