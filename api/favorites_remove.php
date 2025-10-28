<?php
/**
 * API Endpoint para remover favoritos
 * Método: POST ou DELETE
 * Parâmetros:
 *   - device_id: ID do dispositivo (MAC address)
 *   - content_id: ID do conteúdo para remover
 *   - content_type: Tipo do conteúdo (opcional)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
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

// Aceitar POST ou DELETE
if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'DELETE'])) {
    respond(false, 'Method not allowed. Use POST or DELETE');
}

// Obter dados (suporta form-data, JSON, e query params para DELETE)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        $input = $_GET;
    } else {
        $input = $_POST;
    }
}

// Validar campos obrigatórios
$device_id = isset($input['device_id']) ? trim($input['device_id']) : '';
$content_id = isset($input['content_id']) ? trim($input['content_id']) : '';
$content_type = isset($input['content_type']) ? trim($input['content_type']) : '';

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

try {
    // Construir a query WHERE
    $where = 'device_id = :device AND content_id = :content';
    $params = [
        ':device' => $device_id,
        ':content' => $content_id
    ];
    
    // Adicionar tipo se especificado
    if (!empty($content_type)) {
        $where .= ' AND content_type = :type';
        $params[':type'] = $content_type;
    }
    
    // Verificar se existe
    $existing = $db->select('favorites', '*', $where, '', $params);
    
    if (empty($existing)) {
        respond(false, 'Favorite not found');
    }
    
    // Remover favorito
    // Como SQLiteWrapper não tem método delete, vamos usar query direta
    $dbPath = '../api/.db.db';
    $conn = new SQLite3($dbPath);
    
    $query = "DELETE FROM favorites WHERE device_id = ? AND content_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bindValue(1, $device_id, SQLITE3_TEXT);
    $stmt->bindValue(2, $content_id, SQLITE3_TEXT);
    
    if (!empty($content_type)) {
        $query = "DELETE FROM favorites WHERE device_id = ? AND content_id = ? AND content_type = ?";
        $stmt = $conn->prepare($query);
        $stmt->bindValue(1, $device_id, SQLITE3_TEXT);
        $stmt->bindValue(2, $content_id, SQLITE3_TEXT);
        $stmt->bindValue(3, $content_type, SQLITE3_TEXT);
    }
    
    $result = $stmt->execute();
    $conn->close();
    
    if ($result) {
        respond(true, 'Favorite removed successfully', [
            'device_id' => $device_id,
            'content_id' => $content_id,
            'removed_count' => count($existing)
        ]);
    } else {
        respond(false, 'Failed to remove favorite');
    }
    
} catch (Exception $e) {
    respond(false, 'Database error: ' . $e->getMessage());
}
?>