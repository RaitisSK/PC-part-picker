<?php
declare(strict_types=1);

/**
 * Tekošā (nesaglabātā) komplektācija sesijā. Saglabājot ar BuildRepository::save tā nonāk datu bāzē.
 * Slots ir vieta komplektācijā; storage2 ir "Papildu disks".
 */
final class Draft
{
    public const SLOTS = ['cpu', 'motherboard', 'ram', 'gpu', 'storage', 'psu', 'case', 'cooler', 'storage2'];
    public const LABELS = [
        'cpu' => 'Procesors', 'motherboard' => 'Mātesplate', 'ram' => 'Operatīvā atmiņa', 'gpu' => 'Videokarte',
        'storage' => 'SSD disks', 'psu' => 'Barošanas bloks', 'case' => 'Korpuss', 'cooler' => 'CPU dzesētājs', 'storage2' => 'Papildu disks',
    ];
    private const DEFAULT_NAME = 'Jauna komplektācija';

    private static function blank(): array
    {
        return ['build_id' => null, 'name' => self::DEFAULT_NAME, 'tag' => null, 'description' => null, 'budget' => null, 'saved_at' => null, 'parts' => []];
    }

    public static function get(): array
    {
        return ($_SESSION['draft'] ?? []) + self::blank();
    }

    /** Aizstāj visu melnrakstu (piem. atverot saglabātu komplektāciju). */
    public static function replace(array $draft): void
    {
        $_SESSION['draft'] = $draft + self::blank();
    }

    public static function reset(): void
    {
        $_SESSION['draft'] = self::blank();
    }

    public static function setPart(string $slot, int $componentId): void
    {
        self::assertSlot($slot);
        $d = self::get();
        $d['parts'][$slot] = $componentId;
        $_SESSION['draft'] = $d;
    }

    public static function removePart(string $slot): void
    {
        self::assertSlot($slot);
        $d = self::get();
        unset($d['parts'][$slot]);
        $_SESSION['draft'] = $d;
    }

    /** Vai kategorijas detaļu drīkst likt šajā slotā (storage2 ņem storage kategoriju). */
    public static function slotAccepts(string $slot, string $categorySlug): bool
    {
        return (self::SLOT_CATEGORY[$slot] ?? null) === $categorySlug;
    }

    private const SLOT_CATEGORY = ['cpu' => 'cpu', 'motherboard' => 'motherboard', 'ram' => 'ram', 'gpu' => 'gpu', 'storage' => 'storage', 'storage2' => 'storage', 'psu' => 'psu', 'case' => 'case', 'cooler' => 'cooler'];

    /** Kuru slotu aizņems kategorijas detaļa: diskiem pirmais brīvais, abiem aizņemtiem aizstāj pirmo. */
    public static function slotFor(string $category, array $parts): string
    {
        if ($category !== 'storage') {
            return $category;
        }
        if (!isset($parts['storage'])) {
            return 'storage';
        }
        return isset($parts['storage2']) ? 'storage' : 'storage2';
    }

    /** @param array{name?:mixed,tag?:mixed,description?:mixed,budget?:mixed} $in */
    public static function setMeta(array $in): void
    {
        $d = self::get();
        if (array_key_exists('name', $in)) {
            $name = mb_substr(trim((string) $in['name']), 0, 80);
            if ($name !== '') {
                $d['name'] = $name;
            }
        }
        foreach (['tag' => 60, 'description' => 200] as $key => $max) {
            if (array_key_exists($key, $in)) {
                $v = mb_substr(trim((string) $in[$key]), 0, $max);
                $d[$key] = $v === '' ? null : $v;
            }
        }
        if (array_key_exists('budget', $in)) {
            $b = $in['budget'];
            $d['budget'] = (is_numeric($b) && (float) $b >= 0 && $b !== '') ? round((float) $b, 2) : null;
        }
        $_SESSION['draft'] = $d;
    }

    /** @return array<string,array> slot => pilna detaļas rinda (dzēstās detaļas tiek izlaistas) */
    public static function parts(): array
    {
        $ids = self::get()['parts'];
        $found = ComponentRepository::findMany(array_values($ids));
        $out = [];
        foreach (self::SLOTS as $slot) {
            if (isset($ids[$slot], $found[(int) $ids[$slot]])) {
                $out[$slot] = $found[(int) $ids[$slot]];
            }
        }
        return $out;
    }

    private static function assertSlot(string $slot): void
    {
        if (!in_array($slot, self::SLOTS, true)) {
            throw new InvalidArgumentException("Nezināms slots: $slot");
        }
    }
}
