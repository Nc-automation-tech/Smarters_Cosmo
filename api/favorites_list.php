<?php
/**
 * API Endpoint para listar favoritos
 * Método: GET
 * Parâmetros:
 *   - device_id: ID do dispositivo (MAC address)
 *   - content_type: Filtrar por tipo (opcional)
 *   - page: Número da página (opcional, default: 1)
 *   - limit: Itens por página (opcional, default: 100)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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
        $response = array_merge($response, $data);
    }
    
    echo json_encode($response);
    exit();
}

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(false, 'Method not allowed. Use GET');
}

// Obter parâmetros
$device_id = isset($_GET['device_id']) ? trim($_GET['device_id']) : '';
$content_type = isset($_GET['content_type']) ? trim($_GET['content_type']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;

// Validar device_id
if (empty($device_id)) {
    respond(false, 'device_id is required');
}

// Sanitizar dados
$device_id = SQLite3::escapeString($device_id);
$content_type = SQLite3::escapeString($content_type);

// Validar paginação
if ($page < 1) $page = 1;
if ($limit < 1) $limit = 100;
if ($limit > 500) $limit = 500; // Limite máximo

try {
    // Construir query WHERE
    $where = 'device_id = :device';
    $params = [':device' => $device_id];
    
    if (!empty($content_type)) {
        $where .= ' AND content_type = :type';
        $params[':type'] = $content_type;
    }
    
    // Buscar total de registros
    $total_query = $db->select('favorites', 'COUNT(*) as total', $where, '', $params);
    $total = isset($total_query[0]['total']) ? intval($total_query[0]['total']) : 0;
    
    // Calcular offset
    $offset = ($page - 1) * $limit;
    
    // Buscar favoritos com paginação
    // Como SQLiteWrapper não suporta LIMIT/OFFSET direto, vamos usar query direta
    $dbPath = '../api/.db.db';
    $conn = new SQLite3($dbPath);
    
    $query = "SELECT * FROM favorites WHERE device_id = :device";
    if (!empty($content_type)) {
        $query .= " AND content_type = :type";
    }
    $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':device', $device_id, SQLITE3_TEXT);
    if (!empty($content_type)) {
        $stmt->bindValue(':type', $content_type, SQLITE3_TEXT);
    }
    $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
    $stmt->bindValue(':offset', $offset, SQLITE3_INTEGER);
    
    $result = $stmt->execute();
    $favorites = [];
    
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $favorite = [
            'id' => $row['id'],
            'content_id' => $row['content_id'],
            'content_type' => $row['content_type'],
            'created_at' => $row['created_at']
        ];
        
        // Decodificar metadata se existir
        if (!empty($row['metadata'])) {
            $metadata = json_decode($row['metadata'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $favorite['metadata'] = $metadata;
            } else {
                $favorite['metadata'] = $row['metadata'];
            }
        }
        
        $favorites[] = $favorite;
    }
    
    $conn->close();
    
    // Calcular informações de paginação
    $total_pages = ceil($total / $limit);
    $has_next = $page < $total_pages;
    $has_prev = $page > 1;
    
    // Responder com sucesso
    respond(true, 'Favorites retrieved successfully', [
        'data' => $favorites,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_items' => $total,
            'items_per_page' => $limit,
            'has_next' => $has_next,
            'has_prev' => $has_prev
        ],
        'device_id' => $device_id,
        'content_type' => $content_type ?: 'all'
    ]);
    
} catch (Exception $e) {
    respond(false, 'Database error: ' . $e->getMessage());
}
?>