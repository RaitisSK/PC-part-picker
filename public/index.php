<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireLogin();
if (isset($_GET['new'])) {
    Draft::reset();
    redirect(url('index.php'));
}

if (isset($_GET['open'])) {
    $loaded = BuildRepository::loadDraft((int) $_GET['open'], (int) $user['id']);
    if ($loaded === null) {
        http_response_code(404);
        render_header('build', 'Komplektācija nav atrasta');
        echo '<div class="card card-pad"><h1 style="font-size:1.4rem;font-weight:500">Komplektācija nav atrasta</h1><a class="btn" style="margin-top:1rem" href="' . e(url('builds.php')) . '">Uz manām komplektācijām</a></div>';
        render_footer();
        exit;
    }
    Draft::replace($loaded);
    $fix = (string) ($_GET['fix'] ?? '');
    redirect(in_array($fix, Draft::SLOTS, true) ? url('catalog.php?cat=' . ($fix === 'storage2' ? 'storage' : $fix) . '&compat=1') : url('index.php'));
}

$draft = Draft::get();
$view = BuildView::make(Draft::parts());

render_header('build', 'Datora salikšana');
?>
<div id="build-root" data-api="<?= e(url('api/build.php')) ?>" data-csrf="<?= e(Auth::csrfToken()) ?>">
<div class="crumbs">Darbnīca / Aktīvā komplektācija</div>
<div class="page-head">
  <div>
    <div class="page-title">
      <h1><input class="edit-name" data-meta="name" value="<?= e((string) $draft['name']) ?>" maxlength="80" aria-label="Komplektācijas nosaukums"></h1>
      <span class="muted"><?= icon('pencil', 14) ?></span>
      <input class="chip" data-meta="tag" value="<?= e((string) ($draft['tag'] ?? '')) ?>" placeholder="birka, piem. 1440p spēlēm" maxlength="60" aria-label="Birka" style="width:12rem">
    </div>
    <p class="page-sub"><input class="edit-name" style="width:min(36rem,100%);color:var(--muted);font-size:.85rem" data-meta="description" value="<?= e((string) ($draft['description'] ?? '')) ?>" placeholder="Īss apraksts" maxlength="200" aria-label="Apraksts"></p>
  </div>
  <div class="page-actions">
    <button class="btn" type="button" data-action="share"><?= icon('share', 15) ?> Kopīgot</button>
    <button class="btn btn-primary" type="button" data-action="save"><?= icon('save', 15) ?> Saglabāt komplektāciju</button>
  </div>
</div>
<?php if (!Auth::isVerified($user)): ?>
<div class="note-strip" style="margin-bottom:1rem"><?= icon('info', 14) ?> Apstiprini e-pastu, lai saglabātu un kopīgotu komplektācijas. <a href="<?= e(url('verify.php?sent=1')) ?>" style="color:var(--accent)">Nosūtīt apstiprinājumu</a></div>
<?php endif; ?>
<div id="toast" class="alert toast alert-info" role="status" hidden></div>
<div id="build-panel"><?php render_build_panel($view, $draft); ?></div>
</div>
<?php render_footer(['builder.js']);
