<?php
require_once 'config/database.php';

class Auth {
    
    /**
     * Vérifie les identifiants administrateur
     */
    public function verifyAdmin($email, $password) {
        $db = new Database();
        $conn = $db->getConnection();
        
        $query = "SELECT * FROM admins WHERE email = :email LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if($stmt->rowCount() == 1) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Ici, vous devriez vérifier le mot de passe hashé
            // Pour le moment, on fait une vérification simple
            if(password_verify($password, $admin['password_hash'])) {
                return $admin;
            }
        }
        return false;
    }
    
    /**
     * Récupère les infos admin par email
     */
    public function getAdminByEmail($email) {
        $db = new Database();
        $conn = $db->getConnection();
        
        $query = "SELECT * FROM admins WHERE email = :email LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if($stmt->rowCount() == 1) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return false;
    }
    
    /**
     * Met à jour les codes de secours
     */
    public function updateBackupCodes($email, $backupCodesJson) {
        $db = new Database();
        $conn = $db->getConnection();
        
        $query = "UPDATE admins SET backup_codes = :backup_codes WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':backup_codes', $backupCodesJson);
        $stmt->bindParam(':email', $email);
        
        return $stmt->execute();
    }
}
?>