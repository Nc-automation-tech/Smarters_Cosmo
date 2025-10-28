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

function sanitize_slug(?string $value): string
{
    $value = strtolower(trim($value ?? ''));
    return preg_replace('/[^a-z0-9_-]/', '-', $value);
}

function normalize_episode(array $episode): array
{
    return [
        'episode_id' => $episode['episode_id'],
        'title' => $episode['title'],
        'stream_url' => $episode['stream_url'],
        'position' => (int) $episode['position'],
        'thumbnail_url' => $episode['thumbnail_url'] ?: '/img/logo.png',
    ];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $seriesSlug = sanitize_slug($_GET['series_slug'] ?? '');
    if ($seriesSlug === '') {
        respond(['result' => 'error', 'message' => 'series_slug is required'], 400);
    }

    $seriesData = $db->select('series', '*', 'slug = :slug', '', [':slug' => $seriesSlug]);
    if (empty($seriesData)) {
        respond(['result' => 'error', 'message' => 'Series not found'], 404);
    }

    $order = strtolower($seriesData[0]['default_order'] ?? 'asc');
    $episodes = $db->select('episodes', '*', 'series_slug = :slug', 'position ASC, id ASC', [':slug' => $seriesSlug]);

    $normalized = array_map('normalize_episode', $episodes);
    if ($order === 'desc') {
        $normalized = array_reverse($normalized);
    }

    $action = $_GET['action'] ?? 'list';
    $response = [
        'result' => 'success',
        'series' => [
            'slug' => $seriesData[0]['slug'],
            'title' => $seriesData[0]['title'],
            'description' => $seriesData[0]['description'],
            'default_order' => $order,
        ],
        'episodes' => $normalized,
    ];

    if ($action === 'next') {
        $currentId = $_GET['current_episode_id'] ?? '';
        $nextEpisode = null;
        foreach ($normalized as $index => $episode) {
            if ($episode['episode_id'] === $currentId) {
                $nextEpisode = $normalized[$index + 1] ?? null;
                break;
            }
        }
        if ($nextEpisode === null && !empty($normalized)) {
            $nextEpisode = $normalized[0];
        }
        $response['next_episode'] = $nextEpisode;
    }

    respond($response);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    respond(['result' => 'error', 'message' => 'Invalid JSON payload'], 400);
}

$action = $input['action'] ?? '';

switch ($action) {
    case 'add_series':
        $slug = sanitize_slug($input['slug'] ?? '');
        $title = trim($input['title'] ?? '');
        $description = trim($input['description'] ?? '');
        $defaultOrder = strtolower($input['default_order'] ?? 'asc');

        if ($slug === '' || $title === '') {
            respond(['result' => 'error', 'message' => 'slug and title are required'], 400);
        }

        if (!in_array($defaultOrder, ['asc', 'desc'], true)) {
            $defaultOrder = 'asc';
        }

        $existing = $db->select('series', '*', 'slug = :slug', '', [':slug' => $slug]);

        $payload = [
            'slug' => $slug,
            'title' => $title,
            'description' => $description,
            'default_order' => $defaultOrder,
        ];

        if ($existing) {
            $db->update('series', $payload, 'id = :id', [':id' => $existing[0]['id']]);
            respond(['result' => 'success', 'message' => 'Series updated']);
        }

        $db->insert('series', $payload);
        respond(['result' => 'success', 'message' => 'Series created']);

    case 'delete_series':
        $slug = sanitize_slug($input['slug'] ?? '');
        if ($slug === '') {
            respond(['result' => 'error', 'message' => 'slug is required'], 400);
        }
        $db->delete('episodes', 'series_slug = :slug', [':slug' => $slug]);
        $db->delete('series', 'slug = :slug', [':slug' => $slug]);
        respond(['result' => 'success', 'message' => 'Series removed']);

    case 'add_episode':
        $seriesSlug = sanitize_slug($input['series_slug'] ?? '');
        $episodeId = trim($input['episode_id'] ?? '');
        $title = trim($input['title'] ?? '');
        $streamUrl = trim($input['stream_url'] ?? '');
        $position = isset($input['position']) ? (int) $input['position'] : 0;
        $thumbnail = trim($input['thumbnail_url'] ?? '');

        if ($seriesSlug === '' || $episodeId === '' || $title === '' || $streamUrl === '') {
            respond(['result' => 'error', 'message' => 'series_slug, episode_id, title and stream_url are required'], 400);
        }

        $existing = $db->select('episodes', '*', 'series_slug = :slug AND episode_id = :episode', '', [
            ':slug' => $seriesSlug,
            ':episode' => $episodeId,
        ]);

        $payload = [
            'series_slug' => $seriesSlug,
            'episode_id' => $episodeId,
            'title' => $title,
            'stream_url' => $streamUrl,
            'position' => $position,
            'thumbnail_url' => $thumbnail,
        ];

        if ($existing) {
            $db->update('episodes', $payload, 'id = :id', [':id' => $existing[0]['id']]);
            respond(['result' => 'success', 'message' => 'Episode updated']);
        }

        $db->insert('episodes', $payload);
        respond(['result' => 'success', 'message' => 'Episode added']);

    case 'delete_episode':
        $seriesSlug = sanitize_slug($input['series_slug'] ?? '');
        $episodeId = trim($input['episode_id'] ?? '');
        if ($seriesSlug === '' || $episodeId === '') {
            respond(['result' => 'error', 'message' => 'series_slug and episode_id are required'], 400);
        }
        $db->delete('episodes', 'series_slug = :slug AND episode_id = :episode', [
            ':slug' => $seriesSlug,
            ':episode' => $episodeId,
        ]);
        respond(['result' => 'success', 'message' => 'Episode removed']);

    default:
        respond(['result' => 'error', 'message' => 'Unsupported action'], 400);
}
