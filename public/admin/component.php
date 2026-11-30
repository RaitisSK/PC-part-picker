<?php
declare(strict_types=1);
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireAdmin();
$id = (int) ($_GET['id'] ?? 0);
$cats = ComponentRepository::categories();
$existing = $id > 0 ? ComponentRepository::find($id) : null;
if ($id > 0 && $existing === null) {
    http_response_code(404);
    exit('Detaļa nav atrasta.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = $_POST;
    if (!Auth::checkCsrf($in['csrf'] ?? null)) {
        $errors[] = 'Sesija beigusies, mēģini vēlreiz.';
    } else {
        $errors = validateComponent($in);
        if ($errors === []) {
            $data = normalizeComponent($in);
            $id = $existing ? $id : ComponentRepository::create($data);
            if ($existing) {
                ComponentRepository::update($id, $data);
            }
            PriceRepository::syncAdminRows($id, $data['prices']);
            redirect(url('admin/index.php?saved=1'));
        }
    }
    $form = $in + ['prices' => []];
} else {
    $form = ($existing ?? ['category_id' => $cats[0]['id'] ?? 1, 'tdp_w' => 0, 'requires_expo' => 0]) + array_fill_keys(
        ['name', 'brand', 'summary', 'socket', 'memory_type', 'psu_w', 'length_mm', 'height_mm', 'max_gpu_mm', 'max_cooler_mm', 'cores', 'threads', 'boost_ghz', 'compare_url'], '');
    $form['prices'] = array_map(static fn (array $r): array => ['store' => $r['store_name'], 'price' => (string) $r['price'], 'url' => $r['url'], 'auto' => $r['source'] === 'shop' ? '1' : ''],
        $id > 0 ? PriceRepository::adminRows($id) : []);
}
$form['prices'] = array_values($form['prices']);
$priceRowCount = max(3, count($form['prices']) + 1);
while (count($form['prices']) < $priceRowCount) {
    $form['prices'][] = ['store' => '', 'price' => '', 'url' => '', 'auto' => ''];
}

$field = static function (string $label, string $name, string $type = 'text', string $hint = '') use ($form): void {
    echo '<div class="field"><label for="f-' . e($name) . '">' . e($label) . '</label><input class="input" id="f-' . e($name) . '" name="' . e($name) . '" type="' . e($type) . '"'
        . ($type === 'number' ? ' min="0" step="any"' : '') . ' value="' . e((string) ($form[$name] ?? '')) . '">'
        . ($hint !== '' ? '<span class="hint">' . e($hint) . '</span>' : '') . '</div>';
};

render_header('admin', $existing ? 'Labot detaļu' : 'Jauna detaļa');
?>
<div class="crumbs"><a href="<?= e(url('admin/index.php')) ?>">Administrēšana / Detaļas</a></div>
<div class="page-head"><h1 class="page-title" style="font-size:1.9rem;font-weight:500"><?= $existing ? 'Labot: ' . e($existing['name']) : 'Jauna detaļa' ?></h1></div>
<?php if ($errors): ?><div class="errors" style="margin-bottom:1rem"><?php foreach ($errors as $m): ?><p><?= e($m) ?></p><?php endforeach; ?></div><?php endif; ?>
<form class="stack" method="post">
  <input type="hidden" name="csrf" value="<?= e(Auth::csrfToken()) ?>">
  <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500">Pamata dati</h2>
    <div class="form-row" style="margin-top:1rem">
      <div class="field"><label for="f-category_id">Kategorija</label><select class="select" id="f-category_id" name="category_id">
        <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) ($form['category_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <?php $field('Nosaukums', 'name'); $field('Ražotājs', 'brand'); ?>
    </div>
    <div class="form-row" style="margin-top:1rem"><?php $field('Īss apraksts (kartei)', 'summary', 'text', 'Piem. AM5 · 8 kodoli / 16 pavedieni'); ?></div>
  </section>
  <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500">Saderības parametri</h2>
    <p class="muted" style="font-size:.78rem;margin:.3rem 0 1rem">Aizpildi tikai tos laukus, kas attiecas uz kategoriju; tukšs lauks nozīmē, ka noteikums netiek pārbaudīts.</p>
    <div class="form-row">
      <?php $field('Ligzda (CPU, mātesplate)', 'socket'); ?>
      <div class="field"><label for="f-memory_type">Atmiņas tips (mātesplate, RAM)</label><select class="select" id="f-memory_type" name="memory_type">
        <?php foreach (['' => '—', 'DDR4' => 'DDR4', 'DDR5' => 'DDR5'] as $v => $l): ?><option value="<?= e($v) ?>"<?= (string) ($form['memory_type'] ?? '') === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <?php $field('TDP, W (jaudas patēriņš)', 'tdp_w', 'number'); $field('Barošanas bloka jauda, W', 'psu_w', 'number'); $field('Garums, mm (videokarte)', 'length_mm', 'number');
            $field('Augstums, mm (CPU dzesētājs)', 'height_mm', 'number'); $field('Maks. videokarte, mm (korpuss)', 'max_gpu_mm', 'number'); $field('Maks. dzesētājs, mm (korpuss)', 'max_cooler_mm', 'number');
            $field('Kodoli', 'cores', 'number'); $field('Pavedieni', 'threads', 'number'); $field('Maks. takts, GHz', 'boost_ghz', 'text'); ?>
    </div>
    <label class="f-check" style="margin-top:1rem"><input type="checkbox" name="requires_expo" value="1"<?= !empty($form['requires_expo']) ? ' checked' : '' ?>> Atmiņai jāieslēdz EXPO/XMP profils (rāda brīdinājumu)</label>
  </section>
  <section class="card card-pad"><h2 style="font-size:1rem;font-weight:500">Cenas un saites</h2>
    <p class="muted" style="font-size:.78rem;margin:.3rem 0 1rem">Ievadi cenas un saites uz šo produktu dažādos veikalos. Lai automātiski atjauninātu cenas, ievadi saiti uz produkta lapu veikalā un atzīmē "Auto". Tad izpildi skriptu C:\faila lokācīju\ bin\update_prices.php terminālī, lai veikalu cenas tiktu rādītas šajā internet lapā.</p>
    <div class="form-row" style="margin-bottom:1rem"><?php $field('Salidzini.lv saite uz šo produktu', 'compare_url', 'url'); ?></div>
    <?php foreach ($form['prices'] as $i => $row): ?>
      <div class="form-row" style="margin-bottom:.6rem">
        <input class="input" name="prices[<?= $i ?>][store]" value="<?= e((string) $row['store']) ?>" placeholder="Veikals" aria-label="Veikals">
        <input class="input" name="prices[<?= $i ?>][price]" value="<?= e((string) $row['price']) ?>" placeholder="Cena, EUR" inputmode="decimal" aria-label="Cena">
        <input class="input" name="prices[<?= $i ?>][url]" value="<?= e((string) $row['url']) ?>" placeholder="Saite uz produkta lapu (https://…)" aria-label="Saite">
        <label class="f-check"><input type="checkbox" name="prices[<?= $i ?>][auto]" value="1"<?= !empty($row['auto']) ? ' checked' : '' ?>> Auto</label>
      </div>
    <?php endforeach; ?>
  </section>
  <div class="page-actions"><button class="btn btn-primary" type="submit"><?= icon('save', 15) ?> Saglabāt</button><a class="btn" href="<?= e(url('admin/index.php')) ?>">Atcelt</a></div>
</form>
<?php render_footer();
