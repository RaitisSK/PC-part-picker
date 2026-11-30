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

function test_price_summary_marks_old_shop_price_stale_but_not_manual(): void
{
    $now = new DateTimeImmutable('2026-11-09 12:00:00');
    $shop = PriceRepository::summarize([price_row('Dateks', 349.9, 'shop', '2026-11-01 12:00:00')], $now);
    assertSame(true, $shop['stale']);
    $manual = PriceRepository::summarize([price_row('Dateks', 349.9, 'manual', '2026-11-01 12:00:00')], $now);
    assertSame(false, $manual['stale']);
}

function test_price_shop_price_replaces_manual_placeholder_for_same_store(): void
{
    needDb();
    config_override(['db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: '']]);
    $pdo = Db::pdo();
    $pdo->exec("INSERT INTO components (category_id, name, brand) VALUES (1, 'TEST SHOP PRICE', 'Test')");
    $id = (int) $pdo->lastInsertId();
    try {
        PriceRepository::record($id, 'Dateks', 100.0, 'https://www.dateks.lv/', 'manual');
        PriceRepository::record($id, 'Citi', 120.0, 'https://citi.lv/', 'manual');
        PriceRepository::recordShopPrice($id, 'Dateks', 95.5, 'https://www.dateks.lv/p/1');
        $st = $pdo->prepare('SELECT store_name, source, price FROM retailer_prices WHERE component_id = ? ORDER BY store_name');
        $st->execute([$id]);
        $rows = $st->fetchAll();
        assertSame(2, count($rows));
        assertSame(['Citi', 'manual'], [$rows[0]['store_name'], $rows[0]['source']]);
        assertSame(['Dateks', 'shop'], [$rows[1]['store_name'], $rows[1]['source']]);
        // administratora sinhronizācija nedrīkst izdzēst automātisko rindu, ja tā ir iesniegta
        PriceRepository::syncAdminRows($id, [['store' => 'Dateks', 'price' => 95.5, 'url' => 'https://www.dateks.lv/p/1', 'auto' => true]]);
        $st->execute([$id]);
        assertSame(['Dateks'], array_column($st->fetchAll(), 'store_name'));
    } finally {
        $pdo->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);
    }
}
