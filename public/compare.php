<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

$ids = compareIds($_GET['ids'] ?? null);
$found = ComponentRepository::findMany($ids);
$items = [];
foreach ($ids as $id) {
    if (isset($found[$id])) {
        $items[] = $found[$id];
    }
}
$prices = PriceRepository::forComponents(array_column($items, 'id'));
$specRows = [];
foreach ($items as $c) {
    foreach (array_keys(component_specs($c)) as $k) {
        $specRows[$k] = true;
    }
}
$min = null;
foreach ($items as $c) {
    $p = $prices[(int) $c['id']]['main']['price'] ?? null;
    if ($p !== null && ($min === null || $p < $min)) { $min = $p; }
}

render_header('catalog', 'Salīdzināšana');
?>
<div class="crumbs"><a href="<?= e(url('catalog.php')) ?>">Katalogs / Salīdzināšana</a></div>
<div class="page-head"><div><h1 class="page-title" style="font-size:1.9rem;font-weight:500">Salīdzini detaļas</h1><p class="page-sub">Līdz 3 detaļām pēc vienādiem parametriem.</p></div></div>
<?php if (count($items) < 2): ?>
  <div class="card card-pad"><p class="muted" style="margin-bottom:1rem">Izvēlies vismaz divas detaļas katalogā, atzīmējot «Salīdzināt».</p><a class="btn btn-primary" href="<?= e(url('catalog.php')) ?>">Uz katalogu</a></div>
<?php else: ?>
<div class="card table-scroll"><table class="cmp-table">
  <thead><tr><th></th><?php foreach ($items as $c): ?><th style="width:auto"><?= component_img($c, 'cmp-img') ?><a href="<?= e(url('part.php?id=' . (int) $c['id'])) ?>" style="color:var(--text);font-size:.95rem;font-weight:500"><?= e($c['name']) ?></a></th><?php endforeach; ?></tr></thead>
  <tbody>
    <tr><th>Cena</th><?php foreach ($items as $c): $s = $prices[(int) $c['id']]; ?><td><?php render_prices($s, $c['compare_url'], true); ?>
      <?php if (($s['main']['price'] ?? null) !== null && $s['main']['price'] === $min && count($items) > 1): ?><span class="badge badge-ok" style="margin-top:.4rem">Zemākā cena</span><?php endif; ?></td><?php endforeach; ?></tr>
    <?php foreach (array_keys($specRows) as $label): ?>
      <tr><th><?= e($label) ?></th><?php foreach ($items as $c): $v = component_specs($c)[$label] ?? null; ?><td class="mono"><?= $v === null ? '<span class="muted">–</span>' : e((string) $v) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php render_footer();
