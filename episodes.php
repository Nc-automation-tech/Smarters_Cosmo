<?php
include('includes/header.php');

global $db;

function slugify_series(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9_-]+/', '-', $value);
    return trim($value, '-');
}

$statusType = $_GET['status'] ?? '';
$statusMessage = $_GET['message'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['form_action'] ?? '';

    try {
        if ($action === 'create_series') {
            $title = trim($_POST['title'] ?? '');
            $slugInput = $_POST['slug'] ?? '';
            $description = trim($_POST['description'] ?? '');
            $defaultOrder = strtolower($_POST['default_order'] ?? 'asc');

            if ($title === '') {
                throw new RuntimeException('Informe um título para a série.');
            }

            $slug = slugify_series($slugInput !== '' ? $slugInput : $title);
            if ($slug === '') {
                throw new RuntimeException('Não foi possível gerar um identificador para a série.');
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
                $statusMessage = 'Série atualizada com sucesso.';
            } else {
                $db->insert('series', $payload);
                $statusMessage = 'Série criada com sucesso.';
            }

            header('Location: episodes.php?status=success&message=' . urlencode($statusMessage) . '&series=' . urlencode($slug));
            exit;
        }

        if ($action === 'delete_series') {
            $slug = slugify_series($_POST['slug'] ?? '');
            if ($slug === '') {
                throw new RuntimeException('Série inválida.');
            }
            $db->delete('episodes', 'series_slug = :slug', [':slug' => $slug]);
            $db->delete('series', 'slug = :slug', [':slug' => $slug]);
            header('Location: episodes.php?status=success&message=' . urlencode('Série removida.'));
            exit;
        }

        if ($action === 'create_episode') {
            $seriesSlug = slugify_series($_POST['series_slug'] ?? '');
            $episodeId = trim($_POST['episode_id'] ?? '');
            $title = trim($_POST['episode_title'] ?? '');
            $streamUrl = trim($_POST['stream_url'] ?? '');
            $position = isset($_POST['position']) ? (int) $_POST['position'] : 0;
            $thumbnail = trim($_POST['thumbnail_url'] ?? '');

            if ($seriesSlug === '' || $episodeId === '' || $title === '' || $streamUrl === '') {
                throw new RuntimeException('Preencha série, ID do episódio, título e URL do stream.');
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
                $statusMessage = 'Episódio atualizado com sucesso.';
            } else {
                $db->insert('episodes', $payload);
                $statusMessage = 'Episódio criado com sucesso.';
            }

            header('Location: episodes.php?status=success&message=' . urlencode($statusMessage) . '&series=' . urlencode($seriesSlug));
            exit;
        }

        if ($action === 'delete_episode') {
            $seriesSlug = slugify_series($_POST['series_slug'] ?? '');
            $episodeId = trim($_POST['episode_id'] ?? '');
            if ($seriesSlug === '' || $episodeId === '') {
                throw new RuntimeException('Episódio inválido.');
            }
            $db->delete('episodes', 'series_slug = :slug AND episode_id = :episode', [
                ':slug' => $seriesSlug,
                ':episode' => $episodeId,
            ]);
            header('Location: episodes.php?status=success&message=' . urlencode('Episódio removido.') . '&series=' . urlencode($seriesSlug));
            exit;
        }
    } catch (Throwable $e) {
        $statusType = 'error';
        $statusMessage = $e->getMessage();
    }
}

$seriesList = $db->select('series', '*', '', 'title COLLATE NOCASE ASC');
$selectedSlug = slugify_series($_GET['series'] ?? ($seriesList[0]['slug'] ?? ''));
$selectedSeries = null;

foreach ($seriesList as $series) {
    if ($series['slug'] === $selectedSlug) {
        $selectedSeries = $series;
        break;
    }
}

$episodes = [];
if ($selectedSeries) {
    $episodes = $db->select('episodes', '*', 'series_slug = :slug', 'position ASC, id ASC', [':slug' => $selectedSeries['slug']]);
}
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <h2 class="mb-4">Gerenciar séries e episódios</h2>
            <?php if ($statusMessage): ?>
                <div class="alert alert-<?= $statusType === 'error' ? 'danger' : 'success' ?>" role="alert">
                    <?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">Nova série</div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="form_action" value="create_series">
                        <div class="form-group">
                            <label for="title">Título</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="form-group">
                            <label for="slug">Slug (opcional)</label>
                            <input type="text" class="form-control" id="slug" name="slug" placeholder="ex: minha-serie">
                        </div>
                        <div class="form-group">
                            <label for="description">Descrição</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="default_order">Ordem padrão</label>
                            <select class="form-control" id="default_order" name="default_order">
                                <option value="asc">Do primeiro para o último</option>
                                <option value="desc">Do último para o primeiro</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success btn-block">Salvar série</button>
                    </form>
                </div>
            </div>

            <?php if ($selectedSeries): ?>
            <div class="card mb-4">
                <div class="card-header bg-danger text-white">Remover série atual</div>
                <div class="card-body">
                    <form method="post" onsubmit="return confirm('Remover a série selecionada apagará todos os episódios associados. Deseja continuar?');">
                        <input type="hidden" name="form_action" value="delete_series">
                        <input type="hidden" name="slug" value="<?= htmlspecialchars($selectedSeries['slug'], ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-danger btn-block">Remover série</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white">Séries cadastradas</div>
                <div class="card-body">
                    <?php if (empty($seriesList)): ?>
                        <p class="text-muted">Nenhuma série cadastrada.</p>
                    <?php else: ?>
                        <ul class="list-group">
                            <?php foreach ($seriesList as $series): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center <?= $series['slug'] === $selectedSlug ? 'active' : '' ?>">
                                    <span>
                                        <strong><?= htmlspecialchars($series['title'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                                        <small><?= htmlspecialchars($series['slug'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </span>
                                    <a class="btn btn-link text-white" href="episodes.php?series=<?= urlencode($series['slug']) ?>">Gerenciar</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($selectedSeries): ?>
            <div class="card mb-4">
                <div class="card-header bg-info text-white">Adicionar/editar episódio</div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="form_action" value="create_episode">
                        <input type="hidden" name="series_slug" value="<?= htmlspecialchars($selectedSeries['slug'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="episode_id">ID do episódio</label>
                                <input type="text" class="form-control" id="episode_id" name="episode_id" required>
                            </div>
                            <div class="form-group col-md-8">
                                <label for="episode_title">Título</label>
                                <input type="text" class="form-control" id="episode_title" name="episode_title" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="stream_url">URL do stream</label>
                            <input type="url" class="form-control" id="stream_url" name="stream_url" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="position">Ordem</label>
                                <input type="number" class="form-control" id="position" name="position" value="0">
                            </div>
                            <div class="form-group col-md-8">
                                <label for="thumbnail_url">Thumbnail (opcional)</label>
                                <input type="url" class="form-control" id="thumbnail_url" name="thumbnail_url" placeholder="https://">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Salvar episódio</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-dark text-white">Episódios de <?= htmlspecialchars($selectedSeries['title'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="card-body">
                    <?php if (empty($episodes)): ?>
                        <p class="text-muted">Nenhum episódio cadastrado para esta série.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-dark">
                                <thead>
                                    <tr>
                                        <th>Ordem</th>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>URL</th>
                                        <th>Thumbnail</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($episodes as $episode): ?>
                                        <tr>
                                            <td><?= (int) $episode['position'] ?></td>
                                            <td><?= htmlspecialchars($episode['episode_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($episode['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><a href="<?= htmlspecialchars($episode['stream_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">Abrir</a></td>
                                            <td>
                                                <?php if (!empty($episode['thumbnail_url'])): ?>
                                                    <a href="<?= htmlspecialchars($episode['thumbnail_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">Ver</a>
                                                <?php else: ?>
                                                    <span class="text-muted">Padrão</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <form method="post" onsubmit="return confirm('Tem certeza que deseja remover este episódio?');">
                                                    <input type="hidden" name="form_action" value="delete_episode">
                                                    <input type="hidden" name="series_slug" value="<?= htmlspecialchars($selectedSeries['slug'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="episode_id" value="<?= htmlspecialchars($episode['episode_id'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Excluir</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>
