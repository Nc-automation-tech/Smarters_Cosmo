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

function normalize_playback_rate($rate): ?float
{
    if (!is_numeric($rate)) {
        return null;
    }

    $value = (float) $rate;
    if (!is_finite($value)) {
        return null;
    }

    if ($value < 0.25) {
        $value = 0.25;
    }

    if ($value > 3.0) {
        $value = 3.0;
    }

    return round($value, 2);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $deviceId = sanitize_device_id($_GET['device_id'] ?? '');
    if ($deviceId === '') {
        respond(['result' => 'error', 'message' => 'device_id is required'], 400);
    }

    $existing = $db->select('preferences', '*', 'device_id = :device AND key = :key', '', [
        ':device' => $deviceId,
        ':key' => 'playback_rate',
    ]);

    $rate = $existing ? (float) $existing[0]['value'] : 1.0;

    respond([
        'result' => 'success',
        'device_id' => $deviceId,
        'playback_rate' => $rate,
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(['result' => 'error', 'message' => 'Invalid JSON payload'], 400);
}

$action = $input['action'] ?? 'set_playback_rate';
$deviceId = sanitize_device_id($input['device_id'] ?? '');

if ($deviceId === '') {
    respond(['result' => 'error', 'message' => 'device_id is required'], 400);
}

switch ($action) {
    case 'set':
    case 'set_playback_rate':
        $rate = normalize_playback_rate($input['playback_rate'] ?? null);
        if ($rate === null) {
            respond(['result' => 'error', 'message' => 'playback_rate must be a numeric value between 0.25 and 3.0'], 400);
        }

        $existing = $db->select('preferences', '*', 'device_id = :device AND key = :key', '', [
            ':device' => $deviceId,
            ':key' => 'playback_rate',
        ]);

        $payload = [
            'device_id' => $deviceId,
            'key' => 'playback_rate',
            'value' => (string) $rate,
            'updated_at' => date('c'),
        ];

        if ($existing) {
            $db->update('preferences', $payload, 'id = :id', [':id' => $existing[0]['id']]);
        } else {
            $db->insert('preferences', $payload);
        }

        respond(['result' => 'success', 'message' => 'Playback rate saved', 'playback_rate' => $rate]);

    case 'clear':
        $db->delete('preferences', 'device_id = :device AND key = :key', [
            ':device' => $deviceId,
            ':key' => 'playback_rate',
        ]);
        respond(['result' => 'success', 'message' => 'Playback rate cleared']);

    default:
        respond(['result' => 'error', 'message' => 'Unsupported action'], 400);
}
