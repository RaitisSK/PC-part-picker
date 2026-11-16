<?php
declare(strict_types=1);

/**
 * Saglabātās komplektācijas. Visi vaicājumi, kas skar lietotāja komplektāciju, satur
 * "AND user_id = ?" — svešas komplektācijas id nekad neko neatgriež un nemaina.
 */
final class BuildRepository
{
    /** @return list<array{build:array,view:array}> jaunākās vispirms; view = BuildView::compose rezultāts */
    public static function forUser(int $uid): array
    {
        $st = Db::pdo()->prepare('SELECT * FROM builds WHERE user_id = ? ORDER BY updated_at DESC, id DESC');
        $st->execute([$uid]);
        $builds = $st->fetchAll();
        if ($builds === []) {
            return [];
        }
        $ids = array_column($builds, 'id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        $items = Db::pdo()->prepare("SELECT build_id, slot, component_id FROM build_items WHERE build_id IN ($in)");
        $items->execute($ids);
        $byBuild = [];
        $compIds = [];
        foreach ($items->fetchAll() as $r) {
            $byBuild[(int) $r['build_id']][$r['slot']] = (int) $r['component_id'];
            $compIds[] = (int) $r['component_id'];
        }
        $components = ComponentRepository::findMany($compIds);
        $prices = PriceRepository::forComponents($compIds);

        $out = [];
        foreach ($builds as $b) {
            $parts = [];
            foreach (Draft::SLOTS as $slot) {
                $cid = $byBuild[(int) $b['id']][$slot] ?? null;
                if ($cid !== null && isset($components[$cid])) {
                    $parts[$slot] = $components[$cid];
                }
            }
            $out[] = ['build' => $b, 'view' => BuildView::compose($parts, $prices, CompatibilityEngine::validateBuild($parts))];
        }
        return $out;
    }

    public static function find(int $id, int $uid): ?array
    {
        $st = Db::pdo()->prepare('SELECT * FROM builds WHERE id = ? AND user_id = ?');
        $st->execute([$id, $uid]);
        return $st->fetch() ?: null;
    }

    /** Publiska lasīšana pēc kopīgošanas marķiera. */
    public static function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $st = Db::pdo()->prepare('SELECT b.*, u.display_name AS owner_name FROM builds b JOIN users u ON u.id = b.user_id WHERE b.share_token = ?');
        $st->execute([$token]);
        return $st->fetch() ?: null;
    }

    /** @return array<string,array> slot => detaļa */
    public static function parts(int $buildId): array
    {
        $st = Db::pdo()->prepare('SELECT slot, component_id FROM build_items WHERE build_id = ?');
        $st->execute([$buildId]);
        $map = [];
        foreach ($st->fetchAll() as $r) {
            $map[$r['slot']] = (int) $r['component_id'];
        }
        $found = ComponentRepository::findMany(array_values($map));
        $out = [];
        foreach (Draft::SLOTS as $slot) {
            if (isset($map[$slot], $found[$map[$slot]])) {
                $out[$slot] = $found[$map[$slot]];
            }
        }
        return $out;
    }

    /** Komplektācija kā Draft masīvs (tikai īpašniekam). */
    public static function loadDraft(int $id, int $uid): ?array
    {
        $b = self::find($id, $uid);
        if ($b === null) {
            return null;
        }
        $st = Db::pdo()->prepare('SELECT slot, component_id FROM build_items WHERE build_id = ?');
        $st->execute([$id]);
        $parts = [];
        foreach ($st->fetchAll() as $r) {
            $parts[$r['slot']] = (int) $r['component_id'];
        }
        return [
            'build_id' => (int) $b['id'], 'name' => $b['name'], 'tag' => $b['tag'], 'description' => $b['description'],
            'budget' => $b['budget'] !== null ? (float) $b['budget'] : null, 'saved_at' => $b['updated_at'], 'parts' => $parts,
        ];
    }

    /** Saglabā melnrakstu. Ja build_id nepieder lietotājam, tiek izveidota jauna komplektācija. */
    public static function save(int $uid, array $draft): int
    {
        $pdo = Db::pdo();
        $pdo->beginTransaction();
        try {
            $id = isset($draft['build_id']) && self::find((int) $draft['build_id'], $uid) ? (int) $draft['build_id'] : null;
            $args = [(string) $draft['name'], $draft['tag'] ?? null, $draft['description'] ?? null, $draft['budget'] ?? null];
            if ($id === null) {
                $pdo->prepare('INSERT INTO builds (user_id, name, tag, description, budget) VALUES (?, ?, ?, ?, ?)')->execute([$uid, ...$args]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE builds SET name = ?, tag = ?, description = ?, budget = ?, updated_at = NOW() WHERE id = ? AND user_id = ?')->execute([...$args, $id, $uid]);
                $pdo->prepare('DELETE FROM build_items WHERE build_id = ?')->execute([$id]);
            }
            $ins = $pdo->prepare('INSERT INTO build_items (build_id, slot, component_id) VALUES (?, ?, ?)');
            foreach ((array) ($draft['parts'] ?? []) as $slot => $componentId) {
                $ins->execute([$id, $slot, (int) $componentId]);
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $t) {
            $pdo->rollBack();
            throw $t;
        }
    }

    public static function duplicate(int $id, int $uid): ?int
    {
        $d = self::loadDraft($id, $uid);
        if ($d === null) {
            return null;
        }
        $d['build_id'] = null;
        $d['name'] = mb_substr($d['name'], 0, 70) . ' (kopija)';
        return self::save($uid, $d);
    }

    public static function delete(int $id, int $uid): bool
    {
        $st = Db::pdo()->prepare('DELETE FROM builds WHERE id = ? AND user_id = ?');
        $st->execute([$id, $uid]);
        return $st->rowCount() > 0;
    }

    /** Atgriež (un vajadzības gadījumā izveido) kopīgošanas marķieri; marķieris nemainās. */
    public static function share(int $id, int $uid): ?string
    {
        $b = self::find($id, $uid);
        if ($b === null) {
            return null;
        }
        if ($b['share_token'] !== null) {
            return (string) $b['share_token'];
        }
        $token = bin2hex(random_bytes(16));
        Db::pdo()->prepare('UPDATE builds SET share_token = ? WHERE id = ? AND user_id = ?')->execute([$token, $id, $uid]);
        return $token;
    }
}
