<?php
declare(strict_types=1);

function test_theme_normalize_hex(): void
{
    assertSame('#aabbcc', Theme::normalizeHex('#AABBCC'));
    assertSame('#ffffff', Theme::normalizeHex(' #FFF '));
    assertSame(null, Theme::normalizeHex('aabbcc'));
    assertSame(null, Theme::normalizeHex('#12345'));
    assertSame(null, Theme::normalizeHex('#gggggg'));
    assertSame(null, Theme::normalizeHex(['#ffffff']));
    assertSame(null, Theme::normalizeHex(null));
}

function test_theme_mix_and_contrast_math(): void
{
    assertSame('#808080', Theme::mix('#000000', '#ffffff', 0.5));
    assertSame('#000000', Theme::mix('#000000', '#ffffff', 0.0));
    assertSame('#ffffff', Theme::mix('#000000', '#ffffff', 1.0));
    assertTrue(abs(Theme::contrast('#000000', '#ffffff') - 21.0) < 0.01, 'black/white is 21:1');
    assertTrue(abs(Theme::contrast('#336699', '#336699') - 1.0) < 0.001, 'same color is 1:1');
}

function test_theme_derive_matches_default_shades(): void
{
    $d = Theme::derive(Theme::DEFAULTS);
    assertSame('#0b0e12', $d['--bg']);
    assertSame('#14171b', $d['--surface']);
    assertSame('#1d2024', $d['--surface-2']);
    assertSame('#93989e', $d['--muted']);
    assertSame('#5ce1e6', $d['--accent']);
    assertSame('#e2b05a', $d['--warn'], 'dark background keeps the amber warning');
}

function test_theme_derive_on_accent_picks_readable_text_color(): void
{
    assertSame('#05181a', Theme::derive(Theme::DEFAULTS)['--on-accent'], 'light accent -> dark text');
    assertSame('#ffffff', Theme::derive(['bg' => '#0b0e12', 'text' => '#e6edf3', 'accent' => '#0a4f55'] )['--on-accent'] ?? '', 'dark accent -> white text');
}

function test_theme_light_background_gets_darker_warning_colors(): void
{
    $d = Theme::derive(['bg' => '#f5f7fa', 'text' => '#1b2430', 'accent' => '#0a7f86']);
    assertSame('#9a5b00', $d['--warn']);
    assertSame('#b3261e', $d['--danger']);
}

function test_theme_derive_outputs_only_hex_values(): void
{
    foreach (Theme::derive(Theme::DEFAULTS) as $name => $value) {
        assertTrue((bool) preg_match('/^#[0-9a-f]{6}$/', $value), "$name = $value");
    }
}

function test_theme_all_presets_are_valid(): void
{
    foreach (Theme::PRESETS as $key => $p) {
        $r = Theme::validate($p);
        assertSame([], $r['errors'], "preset $key");
    }
    assertSame(Theme::DEFAULTS, array_intersect_key(Theme::PRESETS['tumsa'], Theme::DEFAULTS));
}

function test_theme_validate_rejects_unreadable_and_invalid_colors(): void
{
    $same = Theme::validate(['bg' => '#0b0e12', 'text' => '#0b0e12', 'accent' => '#5ce1e6']);
    assertTrue($same['errors'] !== [] && $same['colors'] === null, 'text equals background');
    $dim = Theme::validate(['bg' => '#0b0e12', 'text' => '#555555', 'accent' => '#5ce1e6']);
    assertTrue($dim['errors'] !== [], 'dim text');
    $acc = Theme::validate(['bg' => '#0b0e12', 'text' => '#e6edf3', 'accent' => '#0d1014']);
    assertTrue($acc['errors'] !== [], 'accent equals background');
    $bad = Theme::validate(['bg' => 'zzz', 'text' => '#e6edf3', 'accent' => '#5ce1e6']);
    assertTrue($bad['errors'] !== [], 'invalid hex');
    assertTrue(Theme::validate([])['errors'] !== [], 'missing values');
}

function test_theme_validate_normalizes_accepted_colors(): void
{
    $r = Theme::validate(['bg' => '#000', 'text' => '#FFF', 'accent' => '#5CE1E6']);
    assertSame([], $r['errors']);
    assertSame(['bg' => '#000000', 'text' => '#ffffff', 'accent' => '#5ce1e6'], $r['colors']);
}

function test_theme_css_contains_variables_and_color_scheme(): void
{
    $dark = Theme::css(Theme::DEFAULTS);
    assertTrue(str_starts_with($dark, ':root{'), 'starts with :root');
    assertTrue(str_contains($dark, '--bg:#0b0e12;'), 'has --bg');
    assertTrue(str_contains($dark, 'color-scheme:dark'), 'dark scheme');
    $light = Theme::css(['bg' => '#f5f7fa', 'text' => '#1b2430', 'accent' => '#0a7f86']);
    assertTrue(str_contains($light, 'color-scheme:light'), 'light scheme');
}

function test_theme_css_cannot_be_used_for_injection(): void
{
    $css = Theme::css(['bg' => '#fff;}body{display:none', 'text' => 'red', 'accent' => '</style><script>']);
    assertTrue(!str_contains($css, 'display'), 'no injected property');
    assertTrue(!str_contains($css, '<'), 'no markup');
    assertTrue(str_contains($css, '--bg:#0b0e12;'), 'falls back to defaults');
}

function test_theme_for_row_fills_missing_values_with_defaults(): void
{
    assertSame(Theme::DEFAULTS, Theme::forRow(null));
    assertSame(Theme::DEFAULTS, Theme::forRow(['theme_bg' => null, 'theme_text' => null, 'theme_accent' => null]));
    $r = Theme::forRow(['theme_bg' => '#112233', 'theme_text' => null, 'theme_accent' => '#abcdef']);
    assertSame(['bg' => '#112233', 'text' => '#e6edf3', 'accent' => '#abcdef'], $r);
    assertTrue(!Theme::hasCustom(['theme_bg' => null, 'theme_text' => null, 'theme_accent' => null]), 'nulls are default');
    assertTrue(Theme::hasCustom(['theme_bg' => '#112233', 'theme_text' => null, 'theme_accent' => null]), 'one value is custom');
}

function test_theme_save_and_reset_roundtrip(): void
{
    needDb();
    config_override([
        'db' => ['dsn' => (string) getenv('PCPP_TEST_DSN'), 'user' => getenv('PCPP_TEST_USER') ?: 'root', 'pass' => getenv('PCPP_TEST_PASS') ?: ''],
        'mail_dev' => true, 'mail_from' => 'no-reply@localhost', 'base_url' => 'http://localhost/x',
    ]);
    $uid = Auth::register('theme-' . bin2hex(random_bytes(4)) . '@example.lv', 'Tests', 'garaparole1');
    try {
        assertSame('', Theme::cssForUser($uid), 'new user has no custom css');
        assertTrue(Theme::save($uid, ['bg' => '#f5f7fa', 'text' => '#1b2430', 'accent' => '#0a7f86']), 'save works');
        assertTrue(str_contains(Theme::cssForUser($uid), '--bg:#f5f7fa;'), 'css uses saved color');
        assertSame(['bg' => '#f5f7fa', 'text' => '#1b2430', 'accent' => '#0a7f86'], Theme::forUser($uid));
        assertTrue(Theme::reset($uid), 'reset works');
        assertSame('', Theme::cssForUser($uid), 'reset removes custom css');
        assertSame(Theme::DEFAULTS, Theme::forUser($uid));
    } finally {
        Db::pdo()->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
    }
}
