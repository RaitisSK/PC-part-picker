<?php
declare(strict_types=1);

// Cenu atjaunināšana no salidzini.lv: zemākā cena no veikaliem ar 5 zvaigznēm.
// Palaišana: php bin/update_prices.php  (XAMPP: C:\xampp\php\php.exe bin\update_prices.php)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tikai komandrindai.');
}
require __DIR__ . '/../src/autoload.php';

$components = Db::pdo()->query("SELECT id, name, compare_url FROM components WHERE compare_url IS NOT NULL AND compare_url <> ''")->fetchAll();
$fetcher = new SalidziniFetcher();
$updated = $skipped = 0;

foreach ($components as $i => $c) {
    if ($i > 0) {
        sleep(2);   // pieklājīgs temps: ne vairāk kā viens pieprasījums ik 2 sekundēs
    }
    try {
        $best = SalidziniFetcher::lowestFiveStar(SalidziniFetcher::parseOffers($fetcher->fetch((string) $c['compare_url'])));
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
echo "Gatavs: atjaunināti $updated, izlaisti $skipped.\n";
