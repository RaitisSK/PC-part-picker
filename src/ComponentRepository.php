<?php
declare(strict_types=1);

/** Detaļu lasīšana (katalogs, detaļas lapa). Administratora ierakstīšana tiek pievienota 9. uzdevumā. */
final class ComponentRepository
{
    public const PER_PAGE = 6;
    public const TDP_BANDS = ['le65' => [0, 65, 'Līdz 65 W'], 'b66' => [66, 120, '66–120 W'], 'b121' => [121, 170, '121–170 W']];

    /** @return list<array> kategorijas pēc kārtas */
    public static function categories(): array
    {
        return Db::pdo()->query('SELECT id, slug, name FROM categories ORDER BY sort_order')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = Db::pdo()->prepare('SELECT c.*, k.slug AS category_slug, k.name AS category_name FROM components c JOIN categories k ON k.id = c.category_id WHERE c.id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ? self::withImages([$row])[0] : null;
    }

    /** @param list<int> $ids @return array<int,array> id => detaļa */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = Db::pdo()->prepare("SELECT c.*, k.slug AS category_slug, k.name AS category_name FROM components c JOIN categories k ON k.id = c.category_id WHERE c.id IN ($in)");
        $st->execute($ids);
        $out = [];
        foreach (self::withImages($st->fetchAll()) as $r) {
            $out[(int) $r['id']] = $r;
        }
        return $out;
    }

    /** Filtru skaitļi kategorijai (ražotājs, ligzda, kodoli, atmiņas tips, TDP joslas). */
    public static function facets(string $categorySlug): array
    {
        $st = Db::pdo()->prepare('SELECT c.brand, c.socket, c.cores, c.memory_type, c.tdp_w FROM components c JOIN categories k ON k.id = c.category_id WHERE k.slug = ?');
        $st->execute([$categorySlug]);
        $f = ['brand' => [], 'socket' => [], 'cores' => [], 'memory_type' => [], 'tdp' => array_fill_keys(array_keys(self::TDP_BANDS), 0)];
        foreach ($st->fetchAll() as $r) {
            foreach (['brand', 'socket', 'cores', 'memory_type'] as $k) {
                if ($r[$k] !== null && $r[$k] !== '') {
                    $f[$k][(string) $r[$k]] = ($f[$k][(string) $r[$k]] ?? 0) + 1;
                }
            }
            foreach (self::TDP_BANDS as $key => [$lo, $hi]) {
                if ($r['tdp_w'] >= $lo && $r['tdp_w'] <= $hi) {
                    $f['tdp'][$key]++;
                }
            }
        }
        ksort($f['brand']);
        ksort($f['socket']);
        ksort($f['cores'], SORT_NUMERIC);
        return $f;
    }

    /**
     * Katalogs. Vienkāršie filtri iet SQL, bet cena un saderība tiek filtrēta PHP,
     * jo galvenā cena (salidzini 5★ vai zemākā) tiek noteikta PriceRepository::summarize.
     *
     * $f: category (slug), q, brand[], socket[], cores[], memory_type[], tdp[], price_min, price_max, sort, page,
     *     compat_parts (slot => detaļa; ja norādīts, tiek atstātas tikai ar to saderīgās), compat_slot.
     * @return array{items:list<array>,total:int,page:int,pages:int}
     */
    public static function search(array $f): array
    {
        $where = ['k.slug = ?'];
        $args = [(string) ($f['category'] ?? 'cpu')];
        if (($f['q'] ?? '') !== '') {
            $where[] = '(c.name LIKE ? OR c.brand LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], (string) $f['q']) . '%';
            array_push($args, $like, $like);
        }
        foreach (['brand', 'socket', 'cores', 'memory_type'] as $col) {
            $vals = array_values(array_filter((array) ($f[$col] ?? []), static fn ($v): bool => $v !== ''));
            if ($vals) {
                $where[] = "c.$col IN (" . implode(',', array_fill(0, count($vals), '?')) . ')';
                array_push($args, ...$vals);
            }
        }
        $bands = [];
        foreach ((array) ($f['tdp'] ?? []) as $key) {
            if (isset(self::TDP_BANDS[$key])) {
                $bands[] = '(c.tdp_w BETWEEN ' . (int) self::TDP_BANDS[$key][0] . ' AND ' . (int) self::TDP_BANDS[$key][1] . ')';
            }
        }
        if ($bands) {
            $where[] = '(' . implode(' OR ', $bands) . ')';
        }

        $sql = 'SELECT c.*, k.slug AS category_slug, k.name AS category_name, COALESCE(pop.n, 0) AS popularity
                FROM components c JOIN categories k ON k.id = c.category_id
                LEFT JOIN (SELECT component_id, COUNT(*) AS n FROM build_items GROUP BY component_id) pop ON pop.component_id = c.id
                WHERE ' . implode(' AND ', $where);
        $st = Db::pdo()->prepare($sql);
        $st->execute($args);
        $rows = $st->fetchAll();

        $prices = PriceRepository::forComponents(array_column($rows, 'id'));
        $items = [];
        foreach ($rows as $r) {
            $p = $prices[(int) $r['id']];
            $price = $p['main']['price'] ?? null;
            if (isset($f['price_min']) && $f['price_min'] !== '' && ($price === null || $price < (float) $f['price_min'])) {
                continue;
            }
            if (isset($f['price_max']) && $f['price_max'] !== '' && ($price === null || $price > (float) $f['price_max'])) {
                continue;
            }
            if (!empty($f['compat_parts']) && !self::fitsBuild($r, (string) ($f['compat_slot'] ?? $r['category_slug']), $f['compat_parts'])) {
                continue;
            }
            $items[] = $r + ['prices' => $p, 'price' => $price];
        }

        $sort = (string) ($f['sort'] ?? 'popular');
        usort($items, static function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'price_asc'  => ($a['price'] ?? PHP_FLOAT_MAX) <=> ($b['price'] ?? PHP_FLOAT_MAX),
                'price_desc' => ($b['price'] ?? 0) <=> ($a['price'] ?? 0),
                'name'       => strcasecmp($a['name'], $b['name']),
                default      => ($b['popularity'] <=> $a['popularity']) ?: ($a['id'] <=> $b['id']),
            };
        });

        $total = count($items);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($f['page'] ?? 1)), $pages);
        return ['items' => self::withImages(array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE)), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** Vai detaļa, ievietota slotā, rada konfliktu ar pārējām jau izvēlētajām detaļām. */
    public static function fitsBuild(array $component, string $slot, array $parts): bool
    {
        $parts[$slot] = $component;
        $result = CompatibilityEngine::validateBuild($parts);
        foreach ($result['errors'] as $issue) {
            if (in_array($slot, $issue['slots'], true)) {
                return false;
            }
        }
        return true;
    }

    private const COLUMNS = ['category_id', 'name', 'brand', 'summary', 'socket', 'memory_type', 'tdp_w', 'psu_w', 'length_mm', 'height_mm',
        'max_gpu_mm', 'max_cooler_mm', 'requires_expo', 'cores', 'threads', 'boost_ghz', 'compare_url'];

    /** Izveido detaļu no normalizeComponent() datiem (cenas tiek ierakstītas atsevišķi). */
    public static function create(array $data): int
    {
        $cols = implode(', ', self::COLUMNS);
        $marks = implode(', ', array_fill(0, count(self::COLUMNS), '?'));
        Db::pdo()->prepare("INSERT INTO components ($cols) VALUES ($marks)")->execute(self::values($data));
        return (int) Db::pdo()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $set = implode(', ', array_map(static fn (string $c): string => "$c = ?", self::COLUMNS));
        Db::pdo()->prepare("UPDATE components SET $set WHERE id = ?")->execute([...self::values($data), $id]);
    }

    public static function delete(int $id): void
    {
        Db::pdo()->prepare('DELETE FROM components WHERE id = ?')->execute([$id]);   // cenas un build_items dzēšas kaskādē
    }

    /** Administratora saraksts ar galveno cenu. @return list<array> */
    public static function adminList(string $categorySlug, string $q): array
    {
        $where = ['1 = 1'];
        $args = [];
        if ($categorySlug !== '') {
            $where[] = 'k.slug = ?';
            $args[] = $categorySlug;
        }
        if ($q !== '') {
            $where[] = '(c.name LIKE ? OR c.brand LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            array_push($args, $like, $like);
        }
        $st = Db::pdo()->prepare('SELECT c.id, c.name, c.brand, k.name AS category_name, c.* FROM components c JOIN categories k ON k.id = c.category_id WHERE '
            . implode(' AND ', $where) . ' ORDER BY k.sort_order, c.name LIMIT 300');
        $st->execute($args);
        $rows = $st->fetchAll();
        $prices = PriceRepository::forComponents(array_column($rows, 'id'));
        return array_map(static fn (array $r): array => $r + ['price' => $prices[(int) $r['id']]['main']['price'] ?? null], $rows);
    }

    /** Saglabā (vai notīra) detaļas bildes faila nosaukumu. false, ja nosaukums nav drošs vai kolonna nav izveidota (migrācija 003). */
    public static function setImage(int $id, ?string $file): bool
    {
        if ($file !== null && !ImageStore::isSafeName($file)) {
            return false;
        }
        try {
            Db::pdo()->prepare('UPDATE components SET image = ? WHERE id = ?')->execute([$file, $id]);
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    // --- papildu bildes (galerija) ----------------------------------------

    /** Pievieno katrai rindai 'images' (papildu bilžu faili); ja tabula vēl nav izveidota (migrācija 004), saraksts ir tukšs. */
    private static function withImages(array $rows): array
    {
        $map = self::imageFiles(array_column($rows, 'id'));
        foreach ($rows as $i => $r) {
            $rows[$i]['images'] = $map[(int) $r['id']] ?? [];
        }
        return $rows;
    }

    /** @return array<int,list<string>> component_id => papildu bilžu faili (pēc kārtas) */
    public static function imageFiles(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = Db::pdo()->prepare("SELECT component_id, file FROM component_images WHERE component_id IN ($in) ORDER BY sort_order, id");
            $st->execute($ids);
            $out = [];
            foreach ($st->fetchAll() as $r) {
                $out[(int) $r['component_id']][] = (string) $r['file'];
            }
            return $out;
        } catch (PDOException) {
            return [];
        }
    }

    /** @return list<array{id:int,file:string}> administratora formai */
    public static function extraImages(int $componentId): array
    {
        try {
            $st = Db::pdo()->prepare('SELECT id, file FROM component_images WHERE component_id = ? ORDER BY sort_order, id');
            $st->execute([$componentId]);
            return array_map(static fn (array $r): array => ['id' => (int) $r['id'], 'file' => (string) $r['file']], $st->fetchAll());
        } catch (PDOException) {
            return [];
        }
    }

    /** Pievieno papildu bildes beigās. false, ja kāds nosaukums nav drošs vai tabula nav izveidota. */
    public static function addImages(int $componentId, array $files): bool
    {
        if ($files === []) {
            return true;
        }
        foreach ($files as $f) {
            if (!is_string($f) || !ImageStore::isSafeName($f)) {
                return false;
            }
        }
        $pdo = Db::pdo();
        try {
            $pdo->beginTransaction();
            $max = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM component_images WHERE component_id = ?');
            $max->execute([$componentId]);
            $n = (int) $max->fetchColumn();
            $ins = $pdo->prepare('INSERT INTO component_images (component_id, file, sort_order) VALUES (?, ?, ?)');
            foreach ($files as $f) {
                $ins->execute([$componentId, $f, ++$n]);
            }
            $pdo->commit();
            return true;
        } catch (PDOException) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    /** Dzēš norādītās papildu bildes (tikai šīs detaļas) un atgriež failu nosaukumus, ko jānodzēš no diska. @return list<string> */
    public static function removeImages(int $componentId, array $imageIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $imageIds), static fn (int $i): bool => $i > 0));
        if ($ids === []) {
            return [];
        }
        try {
            $pdo = Db::pdo();
            $in = implode(',', array_fill(0, count($ids), '?'));
            $sel = $pdo->prepare("SELECT file FROM component_images WHERE component_id = ? AND id IN ($in)");
            $sel->execute([$componentId, ...$ids]);
            $files = array_map('strval', $sel->fetchAll(PDO::FETCH_COLUMN));
            if ($files !== []) {
                $pdo->prepare("DELETE FROM component_images WHERE component_id = ? AND id IN ($in)")->execute([$componentId, ...$ids]);
            }
            return $files;
        } catch (PDOException) {
            return [];
        }
    }

    /** Papildu bilde kļūst par galveno; iepriekšējā galvenā ieņem tās vietu (ja galvenās nebija, papildu ieraksts pazūd). */
    public static function promoteImage(int $componentId, int $imageId): bool
    {
        $pdo = Db::pdo();
        try {
            $pdo->beginTransaction();
            $sel = $pdo->prepare('SELECT file FROM component_images WHERE id = ? AND component_id = ? FOR UPDATE');
            $sel->execute([$imageId, $componentId]);
            $file = $sel->fetchColumn();
            if ($file === false) {
                $pdo->rollBack();
                return false;
            }
            $cur = $pdo->prepare('SELECT image FROM components WHERE id = ? FOR UPDATE');
            $cur->execute([$componentId]);
            $oldMain = $cur->fetchColumn();
            $pdo->prepare('UPDATE components SET image = ? WHERE id = ?')->execute([$file, $componentId]);
            if (is_string($oldMain) && $oldMain !== '') {
                $pdo->prepare('UPDATE component_images SET file = ? WHERE id = ?')->execute([$oldMain, $imageId]);
            } else {
                $pdo->prepare('DELETE FROM component_images WHERE id = ?')->execute([$imageId]);
            }
            $pdo->commit();
            return true;
        } catch (PDOException) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return false;
        }
    }

    /** Ja galvenās bildes nav, bet papildu ir, pirmā papildu kļūst par galveno. */
    public static function ensureMain(int $componentId): void
    {
        try {
            $cur = Db::pdo()->prepare('SELECT image FROM components WHERE id = ?');
            $cur->execute([$componentId]);
            $main = $cur->fetchColumn();
            if (is_string($main) && $main !== '') {
                return;
            }
            $first = Db::pdo()->prepare('SELECT id FROM component_images WHERE component_id = ? ORDER BY sort_order, id LIMIT 1');
            $first->execute([$componentId]);
            $id = $first->fetchColumn();
            if ($id !== false) {
                self::promoteImage($componentId, (int) $id);
            }
        } catch (PDOException) {
            // migrācija vēl nav izpildīta: nekas nav jādara
        }
    }

    /** Visi detaļas failu nosaukumi (galvenā + papildu), lai tos nodzēstu, dzēšot detaļu. @return list<string> */
    public static function allFiles(int $componentId): array
    {
        $c = self::find($componentId);
        if ($c === null) {
            return [];
        }
        return array_values(array_filter(array_merge([$c['image'] ?? null], $c['images'] ?? []), 'is_string'));
    }

    private static function values(array $d): array
    {
        return array_map(static fn (string $c): mixed => $d[$c] ?? null, self::COLUMNS);
    }
}
