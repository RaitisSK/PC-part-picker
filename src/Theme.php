<?php
declare(strict_types=1);

/**
 * Lietotāja izvēlētās pamatkrāsas (fons, teksts, akcents).
 * No šīm trim krāsām tiek izrēķinātas visas pārējās (kartes, apmales, pelēkais teksts, akcenta toņi),
 * tāpēc jebkura izvēle izskatās vienotā stilā. Kļūdu un brīdinājumu krāsas paliek nemainīgas (tikai
 * gaišam fonam tumšākas versijas), lai to nozīme saglabājas. Krāsas, kas padara lapu nelasāmu, netiek pieņemtas.
 *
 * Visa krāsu matemātika ir tīras funkcijas (testējamas bez datu bāzes); CSS tiek veidots tikai no
 * pārbaudītām #rrggbb vērtībām, tāpēc to drīkst droši ievietot <style> blokā.
 */
final class Theme
{
    public const DEFAULTS = ['bg' => '#0b0e12', 'text' => '#e6edf3', 'accent' => '#5ce1e6'];

    public const PRESETS = [
        'tumsa'   => ['name' => 'Tumšā (noklusējums)', 'bg' => '#0b0e12', 'text' => '#e6edf3', 'accent' => '#5ce1e6'],
        'gaisa'   => ['name' => 'Gaišā',               'bg' => '#f5f7fa', 'text' => '#1b2430', 'accent' => '#0a7f86'],
        'violeta' => ['name' => 'Violetā',             'bg' => '#0f0b1a', 'text' => '#ece8f7', 'accent' => '#b794ff'],
        'zala'    => ['name' => 'Zaļā',                'bg' => '#0a120d', 'text' => '#e4f0e8', 'accent' => '#5be08a'],
        'silta'   => ['name' => 'Siltā',               'bg' => '#140e0a', 'text' => '#f5ebe3', 'accent' => '#ff9a52'],
    ];

    private const MIN_TEXT_CONTRAST = 4.5;     // teksts pret kartes virsmu
    private const MIN_MUTED_CONTRAST = 3.0;    // pelēkais teksts pret fonu
    private const MIN_ACCENT_CONTRAST = 3.0;   // akcents pret fonu un virsmu

    /** @var array<int,array|null> */
    private static array $cache = [];

    // --- krāsu matemātika (tīras funkcijas) --------------------------------

    /** "#ABC" / "#aabbcc" -> "#aabbcc"; nederīgs -> null. */
    public static function normalizeHex(mixed $s): ?string
    {
        if (!is_string($s)) {
            return null;
        }
        $s = strtolower(trim($s));
        if (preg_match('/^#([0-9a-f]{3})$/', $s, $m)) {
            $h = $m[1];
            return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
        }
        return preg_match('/^#[0-9a-f]{6}$/', $s) ? $s : null;
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /** Sajauc divas krāsas: $t = 0 dod $a, $t = 1 dod $b. */
    public static function mix(string $a, string $b, float $t): string
    {
        $x = self::rgb($a);
        $y = self::rgb($b);
        $out = '#';
        for ($i = 0; $i < 3; $i++) {
            $out .= sprintf('%02x', max(0, min(255, (int) round($x[$i] + ($y[$i] - $x[$i]) * $t))));
        }
        return $out;
    }

    /** WCAG relatīvā spožums. */
    public static function luminance(string $hex): float
    {
        $lin = static function (int $v): float {
            $c = $v / 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        [$r, $g, $b] = self::rgb($hex);
        return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
    }

    /** WCAG kontrasta attiecība (1 līdz 21). */
    public static function contrast(string $a, string $b): float
    {
        $l1 = self::luminance($a);
        $l2 = self::luminance($b);
        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private static function isLight(string $bg): bool
    {
        return self::contrast($bg, '#000000') > self::contrast($bg, '#ffffff');
    }

    /**
     * No trim pamatkrāsām izrēķina visus CSS mainīgos.
     * @param array{bg:string,text:string,accent:string} $c normalizētas krāsas
     * @return array<string,string> CSS mainīgais => #rrggbb
     */
    public static function derive(array $c): array
    {
        [$bg, $t, $a] = [$c['bg'], $c['text'], $c['accent']];
        $light = self::isLight($bg);
        $warn = $light ? '#9a5b00' : '#e2b05a';
        $danger = $light ? '#b3261e' : '#e5857b';

        return [
            '--bg'          => $bg,
            '--text'        => $t,
            '--bar'         => self::mix($bg, $t, 0.02),
            '--surface'     => self::mix($bg, $t, 0.04),
            '--surface-2'   => self::mix($bg, $t, 0.08),
            '--border'      => self::mix($bg, $t, 0.10),
            '--border-2'    => self::mix($bg, $t, 0.17),
            '--muted'       => self::mix($t, $bg, 0.38),
            '--faint'       => self::mix($t, $bg, 0.62),
            '--accent'      => $a,
            '--accent-dim'  => self::mix($a, $bg, 0.30),
            '--accent-bg'   => self::mix($bg, $a, 0.14),
            '--accent-line' => self::mix($bg, $a, 0.26),
            '--on-accent'   => self::contrast($a, '#05181a') >= self::contrast($a, '#ffffff') ? '#05181a' : '#ffffff',
            '--warn'        => $warn,
            '--warn-bg'     => self::mix($bg, $warn, 0.14),
            '--warn-line'   => self::mix($bg, $warn, 0.35),
            '--danger'      => $danger,
            '--danger-bg'   => self::mix($bg, $danger, 0.14),
            '--danger-line' => self::mix($bg, $danger, 0.35),
            '--gauge-off'   => self::mix($bg, $t, 0.15),
            '--img-1'       => self::mix($bg, $t, 0.15),
            '--img-2'       => self::mix($bg, $t, 0.03),
            '--s2'          => self::mix($bg, $t, 0.30),
            '--s3'          => self::mix($bg, $t, 0.22),
        ];
    }

    /**
     * Pārbauda lietotāja ievadi (fons, teksts, akcents).
     * @return array{errors:list<string>,colors:?array{bg:string,text:string,accent:string}}
     */
    public static function validate(array $in): array
    {
        $errors = [];
        $c = [];
        foreach (['bg' => 'Fona', 'text' => 'Teksta', 'accent' => 'Akcenta'] as $key => $label) {
            $n = self::normalizeHex($in[$key] ?? null);
            if ($n === null) {
                $errors[] = "$label krāsa nav derīga (jābūt formātā #rrggbb).";
            } else {
                $c[$key] = $n;
            }
        }
        if ($errors !== []) {
            return ['errors' => $errors, 'colors' => null];
        }
        $d = self::derive($c);
        if (self::contrast($c['text'], $d['--surface-2']) < self::MIN_TEXT_CONTRAST
            || self::contrast($d['--muted'], $c['bg']) < self::MIN_MUTED_CONTRAST) {
            $errors[] = 'Teksta krāsa ir pārāk līdzīga fona krāsai, tekstu nevarētu salasīt.';
        }
        if (self::contrast($c['accent'], $c['bg']) < self::MIN_ACCENT_CONTRAST
            || self::contrast($c['accent'], $d['--surface-2']) < self::MIN_ACCENT_CONTRAST) {
            $errors[] = 'Akcenta krāsa ir pārāk līdzīga fona krāsai.';
        }
        return ['errors' => $errors, 'colors' => $errors === [] ? $c : null];
    }

    /** CSS bloks ":root{...}". Nederīgas vērtības tiek aizvietotas ar noklusējuma krāsām (aizsardzība pret injekciju). */
    public static function css(array $colors): string
    {
        $c = [];
        foreach (self::DEFAULTS as $key => $default) {
            $c[$key] = self::normalizeHex($colors[$key] ?? null) ?? $default;
        }
        $css = ':root{';
        foreach (self::derive($c) as $name => $value) {
            $css .= "$name:$value;";
        }
        return $css . 'color-scheme:' . (self::isLight($c['bg']) ? 'light' : 'dark') . '}';
    }

    // --- datu bāzes daļa ---------------------------------------------------

    /** Krāsas no users rindas (trūkstošās = noklusējums). */
    public static function forRow(?array $row): array
    {
        $out = self::DEFAULTS;
        foreach (['bg', 'text', 'accent'] as $key) {
            $v = self::normalizeHex($row['theme_' . $key] ?? null);
            if ($v !== null) {
                $out[$key] = $v;
            }
        }
        return $out;
    }

    public static function hasCustom(?array $row): bool
    {
        foreach (['bg', 'text', 'accent'] as $key) {
            if (self::normalizeHex($row['theme_' . $key] ?? null) !== null) {
                return true;
            }
        }
        return false;
    }

    /** users rinda ar krāsu laukiem; null, ja migrācija vēl nav izpildīta (lapa tad strādā ar noklusējuma krāsām). */
    private static function row(int $uid): ?array
    {
        if (!array_key_exists($uid, self::$cache)) {
            try {
                $st = Db::pdo()->prepare('SELECT theme_bg, theme_text, theme_accent FROM users WHERE id = ?');
                $st->execute([$uid]);
                self::$cache[$uid] = $st->fetch() ?: null;
            } catch (PDOException) {
                self::$cache[$uid] = null;
            }
        }
        return self::$cache[$uid];
    }

    public static function forUser(int $uid): array
    {
        return self::forRow(self::row($uid));
    }

    /** CSS lietotāja krāsām; tukšs, ja lietotājs nav neko mainījis. */
    public static function cssForUser(int $uid): string
    {
        $row = self::row($uid);
        return self::hasCustom($row) ? self::css(self::forRow($row)) : '';
    }

    public static function save(int $uid, array $colors): bool
    {
        return self::write($uid, [$colors['bg'] ?? null, $colors['text'] ?? null, $colors['accent'] ?? null]);
    }

    public static function reset(int $uid): bool
    {
        return self::write($uid, [null, null, null]);
    }

    private static function write(int $uid, array $values): bool
    {
        unset(self::$cache[$uid]);
        try {
            Db::pdo()->prepare('UPDATE users SET theme_bg = ?, theme_text = ?, theme_accent = ? WHERE id = ?')->execute([...$values, $uid]);
            return true;
        } catch (PDOException) {
            return false;
        }
    }
}
