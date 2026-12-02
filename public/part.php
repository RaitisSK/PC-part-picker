<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$user = Auth::user();
$c = ComponentRepository::find((int) ($_GET['id'] ?? 0));
if ($c === null) {
    http_response_code(404);
    render_header('catalog', 'Detaļa nav atrasta');
    echo '<div class="card card-pad"><h1 style="font-size:1.4rem;font-weight:500">Detaļa nav atrasta</h1><p class="muted" style="margin:.5rem 0 1rem">Iespējams, tā ir noņemta no kataloga.</p><a class="btn" href="' . e(url('catalog.php')) . '">Uz katalogu</a></div>';
    render_footer();
    exit;
}

$summary = PriceRepository::forComponent((int) $c['id']);
$series = [];
foreach (PriceRepository::history((int) $c['id']) as $store => $points) {
    $series[] = ['name' => $store, 'points' => $points];
}
$inBuild = false;
if ($user && class_exists('Draft')) {
    $inBuild = in_array((int) $c['id'], array_map('intval', array_values(Draft::get()['parts'])), true);
}

$specs = component_specs($c);

render_header('catalog', (string) $c['name']);
?>
<div id="app-data" data-csrf="<?= e(Auth::csrfToken()) ?>" data-api="<?= e(url('api/build.php')) ?>"></div>
<div class="crumbs"><a href="<?= e(url('catalog.php?cat=' . $c['category_slug'])) ?>">Katalogs / <?= e(mb_strtoupper((string) $c['category_name'])) ?></a></div>
<div class="page-head">
  <div><h1 class="page-title" style="font-size:1.9rem;font-weight:500"><?= e($c['name']) ?></h1><p class="page-sub"><?= e($c['summary']) ?></p></div>
  <div class="page-actions">
    <?php if ($inBuild): ?><button class="btn" disabled><?= icon('check', 14) ?> Komplektācijā</button>
    <?php elseif ($user): ?><button class="btn btn-primary" data-add="<?= (int) $c['id'] ?>"><?= icon('plus', 14) ?> Pievienot komplektācijai</button>
    <?php else: ?><a class="btn btn-primary" href="<?= e(url('login.php?next=catalog.php')) ?>"><?= icon('plus', 14) ?> Pievienot komplektācijai</a><?php endif; ?>
  </div>
</div>
<div class="layout">
  <div class="stack">
    <?php if (($heroImg = component_img($c, 'part-hero')) !== ''): ?><section class="card part-hero-card"><?= $heroImg ?></section><?php endif; ?>
    <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500;margin-bottom:.8rem">Specifikācijas</h2>
      <dl class="spec-grid">
        <?php foreach ($specs as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e((string) $v) ?></dd></div><?php endforeach; ?>
      </dl></section>
    <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500;margin-bottom:.8rem">Cenu vēsture</h2>
      <div class="chart-wrap" data-price-chart data-series="<?= e((string) json_encode($series, JSON_UNESCAPED_UNICODE)) ?>"></div>
      <div class="chart-legend"></div></section>
  </div>
  <aside class="card card-pad"><h2 style="font-size:1rem;font-weight:500;margin-bottom:.8rem">Veikalu cenas</h2>
    <?php render_prices($summary, $c['compare_url'], false); ?>
    <p class="fineprint">Cenas ir piemēri, nevis aktuāli veikalu piedāvājumi. Piegāde nav iekļauta.</p></aside>
</div>
<?php render_footer(['chart.js', 'catalog.js']);
