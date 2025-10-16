<?php
include(__DIR__ . '/../includes/functions.php');

header('Content-Type: application/json');

global $db;

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function sanitize_device_id(?string $deviceId): string
{
    $deviceId = $deviceId ?? '';
    $deviceId = trim($deviceId);
    return preg_replace('/[^a-zA-Z0-9:_-]/', '', $deviceId);
}

function sanitize_content_id(?string $contentId): string
{
    $contentId = $contentId ?? '';
    return trim($contentId);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $deviceId = sanitize_device_id($_GET['device_id'] ?? '');

    if ($deviceId === '') {
        respond(['result' => 'error', 'message' => 'device_id is required'], 400);
    }

    $favorites = $db->select('favorites', '*', 'device_id = :device', 'created_at DESC', [':device' => $deviceId]);

    $data = array_map(function ($row) {
        return [
            'content_id' => $row['content_id'],
            'content_type' => $row['content_type'],
            'metadata' => $row['metadata'] ? json_decode($row['metadata'], true) : null,
            'created_at' => $row['created_at'],
        ];
    }, $favorites);

    respond(['result' => 'success', 'device_id' => $deviceId, 'total' => count($data), 'favorites' => $data]);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(['result' => 'error', 'message' => 'Invalid JSON payload'], 400);
}

$action = $input['action'] ?? 'add';
$deviceId = sanitize_device_id($input['device_id'] ?? '');

if ($deviceId === '') {
    respond(['result' => 'error', 'message' => 'device_id is required'], 400);
}

switch ($action) {
    case 'add':
        $contentId = sanitize_content_id($input['content_id'] ?? '');
        if ($contentId === '') {
            respond(['result' => 'error', 'message' => 'content_id is required'], 400);
        }

        $contentType = $input['content_type'] ?? 'vod';
        $metadata = isset($input['metadata']) ? json_encode($input['metadata']) : null;

        $existing = $db->select('favorites', '*', 'device_id = :device AND content_id = :content', '', [
            ':device' => $deviceId,
            ':content' => $contentId,
        ]);

        if ($existing) {
            $db->update('favorites', [
                'content_type' => $contentType,
                'metadata' => $metadata,
                'created_at' => date('c'),
            ], 'id = :id', [':id' => $existing[0]['id']]);
        } else {
            $db->insert('favorites', [
                'device_id' => $deviceId,
                'content_id' => $contentId,
                'content_type' => $contentType,
                'metadata' => $metadata,
            ]);
        }

        respond(['result' => 'success', 'message' => 'Favorite saved']);

    case 'remove':
        $contentId = sanitize_content_id($input['content_id'] ?? '');
        if ($contentId === '') {
            respond(['result' => 'error', 'message' => 'content_id is required'], 400);
        }

        $db->delete('favorites', 'device_id = :device AND content_id = :content', [
            ':device' => $deviceId,
            ':content' => $contentId,
        ]);

        respond(['result' => 'success', 'message' => 'Favorite removed']);

    case 'clear':
        $db->delete('favorites', 'device_id = :device', [':device' => $deviceId]);
        respond(['result' => 'success', 'message' => 'Favorites cleared']);

    default:
        respond(['result' => 'error', 'message' => 'Unsupported action'], 400);
}
