<?php

const API_CACHE_DIR = __DIR__ . '/../api/cache';

if (!is_dir(API_CACHE_DIR)) {
    @mkdir(API_CACHE_DIR, 0775, true);
}

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }
}

function fetch_with_cache(string $url, int $ttl = 600): array
{
    $cacheKey = md5($url);
    $cacheFile = API_CACHE_DIR . '/' . $cacheKey . '.cache';
    $now = time();

    if (is_readable($cacheFile) && ($now - filemtime($cacheFile)) < $ttl) {
        $cached = file_get_contents($cacheFile);
        if ($cached !== false) {
            return ['body' => $cached, 'from_cache' => true];
        }
    }

    $context = stream_context_create([
        'http' => [
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "User-Agent: SmartersCosmo/1.0\r\n"
        ]
    ]);

    $body = @file_get_contents($url, false, $context);

    if ($body !== false && strlen($body) > 0) {
        file_put_contents($cacheFile, $body, LOCK_EX);
        return ['body' => $body, 'from_cache' => false];
    }

    if (is_readable($cacheFile)) {
        $cached = file_get_contents($cacheFile);
        if ($cached !== false) {
            return ['body' => $cached, 'from_cache' => true];
        }
    }

    return ['body' => null, 'from_cache' => false];
}

function normalize_image_url(?string $url): ?string
{
    if (empty($url)) {
        return null;
    }

    if (str_starts_with($url, '//')) {
        return 'https:' . $url;
    }

    if (preg_match('/^https?:/i', $url)) {
        return $url;
    }

    return null;
}
<<<<<<< HEAD

function http_build_absolute_url(string $baseUrl, string $location): ?string
{
    if ($location === '') {
        return $baseUrl;
    }

    if (preg_match('/^https?:\/\//i', $location)) {
        return $location;
    }

    $baseParts = parse_url($baseUrl);
    if ($baseParts === false || empty($baseParts['scheme']) || empty($baseParts['host'])) {
        return null;
    }

    $fragment = '';
    if (($hashPos = strpos($location, '#')) !== false) {
        $fragment = substr($location, $hashPos);
        $location = substr($location, 0, $hashPos);
    }

    $query = '';
    if (($queryPos = strpos($location, '?')) !== false) {
        $query = substr($location, $queryPos);
        $location = substr($location, 0, $queryPos);
    }

    if ($location === '' || $location[0] !== '/') {
        $basePath = $baseParts['path'] ?? '/';
        $baseDir = preg_replace('#/[^/]*$#', '/', $basePath);
        $location = $baseDir . $location;
    }

    $segments = [];
    foreach (explode('/', $location) as $segment) {
        if ($segment === '' || $segment === '.') {
            continue;
        }

        if ($segment === '..') {
            array_pop($segments);
            continue;
        }

        $segments[] = $segment;
    }

    $normalizedPath = '/' . implode('/', $segments);
    if ($normalizedPath === '/') {
        $normalizedPath = '/';
    }

    $port = isset($baseParts['port']) ? ':' . $baseParts['port'] : '';

    return sprintf(
        '%s://%s%s%s%s%s',
        $baseParts['scheme'],
        $baseParts['host'],
        $port,
        $normalizedPath,
        $query,
        $fragment
    );
}
=======
>>>>>>> revisado2810
