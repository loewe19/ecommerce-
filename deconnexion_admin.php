<?php
require_once 'config.php';

// Détruire seulement la session admin
unset($_SESSION['admin_id']);
unset($_SESSION['admin_nom']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);

// Rediriger vers la page d'accueil
header('Location: index.php');
exit;
?>