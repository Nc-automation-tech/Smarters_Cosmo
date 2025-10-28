<?php
<<<<<<< HEAD
// Attempt to keep the legacy sports page working while providing a
// graceful fallback whenever the external domain is unavailable.
$targetHost = '2.painelmaster.lol';
$targetPath = '/sports.php';
require_once __DIR__ . '/../includes/http.php';

$schemesToTry = ['https', 'http'];
$statusMessage = '';

function resolve_candidate_url(string $url, int $maxRedirects = 3): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'HEAD',
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);

    $headers = @get_headers($url, true, $context);

    if ($headers === false) {
        return ['available' => false, 'url' => $url, 'status' => null, 'message' => 'Não foi possível estabelecer conexão com o domínio externo.'];
    }

    $statusLine = is_array($headers) ? ($headers[0] ?? '') : $headers;
    $statusCode = null;
    if (preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d{3})/', (string) $statusLine, $matches)) {
        $statusCode = (int) $matches[1];
    }

    if ($statusCode !== null && $statusCode >= 200 && $statusCode < 300) {
        return ['available' => true, 'url' => $url, 'status' => $statusCode, 'message' => sprintf('Conteúdo carregado a partir de %s', $url)];
    }

    if ($statusCode === 405) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'ignore_errors' => true,
                'header' => "Range: bytes=0-0\r\n",
            ],
        ]);
        $headers = @get_headers($url, true, $context);
        if ($headers !== false) {
            $statusLine = is_array($headers) ? ($headers[0] ?? '') : $headers;
            if (preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d{3})/', (string) $statusLine, $matches)) {
                $statusCode = (int) $matches[1];
                if ($statusCode >= 200 && $statusCode < 300) {
                    return ['available' => true, 'url' => $url, 'status' => $statusCode, 'message' => sprintf('Conteúdo carregado a partir de %s', $url)];
                }
            }
        }
    }

    if ($statusCode !== null && $statusCode >= 300 && $statusCode < 400 && $maxRedirects > 0) {
        $locationHeader = null;
        if (is_array($headers) && isset($headers['Location'])) {
            $locationHeader = $headers['Location'];
        }

        if ($locationHeader) {
            if (is_array($locationHeader)) {
                $locationHeader = end($locationHeader);
            }
            $nextUrl = http_build_absolute_url($url, $locationHeader);
            if ($nextUrl !== null) {
                return resolve_candidate_url($nextUrl, $maxRedirects - 1);
            }
        }
    }

    $message = 'Não foi possível estabelecer conexão com o domínio externo.';
    if ($statusCode !== null) {
        $message = sprintf('O servidor respondeu com o status HTTP %d ao acessar %s.', $statusCode, $url);
    }

    return ['available' => false, 'url' => $url, 'status' => $statusCode, 'message' => $message];
}

$availableUrl = null;
$lastAttempt = null;

foreach ($schemesToTry as $scheme) {
    $candidateUrl = sprintf('%s://%s%s', $scheme, $targetHost, $targetPath);
    $result = resolve_candidate_url($candidateUrl);
    $lastAttempt = $result;
    if ($result['available']) {
        $availableUrl = $result['url'];
        $statusMessage = $result['message'];
        break;
    }
}

if ($availableUrl === null) {
    http_response_code(503);
    $statusMessage = $lastAttempt['message'] ?? 'Não foi possível estabelecer conexão com o domínio externo.';
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
=======
// Especificar o URL do site que você deseja exibir no WebView
$websiteUrl = 'http://2.painelmaster.lol/sports.php';

// Gerar a página HTML com o WebView e o script de scroll
$htmlContent = <<<HTML
<!DOCTYPE html>
<html lang="en">
>>>>>>> revisado2810
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<<<<<<< HEAD
    <title>Sports</title>
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: #111;
            color: #f5f5f5;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        header, footer {
            padding: 16px;
            text-align: center;
            background: rgba(255, 255, 255, 0.04);
        }
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .message {
            max-width: 480px;
            line-height: 1.6;
        }
        .message strong {
            display: block;
            font-size: 1.1rem;
            margin-bottom: 8px;
        }
        a.button {
            display: inline-block;
            margin-top: 16px;
            padding: 12px 20px;
            background-color: #f97316;
            color: #111;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
        }
        a.button:hover {
            background-color: #fb923c;
        }
    </style>
</head>
<body>
<header>
    <strong>Status:</strong>
    <span><?php echo htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?></span>
</header>
<main>
    <?php if ($availableUrl !== null): ?>
        <iframe src="<?php echo htmlspecialchars($availableUrl, ENT_QUOTES, 'UTF-8'); ?>" allowfullscreen></iframe>
    <?php else: ?>
        <div class="message">
            <strong>Não foi possível carregar a página de esportes agora.</strong>
            <p>Tente novamente em instantes ou acesse diretamente pelo navegador.</p>
            <a class="button" href="<?php echo htmlspecialchars('https://' . $targetHost . $targetPath, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">Abrir no navegador</a>
        </div>
    <?php endif; ?>
</main>
<footer>
    &copy; <?php echo date('Y'); ?> Smarters Pro - painel interno.
</footer>
</body>
</html>
=======
    <title>WebView</title>
    <style>
        body {
            margin: 0;
            overflow: hidden;
        }
        iframe {
            width: 100%;
            height: 100vh; /* Defina uma altura fixa, ajuste conforme necessário */
            border: none;
        }
    </style>
</head>
<body>
    <iframe id="webview" src="$websiteUrl" frameborder="0" allowfullscreen></iframe>
    <script>
        // Adicionar um listener para aguardar o carregamento completo da página
        document.getElementById('webview').onload = function() {
            // Definir um intervalo para rolar para cima a cada 3 segundos (3000 milissegundos)
            setInterval(function() {
                window.scrollBy(0, -10); // Modifique o valor -10 conforme necessário para ajustar a velocidade do scroll
            }, 3000);
        };
    </script>
</body>
</html>
HTML;

// Definir o tipo de conteúdo como HTML
header("Content-Type: text/html");

// Saída do conteúdo HTML
echo $htmlContent;
?>
>>>>>>> revisado2810
