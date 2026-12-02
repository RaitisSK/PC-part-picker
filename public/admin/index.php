<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireAdmin();
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireAdmin();
    if (Auth::checkCsrf($_POST['csrf'] ?? null) && ($_POST['action'] ?? '') === 'delete') {
        $goneFiles = ComponentRepository::allFiles((int) ($_POST['id'] ?? 0));
        ComponentRepository::delete((int) ($_POST['id'] ?? 0));
        foreach ($goneFiles as $goneFile) {
            ImageStore::delete($goneFile);
        }
        redirect(url('admin/index.php?deleted=1'));
    }
}
if (isset($_GET['deleted'])) { $notice = 'Detaļa dzēsta.'; }
if (isset($_GET['saved'])) { $notice = 'Detaļa saglabāta.'; }

$cats = ComponentRepository::categories();
$cat = in_array($_GET['cat'] ?? '', array_column($cats, 'slug'), true) ? (string) $_GET['cat'] : '';
$q = trim((string) ($_GET['q'] ?? ''));
$rows = ComponentRepository::adminList($cat, $q);

render_header('admin', 'Administrēšana');
?>
<div class="crumbs">Administrēšana / Detaļas</div>
<div class="page-head">
  <div><h1 class="page-title" style="font-size:1.9rem;font-weight:500">Detaļas un cenas</h1><p class="page-sub">Pievieno, labo un dzēs detaļas; ievadi veikalu cenas un saites.</p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('admin/component.php')) ?>"><?= icon('plus', 15) ?> Jauna detaļa</a></div>
</div>
<?php if ($notice !== ''): ?><div class="alert alert-ok" style="margin-bottom:1rem"><?= icon('check', 16) ?><div><?= e($notice) ?></div></div><?php endif; ?>
<form class="filter-row" method="get" action="<?= e(url('admin/index.php')) ?>">
  <select class="select" style="width:auto" name="cat" onchange="this.form.submit()" aria-label="Kategorija">
    <option value="">Visas kategorijas</option>
    <?php foreach ($cats as $c): ?><option value="<?= e($c['slug']) ?>"<?= $cat === $c['slug'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <input class="input" style="width:16rem" type="search" name="q" value="<?= e($q) ?>" placeholder="Meklēt nosaukumu vai ražotāju…" aria-label="Meklēt">
  <button class="btn" type="submit">Meklēt</button>
</form>
<div class="card table-scroll"><table class="table">
  <thead><tr><th></th><th>Nosaukums</th><th>Kategorija</th><th>Ražotājs</th><th class="r">Galvenā cena</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td style="width:3.6rem"><?= component_img($r, 'admin-thumb') ?></td><td><a href="<?= e(url('admin/component.php?id=' . (int) $r['id'])) ?>"><?= e($r['name']) ?></a></td><td><?= e($r['category_name']) ?></td><td><?= e($r['brand']) ?></td>
      <td class="r mono"><?= $r['price'] !== null ? e(money((float) $r['price'])) : '–' ?></td>
      <td class="r" style="white-space:nowrap"><a class="btn btn-sm" href="<?= e(url('admin/component.php?id=' . (int) $r['id'])) ?>">Labot</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Dzēst šo detaļu? Tā tiks noņemta arī no komplektācijām.')">
          <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-sm" type="submit"><?= icon('trash', 13) ?> Dzēst</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">Nekas netika atrasts.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php render_footer();
