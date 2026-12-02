<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

const CAT_PLURAL = ['cpu' => 'procesori', 'motherboard' => 'mātesplates', 'ram' => 'atmiņas komplekti', 'gpu' => 'videokartes', 'storage' => 'diski', 'psu' => 'barošanas bloki', 'case' => 'korpusi', 'cooler' => 'dzesētāji'];
const CAT_DATIVE = ['cpu' => 'procesoriem', 'motherboard' => 'mātesplatēm', 'ram' => 'atmiņas komplektiem', 'gpu' => 'videokartēm', 'storage' => 'diskiem', 'psu' => 'barošanas blokiem', 'case' => 'korpusiem', 'cooler' => 'dzesētājiem'];
const CAT_TITLE = ['cpu' => 'PROCESORI', 'motherboard' => 'MĀTESPLATES', 'ram' => 'ATMIŅA', 'gpu' => 'VIDEOKARTES', 'storage' => 'DATU GLABĀŠANA', 'psu' => 'BAROŠANAS BLOKI', 'case' => 'KORPUSI', 'cooler' => 'DZESĒŠANA'];

$user = Auth::user();
$cats = ComponentRepository::categories();
$slugs = array_column($cats, 'slug');
$cat = in_array($_GET['cat'] ?? '', $slugs, true) ? (string) $_GET['cat'] : 'cpu';

$list = static fn (string $k): array => array_values(array_filter(array_map('strval', (array) ($_GET[$k] ?? [])), static fn (string $v): bool => $v !== '' && strlen($v) < 40));
$filters = [
    'category' => $cat, 'q' => trim((string) ($_GET['q'] ?? '')),
    'brand' => $list('brand'), 'socket' => $list('socket'), 'cores' => $list('cores'), 'memory_type' => $list('memory_type'), 'tdp' => $list('tdp'),
    'price_min' => is_numeric($_GET['price_min'] ?? null) ? (string) $_GET['price_min'] : '',
    'price_max' => is_numeric($_GET['price_max'] ?? null) ? (string) $_GET['price_max'] : '',
    'sort' => in_array($_GET['sort'] ?? '', ['popular', 'price_asc', 'price_desc', 'name'], true) ? (string) $_GET['sort'] : 'popular',
    'page' => (int) ($_GET['page'] ?? 1),
];

$draft = $user && class_exists('Draft') ? Draft::get() : null;
$draftParts = $draft ? Draft::parts() : [];
$compat = !empty($_GET['compat']) && $draftParts !== [];
if ($compat) {
    $filters['compat_parts'] = $draftParts;
    $filters['compat_slot'] = $cat;
}
$inBuild = $draft ? array_map('intval', array_values($draft['parts'])) : [];

$res = ComponentRepository::search($filters);
$facets = ComponentRepository::facets($cat);

/** Katalogs ar mainītiem parametriem (tukši tiek izmesti). */
function catalog_url(array $over): string
{
    $q = array_merge($_GET, $over);
    unset($q['page']);
    if (isset($over['page'])) {
        $q['page'] = $over['page'];
    }
    $q = array_filter($q, static fn ($v): bool => $v !== '' && $v !== [] && $v !== null);
    return url('catalog.php') . ($q ? '?' . http_build_query($q) : '');
}
function without(string $key, string $value): array
{
    return [$key => array_values(array_diff((array) ($_GET[$key] ?? []), [$value]))];
}

render_header('catalog', 'Detaļu katalogs');
$chips = [];
foreach (['brand', 'socket', 'cores', 'memory_type'] as $k) {
    foreach ($filters[$k] as $v) {
        $chips[] = [$k === 'cores' ? "$v kodoli" : $v, catalog_url(without($k, $v))];
    }
}
foreach ($filters['tdp'] as $v) {
    if (isset(ComponentRepository::TDP_BANDS[$v])) {
        $chips[] = [ComponentRepository::TDP_BANDS[$v][2], catalog_url(without('tdp', $v))];
    }
}
if ($filters['price_min'] !== '' || $filters['price_max'] !== '') {
    $chips[] = [($filters['price_min'] ?: '0') . '–' . ($filters['price_max'] ?: '∞') . ' €', catalog_url(['price_min' => '', 'price_max' => ''])];
}
$checked = static fn (string $k, string $v): string => in_array($v, $filters[$k], true) ? ' checked' : '';
$socketLabel = $cat === 'cpu' ? 'Procesora ligzda' : 'Ligzda';
?>
<div id="app-data" data-csrf="<?= e(Auth::csrfToken()) ?>" data-api="<?= e(url('api/build.php')) ?>"></div>
<div class="crumbs">Katalogs / <?= e(CAT_TITLE[$cat]) ?></div>
<div class="page-head">
  <div>
    <h1 class="page-title" style="font-size:1.9rem;font-weight:500">Atrodi nākamo jaudas soli.</h1>
    <p class="page-sub">Salīdzini parametrus un veikalu cenas. Pievieno tikai to, kas der.</p>
  </div>
  <form method="get" action="<?= e(url('catalog.php')) ?>" style="min-width:min(100%,19rem)">
    <input type="hidden" name="cat" value="<?= e($cat) ?>">
    <div style="position:relative"><span style="position:absolute;left:.8rem;top:.7rem;color:var(--muted)"><?= icon('search', 16) ?></span>
      <input class="input" style="padding-left:2.4rem" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Meklēt modeli vai ražotāju…" aria-label="Meklēt"></div>
  </form>
</div>

<nav class="cat-tabs" aria-label="Kategorijas">
  <?php foreach ($cats as $c): ?>
    <a class="cat-tab<?= $c['slug'] === $cat ? ' is-active' : '' ?>" href="<?= e(url('catalog.php?cat=' . $c['slug'])) ?>"><?= icon($c['slug'], 15) ?><?= e($c['name']) ?></a>
  <?php endforeach; ?>
</nav>

<div class="catalog">
  <form class="card filters" method="get" action="<?= e(url('catalog.php')) ?>" id="filters">
    <input type="hidden" name="cat" value="<?= e($cat) ?>">
    <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
    <h2><?= icon('sliders', 16) ?> Filtri <a href="<?= e(url('catalog.php?cat=' . $cat)) ?>">Notīrīt</a></h2>
    <div class="f-group">
      <label class="switch"><span>Tikai saderīgās detaļas</span>
        <input type="checkbox" name="compat" value="1"<?= $compat ? ' checked' : '' ?><?= $draftParts === [] ? ' disabled' : '' ?> onchange="this.form.submit()"></label>
      <p class="hint" style="font-size:.72rem;color:var(--faint);margin-top:.4rem"><?= $draft && $draftParts ? 'Ar komplektāciju «' . e((string) $draft['name']) . '»' : 'Pievieno detaļu komplektācijai, lai filtrētu pēc saderības.' ?></p>
    </div>
    <div class="f-group"><h3>Cena, €</h3>
      <div class="f-range">
        <input class="input" type="number" min="0" step="1" name="price_min" value="<?= e($filters['price_min']) ?>" placeholder="no" aria-label="Cena no" onchange="this.form.submit()">
        <input class="input" type="number" min="0" step="1" name="price_max" value="<?= e($filters['price_max']) ?>" placeholder="līdz" aria-label="Cena līdz" onchange="this.form.submit()">
      </div></div>
    <?php
    $groups = [['brand', 'Ražotājs', $facets['brand']], ['socket', $socketLabel, $facets['socket']], ['cores', 'Kodolu skaits', $facets['cores']], ['memory_type', 'Atmiņas tips', $facets['memory_type']]];
    foreach ($groups as [$key, $label, $values]):
        if (count($values) < 1 || (in_array($key, ['socket', 'cores'], true) && !in_array($cat, ['cpu', 'motherboard'], true)) || ($key === 'cores' && $cat !== 'cpu') || ($key === 'memory_type' && !in_array($cat, ['motherboard', 'ram'], true))) { continue; }
    ?>
    <div class="f-group"><h3><?= e($label) ?></h3>
      <?php foreach ($values as $val => $n): ?>
        <label class="f-check"><input type="checkbox" name="<?= e($key) ?>[]" value="<?= e((string) $val) ?>"<?= $checked($key, (string) $val) ?> onchange="this.form.submit()"><?= e($key === 'cores' ? "$val kodoli" : (string) $val) ?><span class="n"><?= (int) $n ?></span></label>
      <?php endforeach; ?></div>
    <?php endforeach; ?>
    <?php if (in_array($cat, ['cpu', 'gpu'], true)): ?>
    <div class="f-group"><h3>Siltuma jauda (TDP)</h3>
      <?php foreach (ComponentRepository::TDP_BANDS as $key => [, , $label]): if ($facets['tdp'][$key] === 0) { continue; } ?>
        <label class="f-check"><input type="checkbox" name="tdp[]" value="<?= e($key) ?>"<?= $checked('tdp', $key) ?> onchange="this.form.submit()"><?= e($label) ?><span class="n"><?= (int) $facets['tdp'][$key] ?></span></label>
      <?php endforeach; ?></div>
    <?php endif; ?>
    <p class="hint" style="font-size:.72rem;color:var(--accent);display:flex;gap:.4rem;align-items:center"><?= icon('bolt', 12) ?> Filtri tiek piemēroti uzreiz.</p>
  </form>

  <section>
    <div class="result-bar">
      <strong><?= (int) $res['total'] ?> <?= e(CAT_PLURAL[$cat]) ?></strong>
      <?php foreach ($chips as [$label, $href]): ?><a class="chip" href="<?= e($href) ?>"><?= e($label) ?> ×</a><?php endforeach; ?>
      <button class="btn btn-sm btn-primary" id="compare-btn" type="submit" form="compare-form" hidden>Salīdzināt (<span>0</span>)</button>
      <form class="sort" method="get" action="<?= e(url('catalog.php')) ?>">
        <?php foreach ($_GET as $k => $v): if ($k === 'sort' || $k === 'page') { continue; } foreach ((array) $v as $vv): ?>
          <input type="hidden" name="<?= e((string) $k) ?><?= is_array($v) ? '[]' : '' ?>" value="<?= e((string) $vv) ?>"><?php endforeach; endforeach; ?>
        Kārtot:
        <select class="select" style="width:auto" name="sort" onchange="this.form.submit()" aria-label="Kārtot">
          <?php foreach (['popular' => 'Pēc popularitātes', 'price_asc' => 'Cena: zemākā', 'price_desc' => 'Cena: augstākā', 'name' => 'Pēc nosaukuma'] as $v => $l): ?>
            <option value="<?= e($v) ?>"<?= $filters['sort'] === $v ? ' selected' : '' ?>><?= e($l) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>
    <?php if ($draft && $draftParts): ?>
      <div class="compat-strip"><span><?= icon('shield', 13) ?> Saderība ar «<?= e((string) $draft['name']) ?>»<?php if (isset($draftParts['motherboard'])): ?> · <?= e((string) $draftParts['motherboard']['name']) ?><?= $draftParts['motherboard']['socket'] ? ' · ' . e((string) $draftParts['motherboard']['socket']) : '' ?><?php endif; ?></span><a href="<?= e(url('index.php')) ?>">Mainīt komplektāciju</a></div>
    <?php endif; ?>
    <?php if ($cat === 'cpu' && array_filter($res['items'], static fn (array $i): bool => (bool) preg_match('/Ryzen \d 9\d{3}/', $i['name']))): ?>
      <div class="note-strip"><?= icon('info', 14) ?> Ryzen 9000 procesoriem var būt nepieciešams mātesplates BIOS atjauninājums.</div>
    <?php endif; ?>

    <form id="compare-form" method="get" action="<?= e(url('compare.php')) ?>"></form>
    <?php if (!$res['items']): ?>
      <div class="card card-pad muted">Nekas netika atrasts. Pamēģini noņemt kādu filtru.</div>
    <?php endif; ?>
    <div class="products">
      <?php foreach ($res['items'] as $it):
          $picked = in_array((int) $it['id'], $inBuild, true);
          $badge = $picked ? '✓ Komplektācijā' : ($it['socket'] && $it['category_slug'] === 'cpu' ? $it['socket'] . ' platforma' : $it['brand']);
      ?>
      <article class="card product<?= $picked ? ' is-picked' : '' ?>">
        <div class="product-img"><span class="badge<?= $picked ? ' badge-ok' : '' ?>"><?= e($badge) ?></span><?= component_img($it) ?: icon($it['category_slug'], 1) ?></div>
        <div class="product-body">
          <h2 class="product-name"><a href="<?= e(url('part.php?id=' . (int) $it['id'])) ?>"><?= e($it['name']) ?></a></h2>
          <div class="product-meta"><?= e($it['summary']) ?></div>
          <div class="chips">
            <?php if ($it['socket']): ?><span class="chip"><?= e($it['socket']) ?></span><?php endif; ?>
            <?php if ($it['tdp_w'] > 0 && $it['category_slug'] !== 'psu'): ?><span class="chip"><?= (int) $it['tdp_w'] ?> W TDP</span><?php endif; ?>
            <?php if ($it['memory_type']): ?><span class="chip"><?= e($it['memory_type']) ?></span><?php endif; ?>
            <?php if ($compat): ?><span class="chip-ok" title="Saderīgs ar komplektāciju" style="color:var(--accent)"><?= icon('shield', 14) ?></span><?php endif; ?>
          </div>
          <?php render_prices($it['prices'], $it['compare_url'], true); ?>
          <div class="product-foot">
            <label><input type="checkbox" name="ids[]" value="<?= (int) $it['id'] ?>" form="compare-form"> Salīdzināt</label>
            <?php if ($picked): ?>
              <button class="btn btn-sm" type="button" disabled><?= icon('check', 14) ?> Izvēlēts</button>
            <?php elseif ($user): ?>
              <button class="btn btn-sm btn-primary" type="button" data-add="<?= (int) $it['id'] ?>"><?= icon('plus', 14) ?> Pievienot</button>
            <?php else: ?>
              <a class="btn btn-sm btn-primary" href="<?= e(url('login.php?next=catalog.php')) ?>"><?= icon('plus', 14) ?> Pievienot</a>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <?php if ($res['total'] > 0): $from = ($res['page'] - 1) * ComponentRepository::PER_PAGE + 1; ?>
    <div class="pager">
      <span>Rāda <?= $from ?>–<?= $from + count($res['items']) - 1 ?> no <?= (int) $res['total'] ?> <?= e(CAT_DATIVE[$cat]) ?></span>
      <nav aria-label="Lapas">
        <?php if ($res['page'] > 1): ?><a href="<?= e(catalog_url(['page' => $res['page'] - 1])) ?>">Iepriekšējā</a><?php endif; ?>
        <?php for ($p = 1; $p <= $res['pages']; $p++): ?>
          <a class="<?= $p === $res['page'] ? 'is-on' : '' ?>" href="<?= e(catalog_url(['page' => $p])) ?>"><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($res['page'] < $res['pages']): ?><a href="<?= e(catalog_url(['page' => $res['page'] + 1])) ?>">Nākamā</a><?php endif; ?>
      </nav>
    </div>
    <?php endif; ?>
  </section>
</div>
<?php render_footer(['catalog.js']);
