<?php
require_once 'config.php';
checkAdminAuth();

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($client) {
        header('Content-Type: application/json');
        echo json_encode($client);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Client non trouvé']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'ID manquant']);
}
?>