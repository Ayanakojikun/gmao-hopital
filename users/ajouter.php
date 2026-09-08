<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
$pdo = require_once('../config/db.php');

// Seuls les admins peuvent ajouter des utilisateurs
if ($_SESSION['user_role'] !== 'admin') {
    redirectWithMessage('index.php', 'Accès non autorisé', 'error');
}

$title = 'Ajouter un utilisateur - GMAO Hospitalière';
$error = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Validation simple
    if (empty($username)) $errors[] = "Le nom d'utilisateur est obligatoire";
    if (empty($nom)) $errors[] = "Le nom est obligatoire";
    if (empty($prenom)) $errors[] = "Le prénom est obligatoire";
    if (empty($email)) $errors[] = "L'email est obligatoire";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format d'email invalide";
    if (!str_ends_with($email, '.ma')) $errors[] = "L'email doit se terminer par .ma";
    if (empty($role)) $errors[] = "Le rôle est obligatoire";
    if (empty($password)) $errors[] = "Le mot de passe est obligatoire";
    if (strlen($password) < 6) $errors[] = "Le mot de passe doit contenir au moins 6 caractères";
    if ($password !== $confirm_password) $errors[] = "Les mots de passe ne correspondent pas";
    
    if (empty($errors)) {
        try {
            // Vérifier si le username ou email existe déjà
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $error = "Ce nom d'utilisateur ou cet email existe déjà";
            } else {
                // Insérer l'utilisateur
                $sql = "INSERT INTO utilisateurs (username, mot_de_passe, nom, prenom, email, role, date_creation) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    $nom,
                    $prenom,
                    $email,
                    $role
                ]);
                
                $success = "Utilisateur créé avec succès !";
                // Réinitialiser le formulaire
                $_POST = [];
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la création : " . $e->getMessage();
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
                    <h1>👤 Ajouter un utilisateur</h1>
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
                                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                                <small class="form-help">Utilisé pour la connexion</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="prenom">Prénom *</label>
                                <input type="text" name="prenom" id="prenom" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="nom">Nom *</label>
                                <input type="text" name="nom" id="nom" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" name="email" id="email" class="form-control" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                <small class="form-help">Doit se terminer par .ma (format marocain)</small>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>🔐 Sécurité et rôle</h3>
                            
                            <div class="form-group">
                                <label for="role">Rôle *</label>
                                <select name="role" id="role" class="form-control" required>
                                    <option value="">Sélectionner un rôle</option>
                                    <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                                        👑 Administrateur
                                    </option>
                                    <option value="responsable" <?= ($_POST['role'] ?? '') === 'responsable' ? 'selected' : '' ?>>
                                        📋 Responsable
                                    </option>
                                    <option value="ingenieur" <?= ($_POST['role'] ?? '') === 'ingenieur' ? 'selected' : '' ?>>
                                        ⚙️ Ingénieur
                                    </option>
                                    <option value="technicien" <?= ($_POST['role'] ?? '') === 'technicien' ? 'selected' : '' ?>>
                                        🔧 Technicien
                                    </option>
                                    <option value="financier" <?= ($_POST['role'] ?? '') === 'financier' ? 'selected' : '' ?>>
                                        💰 Financier
                                    </option>
                                    <option value="medecin" <?= ($_POST['role'] ?? '') === 'medecin' ? 'selected' : '' ?>>
                                        👨‍⚕️ Médecin
                                    </option>
                                    <option value="infirmier" <?= ($_POST['role'] ?? '') === 'infirmier' ? 'selected' : '' ?>>
                                        👩‍⚕️ Infirmier
                                    </option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="password">Mot de passe *</label>
                                <input type="password" name="password" id="password" class="form-control" required>
                                <small class="form-help">Minimum 6 caractères</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirmer le mot de passe *</label>
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Créer l'utilisateur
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
                        <li>Seuls les administrateurs peuvent créer des utilisateurs</li>
                        <li>Le nom d'utilisateur et l'email doivent être uniques</li>
                        <li>Les emails doivent être au format marocain (.ma)</li>
                        <li>Le mot de passe doit contenir au moins 6 caractères</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>
    
    <?php include('../includes/footer.php'); ?>
</body>
</html>