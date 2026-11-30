<?php
declare(strict_types=1);

// Pārbauda, vai no veikala produkta lapas var nolasīt cenu:  php bin/check_url.php "https://..."
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Tikai komandrindai.');
}
require __DIR__ . '/../src/autoload.php';

$url = $argv[1] ?? '';
if ($url === '') {
    exit("Lietošana: php bin/check_url.php \"https://veikals.lv/produkts\"\n");
}
try {
    $html = Http::get($url);
    $found = ShopPriceReader::read($html);
    echo 'Lapa ielādēta (' . strlen($html) . " baiti).\n";
    // Saglabā saņemto lapu, lai var apskatīt, ko serveris patiešām atdeva (storage/last_page.html).
    file_put_contents(dirname(__DIR__) . '/storage/last_page.html', $html);
    echo "Saņemtā lapa saglabāta: storage/last_page.html\n";
    if ($found === null) {
        echo "Cena NAV atrasta. Lapā nav schema.org Product ar EUR cenu (JSON-LD, meta vai microdata).\n";
        echo 'JSON-LD blokus lapā: ' . substr_count($html, 'application/ld+json') . "\n";
        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $html))));
        echo 'Lapas teksts (pirmās 400 rakstzīmes): ' . mb_substr($text, 0, 400) . "\n";
        if (strlen($html) < 8000) {
            echo "Lapa ir ļoti maza: tā visticamāk NAV rezultātu lapa (aizsardzība pret skriptiem, novirzīšana vai paziņojums).\n";
        }
        exit(1);
    }
    echo "Cena: {$found['price']} EUR (metode: {$found['method']})\n";
} catch (Throwable $t) {
    echo 'KĻŪDA: ' . $t->getMessage() . "\n";
    exit(1);
}