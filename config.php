<?php
// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuration de la base de données
$host = "localhost";
$user = "root";
$password = ""; 
$dbname = "maison_harmonie";

try {
    // Création de la connexion PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// Configuration du site
define('SITE_NAME', 'Maison Harmonie');
define('SITE_URL', 'http://localhost/maison_harmonie');

/**
 * Fonction de redirection
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Vérifier si le client est connecté
 */
function isClientLoggedIn() {
    return isset($_SESSION['client_id']) && !empty($_SESSION['client_id']);
}

/**
 * Vérifier si l'admin est connecté
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Vérifier les permissions admin
 */
function checkAdminAuth() {
    if (!isAdminLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect('connexion admin.php');
    }
}

/**
 * Vérifier les permissions client
 */
function checkClientAuth() {
    if (!isClientLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        redirect('connexion_client.php');
    }
}

/**
 * Vérifier si c'est un super admin
 */
function isSuperAdmin() {
    return isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin';
}

/**
 * Sécuriser les données utilisateur
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Formater la date en français
 */
function formatDateFR($date, $withTime = false) {
    $timestamp = strtotime($date);
    $format = $withTime ? 'd/m/Y à H:i' : 'd/m/Y';
    return date($format, $timestamp);
}

/**
 * Obtenir les statistiques du site
 */
function getSiteStats() {
    global $pdo;
    
    $stats = [
        'total_products' => 0,
        'total_orders' => 0,
        'total_clients' => 0,
        'total_admins' => 0
    ];
    
    try {
        // Compter les produits
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM produits");
        $stats['total_products'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        // Table peut ne pas exister
    }
    
    try {
        // Compter les commandes
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM commandes");
        $stats['total_orders'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        // Table peut ne pas exister
    }
    
    try {
        // Compter les clients
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM clients");
        $stats['total_clients'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        // Table peut ne pas exister
    }
    
    try {
        // Compter les administrateurs
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM administrateurs");
        $stats['total_admins'] = $stmt->fetch()['count'];
    } catch (Exception $e) {
        // Table peut ne pas exister
    }
    
    return $stats;
}

/**
 * Vérifier si une table existe
 */
function tableExists($tableName) {
    global $pdo;
    
    try {
        $result = $pdo->query("SELECT 1 FROM $tableName LIMIT 1");
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Hash un mot de passe
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Vérifier un mot de passe
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Obtenir les informations du client connecté
 */
function getClientInfo() {
    global $pdo;
    
    if (!isClientLoggedIn()) {
        return null;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
        $stmt->execute([$_SESSION['client_id']]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Déconnecter le client
 */
function logoutClient() {
    unset($_SESSION['client_id']);
    unset($_SESSION['client_nom']);
    unset($_SESSION['client_prenom']);
    unset($_SESSION['client_email']);
    session_destroy();
}

/**
 * Déconnecter l'admin
 */
function logoutAdmin() {
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_nom']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_role']);
    session_destroy();
}

// Configuration du fuseau horaire
date_default_timezone_set('Europe/Paris');

// Headers de sécurité
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
}

// Désactiver l'affichage des erreurs en production
if (!isset($_SERVER['HTTP_HOST']) || $_SERVER['HTTP_HOST'] != 'localhost') {
    ini_set('display_errors', 0);
}

define('OPENAI_API_KEY', 'sk-f8746ab3f81249fcbfc2607f9885a028');
?>