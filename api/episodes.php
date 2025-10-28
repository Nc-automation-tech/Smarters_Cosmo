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

<<<<<<< HEAD
function decode_cast(?string $rawCast): array
{
    if ($rawCast === null || trim($rawCast) === '') {
        return [];
    }

    $decoded = json_decode($rawCast, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $cast = $decoded;
    } else {
        $cast = explode(',', $rawCast);
    }

    $normalized = array_filter(array_map(function ($member) {
        if (is_array($member)) {
            $member = $member['name'] ?? ($member['person'] ?? '');
        }
        return trim((string) $member);
    }, $cast), function ($value) {
        return $value !== '';
    });

    return array_values($normalized);
}

function normalize_episode(array $episode): array
{
    $posterUrl = $episode['poster_url'] ?? '';
    $thumbnailUrl = $episode['thumbnail_url'] ?? '';

    if ($posterUrl === '') {
        $posterUrl = $thumbnailUrl ?: '/img/logo.png';
    }

    if ($thumbnailUrl === '') {
        $thumbnailUrl = $posterUrl ?: '/img/logo.png';
    }

=======
function normalize_episode(array $episode): array
{
>>>>>>> revisado2810
    return [
        'episode_id' => $episode['episode_id'],
        'title' => $episode['title'],
        'stream_url' => $episode['stream_url'],
        'position' => (int) $episode['position'],
<<<<<<< HEAD
        'thumbnail_url' => $thumbnailUrl,
        'poster_url' => $posterUrl,
        'cast' => decode_cast($episode['cast'] ?? null),
    ];
}

function determine_next_episode(array $episodes, ?string $currentEpisodeId): ?array
{
    if (empty($episodes)) {
        return null;
    }

    $currentEpisodeId = trim((string) ($currentEpisodeId ?? ''));
    if ($currentEpisodeId === '') {
        return $episodes[0];
    }

    foreach ($episodes as $index => $episode) {
        if ($episode['episode_id'] === $currentEpisodeId) {
            return $episodes[$index + 1] ?? $episodes[0];
        }
    }

    return $episodes[0];
}

=======
        'thumbnail_url' => $episode['thumbnail_url'] ?: '/img/logo.png',
    ];
}

>>>>>>> revisado2810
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

<<<<<<< HEAD
=======
    $action = $_GET['action'] ?? 'list';
>>>>>>> revisado2810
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

<<<<<<< HEAD
    $nextEpisode = determine_next_episode($normalized, $_GET['current_episode_id'] ?? null);
    if ($nextEpisode !== null) {
=======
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
>>>>>>> revisado2810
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
<<<<<<< HEAD
        $posterUrl = trim($input['poster_url'] ?? '');
        $castInput = $input['cast'] ?? [];

        if (is_string($castInput)) {
            $castInput = array_filter(array_map('trim', explode(',', $castInput)), function ($value) {
                return $value !== '';
            });
        }

        if (!is_array($castInput)) {
            respond(['result' => 'error', 'message' => 'cast must be an array or comma separated string'], 400);
        }

        $castPayload = null;
        if (!empty($castInput)) {
            $castPayload = json_encode(array_values($castInput), JSON_UNESCAPED_UNICODE);
            if ($castPayload === false) {
                respond(['result' => 'error', 'message' => 'Unable to encode cast information'], 500);
            }
        }
=======
>>>>>>> revisado2810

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
<<<<<<< HEAD
            'poster_url' => $posterUrl,
            'cast' => $castPayload,
=======
>>>>>>> revisado2810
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
