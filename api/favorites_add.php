<?php
/**
 * API Endpoint para adicionar favoritos
 * Método: POST
 * Parâmetros:
 *   - device_id: ID do dispositivo (MAC address)
 *   - content_id: ID do conteúdo (stream_id para live, series_id, etc)
 *   - content_type: Tipo do conteúdo (live, vod, series)
 *   - metadata: Dados adicionais (nome, logo, etc) - opcional
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include(__DIR__ . '/../includes/functions.php');

// Função para responder em JSON
function respond($success, $message = '', $data = null) {
    $response = [
        'status' => $success ? 'success' : 'error',
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    echo json_encode($response);
    exit();
}

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Method not allowed. Use POST');
}

// Obter dados do POST (suporta tanto form-data quanto JSON)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Validar campos obrigatórios
$device_id = isset($input['device_id']) ? trim($input['device_id']) : '';
$content_id = isset($input['content_id']) ? trim($input['content_id']) : '';
$content_type = isset($input['content_type']) ? trim($input['content_type']) : 'vod';

if (empty($device_id)) {
    respond(false, 'device_id is required');
}

if (empty($content_id)) {
    respond(false, 'content_id is required');
}

// Sanitizar dados
$device_id = SQLite3::escapeString($device_id);
$content_id = SQLite3::escapeString($content_id);
$content_type = SQLite3::escapeString($content_type);

// Tipos válidos
$valid_types = ['live', 'vod', 'series', 'movie', 'channel'];
if (!in_array($content_type, $valid_types)) {
    $content_type = 'vod';
}

// Preparar metadata se fornecido
$metadata = null;
if (isset($input['metadata']) && !empty($input['metadata'])) {
    if (is_string($input['metadata'])) {
        $metadata = $input['metadata'];
    } else {
        $metadata = json_encode($input['metadata']);
    }
}

try {
    // Verificar se já existe
    $existing = $db->select(
        'favorites', 
        '*', 
        'device_id = :device AND content_id = :content AND content_type = :type',
        '',
        [
            ':device' => $device_id,
            ':content' => $content_id,
            ':type' => $content_type
        ]
    );
    
    if (!empty($existing)) {
        // Atualizar metadata se fornecido
        if ($metadata !== null) {
            $db->update(
                'favorites',
                ['metadata' => $metadata],
                'id = :id',
                [':id' => $existing[0]['id']]
            );
            respond(true, 'Favorite already exists, metadata updated', ['id' => $existing[0]['id']]);
        } else {
            respond(true, 'Favorite already exists', ['id' => $existing[0]['id']]);
        }
    }
    
    // Adicionar novo favorito
    $data = [
        'device_id' => $device_id,
        'content_id' => $content_id,
        'content_type' => $content_type,
        'metadata' => $metadata,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    $result = $db->insert('favorites', $data);
    
    if ($result) {
        respond(true, 'Favorite added successfully', [
            'device_id' => $device_id,
            'content_id' => $content_id,
            'content_type' => $content_type
        ]);
    } else {
        respond(false, 'Failed to add favorite');
    }
    
} catch (Exception $e) {
    respond(false, 'Database error: ' . $e->getMessage());
}
?>