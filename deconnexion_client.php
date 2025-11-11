<?php
require_once 'config.php';

// Détruire seulement la session client
unset($_SESSION['client_id']);
unset($_SESSION['client_nom']);
unset($_SESSION['client_prenom']);
unset($_SESSION['client_email']);

// Rediriger vers la page d'accueil
header('Location: index.php');
exit;
?>