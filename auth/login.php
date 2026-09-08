<?php
session_start();

// Forcer la suppression de toutes les données de session liées à l'autocomplétion
if (!isset($_SESSION['autocomplete_cleared'])) {
    // Nettoyer les headers pour empêcher la mise en cache
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('X-Accel-Expires: 0');
    
    $_SESSION['autocomplete_cleared'] = true;
}

// Si déjà connecté, rediriger
if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard/index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = "Veuillez remplir tous les champs";
    } else {
        try {
            $pdo = require_once('../config/db.php');
            
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['mot_de_passe'])) {
                // Créer session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_service'] = $user['service'] ?? '';
                $_SESSION['login_time'] = time();
                
                // Rediriger
                header('Location: ../dashboard/index.php');
                exit();
            } else {
                $error = "Identifiants incorrects";
            }
        } catch (Exception $e) {
            $error = "Erreur système : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="autocomplete" content="off">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion - GMAO Hospitalière</title>
    <link rel="stylesheet" href="../public/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            overflow: hidden;
            position: relative;
        }

        /* Animation de particules médicales */
        .medical-particles {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }

        .particle {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            font-size: 20px;
            animation: float 15s infinite linear;
        }

        @keyframes float {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }

        /* Arrière-plan avec motif médical */
        .medical-background {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.3) 0%, transparent 50%);
            z-index: 1;
        }

        /* Container principal */
        .login-wrapper {
            position: relative;
            z-index: 10;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            max-width: 1200px;
            width: 100%;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 600px;
            animation: slideInUp 1s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Section gauche - Visuel hospitalier */
        .hospital-visual {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            padding: 40px;
            overflow: hidden;
        }

        .hospital-visual::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="medical" patternUnits="userSpaceOnUse" width="20" height="20"><rect width="20" height="20" fill="none"/><path d="M10 2v16M2 10h16" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23medical)"/></svg>');
            animation: drift 20s infinite linear;
        }

        @keyframes drift {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-20px, -20px) rotate(360deg); }
        }

        .hospital-logo {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .hospital-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-align: center;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }

        .hospital-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            text-align: center;
            margin-bottom: 30px;
        }

        .hospital-features {
            list-style: none;
            padding: 0;
        }

        .hospital-features li {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1.1rem;
            animation: fadeInLeft 1s ease-out;
        }

        .hospital-features li:nth-child(2) { animation-delay: 0.2s; }
        .hospital-features li:nth-child(3) { animation-delay: 0.4s; }
        .hospital-features li:nth-child(4) { animation-delay: 0.6s; }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .hospital-features i {
            margin-right: 15px;
            font-size: 1.3rem;
            color: #3498db;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Section droite - Formulaire */
        .login-section {
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .login-header h2 {
            color: #2c3e50;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .login-header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .login-form {
            width: 100%;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 1rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .form-group input {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .btn-login {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            border: none;
            padding: 18px 30px;
            border-radius: 12px;
            width: 100%;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(52, 152, 219, 0.3);
        }

        .alert-error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .alert-error i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        /* Informations système */
        .system-info {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 25px;
            border-radius: 15px;
            margin-top: 30px;
            border-left: 4px solid #3498db;
        }

        .system-info h4 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
        }

        .system-info h4 i {
            margin-right: 10px;
            color: #3498db;
        }

        .role-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            font-size: 0.9rem;
        }

        .role-item {
            display: flex;
            align-items: center;
            padding: 8px;
            background: white;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        .role-item i {
            margin-right: 8px;
            width: 20px;
            text-align: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
                max-width: 450px;
            }

            .hospital-visual {
                padding: 30px 20px;
                min-height: 300px;
            }

            .hospital-title {
                font-size: 2rem;
            }

            .hospital-features {
                display: none;
            }

            .login-section {
                padding: 40px 30px;
            }

            .login-header h2 {
                font-size: 1.8rem;
            }
        }

        /* Animation de chargement */
        .loading {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Désactiver complètement l'autocomplétion */
        input[type="text"],
        input[type="password"] {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px var(--bg-secondary) inset !important;
            -webkit-text-fill-color: var(--text-primary) !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        /* Masquer les suggestions du navigateur */
        input::-webkit-credentials-auto-fill-button {
            display: none !important;
        }

        input::-webkit-contacts-auto-fill-button {
            display: none !important;
        }

        input::-webkit-strong-password-auto-fill-button {
            display: none !important;
        }

        /* Styles pour masquer les listes de suggestions */
        datalist {
            display: none !important;
        }

        /* Masquer les popups d'autocomplétion */
        input[autocomplete="off"]::-webkit-contacts-auto-fill-button,
        input[autocomplete="off"]::-webkit-credentials-auto-fill-button {
            visibility: hidden;
            display: none !important;
            pointer-events: none;
            height: 0;
            width: 0;
            margin: 0;
        }

        /* Masquer agressivement toutes les suggestions */
        input::-webkit-list-button {
            display: none !important;
        }

        input::-webkit-calendar-picker-indicator {
            display: none !important;
        }

        /* Masquer les suggestions de Chrome */
        input[type="text"]::-webkit-textfield-decoration-container {
            display: none !important;
        }

        /* Forcer la suppression des suggestions */
        .no-suggestions {
            position: relative;
        }

        .no-suggestions::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            height: 200px;
            background: transparent;
            z-index: 9999;
            pointer-events: none;
        }

        /* Masquer toutes les listes de suggestions possibles */
        datalist,
        [role="listbox"],
        .autocomplete-suggestions,
        .pac-container,
        [class*="autocomplete"],
        [class*="suggestion"],
        [class*="dropdown"],
        [id*="suggestion"],
        [id*="autocomplete"],
        .ui-autocomplete,
        .tt-menu,
        .typeahead,
        .awesomplete,
        .select2-dropdown {
            display: none !important;
            visibility: hidden !important;
            opacity: 0 !important;
            height: 0 !important;
            width: 0 !important;
            overflow: hidden !important;
            position: absolute !important;
            left: -9999px !important;
            top: -9999px !important;
        }

        /* Masquer les suggestions spécifiques aux navigateurs */
        input:-webkit-autofill-strong-password-viewable {
            display: none !important;
        }

        input::-webkit-strong-password-auto-fill-button {
            display: none !important;
        }

        /* Masquer les popups de gestionnaires de mots de passe */
        [data-lastpass-icon-root],
        [data-dashlane-root],
        [data-bitwarden-watching],
        .onepassword-extension-icon,
        ._1PasswordExtensionIcon {
            display: none !important;
            visibility: hidden !important;
        }
    </style>
</head>
<body>
    <!-- Particules médicales animées -->
    <div class="medical-particles" id="particles"></div>
    
    <!-- Arrière-plan médical -->
    <div class="medical-background"></div>

    <div class="login-wrapper">
        <div class="login-container">
            <!-- Section visuelle hospitalière -->
            <div class="hospital-visual">
                <div class="hospital-logo">🏥</div>
                <h1 class="hospital-title">GMAO Hospitalière</h1>
                <p class="hospital-subtitle">Système de Gestion de Maintenance Assistée par Ordinateur</p>
                
                <ul class="hospital-features">
                    <li>
                        <i class="fas fa-stethoscope"></i>
                        Gestion des équipements médicaux
                    </li>
                    <li>
                        <i class="fas fa-tools"></i>
                        Suivi des interventions de maintenance
                    </li>
                    <li>
                        <i class="fas fa-chart-line"></i>
                        Analyses et statistiques avancées
                    </li>
                    <li>
                        <i class="fas fa-shield-alt"></i>
                        Sécurité et traçabilité complète
                    </li>
                </ul>
            </div>

            <!-- Section formulaire -->
            <div class="login-section">
                <div class="login-header">
                    <h2>Connexion Sécurisée</h2>
                    <p>Accédez à votre espace de travail</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert-error">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="login-form" id="loginForm" autocomplete="off" novalidate>
                    <!-- Champs cachés pour tromper l'autocomplétion -->
                    <input type="text" style="display:none" autocomplete="username">
                    <input type="password" style="display:none" autocomplete="current-password">
                    
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur ou email</label>
                        <div class="input-wrapper">
                            <i class="fas fa-user"></i>
                            <input type="text" 
                                   id="username" 
                                   name="username" 
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                                   required 
                                   autofocus
                                   autocomplete="nope"
                                   autocapitalize="off"
                                   autocorrect="off"
                                   spellcheck="false"
                                   data-lpignore="true"
                                   data-form-type="other"
                                   data-1p-ignore="true"
                                   data-bwignore="true"
                                   data-dashlane-rid=""
                                   data-lastpass-ignore="true"
                                   readonly
                                   onfocus="this.removeAttribute('readonly'); this.setAttribute('autocomplete', 'off');"
                                   placeholder="Entrez votre identifiant">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock"></i>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required
                                   autocomplete="nope"
                                   autocapitalize="off"
                                   autocorrect="off"
                                   spellcheck="false"
                                   data-lpignore="true"
                                   data-form-type="other"
                                   data-1p-ignore="true"
                                   data-bwignore="true"
                                   data-dashlane-rid=""
                                   data-lastpass-ignore="true"
                                   readonly
                                   onfocus="this.removeAttribute('readonly'); this.setAttribute('autocomplete', 'off');"
                                   placeholder="Entrez votre mot de passe">
                        </div>
                    </div>

                    <button type="submit" class="btn-login" id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i>
                        Se connecter
                        <div class="loading">
                            <div class="spinner"></div>
                        </div>
                    </button>
                </form>


            </div>
        </div>
    </div>

    <script>
        // Désactiver complètement l'autocomplétion et les suggestions
        document.addEventListener('DOMContentLoaded', function() {
            // Supprimer immédiatement toutes les suggestions existantes
            function removeSuggestions() {
                const selectors = [
                    'datalist',
                    '[role="listbox"]',
                    '.autocomplete-suggestions',
                    '.pac-container',
                    '[class*="autocomplete"]',
                    '[class*="suggestion"]',
                    '[class*="dropdown"]',
                    '[id*="suggestion"]',
                    '[id*="autocomplete"]',
                    '.ui-autocomplete',
                    '.tt-menu',
                    '.typeahead',
                    '.awesomplete',
                    '.select2-dropdown',
                    '[data-lastpass-icon-root]',
                    '[data-dashlane-root]',
                    '[data-bitwarden-watching]',
                    '.onepassword-extension-icon',
                    '._1PasswordExtensionIcon'
                ];
                
                selectors.forEach(selector => {
                    document.querySelectorAll(selector).forEach(element => {
                        element.remove();
                    });
                });
            }

            // Solution ultra-agressive : recréer les champs sans historique
            function recreateInputsWithoutHistory() {
                const usernameInput = document.getElementById('username');
                const passwordInput = document.getElementById('password');
                
                if (usernameInput) {
                    const newUsername = document.createElement('input');
                    newUsername.type = 'text';
                    newUsername.id = 'username';
                    newUsername.name = 'username';
                    newUsername.required = true;
                    newUsername.placeholder = 'Entrez votre identifiant';
                    newUsername.value = '<?= htmlspecialchars($_POST['username'] ?? '') ?>';
                    
                    // Attributs anti-autocomplétion ultra-agressifs
                    const antiAutocompleteAttrs = {
                        'autocomplete': 'nope',
                        'autocapitalize': 'off',
                        'autocorrect': 'off',
                        'spellcheck': 'false',
                        'data-lpignore': 'true',
                        'data-form-type': 'other',
                        'data-1p-ignore': 'true',
                        'data-bwignore': 'true',
                        'data-dashlane-rid': '',
                        'data-lastpass-ignore': 'true',
                        'data-bitwarden-watching': 'false',
                        'readonly': 'readonly'
                    };
                    
                    Object.entries(antiAutocompleteAttrs).forEach(([key, value]) => {
                        newUsername.setAttribute(key, value);
                    });
                    
                    // Styles
                    newUsername.style.cssText = `
                        width: 100%;
                        padding: 15px 15px 15px 50px;
                        border: 2px solid #ecf0f1;
                        border-radius: 12px;
                        font-size: 1rem;
                        background: #f8f9fa;
                        transition: all 0.3s ease;
                        -webkit-appearance: none;
                        -moz-appearance: none;
                        appearance: none;
                    `;
                    
                    // Événements ultra-sécurisés
                    newUsername.addEventListener('focus', function() {
                        this.removeAttribute('readonly');
                        this.setAttribute('autocomplete', 'off');
                        this.style.borderColor = '#3498db';
                        this.style.background = 'white';
                        this.style.boxShadow = '0 0 0 3px rgba(52, 152, 219, 0.1)';
                        
                        // Supprimer toutes les suggestions immédiatement et en continu
                        removeSuggestions();
                        const interval = setInterval(removeSuggestions, 10);
                        setTimeout(() => clearInterval(interval), 1000);
                    });
                    
                    newUsername.addEventListener('blur', function() {
                        this.style.borderColor = '#ecf0f1';
                        this.style.background = '#f8f9fa';
                        this.style.boxShadow = 'none';
                    });
                    
                    newUsername.addEventListener('input', function() {
                        // Supprimer les suggestions en temps réel
                        removeSuggestions();
                    });
                    
                    newUsername.addEventListener('keydown', function(e) {
                        // Bloquer les touches de navigation des suggestions
                        if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Tab') {
                            removeSuggestions();
                        }
                    });
                    
                    // Remplacer l'ancien input
                    usernameInput.parentNode.replaceChild(newUsername, usernameInput);
                }
                
                if (passwordInput) {
                    const newPassword = document.createElement('input');
                    newPassword.type = 'password';
                    newPassword.id = 'password';
                    newPassword.name = 'password';
                    newPassword.required = true;
                    newPassword.placeholder = 'Entrez votre mot de passe';
                    
                    // Attributs anti-autocomplétion ultra-agressifs
                    const antiAutocompleteAttrs = {
                        'autocomplete': 'nope',
                        'autocapitalize': 'off',
                        'autocorrect': 'off',
                        'spellcheck': 'false',
                        'data-lpignore': 'true',
                        'data-form-type': 'other',
                        'data-1p-ignore': 'true',
                        'data-bwignore': 'true',
                        'data-dashlane-rid': '',
                        'data-lastpass-ignore': 'true',
                        'data-bitwarden-watching': 'false',
                        'readonly': 'readonly'
                    };
                    
                    Object.entries(antiAutocompleteAttrs).forEach(([key, value]) => {
                        newPassword.setAttribute(key, value);
                    });
                    
                    // Styles
                    newPassword.style.cssText = `
                        width: 100%;
                        padding: 15px 15px 15px 50px;
                        border: 2px solid #ecf0f1;
                        border-radius: 12px;
                        font-size: 1rem;
                        background: #f8f9fa;
                        transition: all 0.3s ease;
                        -webkit-appearance: none;
                        -moz-appearance: none;
                        appearance: none;
                    `;
                    
                    // Événements ultra-sécurisés
                    newPassword.addEventListener('focus', function() {
                        this.removeAttribute('readonly');
                        this.setAttribute('autocomplete', 'off');
                        this.style.borderColor = '#3498db';
                        this.style.background = 'white';
                        this.style.boxShadow = '0 0 0 3px rgba(52, 152, 219, 0.1)';
                        
                        // Supprimer toutes les suggestions immédiatement et en continu
                        removeSuggestions();
                        const interval = setInterval(removeSuggestions, 10);
                        setTimeout(() => clearInterval(interval), 1000);
                    });
                    
                    newPassword.addEventListener('blur', function() {
                        this.style.borderColor = '#ecf0f1';
                        this.style.background = '#f8f9fa';
                        this.style.boxShadow = 'none';
                    });
                    
                    newPassword.addEventListener('input', function() {
                        // Supprimer les suggestions en temps réel
                        removeSuggestions();
                    });
                    
                    newPassword.addEventListener('keydown', function(e) {
                        // Bloquer les touches de navigation des suggestions
                        if (e.key === 'ArrowDown' || e.key === 'ArrowUp' || e.key === 'Tab') {
                            removeSuggestions();
                        }
                    });
                    
                    // Remplacer l'ancien input
                    passwordInput.parentNode.replaceChild(newPassword, passwordInput);
                }
            }

            // Supprimer les suggestions avant de recréer les champs
            removeSuggestions();
            
            // Recréer les champs
            recreateInputsWithoutHistory();

            // Observer les mutations DOM pour supprimer les suggestions en continu
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) {
                            // Vérifier si c'est une suggestion
                            const suggestionSelectors = [
                                'datalist',
                                '[role="listbox"]',
                                '.autocomplete-suggestions',
                                '.pac-container',
                                '[class*="autocomplete"]',
                                '[class*="suggestion"]',
                                '[class*="dropdown"]',
                                '[id*="suggestion"]',
                                '[id*="autocomplete"]',
                                '.ui-autocomplete',
                                '.tt-menu',
                                '.typeahead',
                                '.awesomplete',
                                '.select2-dropdown'
                            ];
                            
                            suggestionSelectors.forEach(selector => {
                                if (node.matches && node.matches(selector)) {
                                    node.remove();
                                }
                                if (node.querySelectorAll) {
                                    node.querySelectorAll(selector).forEach(s => s.remove());
                                }
                            });
                        }
                    });
                });
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true
            });

            // Supprimer périodiquement toutes les suggestions (ultra-agressif)
            setInterval(removeSuggestions, 25);

            // Désactiver les raccourcis clavier des gestionnaires de mots de passe
            document.addEventListener('keydown', function(e) {
                // Ctrl+Shift+L (LastPass), Ctrl+\ (1Password), etc.
                if ((e.ctrlKey && e.shiftKey && e.key === 'L') ||
                    (e.ctrlKey && e.key === '\\') ||
                    (e.ctrlKey && e.shiftKey && e.key === 'X')) {
                    e.preventDefault();
                    e.stopPropagation();
                    removeSuggestions();
                }
            });

            // Focus sur le premier champ après recréation
            setTimeout(() => {
                const newUsernameInput = document.getElementById('username');
                if (newUsernameInput) {
                    newUsernameInput.focus();
                }
            }, 100);

            // Nettoyage final après chargement complet
            window.addEventListener('load', function() {
                setTimeout(removeSuggestions, 500);
                setTimeout(removeSuggestions, 1000);
                setTimeout(removeSuggestions, 2000);
            });
        });
                        if (node.nodeType === 1) {
                            if (node.tagName === 'DATALIST' || 
                                (node.classList && node.classList.contains('autocomplete-suggestions')) ||
                                node.getAttribute('role') === 'listbox') {
                                node.remove();
                            }
                            
                            const suggestions = node.querySelectorAll && node.querySelectorAll('datalist, [role="listbox"], .autocomplete-suggestions');
                            if (suggestions) {
                                suggestions.forEach(s => s.remove());
                            }
                        }
                    });
                });
            });

            observer.observe(document.body, {
                childList: true,
                subtree: true
            });

            // Supprimer périodiquement toutes les suggestions
            setInterval(() => {
                document.querySelectorAll('datalist, [role="listbox"], .autocomplete-suggestions, .pac-container, [class*="autocomplete"], [class*="suggestion"]').forEach(s => {
                    s.remove();
                });
            }, 50);

            // Focus sur le premier champ après recréation
            setTimeout(() => {
                const newUsernameInput = document.getElementById('username');
                if (newUsernameInput) {
                    newUsernameInput.focus();
                }
            }, 100);
        });

        // Animation des particules médicales
        function createMedicalParticles() {
            const particles = document.getElementById('particles');
            const icons = ['🩺', '💊', '🏥', '⚕️', '🔬', '💉', '🩹', '🫀', '🧬', '🦠'];
            
            setInterval(() => {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.innerHTML = icons[Math.floor(Math.random() * icons.length)];
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDuration = (Math.random() * 10 + 10) + 's';
                particle.style.fontSize = (Math.random() * 20 + 15) + 'px';
                
                particles.appendChild(particle);
                
                setTimeout(() => {
                    particle.remove();
                }, 15000);
            }, 2000);
        }

        // Animation du formulaire
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            const loading = btn.querySelector('.loading');
            
            btn.style.position = 'relative';
            loading.style.display = 'block';
            btn.disabled = true;
            
            // Simuler un délai de connexion
            setTimeout(() => {
                // Le formulaire sera soumis normalement
            }, 500);
        });

        // Effet de focus sur les inputs
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Démarrer les animations
        createMedicalParticles();

        // Animation d'apparition progressive des éléments
        window.addEventListener('load', function() {
            const elements = document.querySelectorAll('.form-group, .system-info');
            elements.forEach((el, index) => {
                setTimeout(() => {
                    el.style.opacity = '0';
                    el.style.transform = 'translateY(20px)';
                    el.style.transition = 'all 0.5s ease';
                    
                    setTimeout(() => {
                        el.style.opacity = '1';
                        el.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 200);
            });
        });

        // Forcer la suppression de l'autocomplétion après le chargement
        window.addEventListener('load', function() {
            setTimeout(() => {
                // Supprimer tous les attributs d'autocomplétion ajoutés par le navigateur
                document.querySelectorAll('input').forEach(input => {
                    input.removeAttribute('data-lpignore');
                    input.setAttribute('data-lpignore', 'true');
                    input.setAttribute('autocomplete', 'new-password'); // Trick pour les mots de passe
                });
            }, 1000);
        });
    </script>
</body>
</html>