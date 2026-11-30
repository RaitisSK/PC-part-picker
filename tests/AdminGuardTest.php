<?php
declare(strict_types=1);

function admin_valid_input(array $over = []): array
{
    return $over + [
        'category_id' => 1, 'name' => 'AMD Ryzen 7 7800X3D', 'brand' => 'AMD', 'summary' => 'AM5 · 8 kodoli',
        'socket' => 'AM5', 'memory_type' => '', 'tdp_w' => '120', 'psu_w' => '', 'length_mm' => '', 'height_mm' => '',
        'max_gpu_mm' => '', 'max_cooler_mm' => '', 'requires_expo' => '', 'cores' => '8', 'threads' => '16', 'boost_ghz' => '5,0',
        'compare_url' => 'https://www.salidzini.lv/cena?q=7800x3d',
        'prices' => [['store' => 'Dateks', 'price' => '349,90', 'url' => 'https://www.dateks.lv/p/1']],
    ];
}

function test_regular_user_is_not_admin(): void
{
    assertTrue(!Auth::isAdmin(['role' => 'user']), 'user is not admin');
    assertTrue(!Auth::isAdmin(['id' => 5]), 'missing role is not admin');
}

function test_validate_component_accepts_valid_input(): void
{
    assertSame([], validateComponent(admin_valid_input()));
}

function test_validate_component_rejects_bad_urls(): void
{
    assertTrue(validateComponent(admin_valid_input(['compare_url' => 'javascript:alert(1)'])) !== [], 'compare_url');
    $bad = admin_valid_input(['prices' => [['store' => 'X', 'price' => '10', 'url' => 'ftp://x.lv/a']]]);
    assertTrue(validateComponent($bad) !== [], 'price url');
}

function test_validate_component_rejects_bad_prices(): void
{
    foreach (['-5', '0', 'abc', '0,00'] as $price) {
        $in = admin_valid_input(['prices' => [['store' => 'Dateks', 'price' => $price, 'url' => '']]]);
        assertTrue(validateComponent($in) !== [], "price '$price' must fail");
    }
}

function test_validate_component_requires_name_brand_and_category(): void
{
    assertTrue(validateComponent(admin_valid_input(['name' => ' '])) !== [], 'name');
    assertTrue(validateComponent(admin_valid_input(['brand' => ''])) !== [], 'brand');
    assertTrue(validateComponent(admin_valid_input(['category_id' => 0])) !== [], 'category');
    assertTrue(validateComponent(admin_valid_input(['memory_type' => 'DDR9'])) !== [], 'memory type');
    assertTrue(validateComponent(admin_valid_input(['tdp_w' => '-3'])) !== [], 'negative tdp');
}

function test_validate_component_ignores_blank_price_rows(): void
{
    $in = admin_valid_input(['prices' => [['store' => '', 'price' => '', 'url' => ''], ['store' => 'Dateks', 'price' => '349,90', 'url' => '']]]);
    assertSame([], validateComponent($in));
}

function test_normalize_component_casts_and_nulls_blanks(): void
{
    $n = normalizeComponent(admin_valid_input(['requires_expo' => '1']));
    assertSame(120, $n['tdp_w']);
    assertSame(null, $n['psu_w']);
    assertSame(null, $n['memory_type']);
    assertSame(5.0, $n['boost_ghz']);
    assertSame(1, $n['requires_expo']);
    assertSame(0, normalizeComponent(admin_valid_input())['requires_expo']);
    assertSame([['store' => 'Dateks', 'price' => 349.9, 'url' => 'https://www.dateks.lv/p/1', 'auto' => false]], $n['prices']);
    $auto = normalizeComponent(admin_valid_input(['prices' => [['store' => 'Dateks', 'price' => '349,90', 'url' => 'https://www.dateks.lv/p/1', 'auto' => '1']]]));
    assertSame(true, $auto['prices'][0]['auto']);
}
