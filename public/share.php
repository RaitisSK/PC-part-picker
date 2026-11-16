<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$b = BuildRepository::findByToken((string) ($_GET['t'] ?? ''));
if ($b === null) {
    http_response_code(404);
    render_header('', 'Komplektācija nav atrasta');
    echo '<div class="card card-pad"><h1 style="font-size:1.4rem;font-weight:500">Komplektācija nav atrasta</h1><p class="muted" style="margin:.5rem 0 1rem">Saite ir nederīga vai komplektācija vairs netiek kopīgota.</p><a class="btn" href="' . e(url('index.php')) . '">Uz sākumu</a></div>';
    render_footer();
    exit;
}

$view = BuildView::make(BuildRepository::parts((int) $b['id']));
$draft = ['build_id' => (int) $b['id'], 'name' => $b['name'], 'tag' => $b['tag'], 'description' => $b['description'],
          'budget' => $b['budget'] !== null ? (float) $b['budget'] : null, 'saved_at' => null, 'parts' => []];

render_header('', (string) $b['name']);
?>
<div id="build-root" data-api="<?= e(url('api/build.php')) ?>" data-csrf="<?= e(Auth::csrfToken()) ?>">
<div class="crumbs">Kopīgota komplektācija · <?= e(vocative((string) $b['owner_name'])) ?></div>
<div class="page-head">
  <div><div class="page-title"><h1><?= e((string) $b['name']) ?></h1><?php if ($b['tag']): ?><span class="chip"><?= e((string) $b['tag']) ?></span><?php endif; ?></div>
    <?php if ($b['description']): ?><p class="page-sub"><?= e((string) $b['description']) ?></p><?php endif; ?></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('index.php?new=1')) ?>"><?= icon('plus', 15) ?> Izveidot savu komplektāciju</a></div>
</div>
<div id="build-panel"><?php render_build_panel($view, $draft, true); ?></div>
</div>
<?php render_footer(['builder.js']);
