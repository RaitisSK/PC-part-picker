<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::requireLogin();
$all = BuildRepository::forUser((int) $user['id']);
$activeId = (int) (Draft::get()['build_id'] ?? 0);

$isOk = static fn (array $b): bool => $b['view']['engine']['errors'] === [];
$okN = count(array_filter($all, $isOk));
$reviewN = count($all) - $okN;
$conflictN = array_sum(array_map(static fn (array $b): int => count($b['view']['engine']['errors']), $all));

$f = in_array($_GET['f'] ?? 'all', ['all', 'ok', 'review'], true) ? (string) ($_GET['f'] ?? 'all') : 'all';
$q = trim((string) ($_GET['q'] ?? ''));
$sort = in_array($_GET['sort'] ?? 'new', ['new', 'old', 'price'], true) ? (string) ($_GET['sort'] ?? 'new') : 'new';
$shown = array_values(array_filter($all, static fn (array $b): bool =>
    ($f === 'all' || ($f === 'ok') === $isOk($b)) && ($q === '' || mb_stripos((string) $b['build']['name'], $q) !== false)));
if ($sort === 'old') { $shown = array_reverse($shown); }
if ($sort === 'price') { usort($shown, static fn (array $a, array $b): int => $a['view']['total'] <=> $b['view']['total']); }

$firstReview = null;
foreach ($all as $b) { if (!$isOk($b)) { $firstReview = $b; break; } }
$tab = static fn (string $key, string $label, int $n): string =>
    '<a class="' . ($f === $key ? 'is-on' : '') . '" href="' . e(url('builds.php?f=' . $key)) . '">' . e($label) . ' · ' . $n . '</a>';
$cap = static fn (string $s): string => mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);

render_header('builds', 'Saglabātās komplektācijas');
?>
<div id="app-data" data-csrf="<?= e(Auth::csrfToken()) ?>" data-api="<?= e(url('api/build.php')) ?>"></div>
<div class="hero">
  <div class="hero-l">
    <div class="avatar-lg"><?= e(initials((string) $user['display_name'])) ?></div>
    <div><div class="eyebrow">Personīgā darbnīca</div><h1><?= e(vocative((string) $user['display_name'])) ?>, visas idejas vienuviet.</h1>
      <p class="page-sub">Saglabā, pilnveido un dalies ar savām komplektācijām.</p></div>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= e(url('profile.php')) ?>"><?= icon('sliders', 15) ?> Profila iestatījumi</a>
    <a class="btn btn-primary" href="<?= e(url('index.php?new=1')) ?>"><?= icon('plus', 15) ?> Jauna komplektācija</a>
  </div>
</div>

<div class="stats">
  <div class="card stat"><span class="n"><?= sprintf('%02d', count($all)) ?></span><div><strong>Saglabātās komplektācijas</strong><small>Tavas nākamās sistēmas</small></div><?= icon('folder', 20) ?></div>
  <div class="card stat is-ok"><span class="n"><?= sprintf('%02d', $okN) ?></span><div><strong>Saderība apstiprināta</strong><small>Gatavas nākamajam solim</small></div><?= icon('shield', 20) ?></div>
  <div class="card stat is-warn"><span class="n"><?= sprintf('%02d', $reviewN) ?></span><div><strong>Nepieciešama pārskatīšana</strong><small><?= $conflictN === 1 ? '1 fiziskā izmēra konflikts' : $conflictN . ' konflikti' ?></small></div><?= icon('warning', 20) ?></div>
</div>

<div class="filter-row">
  <?= $tab('all', 'Visas', count($all)) ?> <?= $tab('ok', 'Saderīgas', $okN) ?> <?= $tab('review', 'Jāpārskata', $reviewN) ?>
  <form class="grow" method="get" action="<?= e(url('builds.php')) ?>">
    <input type="hidden" name="f" value="<?= e($f) ?>">
    <input class="input" style="width:15rem" type="search" name="q" value="<?= e($q) ?>" placeholder="Meklēt komplektāciju…" aria-label="Meklēt komplektāciju">
    <select class="select" style="width:auto" name="sort" onchange="this.form.submit()" aria-label="Kārtot">
      <?php foreach (['new' => 'Jaunākās vispirms', 'old' => 'Vecākās vispirms', 'price' => 'Pēc cenas'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<?php if (!$shown): ?>
  <div class="card card-pad"><h2 style="font-weight:500;font-size:1.1rem">Šeit vēl nekā nav</h2><p class="muted" style="margin:.4rem 0 1rem">Salec pirmo komplektāciju un saglabā to.</p><a class="btn btn-primary" href="<?= e(url('index.php?new=1')) ?>"><?= icon('plus', 15) ?> Jauna komplektācija</a></div>
<?php endif; ?>
<div class="builds">
  <?php foreach ($shown as $it): $b = $it['build']; $v = $it['view']; $ok = $isOk($it);
      $isActive = (int) $b['id'] === $activeId;
      $power = $v['engine']['power']['used']; $sock = $v['parts']['cpu']['socket'] ?? null;
      $fixSlot = $v['engine']['errors'][0]['slots'][0] ?? 'cpu';
  ?>
  <article class="card build-card<?= $isActive ? ' is-active' : '' ?>">
    <div class="build-img">
      <?php if ($b['tag']): ?><span class="badge tag"><?= e((string) $b['tag']) ?></span><?php endif; ?>
      <?php if ($isActive): ?><span class="badge badge-ok state"><?= icon('check', 12) ?> Aktīva</span><?php endif; ?>
      <?= (isset($v['parts']['case']) ? component_img($v['parts']['case']) : '') ?: icon('case', 72) ?>
    </div>
    <div class="build-body">
      <div><h2 class="build-title"><?= e((string) $b['name']) ?> <a href="<?= e(url('index.php?open=' . (int) $b['id'])) ?>" aria-label="Rediģēt"><?= icon('pencil', 14) ?></a></h2>
        <small class="muted">Saglabāts: <?= e($cap(saved_label((string) $b['updated_at']))) ?></small></div>
      <ul><?php foreach (BuildView::lines($v['parts']) as $i => $line): ?><li><?= icon(['cpu', 'gpu', 'ram'][$i] ?? 'chip', 15) ?><?= e($line) ?></li><?php endforeach; ?></ul>
      <div class="chips"><?php if ($sock): ?><span class="chip"><?= e($sock) ?></span><?php endif; ?><span class="chip"><?= (int) $power ?> W</span><span class="chip"><?= (int) $v['count'] ?> detaļas</span></div>
      <div class="build-price"><div><small>Kopējā cena</small><span class="big"><?= e(money((float) $v['total'])) ?></span></div>
        <?= $ok ? '<span class="badge badge-ok">' . icon('shield', 12) . ' Saderība apstiprināta</span>' : '<span class="badge badge-err">' . icon('warning', 12) . ' Konflikts atklāts</span>' ?></div>
      <div class="build-actions">
        <?php if ($ok): ?><a class="btn<?= $isActive ? ' btn-primary' : '' ?>" href="<?= e(url('index.php?open=' . (int) $b['id'])) ?>"><?= icon('external', 14) ?> Atvērt komplektāciju</a>
        <?php else: ?><a class="btn" href="<?= e(url('index.php?open=' . (int) $b['id'] . '&fix=' . $fixSlot)) ?>"><?= icon('wrench', 14) ?> Novērst konfliktu</a><?php endif; ?>
        <button class="btn" type="button" data-share="<?= (int) $b['id'] ?>"><?= icon('link', 14) ?> Kopēt</button>
      </div>
      <div class="build-links">
        <button type="button" data-dup="<?= (int) $b['id'] ?>"><?= icon('copy', 13) ?> Dublēt</button>
        <button type="button" data-del="<?= (int) $b['id'] ?>"><?= icon('trash', 13) ?> Dzēst</button>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>

<?php if ($all): ?>
<div class="lower">
  <section class="card card-pad"><h2 style="display:flex;justify-content:space-between;font-weight:400;font-size:1rem;margin-bottom:.6rem">Pēdējās izmaiņas <span class="muted"><?= icon('history', 16) ?></span></h2>
    <?php foreach (array_slice($all, 0, 3) as $it): $b = $it['build']; $bad = !$isOk($it); $first = $it['view']['engine']['errors'][0] ?? null; ?>
    <div class="change"><span class="ico<?= $bad ? ' is-warn' : '' ?>"><?= icon($bad ? 'warning' : 'save', 16) ?></span>
      <div><strong style="font-weight:500"><?= e((string) $b['name']) ?></strong><small><?= $bad ? e((string) $first['title']) : 'Saglabāta komplektācija · ' . (int) $it['view']['count'] . ' detaļas' ?></small></div>
      <span class="when"><?= e($cap(saved_label((string) $b['updated_at']))) ?></span></div>
    <?php endforeach; ?></section>

  <?php if ($firstReview): $err = $firstReview['view']['engine']['errors'][0]; $fb = $firstReview['build']; ?>
  <section class="card card-pad review-card"><h2><?= icon('warning', 16) ?> «<?= e((string) $fb['name']) ?>» jāpārskata</h2>
    <p class="muted" style="font-size:.82rem;margin-top:.5rem"><?= e($err['message']) ?></p>
    <?php if (isset($err['data'])): ?>
    <div class="measure"><div><small><?= $err['code'] === 'gpu_too_long' ? 'Videokartes garums' : 'Dzesētāja augstums' ?></small><span class="v bad"><?= (int) $err['data']['actual'] ?> mm</span></div>
      <div><small>Korpusa ierobežojums</small><span class="v"><?= (int) $err['data']['limit'] ?> mm</span></div></div>
    <?php endif; ?>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap"><span class="muted" style="font-size:.75rem"><?= $err['code'] === 'cooler_too_tall' ? 'Izvēlies zemāku dzesētāju.' : 'Izvēlies saderīgu detaļu.' ?></span>
      <a class="btn" href="<?= e(url('index.php?open=' . (int) $fb['id'] . '&fix=' . ($err['slots'][0] ?? 'cpu'))) ?>"><?= icon('arrow', 14) ?> Atrast saderīgu</a></div>
  </section>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php render_footer(['builds.js']);
