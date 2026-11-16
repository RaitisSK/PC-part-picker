<?php
declare(strict_types=1);

/** Detaļas masīvs ar visiem laukiem = null, pārrakstīti ar $over. */
function engine_part(array $over = []): array
{
    return $over + [
        'name' => 'Test', 'socket' => null, 'memory_type' => null, 'tdp_w' => 0, 'psu_w' => null,
        'length_mm' => null, 'height_mm' => null, 'max_gpu_mm' => null, 'max_cooler_mm' => null,
        'requires_expo' => 0,
    ];
}

function engine_codes(array $issues): array
{
    return array_column($issues, 'code');
}

/** Ekrānšāvuma 1 komplektācija: 120+50+10+220+8+10+7 = 425 W, PSU 750 W. */
function engine_screenshot_build(): array
{
    return [
        'cpu'         => engine_part(['socket' => 'AM5', 'tdp_w' => 120]),
        'motherboard' => engine_part(['socket' => 'AM5', 'memory_type' => 'DDR5', 'tdp_w' => 50]),
        'ram'         => engine_part(['memory_type' => 'DDR5', 'tdp_w' => 10, 'requires_expo' => 1]),
        'gpu'         => engine_part(['tdp_w' => 220, 'length_mm' => 261]),
        'storage'     => engine_part(['tdp_w' => 8]),
        'psu'         => engine_part(['psu_w' => 750]),
        'case'        => engine_part(['tdp_w' => 10, 'max_gpu_mm' => 405, 'max_cooler_mm' => 170]),
        'cooler'      => engine_part(['tdp_w' => 7, 'height_mm' => 155]),
    ];
}

function test_engine_socket_mismatch(): void
{
    $r = CompatibilityEngine::validateBuild([
        'cpu' => engine_part(['socket' => 'AM5']),
        'motherboard' => engine_part(['socket' => 'AM4']),
    ]);
    assertSame('socket_mismatch', $r['errors'][0]['code']);
    assertSame('conflict', $r['status']);
}

function test_engine_memory_mismatch(): void
{
    $r = CompatibilityEngine::validateBuild([
        'motherboard' => engine_part(['memory_type' => 'DDR5']),
        'ram' => engine_part(['memory_type' => 'DDR4']),
    ]);
    assertTrue(in_array('memory_mismatch', engine_codes($r['errors']), true));
}

function test_engine_power_matches_screenshot(): void
{
    $r = CompatibilityEngine::validateBuild(engine_screenshot_build());
    assertSame(425, $r['power']['used']);
    assertSame(750, $r['power']['capacity']);
    assertSame(325, $r['power']['reserve']);
    assertSame(57, $r['power']['load_pct']);
    assertSame('compatible', $r['status']);
}

function test_engine_psu_underpowered(): void
{
    $parts = engine_screenshot_build();
    $parts['psu'] = engine_part(['psu_w' => 400]);
    $r = CompatibilityEngine::validateBuild($parts);
    assertTrue(in_array('psu_underpowered', engine_codes($r['errors']), true));
}

function test_engine_cooler_too_tall(): void
{
    $r = CompatibilityEngine::validateBuild([
        'cooler' => engine_part(['height_mm' => 160]),
        'case' => engine_part(['max_cooler_mm' => 155]),
    ]);
    assertSame('cooler_too_tall', $r['errors'][0]['code']);
    assertTrue(str_contains($r['errors'][0]['message'], '160'), 'message has 160');
    assertTrue(str_contains($r['errors'][0]['message'], '155'), 'message has 155');
    assertSame('conflict', $r['status']);
}

function test_engine_gpu_length(): void
{
    $fits = CompatibilityEngine::validateBuild([
        'gpu' => engine_part(['length_mm' => 261]), 'case' => engine_part(['max_gpu_mm' => 405]),
    ]);
    assertTrue(!in_array('gpu_too_long', engine_codes($fits['errors']), true), '261 fits 405');
    $long = CompatibilityEngine::validateBuild([
        'gpu' => engine_part(['length_mm' => 420]), 'case' => engine_part(['max_gpu_mm' => 405]),
    ]);
    assertTrue(in_array('gpu_too_long', engine_codes($long['errors']), true), '420 too long');
}

function test_engine_expo_is_warning_only(): void
{
    $r = CompatibilityEngine::validateBuild(engine_screenshot_build());
    assertSame('expo_required', $r['warnings'][0]['code']);
    assertSame([], $r['errors']);
}

function test_engine_partial_build(): void
{
    $r = CompatibilityEngine::validateBuild(['cpu' => engine_part(['socket' => 'AM5', 'tdp_w' => 120])]);
    assertSame([], $r['errors']);
    assertSame(120, $r['power']['used']);
    assertSame(null, $r['power']['capacity']);
    assertSame(null, $r['power']['reserve']);
    assertSame(null, $r['power']['load_pct']);
    assertSame('compatible', $r['status']);
}

function test_engine_null_dimension_skips_rule(): void
{
    $r = CompatibilityEngine::validateBuild([
        'gpu' => engine_part(['length_mm' => null]), 'case' => engine_part(['max_gpu_mm' => 405]),
    ]);
    assertSame([], $r['errors']);
}

function test_engine_empty_build(): void
{
    $r = CompatibilityEngine::validateBuild([]);
    assertSame('compatible', $r['status']);
    assertSame(0, $r['power']['used']);
}

function test_engine_size_issues_carry_numbers_for_display(): void
{
    $r = CompatibilityEngine::validateBuild([
        'cooler' => engine_part(['height_mm' => 160]),
        'case' => engine_part(['max_cooler_mm' => 155, 'max_gpu_mm' => 405]),
        'gpu' => engine_part(['length_mm' => 420]),
    ]);
    $byCode = array_column($r['errors'], null, 'code');
    assertSame(['actual' => 160, 'limit' => 155], $byCode['cooler_too_tall']['data']);
    assertSame(['actual' => 420, 'limit' => 405], $byCode['gpu_too_long']['data']);
}
