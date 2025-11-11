<?php
session_start();
require_once '../includes/2fa.php';

if(!isset($_SESSION['pending_admin'])) {
    header("Location: connexion_admin.php");
    exit();
}

$admin = $_SESSION['pending_admin'];

if($_POST && isset($_POST['twofa_code'])) {
    $twoFA = new TwoFactorAuth();
    $code = $_POST['twofa_code'];
    
    // Vérifier le code 2FA
    if($twoFA->verifyCode($admin['google_auth_secret'], $code)) {
        // Connexion réussie
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_id'] = $admin['id'];
        unset($_SESSION['pending_admin']);
        
        header("Location: dashboard.php");
        exit();
    } else {
        header("Location: enter-2fa.php?error=Code invalide. Veuillez réessayer.");
        exit();
    }
} else {
    header("Location: enter-2fa.php");
    exit();
}
?>