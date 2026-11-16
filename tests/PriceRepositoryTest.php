<?php
declare(strict_types=1);

function price_row(string $store, float $price, string $source, string $updated): array
{
    return ['store_name' => $store, 'price' => (string) $price, 'url' => 'https://x.lv/', 'source' => $source, 'updated_at' => $updated];
}

function test_price_summary_prefers_salidzini_as_main(): void
{
    $now = new DateTimeImmutable('2026-11-09 12:00:00');
    $s = PriceRepository::summarize([
        price_row('Dateks', 349.90, 'manual', '2026-11-09 11:00:00'),
        price_row('1a.lv', 359.99, 'manual', '2026-11-09 11:00:00'),
        price_row('Pigu', 340.00, 'salidzini', '2026-11-09 11:00:00'),
    ], $now);
    assertSame('Pigu', $s['main']['store_name']);
    assertSame(340.0, $s['main']['price']);
    assertSame(['Dateks', '1a.lv'], array_column($s['others'], 'store_name'));
    assertSame(false, $s['stale']);
}

function test_price_summary_marks_old_salidzini_price_stale(): void
{
    $now = new DateTimeImmutable('2026-11-09 12:00:00');
    $s = PriceRepository::summarize([price_row('Pigu', 340.0, 'salidzini', '2026-11-06 12:00:00')], $now);
    assertSame(true, $s['stale']);
    $fresh = PriceRepository::summarize([price_row('Pigu', 340.0, 'salidzini', '2026-11-08 13:00:00')], $now);
    assertSame(false, $fresh['stale']);
}

function test_price_summary_without_salidzini_uses_lowest_manual_and_never_stale(): void
{
    $now = new DateTimeImmutable('2026-11-09 12:00:00');
    $s = PriceRepository::summarize([
        price_row('1a.lv', 359.99, 'manual', '2020-01-01 00:00:00'),
        price_row('Dateks', 349.90, 'manual', '2020-01-01 00:00:00'),
    ], $now);
    assertSame('Dateks', $s['main']['store_name']);
    assertSame(false, $s['stale']);
}

function test_price_summary_empty(): void
{
    $s = PriceRepository::summarize([], new DateTimeImmutable('2026-11-09 12:00:00'));
    assertSame(null, $s['main']);
    assertSame([], $s['others']);
    assertSame(false, $s['stale']);
}

function test_price_record_adds_history_only_when_price_changes(): void
{
    needDb();
    config_override(['db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: '']]);
    $pdo = Db::pdo();
    $pdo->exec("INSERT INTO components (category_id, name, brand) VALUES (1, 'TEST PRICE PART', 'Test')");
    $id = (int) $pdo->lastInsertId();
    try {
        assertTrue(PriceRepository::record($id, 'Testa veikals', 100.00, 'https://x.lv/', 'manual'), 'first price is a change');
        assertTrue(!PriceRepository::record($id, 'Testa veikals', 100.00, 'https://x.lv/', 'manual'), 'same price is not a change');
        assertTrue(PriceRepository::record($id, 'Testa veikals', 90.00, 'https://x.lv/', 'manual'), 'new price is a change');
        $n = $pdo->prepare('SELECT COUNT(*) FROM price_history WHERE component_id = ?');
        $n->execute([$id]);
        assertSame(2, (int) $n->fetchColumn());
    } finally {
        $pdo->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);
    }
}

function test_price_best_offer_replaces_previous_salidzini_shop(): void
{
    needDb();
    config_override(['db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: '']]);
    $pdo = Db::pdo();
    $pdo->exec("INSERT INTO components (category_id, name, brand) VALUES (1, 'TEST BEST OFFER', 'Test')");
    $id = (int) $pdo->lastInsertId();
    try {
        PriceRepository::recordBestOffer($id, 'Veikals A', 100.0, 'https://a.lv/');
        PriceRepository::recordBestOffer($id, 'Veikals B', 90.0, 'https://b.lv/');
        $n = $pdo->prepare("SELECT store_name FROM retailer_prices WHERE component_id = ? AND source = 'salidzini'");
        $n->execute([$id]);
        assertSame(['Veikals B'], $n->fetchAll(PDO::FETCH_COLUMN));
    } finally {
        $pdo->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);
    }
}
