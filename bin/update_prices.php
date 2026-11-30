<?php
declare(strict_types=1);

// Cenu atjaunināšana no interneta.
//   php bin/update_prices.php            -> viss
//   php bin/update_prices.php shops      -> cenas no veikalu produktu lapām (rindas ar source='shop')
//   php bin/update_prices.php salidzini  -> zemākā 5★ cena no salidzini.lv (detaļām ar compare_url)
// XAMPP: C:\xampp\php\php.exe bin\update_prices.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tikai komandrindai.');
}
require __DIR__ . '/../src/autoload.php';

$only = $argv[1] ?? 'all';
$last = 0.0;
/** Pieklājīgs temps: ne biežāk kā viens pieprasījums ik 2 sekundēs. */
$wait = static function () use (&$last): void {
    $gap = microtime(true) - $last;
    if ($last > 0 && $gap < 2.0) {
        usleep((int) ((2.0 - $gap) * 1_000_000));
    }
    $last = microtime(true);
};
$updated = $skipped = 0;
$pdo = Db::pdo();

if ($only === 'all' || $only === 'shops') {
    echo "== Veikalu produktu lapas ==\n";
    $rows = $pdo->query("SELECT r.component_id, r.store_name, r.url, c.name FROM retailer_prices r JOIN components c ON c.id = r.component_id WHERE r.source = 'shop' AND r.url <> ''")->fetchAll();
    foreach ($rows as $r) {
        $wait();
        try {
            $found = ShopPriceReader::read(Http::get((string) $r['url']));
            if ($found === null) {
                echo "IZLAISTS  {$r['name']} @ {$r['store_name']}: lapā nav atrasta EUR cena, vecā cena paliek\n";
                $skipped++;
                continue;
            }
            $changed = PriceRepository::recordShopPrice((int) $r['component_id'], (string) $r['store_name'], $found['price'], (string) $r['url']);
            echo ($changed ? 'MAINĪTA   ' : 'BEZ MAIŅAS ') . "{$r['name']} @ {$r['store_name']}: {$found['price']} EUR ({$found['method']})\n";
            $updated++;
        } catch (Throwable $t) {
            echo "KĻŪDA     {$r['name']} @ {$r['store_name']}: {$t->getMessage()}\n";
            $skipped++;
        }
    }
}

if ($only === 'all' || $only === 'salidzini') {
    echo "== salidzini.lv (zemākā 5★ cena) ==\n";
    $components = $pdo->query("SELECT id, name, compare_url FROM components WHERE compare_url IS NOT NULL AND compare_url <> ''")->fetchAll();
    foreach ($components as $c) {
        $wait();
        try {
            $best = SalidziniFetcher::lowestFiveStar(SalidziniFetcher::parseOffers(Http::get((string) $c['compare_url'])));
            if ($best === null) {
                echo "IZLAISTS  {$c['name']}: nav 5★ piedāvājumu, vecā cena paliek\n";
                $skipped++;
                continue;
            }
            $changed = PriceRepository::recordBestOffer((int) $c['id'], $best['shop'], $best['price'], $best['url']);
            echo ($changed ? 'MAINĪTA   ' : 'BEZ MAIŅAS ') . "{$c['name']}: {$best['shop']} {$best['price']} EUR\n";
            $updated++;
        } catch (Throwable $t) {
            echo "KĻŪDA     {$c['name']}: {$t->getMessage()}\n";
            $skipped++;
        }
    }
}
echo "Gatavs: atjaunināti $updated, izlaisti $skipped.\n";
