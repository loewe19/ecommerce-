<?php
// api-chatbot.php - Version ultra-simplifiée et fiable
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Répondre immédiatement aux requêtes OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Seulement accepter POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Lire les données
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['messages'])) {
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Clé API - REMPLACEZ PAR VOTRE CLÉ RÉELLE
$api_key = 'sk-votre-cle-api-reelle-ici';

try {
    $response = callOpenAI($input['messages'], $api_key);
    echo $response;
} catch (Exception $e) {
    // En cas d'erreur, retourner une réponse de secours
    echo json_encode([
        'choices' => [
            [
                'message' => [
                    'content' => 'Je suis actuellement en maintenance technique. 😊 En attendant, je peux vous dire que nous avons une livraison offerte dès 79€ et des promotions en cours ! Que souhaitez-vous savoir ?'
                ]
            ]
        ]
    ]);
}

function callOpenAI($messages, $api_key) {
    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => $messages,
        'max_tokens' => 300,
        'temperature' => 0.7
    ];

    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://api.openai.com/v1/chat/completions',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $api_key,
            'Content-Type: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code !== 200) {
        throw new Exception('API error: ' . $http_code);
    }

    return $response;
}
?>