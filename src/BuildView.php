<?php
declare(strict_types=1);

/** Komplektācijas attēlošanas dati (rindas, kopējā cena, veikali) no melnraksta vai saglabātas komplektācijas. */
final class BuildView
{
    /** Datu bāzes ceļš: ielādē detaļas un cenas, tad compose(). */
    public static function make(array $parts): array
    {
        $prices = PriceRepository::forComponents(array_column($parts, 'id'));
        return self::compose($parts, $prices, CompatibilityEngine::validateBuild($parts));
    }

    /**
     * Tīra funkcija (testējama bez datu bāzes).
     * @param array<string,array> $parts slot => detaļa
     * @param array<int,array> $prices component_id => PriceRepository::summarize rezultāts
     */
    public static function compose(array $parts, array $prices, array $engine): array
    {
        $badSlots = [];
        foreach ($engine['errors'] as $issue) {
            foreach ($issue['slots'] as $s) {
                $badSlots[$s] = true;
            }
        }
        $rows = [];
        $total = 0.0;
        $stores = [];
        foreach (Draft::SLOTS as $slot) {
            $c = $parts[$slot] ?? null;
            $main = $c ? ($prices[(int) $c['id']]['main'] ?? null) : null;
            if ($main !== null) {
                $total += (float) $main['price'];
                $stores[$main['store_name']] = true;
            }
            $rows[] = [
                'slot' => $slot, 'label' => Draft::LABELS[$slot], 'component' => $c,
                'ok' => !isset($badSlots[$slot]), 'price' => $main['price'] ?? null,
                'store' => $main['store_name'] ?? null, 'url' => $main['url'] ?? null,
            ];
        }
        return [
            'rows' => $rows, 'total' => round($total, 2), 'stores' => array_keys($stores),
            'count' => count($parts), 'engine' => $engine, 'parts' => $parts, 'prices' => $prices,
        ];
    }

    /**
     * Īsās rindas komplektācijas kartei: procesors, videokarte, "32 GB DDR5 · 2 TB NVMe".
     * @param array<string,array> $parts slot => detaļa
     * @return list<string>
     */
    public static function lines(array $parts): array
    {
        $out = [];
        if (isset($parts['cpu'])) {
            $out[] = preg_replace('/^(AMD|Intel)\s+/i', '', (string) $parts['cpu']['name']);
        }
        if (isset($parts['gpu'])) {
            $out[] = preg_replace('/^(Gigabyte|ASUS|MSI|Sapphire)\s+/i', '', (string) $parts['gpu']['name']);
        }
        $mem = [];
        if (isset($parts['ram']) && preg_match('/(\d+\s*GB)/', (string) $parts['ram']['name'], $m)) {
            $mem[] = $m[1] . ($parts['ram']['memory_type'] ? ' ' . $parts['ram']['memory_type'] : '');
        }
        if (isset($parts['storage']) && preg_match('/(\d+\s*(?:GB|TB))/', (string) $parts['storage']['name'], $m)) {
            $mem[] = $m[1] . (str_contains((string) ($parts['storage']['summary'] ?? ''), 'NVMe') ? ' NVMe' : '');
        }
        if ($mem) {
            $out[] = implode(' · ', $mem);
        }
        return $out;
    }
}
