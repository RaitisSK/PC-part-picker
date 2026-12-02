<?php
declare(strict_types=1);

/** Datuma/laika attēlojums cenu atjaunināšanai: 10.11. 04:00 */
function price_time(string $dt): string
{
    return date('d.m. H:i', (int) strtotime($dt));
}

/** Saite uz ārēju vietni (jauna cilne, noopener); neatgriež neko, ja saite nav droša. */
function ext_link(string $href, string $label, string $class = ''): string
{
    if (!Url::isSafeHttp($href)) {
        return '';
    }
    return '<a class="' . e($class) . '" href="' . e($href) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
}

/**
 * Detaļas cenu bloks: galvenā cena ar saiti uz veikalu, pārējās cenas, saite uz salidzini.lv,
 * atjaunināšanas laiks un atzīme "dati novecojuši".
 * $summary = PriceRepository::summarize rezultāts; $compact: kartei rāda tikai 2 papildu cenas.
 */
function render_prices(array $summary, ?string $compareUrl, bool $compact = true): void
{
    $main = $summary['main'];
    if ($main === null) {
        echo '<div class="prices"><div class="price-line">Nav cenas</div></div>';
        return;
    }
    $others = $compact ? array_slice($summary['others'], 0, 2) : $summary['others'];
    $isSal = $main['source'] === 'salidzini';
    $isAuto = $main['source'] !== 'manual';   // nolasīta automātiski (salidzini vai veikala lapa)
    ?>
<div class="prices">
  <div class="price-line is-best">
    <span class="store"><?= e($main['store_name']) ?>
      <?= $isSal ? '<span class="badge-best">5★ ZEMĀKĀ</span>' : '<span class="badge-best">ZEMĀKĀ</span>' ?>
      <?= ext_link((string) $main['url'], icon('external', 12) . '<span class="sr">veikalā</span>', 'ext') ?>
    </span>
    <span class="val"><?= e(money((float) $main['price'])) ?></span>
  </div>
  <?php foreach ($others as $row): ?>
  <div class="price-line">
    <span class="store"><?= e($row['store_name']) ?> <?= ext_link((string) $row['url'], icon('external', 12), 'ext') ?></span>
    <span class="val"><?= e(money((float) $row['price'])) ?></span>
  </div>
  <?php endforeach; ?>
  <div class="price-src">
    <?php if ($isAuto): ?>
      <span>Atjaunināts <?= e(price_time((string) $main['updated_at'])) ?></span>
      <?php if ($summary['stale']): ?><span class="stale">dati novecojuši</span><?php endif; ?>
    <?php endif; ?>
    <?php if ($compareUrl !== null && $compareUrl !== ''): ?>
      <?= ext_link($compareUrl, icon('link', 12) . ' Salīdzināt cenas citur (salidzini.lv)') ?>
    <?php endif; ?>
  </div>
</div>
<?php
}

/** Detaļas specifikāciju rindas (tikai aizpildītās): nosaukums => vērtība. Izmanto detaļas un salīdzināšanas lapa. */
function component_specs(array $c): array
{
    return array_filter([
        'Ražotājs' => $c['brand'], 'Kategorija' => $c['category_name'], 'Ligzda' => $c['socket'], 'Atmiņas tips' => $c['memory_type'],
        'Kodoli / pavedieni' => $c['cores'] ? $c['cores'] . ' / ' . $c['threads'] : null,
        'Maks. takts' => $c['boost_ghz'] ? str_replace('.', ',', (string) $c['boost_ghz']) . ' GHz' : null,
        'TDP' => $c['tdp_w'] > 0 ? $c['tdp_w'] . ' W' : null,
        'Jauda' => $c['psu_w'] ? $c['psu_w'] . ' W' : null,
        'Garums' => $c['length_mm'] ? $c['length_mm'] . ' mm' : null,
        'Augstums' => $c['height_mm'] ? $c['height_mm'] . ' mm' : null,
        'Maks. videokartes garums' => $c['max_gpu_mm'] ? $c['max_gpu_mm'] . ' mm' : null,
        'Maks. dzesētāja augstums' => $c['max_cooler_mm'] ? $c['max_cooler_mm'] . ' mm' : null,
        'EXPO profils' => $c['requires_expo'] ? 'Jā, jāieslēdz BIOS' : null,
    ], static fn ($v): bool => $v !== null && $v !== '');
}

/** Detaļas bilžu adreses: galvenā pirmā, tad papildu (tikai drošie faila nosaukumi). @return list<string> */
function component_image_urls(array $c): array
{
    $urls = [];
    foreach (array_merge([$c['image'] ?? null], (array) ($c['images'] ?? [])) as $file) {
        $u = is_string($file) ? ImageStore::urlFor($file) : null;
        if ($u !== null) {
            $urls[] = $u;
        }
    }
    return $urls;
}

/**
 * <img> detaļas galvenajai bildei (ja ir un nosaukums drošs), citādi tukša virkne. Izsaucējs parasti raksta: component_img($c) ?: icon(...).
 * data-full = bilde, ko palielina dubultklikšķis; data-gallery (ja bilžu ir vairākas) = visas bildes pārlūkošanai palielinājumā.
 */
function component_img(array $c, string $class = ''): string
{
    $src = ImageStore::urlFor($c['image'] ?? null);
    if ($src === null) {
        return '';
    }
    $all = component_image_urls($c);
    $gallery = count($all) > 1 ? ' data-gallery="' . e((string) json_encode($all, JSON_UNESCAPED_SLASHES)) . '"' : '';
    return '<img' . ($class !== '' ? ' class="' . e($class) . '"' : '') . ' src="' . e($src) . '" data-full="' . e($src) . '"' . $gallery
        . ' title="Dubultklikšķis: palielināt" alt="' . e((string) ($c['name'] ?? '')) . '" loading="lazy">';
}
