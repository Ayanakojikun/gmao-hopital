<?php
session_start();

// Rediriger si non connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Expiration après 30 minutes d'inactivité
$last = $_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? time();
if (time() - $last > 1800) {
    session_unset();
    session_destroy();
    header('Location: login.php?expired=1');
    exit();
}

$_SESSION['last_activity'] = time();

// Variables utilisateur pour les pages
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['user_role'] ?? 'utilisateur';
$user_nom = $_SESSION['user_nom'] ?? '';
$user_prenom = $_SESSION['user_prenom'] ?? '';
?>