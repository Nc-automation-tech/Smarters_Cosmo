<?php
/**
 * Página de teste para o sistema de favoritos
 * Acesse via navegador para testar as funcionalidades
 */

header('Content-Type: text/html; charset=UTF-8');
include(__DIR__ . '/../includes/functions.php');

// Verificar se a tabela favorites existe
$dbPath = '.db.db';
$conn = new SQLite3($dbPath);
$table_check = $conn->query("SELECT name FROM sqlite_master WHERE type='table' AND name='favorites'");
$table_exists = $table_check->fetchArray();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste do Sistema de Favoritos</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #1a1a1a;
            color: #fff;
        }
        .test-section {
            background: #2a2a2a;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .status { 
            padding: 10px; 
            border-radius: 5px; 
            margin: 10px 0;
        }
        .success { 
            background: #28a745; 
            color: white; 
        }
        .error { 
            background: #dc3545; 
            color: white; 
        }
        .info { 
            background: #17a2b8; 
            color: white; 
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
        }
        button:hover {
            background: #0056b3;
        }
        input, select {
            padding: 8px;
            margin: 5px;
            border-radius: 4px;
            border: 1px solid #555;
            background: #333;
            color: #fff;
        }
        pre {
            background: #1a1a1a;
            padding: 10px;
            border-radius: 5px;
            overflow-x: auto;
        }
        .endpoint {
            background: #333;
            padding: 10px;
            border-left: 4px solid #007bff;
            margin: 10px 0;
        }
        code {
            background: #444;
            padding: 2px 5px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <h1>🔧 Teste do Sistema de Favoritos</h1>

    <!-- Status da Tabela -->
    <div class="test-section">
        <h2>📊 Status do Banco de Dados</h2>
        <?php if ($table_exists): ?>
            <div class="status success">✅ Tabela 'favorites' existe!</div>
            <?php
            // Contar registros
            $count_result = $conn->query("SELECT COUNT(*) as total FROM favorites");
            $count = $count_result->fetchArray();
            echo "<div class='status info'>📈 Total de favoritos no banco: " . $count['total'] . "</div>";
            ?>
        <?php else: ?>
            <div class="status error">❌ Tabela 'favorites' não existe!</div>
            <p>Execute o seguinte SQL para criar a tabela:</p>
            <pre>
CREATE TABLE IF NOT EXISTS favorites (
    id INTEGER PRIMARY KEY,
    device_id TEXT NOT NULL,
    content_id TEXT NOT NULL,
    content_type TEXT DEFAULT 'vod',
    metadata TEXT,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
            </pre>
        <?php endif; ?>
    </div>

    <!-- Teste Interativo -->
    <div class="test-section">
        <h2>🎮 Teste Interativo</h2>
        
        <div style="margin-bottom: 20px;">
            <h3>Adicionar Favorito</h3>
            <input type="text" id="device_id" placeholder="Device ID (ex: 00:1A:79:XX:XX:XX)" value="TEST_DEVICE_001">
            <input type="text" id="content_id" placeholder="Content ID" value="12345">
            <select id="content_type">
                <option value="vod">VOD (Filme)</option>
                <option value="series">Série</option>
                <option value="live">Canal Ao Vivo</option>
            </select>
            <input type="text" id="metadata" placeholder='Metadata JSON (opcional)' value='{"name":"Teste Filme","logo":"http://example.com/logo.png"}'>
            <button onclick="testAdd()">➕ Adicionar Favorito</button>
        </div>

        <div style="margin-bottom: 20px;">
            <h3>Listar Favoritos</h3>
            <input type="text" id="list_device_id" placeholder="Device ID" value="TEST_DEVICE_001">
            <button onclick="testList()">📋 Listar Favoritos</button>
        </div>

        <div style="margin-bottom: 20px;">
            <h3>Remover Favorito</h3>
            <input type="text" id="remove_device_id" placeholder="Device ID" value="TEST_DEVICE_001">
            <input type="text" id="remove_content_id" placeholder="Content ID" value="12345">
            <button onclick="testRemove()">🗑️ Remover Favorito</button>
        </div>
    </div>

    <!-- Resultado dos Testes -->
    <div class="test-section">
        <h2>📝 Resultado dos Testes</h2>
        <div id="test-results"></div>
    </div>

    <!-- Documentação dos Endpoints -->
    <div class="test-section">
        <h2>📚 Documentação dos Endpoints</h2>
        
        <div class="endpoint">
            <h3>POST /api/favorites_add.php</h3>
            <p>Adiciona um item aos favoritos</p>
            <strong>Parâmetros:</strong>
            <ul>
                <li><code>device_id</code> - ID do dispositivo (obrigatório)</li>
                <li><code>content_id</code> - ID do conteúdo (obrigatório)</li>
                <li><code>content_type</code> - Tipo: vod, series, live (opcional, default: vod)</li>
                <li><code>metadata</code> - Dados adicionais em JSON (opcional)</li>
            </ul>
        </div>

        <div class="endpoint">
            <h3>GET /api/favorites_list.php</h3>
            <p>Lista os favoritos de um dispositivo</p>
            <strong>Parâmetros:</strong>
            <ul>
                <li><code>device_id</code> - ID do dispositivo (obrigatório)</li>
                <li><code>content_type</code> - Filtrar por tipo (opcional)</li>
                <li><code>page</code> - Número da página (opcional, default: 1)</li>
                <li><code>limit</code> - Itens por página (opcional, default: 100)</li>
            </ul>
        </div>

        <div class="endpoint">
            <h3>POST /api/favorites_remove.php</h3>
            <p>Remove um item dos favoritos</p>
            <strong>Parâmetros:</strong>
            <ul>
                <li><code>device_id</code> - ID do dispositivo (obrigatório)</li>
                <li><code>content_id</code> - ID do conteúdo (obrigatório)</li>
                <li><code>content_type</code> - Tipo do conteúdo (opcional)</li>
            </ul>
        </div>
    </div>

    <script>
        const baseUrl = window.location.origin + window.location.pathname.replace('favorites_test.php', '');
        
        function showResult(html) {
            document.getElementById('test-results').innerHTML = html + document.getElementById('test-results').innerHTML;
        }

        async function testAdd() {
            const device_id = document.getElementById('device_id').value;
            const content_id = document.getElementById('content_id').value;
            const content_type = document.getElementById('content_type').value;
            const metadata = document.getElementById('metadata').value;
            
            try {
                const response = await fetch(baseUrl + 'favorites_add.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        device_id,
                        content_id,
                        content_type,
                        metadata: metadata ? JSON.parse(metadata) : null
                    })
                });
                
                const data = await response.json();
                showResult(`
                    <div class="status ${data.status === 'success' ? 'success' : 'error'}">
                        <strong>ADD:</strong> ${JSON.stringify(data, null, 2)}
                    </div>
                `);
            } catch (error) {
                showResult(`<div class="status error">Erro ao adicionar: ${error.message}</div>`);
            }
        }

        async function testList() {
            const device_id = document.getElementById('list_device_id').value;
            
            try {
                const response = await fetch(baseUrl + `favorites_list.php?device_id=${device_id}`);
                const data = await response.json();
                
                showResult(`
                    <div class="status ${data.status === 'success' ? 'info' : 'error'}">
                        <strong>LIST:</strong>
                        <pre>${JSON.stringify(data, null, 2)}</pre>
                    </div>
                `);
            } catch (error) {
                showResult(`<div class="status error">Erro ao listar: ${error.message}</div>`);
            }
        }

        async function testRemove() {
            const device_id = document.getElementById('remove_device_id').value;
            const content_id = document.getElementById('remove_content_id').value;
            
            try {
                const response = await fetch(baseUrl + 'favorites_remove.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({device_id, content_id})
                });
                
                const data = await response.json();
                showResult(`
                    <div class="status ${data.status === 'success' ? 'success' : 'error'}">
                        <strong>REMOVE:</strong> ${JSON.stringify(data, null, 2)}
                    </div>
                `);
            } catch (error) {
                showResult(`<div class="status error">Erro ao remover: ${error.message}</div>`);
            }
        }

        // Teste automático ao carregar
        window.onload = async function() {
            console.log('Base URL:', baseUrl);
            showResult('<div class="status info">🚀 Sistema de teste carregado! Use os botões acima para testar.</div>');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>