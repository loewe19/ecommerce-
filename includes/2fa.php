<?php
// Inclure la librairie Google Authenticator
require_once 'PHPGangsta/GoogleAuthenticator.php';

class TwoFactorAuth {
    private $authenticator;
    
    public function __construct() {
        $this->authenticator = new PHPGangsta_GoogleAuthenticator();
    }
    
    /**
     * Génère un secret unique pour un administrateur
     */
    public function generateSecret($adminEmail) {
        $secret = $this->authenticator->createSecret();
        
        // Sauvegarder dans la base de données
        $db = new Database();
        $conn = $db->getConnection();
        
        $query = "UPDATE admins SET google_auth_secret = :secret WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':secret', $secret);
        $stmt->bindParam(':email', $adminEmail);
        
        if($stmt->execute()) {
            return $secret;
        }
        return false;
    }
    
    /**
     * Génère l'URL du QR Code pour Google Authenticator
     */
    public function getQRCode($adminEmail, $secret) {
        $appName = "Maison Harmonie Admin";
        return $this->authenticator->getQRCodeGoogleUrl($adminEmail, $secret, $appName);
    }
    
    /**
     * Vérifie si le code saisi est valide
     */
    public function verifyCode($secret, $code) {
        // Le 2 signifie une tolérance de 2 codes (60 secondes)
        return $this->authenticator->verifyCode($secret, $code, 2);
    }
    
    /**
     * Génère des codes de secours
     */
    public function generateBackupCodes() {
        $codes = [];
        for($i = 0; $i < 10; $i++) {
            // Génère des codes de 8 caractères hexadécimaux
            $codes[] = bin2hex(random_bytes(4));
        }
        return $codes;
    }
    
    /**
     * Vérifie un code de secours
     */
    public function verifyBackupCode($backupCodesJson, $enteredCode) {
        $backupCodes = json_decode($backupCodesJson, true);
        if(in_array(strtolower($enteredCode), $backupCodes)) {
            // Retirer le code utilisé
            $key = array_search(strtolower($enteredCode), $backupCodes);
            unset($backupCodes[$key]);
            return json_encode(array_values($backupCodes));
        }
        return false;
    }
}
?>