<?php
declare(strict_types=1);

/** Veikalu cenas un to vēsture. Viena vieta, kur cena tiek ierakstīta (admin un cron). */
final class PriceRepository
{
    private const STALE_HOURS = 48;

    /**
     * Sagatavo cenas attēlošanai (tīra funkcija, nav datu bāzes).
     * main   = zemākā salidzini.lv (5★) cena, ja tāda ir, citādi zemākā ievadītā cena
     * others = pārējās cenas no zemākās uz augstāko
     * stale  = salidzini cena nav atjaunināta > 48 h
     *
     * @param list<array> $rows retailer_prices rindas
     * @return array{main:?array,others:list<array>,stale:bool}
     */
    public static function summarize(array $rows, DateTimeImmutable $now): array
    {
        $rows = array_map(static fn (array $r): array => ['price' => (float) $r['price']] + $r, $rows);
        usort($rows, static fn (array $a, array $b): int => $a['price'] <=> $b['price']);

        $main = null;
        foreach ($rows as $r) {
            if ($r['source'] === 'salidzini') {
                $main = $r;
                break;
            }
        }
        $main ??= $rows[0] ?? null;
        $others = array_values(array_filter($rows, static fn (array $r): bool => $r !== $main));

        $stale = $main !== null && $main['source'] === 'salidzini'
            && new DateTimeImmutable($main['updated_at']) < $now->modify('-' . self::STALE_HOURS . ' hours');

        return ['main' => $main, 'others' => $others, 'stale' => $stale];
    }

    /** @return array<int,array{main:?array,others:list<array>,stale:bool}> component_id => kopsavilkums */
    public static function forComponents(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $by = array_fill_keys($ids, []);
        if ($ids !== []) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = Db::pdo()->prepare("SELECT component_id, store_name, price, url, source, updated_at FROM retailer_prices WHERE component_id IN ($in)");
            $st->execute($ids);
            foreach ($st->fetchAll() as $row) {
                $by[(int) $row['component_id']][] = $row;
            }
        }
        $now = new DateTimeImmutable();
        return array_map(static fn (array $rows): array => self::summarize($rows, $now), $by);
    }

    public static function forComponent(int $id): array
    {
        return self::forComponents([$id])[$id];
    }

    /**
     * Ieraksta cenu. Ja cena nav mainījusies, atjauno tikai laiku/saiti un atgriež false;
     * ja mainījusies (vai jauna), pievieno rindu price_history un atgriež true.
     */
    public static function record(int $componentId, string $store, float $price, string $url, string $source): bool
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT price FROM retailer_prices WHERE component_id = ? AND store_name = ? AND source = ? FOR UPDATE');
            $st->execute([$componentId, $store, $source]);
            $old = $st->fetchColumn();
            $changed = $old === false || abs((float) $old - $price) > 0.004;

            $pdo->prepare(
                'INSERT INTO retailer_prices (component_id, store_name, price, url, source, updated_at) VALUES (?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE price = VALUES(price), url = VALUES(url), updated_at = NOW()'
            )->execute([$componentId, $store, round($price, 2), $url, $source]);

            if ($changed) {
                $pdo->prepare('INSERT INTO price_history (component_id, store_name, price) VALUES (?, ?, ?)')
                    ->execute([$componentId, $store, round($price, 2)]);
            }
            $pdo->commit();
            return $changed;
        } catch (Throwable $t) {
            $pdo->rollBack();
            throw $t;
        }
    }

    /**
     * salidzini.lv zemākā 5★ cena: aizstāj iepriekšējo salidzini veikalu (lai nepaliek vecs piedāvājums
     * no cita veikala) un ieraksta jauno cenu. Atgriež true, ja cena mainījusies.
     */
    public static function recordBestOffer(int $componentId, string $store, float $price, string $url): bool
    {
        Db::pdo()->prepare("DELETE FROM retailer_prices WHERE component_id = ? AND source = 'salidzini' AND store_name <> ?")
            ->execute([$componentId, $store]);
        return self::record($componentId, $store, $price, $url, 'salidzini');
    }

    /** @return list<array> administratora ievadītās (manual) cenu rindas */
    public static function manualRows(int $componentId): array
    {
        $st = Db::pdo()->prepare("SELECT store_name, price, url FROM retailer_prices WHERE component_id = ? AND source = 'manual' ORDER BY price");
        $st->execute([$componentId]);
        return $st->fetchAll();
    }

    /**
     * Administratora cenu rindas kļūst par komponentes manual cenām: iesniegtās tiek ierakstītas
     * (ar vēsturi, ja mainījušās), neiesniegtās manual cenas tiek dzēstas.
     * @param list<array{store:string,price:float,url:string}> $rows
     */
    public static function syncManual(int $componentId, array $rows): void
    {
        foreach ($rows as $r) {
            self::record($componentId, $r['store'], $r['price'], $r['url'], 'manual');
        }
        $stores = array_column($rows, 'store');
        $sql = "DELETE FROM retailer_prices WHERE component_id = ? AND source = 'manual'";
        if ($stores !== []) {
            $sql .= ' AND store_name NOT IN (' . implode(',', array_fill(0, count($stores), '?')) . ')';
        }
        Db::pdo()->prepare($sql)->execute([$componentId, ...$stores]);
    }

    /** @return array<string,list<array{at:string,price:float}>> veikals => punkti (vecākais pirmais) */
    public static function history(int $componentId): array
    {
        $st = Db::pdo()->prepare('SELECT store_name, price, recorded_at FROM price_history WHERE component_id = ? ORDER BY recorded_at, id');
        $st->execute([$componentId]);
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[$r['store_name']][] = ['at' => $r['recorded_at'], 'price' => (float) $r['price']];
        }
        return $out;
    }
}
