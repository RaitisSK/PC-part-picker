<?php
declare(strict_types=1);

function test_url_joins_base_and_path(): void
{
    config_override(['base_url' => 'http://localhost/pc-part-picker/public/']);
    assertSame('http://localhost/pc-part-picker/public/login.php', url('/login.php'));
    assertSame('http://localhost/pc-part-picker/public/login.php', url('login.php'));
    assertSame('http://localhost/pc-part-picker/public/', url(''));
}

function test_config_reads_dotted_keys(): void
{
    config_override(['db' => ['dsn' => 'mysql:host=x']]);
    assertSame('mysql:host=x', config('db.dsn'));
    assertSame(null, config('db.missing'));
}

function test_money_formats_latvian(): void
{
    assertSame("1\u{00A0}599,20\u{00A0}€", money(1599.2));
    assertSame("349,90\u{00A0}€", money(349.9));
}

function test_e_escapes_html(): void
{
    assertSame('&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;', e('<b>"x" & \'y\''));
    assertSame('', e(null));
}

function test_initials(): void
{
    assertSame('KO', initials('Kārlis Ozols'));
    assertSame('A', initials('anna'));
    assertSame('?', initials(''));
}

function test_saved_label_today_yesterday_and_older(): void
{
    $now = new DateTimeImmutable('2026-11-09 18:00:00');
    assertSame('šodien, 14.32', saved_label('2026-11-09 14:32:00', $now));
    assertSame('vakar, 18.45', saved_label('2026-11-08 18:45:00', $now));
    assertSame('6. novembrī, 20.10', saved_label('2026-11-06 20:10:00', $now));
}

function test_vocative_for_greeting(): void
{
    assertSame('Kārli', vocative('Kārlis'));
    assertSame('Jāni', vocative('Jānis'));
    assertSame('Andrej', vocative('Andrejs'));
    assertSame('Mārtiņ', vocative('Mārtiņš'));
    assertSame('Anna', vocative('Anna'));
    assertSame('Anna', vocative(' Anna Bērziņa '), 'first word only');
}

function test_compare_ids_unique_positive_max_three(): void
{
    assertSame([3, 5], compareIds(['3', 'x', '3', '5', '0', '-2']));
    assertSame([1, 2, 3], compareIds(['1', '2', '3', '4']));
    assertSame([], compareIds('nav-masivs'));
    assertSame([], compareIds(null));
}

function test_format_report_is_single_line_and_truncated(): void
{
    $line = formatReport(['type' => 'bug', 'message' => "Sākums\nOtrā rinda\r\n" . str_repeat('x', 3000), 'contact' => 'a@b.lv'], 7, new DateTimeImmutable('2026-11-09 12:00:00'));
    assertTrue(!str_contains(rtrim($line, "\n"), "\n"), 'one line');
    assertTrue(str_starts_with($line, '[2026-11-09 12:00:00] user=7'), 'prefix');
    assertTrue(strlen($line) < 2300, 'truncated');
    assertTrue(str_contains($line, 'Sākums Otrā rinda'), 'newlines flattened');
}

function test_url_auto_detects_base_when_config_is_empty(): void
{
    $old = $_SERVER;
    config_override(['base_url' => '']);
    $_SERVER['HTTP_HOST'] = 'localhost';
    unset($_SERVER['HTTPS']);
    $_SERVER['SCRIPT_NAME'] = '/pc-part-picker/pc-part-picker/public/index.php';
    assertSame('http://localhost/pc-part-picker/pc-part-picker/public/login.php?next=x', url('login.php?next=x'));
    $_SERVER['SCRIPT_NAME'] = '/pc-part-picker/public/admin/index.php';
    assertSame('http://localhost/pc-part-picker/public/catalog.php', url('catalog.php'));
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['HTTPS'] = 'on';
    $_SERVER['HTTP_HOST'] = 'tavs-domens.lv';
    assertSame('https://tavs-domens.lv/login.php', url('login.php'));
    $_SERVER = $old;
}
