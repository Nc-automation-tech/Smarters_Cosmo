<?php
include ('APIkey.php');
include(__DIR__ . '/../includes/functions.php');
include(__DIR__ . '/../includes/http.php');
<<<<<<< HEAD
global $db;

const THESPORTSDB_LANGUAGE_SUFFIX = [
    'ar' => 'AR',
    'de' => 'DE',
    'en' => 'EN',
    'es' => 'ES',
    'fr' => 'FR',
    'it' => 'IT',
    'pt' => 'PT',
    'ru' => 'RU',
    'ja' => 'JP',
    'zh' => 'CN',
    'nl' => 'NL',
    'no' => 'NO',
    'sv' => 'SE',
    'se' => 'SE',
    'pl' => 'PL',
    'ro' => 'RO',
    'tr' => 'TR',
    'cs' => 'CZ',
    'hu' => 'HU',
];

function sanitize_language(?string $language): string
{
    $language = strtolower(trim($language ?? ''));
    if ($language === '') {
        return '';
    }

    $language = preg_replace('/[^a-z-]/', '', $language);
    return substr($language, 0, 5);
}

function map_language_suffix(string $language): ?string
{
    $primary = explode('-', $language)[0];
    return THESPORTSDB_LANGUAGE_SUFFIX[$primary] ?? null;
}

function localize_tvevent(array $event, string $language): array
{
    $suffix = map_language_suffix($language);
    if ($suffix === null) {
        $event['strLanguage'] = $language;
        return $event;
    }

    $fieldsToOverride = [
        'strEvent',
        'strEventAlternate',
        'strLeague',
        'strSeason',
        'strFilename',
        'strVenue',
        'strCountry',
        'strDescription',
        'strDescriptionShort',
    ];

    foreach ($fieldsToOverride as $field) {
        $localizedKey = $field . $suffix;
        if (!empty($event[$localizedKey])) {
            $event[$field] = $event[$localizedKey];
        }
    }

    $event['strLanguage'] = $language;

    return $event;
}

$apie_key = getApiKey();
$language = isset($_GET['lang']) ? sanitize_language($_GET['lang']) : '';

if (isset($_GET['id'])) {
    // Sanitize the 'id' parameter
    $id = htmlspecialchars($_GET['id']);



    // Build the API URL
    $url = "https://www.thesportsdb.com/api/v1/json/$apie_key/lookuptv.php?id=$id";
    if ($language !== '') {
        $url .= '&l=' . urlencode($language);
    }
=======
global $db; 

$apie_key = getApiKey();
if (isset($_GET['id'])) {
    // Sanitize the 'id' parameter
    $id = htmlspecialchars($_GET['id']);
    
    
    
    // Build the API URL
    $url = "https://www.thesportsdb.com/api/v1/json/$apie_key/lookuptv.php?id=$id";
>>>>>>> revisado2810

    // Debug: Show the URL for troubleshooting
    error_log("Fetching data from URL: $url");

    // Use file_get_contents to fetch the response
    $result = fetch_with_cache($url, 300);
    $response = $result['body'];

    // Check if the request was successful
    if ($response !== null) {
        // Debug: Show the raw response
        error_log("Raw API response: " . $response);

        // Decode the JSON response to check its validity
        $data = json_decode($response, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            if (isset($data['tvevent']) && !empty($data['tvevent'])) {
                foreach ($data['tvevent'] as &$event) {
<<<<<<< HEAD
                    if ($language !== '') {
                        $event = localize_tvevent($event, $language);
                    }
=======
>>>>>>> revisado2810
                    $event['strThumb'] = normalize_image_url($event['strThumb'] ?? '') ?? '/img/logo.png';
                    $event['strPoster'] = normalize_image_url($event['strPoster'] ?? '') ?? $event['strThumb'];
                }
                unset($event);
                // Return the valid response in JSON format
                header('Content-Type: application/json');
                echo json_encode($data);
            } else {
                // No `tvevent` data found in the response
                $error = array(
                    'status' => 'error',
                    'message' => 'No tvevent data available for the provided ID.',
                    'fallback_thumbnail' => '/img/logo.png'
                );
                header('Content-Type: application/json');
                echo json_encode($error);
            }
        } else {
            // Handle cases where the JSON response is invalid
            $error = array(
                'status' => 'error',
                'message' => 'Invalid JSON data received from the API.',
                'fallback_thumbnail' => '/img/logo.png'
            );
            header('Content-Type: application/json');
            echo json_encode($error);
        }
    } else {
        // Failed to fetch the data, output error message
        $error = array(
            'status' => 'error',
            'message' => 'Failed to fetch data from the URL.',
            'fallback_thumbnail' => '/img/logo.png'
        );
        header('Content-Type: application/json');
        echo json_encode($error);
    }
} else {
    // If 'id' is not set, return an error message
    $error = array(
        'status' => 'error',
        'message' => 'No ID provided'
    );
    header('Content-Type: application/json');
    echo json_encode($error);
}
?>
