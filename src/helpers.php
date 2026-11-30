<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Riga');

/** Konfigurācija ar punktu atslēgām, piem. config('db.dsn'). */
function config(string $key): mixed
{
    $cfg = config_load();
    foreach (explode('.', $key) as $part) {
        if (!is_array($cfg) || !array_key_exists($part, $cfg)) {
            return null;
        }
        $cfg = $cfg[$part];
    }
    return $cfg;
}

/** Testiem: aizvieto ielādēto konfigurāciju. */
function config_override(array $cfg): void
{
    config_load($cfg);
}

function config_load(?array $override = null): array
{
    static $cfg = null;
    if ($override !== null) {
        $cfg = $override;
    }
    if ($cfg === null) {
        $root = dirname(__DIR__);
        $file = is_file($root . '/config.php') ? $root . '/config.php' : $root . '/config.example.php';
        $cfg = require $file;
    }
    return $cfg;
}

/**
 * Iekšēja saite. Ja config base_url ir tukšs, adrese tiek noteikta automātiski no pašreizējā pieprasījuma
 * (strādā uz XAMPP jebkurā apakšmapē un serverī saknē); mājas lapas /admin un /api apakšmapes tiek ņemtas vērā.
 */
function url(string $path = ''): string
{
    $base = (string) config('base_url');
    if ($base === '') {
        $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        $dir = (string) preg_replace('#/(admin|api)$#', '', $dir);
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $base = ($host !== '' ? ($https ? 'https' : 'http') . '://' . $host : '') . $dir;
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** HTML izvades aizsardzība (XSS). Visi lietotāja/admina ievadītie teksti jāiet caur šo. */
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 1599.2 -> "1 599,20 €" (nedalāmas atstarpes). */
function money(float $v): string
{
    return number_format($v, 2, ',', "\u{00A0}") . "\u{00A0}€";
}

/** "Kārlis Ozols" -> "KO". */
function initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $out = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $out .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $out === '' ? '?' : $out;
}

/** Mazas SVG ikonas (stroke, currentColor). */
function icon(string $name, int $size = 16): string
{
    static $paths = [
        'chip' => '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'shield' => '<path d="M12 2l8 3v6c0 5-3.5 9-8 11-4.5-2-8-6-8-11V5z"/><path d="M9 12l2 2 4-4"/>',
        'warning' => '<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>',
        'bolt' => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'external' => '<path d="M7 17L17 7M8 7h9v9"/>',
        'check' => '<path d="M5 12l5 5 9-10"/>',
        'share' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>',
        'save' => '<path d="M5 3h11l4 4v14H5z"/><path d="M8 3v5h7V3M8 21v-7h8v7"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h8"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'more' => '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
        'pencil' => '<path d="M4 20l4-1 11-11-3-3L5 16z"/>',
        'chevron' => '<path d="M6 9l6 6 6-6"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'wrench' => '<path d="M14.5 6.5a4 4 0 0 0-5 5L3 18l3 3 6.5-6.5a4 4 0 0 0 5-5l-3 3-3-1-1-3z"/>',
        'heart' => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        // detaļu kategoriju ikonas
        'cpu' => '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',
        'motherboard' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M8 8h3v3H8zM14 8h2M14 12h2M8 15h8"/>',
        'ram' => '<rect x="2" y="8" width="20" height="8" rx="1"/><path d="M6 16v3M10 16v3M14 16v3M18 16v3M6 11h2M11 11h2M16 11h2"/>',
        'gpu' => '<rect x="2" y="7" width="20" height="10" rx="2"/><circle cx="9" cy="12" r="2.5"/><circle cx="16" cy="12" r="2.5"/>',
        'storage' => '<rect x="3" y="7" width="18" height="10" rx="2"/><path d="M7 12h6"/>',
        'psu' => '<path d="M9 2v6M15 2v6M6 8h12v4a6 6 0 0 1-12 0zM12 18v4"/>',
        'case' => '<rect x="6" y="2" width="12" height="20" rx="2"/><circle cx="12" cy="16" r="2"/><path d="M9 6h6"/>',
        'cooler' => '<circle cx="12" cy="12" r="3"/><path d="M12 9c0-4 2-6 4-6s2 4-1 7M15 12c4 0 6 2 6 4s-4 2-7-1M12 15c0 4-2 6-4 6s-2-4 1-7M9 12c-4 0-6-2-6-4s4-2 7 1"/>',
    ];
    $p = $paths[$name] ?? $paths['info'];
    return '<svg class="i" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $p . '</svg>';
}

/** Pāradresē un beidz izpildi. */
function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

/** "šodien, 14.32" / "vakar, 18.45" / "6. novembrī, 20.10" */
function saved_label(string $dt, ?DateTimeImmutable $now = null): string
{
    static $months = ['janvārī', 'februārī', 'martā', 'aprīlī', 'maijā', 'jūnijā', 'jūlijā', 'augustā', 'septembrī', 'oktobrī', 'novembrī', 'decembrī'];
    $now ??= new DateTimeImmutable();
    $t = new DateTimeImmutable($dt);
    $time = $t->format('H.i');
    $days = (int) $now->setTime(0, 0)->diff($t->setTime(0, 0))->format('%r%a');
    if ($days === 0) {
        return "šodien, $time";
    }
    if ($days === -1) {
        return "vakar, $time";
    }
    return (int) $t->format('j') . '. ' . $months[(int) $t->format('n') - 1] . ", $time";
}

/** Pirmais vārds uzrunas formā (vienkāršs latviešu locījums: Kārlis -> Kārli, Andrejs -> Andrej). */
function vocative(string $fullName): string
{
    $first = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY)[0] ?? '';
    if (preg_match('/(is|s|š)$/u', $first)) {
        return mb_substr($first, 0, mb_strlen($first) - 1) . (str_ends_with($first, 'is') ? 'i' : '');
    }
    return $first;
}

/** Skaitlis no formas lauka ("5,0" -> 5.0); tukšs/nederīgs -> null. */
function formNumber(mixed $v): ?float
{
    $s = str_replace(',', '.', trim((string) $v));
    return ($s !== '' && is_numeric($s)) ? (float) $s : null;
}

/** Administratora formas validācija. @return list<string> kļūdas latviski */
function validateComponent(array $d): array
{
    $err = [];
    if ((int) ($d['category_id'] ?? 0) < 1) {
        $err[] = 'Izvēlies kategoriju.';
    }
    foreach (['name' => ['Nosaukums', 150], 'brand' => ['Ražotājs', 60]] as $k => [$label, $max]) {
        $v = trim((string) ($d[$k] ?? ''));
        if ($v === '' || mb_strlen($v) > $max) {
            $err[] = "$label ir obligāts (līdz $max rakstzīmēm).";
        }
    }
    if (mb_strlen((string) ($d['summary'] ?? '')) > 190) {
        $err[] = 'Apraksts ir pārāk garš (līdz 190 rakstzīmēm).';
    }
    if (!in_array((string) ($d['memory_type'] ?? ''), ['', 'DDR4', 'DDR5'], true)) {
        $err[] = 'Atmiņas tips var būt DDR4 vai DDR5.';
    }
    foreach (['tdp_w' => 2000, 'psu_w' => 3000, 'length_mm' => 1000, 'height_mm' => 1000, 'max_gpu_mm' => 1000, 'max_cooler_mm' => 1000, 'cores' => 255, 'threads' => 255, 'boost_ghz' => 9.9] as $k => $max) {
        $raw = trim((string) ($d[$k] ?? ''));
        if ($raw === '') {
            continue;
        }
        $n = formNumber($raw);
        if ($n === null || $n < 0 || $n > $max) {
            $err[] = "Lauks «$k» ir nederīgs (0–$max).";
        }
    }
    $compare = trim((string) ($d['compare_url'] ?? ''));
    if ($compare !== '' && !Url::isSafeHttp($compare)) {
        $err[] = 'Salidzini.lv saitei jābūt derīgai http/https adresei.';
    }
    foreach ((array) ($d['prices'] ?? []) as $i => $row) {
        $store = trim((string) ($row['store'] ?? ''));
        $price = trim((string) ($row['price'] ?? ''));
        $url = trim((string) ($row['url'] ?? ''));
        if ($store === '' && $price === '' && $url === '') {
            continue;   // tukša rinda
        }
        $n = $i + 1;
        $p = formNumber($price);
        if ($store === '' || mb_strlen($store) > 60) {
            $err[] = "Cenu rindai $n jānorāda veikals (līdz 60 rakstzīmēm).";
        }
        if ($p === null || $p <= 0) {
            $err[] = "Cenu rindai $n cenai jābūt skaitlim, lielākam par nulli.";
        }
        if ($url !== '' && !Url::isSafeHttp($url)) {
            $err[] = "Cenu rindai $n saitei jābūt derīgai http/https adresei.";
        }
    }
    return $err;
}

/** Formas dati -> tipizēti datu bāzes lauki (tukšs = null); tukšās cenu rindas tiek izmestas. */
function normalizeComponent(array $d): array
{
    $int = static fn (string $k): ?int => ($n = formNumber($d[$k] ?? '')) === null ? null : (int) round($n);
    $text = static fn (string $k): ?string => ($s = trim((string) ($d[$k] ?? ''))) === '' ? null : $s;
    $prices = [];
    foreach ((array) ($d['prices'] ?? []) as $row) {
        $store = trim((string) ($row['store'] ?? ''));
        $price = formNumber($row['price'] ?? '');
        if ($store !== '' && $price !== null) {
            $prices[] = ['store' => $store, 'price' => $price, 'url' => trim((string) ($row['url'] ?? '')), 'auto' => !empty($row['auto'])];
        }
    }
    return [
        'category_id' => (int) $d['category_id'], 'name' => trim((string) $d['name']), 'brand' => trim((string) $d['brand']),
        'summary' => trim((string) ($d['summary'] ?? '')), 'socket' => $text('socket'), 'memory_type' => $text('memory_type'),
        'tdp_w' => $int('tdp_w') ?? 0, 'psu_w' => $int('psu_w'), 'length_mm' => $int('length_mm'), 'height_mm' => $int('height_mm'),
        'max_gpu_mm' => $int('max_gpu_mm'), 'max_cooler_mm' => $int('max_cooler_mm'),
        'requires_expo' => empty($d['requires_expo']) ? 0 : 1,
        'cores' => $int('cores'), 'threads' => $int('threads'), 'boost_ghz' => formNumber($d['boost_ghz'] ?? ''),
        'compare_url' => $text('compare_url'), 'prices' => $prices,
    ];
}

/** "?ids[]=3&ids[]=5" -> [3, 5]: unikāli pozitīvi skaitļi, ne vairāk kā 3. */
function compareIds(mixed $raw): array
{
    if (!is_array($raw)) {
        return [];
    }
    $ids = [];
    foreach ($raw as $v) {
        $n = (int) $v;
        if ($n > 0 && (string) $n === trim((string) $v) && !in_array($n, $ids, true)) {
            $ids[] = $n;
        }
    }
    return array_slice($ids, 0, 3);
}

/** Kļūdas ziņojums vienā žurnāla rindā (storage/reports.log). */
function formatReport(array $in, ?int $userId, DateTimeImmutable $now): string
{
    $flat = static fn (string $s, int $max): string => mb_substr(trim(preg_replace('/\s+/u', ' ', $s) ?? ''), 0, $max);
    return '[' . $now->format('Y-m-d H:i:s') . '] user=' . ($userId ?? '-') . ' type=' . $flat((string) ($in['type'] ?? ''), 20)
        . ' contact=' . $flat((string) ($in['contact'] ?? ''), 120) . ' | ' . $flat((string) ($in['message'] ?? ''), 2000) . "\n";
}
