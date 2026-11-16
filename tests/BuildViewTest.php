<?php
declare(strict_types=1);

function view_fixture(array $coolerOver = []): array
{
    $mk = static fn (int $id, string $name, array $o = []): array => $o + ['id' => $id, 'name' => $name, 'summary' => '', 'category_slug' => 'x'] + engine_part();
    $parts = [
        'cpu'         => $mk(1, 'Ryzen', ['socket' => 'AM5', 'tdp_w' => 120]),
        'motherboard' => $mk(2, 'MSI', ['socket' => 'AM5', 'memory_type' => 'DDR5', 'tdp_w' => 50]),
        'ram'         => $mk(3, 'RAM', ['memory_type' => 'DDR5', 'tdp_w' => 10]),
        'gpu'         => $mk(4, 'GPU', ['tdp_w' => 220, 'length_mm' => 261]),
        'storage'     => $mk(5, 'SSD', ['tdp_w' => 8]),
        'psu'         => $mk(6, 'PSU', ['psu_w' => 750]),
        'case'        => $mk(7, 'Case', ['tdp_w' => 10, 'max_gpu_mm' => 405, 'max_cooler_mm' => 155]),
        'cooler'      => $mk(8, 'Cooler', $coolerOver + ['tdp_w' => 7, 'height_mm' => 155]),
    ];
    $row = static fn (string $store, float $price): array => ['main' => ['store_name' => $store, 'price' => $price, 'url' => 'https://x.lv/', 'source' => 'manual', 'updated_at' => '2026-11-09 10:00:00'], 'others' => [], 'stale' => false];
    $prices = [1 => $row('Dateks', 349.90), 2 => $row('1a.lv', 159.90), 3 => $row('Dateks', 109.90), 4 => $row('RD Electronics', 599.90),
               5 => $row('1a.lv', 129.90), 6 => $row('Dateks', 119.90), 7 => $row('RD Electronics', 89.90), 8 => $row('Dateks', 39.90)];
    return [$parts, $prices];
}

function test_build_view_total_and_stores_match_screenshot(): void
{
    [$parts, $prices] = view_fixture();
    $v = BuildView::compose($parts, $prices, CompatibilityEngine::validateBuild($parts));
    assertSame(1599.2, $v['total']);
    assertSame(['Dateks', '1a.lv', 'RD Electronics'], $v['stores']);
    assertSame(8, $v['count']);
    assertSame(9, count($v['rows']), '9 slots expected');
}

function test_build_view_flags_conflicting_slots(): void
{
    [$parts, $prices] = view_fixture(['height_mm' => 160]);
    $v = BuildView::compose($parts, $prices, CompatibilityEngine::validateBuild($parts));
    $byslot = array_column($v['rows'], 'ok', 'slot');
    assertSame(false, $byslot['cooler']);
    assertSame(false, $byslot['case']);
    assertSame(true, $byslot['cpu']);
}

function test_build_view_empty_build(): void
{
    $v = BuildView::compose([], [], CompatibilityEngine::validateBuild([]));
    assertSame(0.0, $v['total']);
    assertSame(0, $v['count']);
    assertSame([], $v['stores']);
}

function test_build_view_lines_for_card(): void
{
    $parts = [
        'cpu' => ['name' => 'AMD Ryzen 7 7800X3D', 'summary' => '', 'memory_type' => null],
        'gpu' => ['name' => 'Gigabyte GeForce RTX 4070 SUPER', 'summary' => '', 'memory_type' => null],
        'ram' => ['name' => 'G.Skill Flare X5 32 GB', 'summary' => '', 'memory_type' => 'DDR5'],
        'storage' => ['name' => 'Samsung 990 EVO 2 TB', 'summary' => 'M.2 2280 · NVMe · PCIe 4.0 ×4', 'memory_type' => null],
    ];
    assertSame(['Ryzen 7 7800X3D', 'GeForce RTX 4070 SUPER', '32 GB DDR5 · 2 TB NVMe'], BuildView::lines($parts));
    assertSame(['Ryzen 7 7800X3D'], BuildView::lines(['cpu' => $parts['cpu']]));
    assertSame([], BuildView::lines([]));
}
