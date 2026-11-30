<?php
declare(strict_types=1);

// Masveida veikalu saišu pievienošana no CSV: php bin/import_links.php links.csv
// Kolonnas (atdalītājs ; vai ,):  detaļa (id vai precīzs nosaukums) ; veikals ; saite uz produkta lapu
// Katrai rindai cena tiek uzreiz nolasīta no lapas un saglabāta kā source='shop'; tā aizstāj paraugcenu tajā veikalā.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tikai komandrindai.');
}
require __DIR__ . '/../src/autoload.php';

$file = $argv[1] ?? '';
if (!is_file($file)) {
    exit("Lietošana: php bin/import_links.php links.csv\n");
}
$handle = fopen($file, 'rb');
$first = (string) fgets($handle);
rewind($handle);
$delim = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
$pdo = Db::pdo();
$byId = $pdo->prepare('SELECT id, name FROM components WHERE id = ?');
$byName = $pdo->prepare('SELECT id, name FROM components WHERE name = ?');
$ok = $bad = 0;
$last = 0.0;

while (($row = fgetcsv($handle, 0, $delim)) !== false) {
    $row = array_map('trim', $row);
    if (count($row) < 3 || $row[0] === '' || in_array(strtolower($row[0]), ['component', 'detaļa', 'detala', 'id'], true)) {
        continue;
    }
    [$ref, $store, $url] = $row;
    $stmt = ctype_digit($ref) ? $byId : $byName;
    $stmt->execute([$ref]);
    $c = $stmt->fetch();
    if (!$c) { echo "NAV DETAĻAS  $ref\n"; $bad++; continue; }
    if (!Url::isSafeHttp($url) || $store === '') { echo "NEDERĪGA RINDA  {$c['name']} / $store / $url\n"; $bad++; continue; }
    $gap = microtime(true) - $last;
    if ($last > 0 && $gap < 2.0) { usleep((int) ((2.0 - $gap) * 1_000_000)); }
    $last = microtime(true);
    try {
        $found = ShopPriceReader::read(Http::get($url));
        if ($found === null) { echo "NAV CENAS    {$c['name']} @ $store: lapā nav atrasta EUR cena (pārbaudi ar bin/check_url.php)\n"; $bad++; continue; }
        PriceRepository::recordShopPrice((int) $c['id'], $store, $found['price'], $url);
        echo "PIEVIENOTS   {$c['name']} @ $store: {$found['price']} EUR ({$found['method']})\n";
        $ok++;
    } catch (Throwable $t) {
        echo "KĻŪDA        {$c['name']} @ $store: {$t->getMessage()}\n";
        $bad++;
    }
}
fclose($handle);
echo "Gatavs: pievienoti $ok, neizdevās $bad.\n";
