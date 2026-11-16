<?php
declare(strict_types=1);

/**
 * Vienīgā vieta, kur tiek lemts, vai komplektācija ir saderīga.
 * Lapas un API izsauc tikai validateBuild(); JavaScript neko neaprēķina pats.
 *
 * Ieeja:  slots => detaļas masīvs (atslēgas: name, socket, memory_type, tdp_w, psu_w,
 *         length_mm, height_mm, max_gpu_mm, max_cooler_mm, requires_expo). Slots var trūkt,
 *         un jebkurš lauks var būt null — tad attiecīgais noteikums tiek izlaists.
 * Izeja:  ['status' => 'compatible'|'conflict', 'errors' => Issue[], 'warnings' => Issue[],
 *          'power' => ['used','capacity','reserve','load_pct']]
 *         Issue = ['code','title','message','slots'] (+ 'data' => ['actual','limit'] izmēru kļūdām, mm)
 * Brīdinājums (piem. EXPO) nemaina statusu; tikai kļūda dod 'conflict'.
 */
final class CompatibilityEngine
{
    public static function validateBuild(array $parts): array
    {
        $power = self::power($parts);

        $errors = array_values(array_filter([
            self::checkSocket($parts),
            self::checkMemory($parts),
            self::checkPower($power),
            self::checkGpuLength($parts),
            self::checkCoolerHeight($parts),
        ]));
        $warnings = array_values(array_filter([
            self::checkExpo($parts),
        ]));

        return [
            'status'   => $errors === [] ? 'compatible' : 'conflict',
            'errors'   => $errors,
            'warnings' => $warnings,
            'power'    => $power,
        ];
    }

    /** Kopējais TDP (W) pret barošanas bloka jaudu. Bez PSU rezerve nav zināma (null). */
    private static function power(array $parts): array
    {
        $used = 0;
        foreach ($parts as $part) {
            $used += (int) ($part['tdp_w'] ?? 0);
        }
        $capacity = isset($parts['psu']['psu_w']) ? (int) $parts['psu']['psu_w'] : null;

        return [
            'used'     => $used,
            'capacity' => $capacity,
            'reserve'  => $capacity === null ? null : $capacity - $used,
            'load_pct' => ($capacity === null || $capacity <= 0) ? null : (int) round($used / $capacity * 100),
        ];
    }

    private static function checkSocket(array $p): ?array
    {
        $cpu = $p['cpu']['socket'] ?? null;
        $board = $p['motherboard']['socket'] ?? null;
        if ($cpu === null || $board === null || $cpu === $board) {
            return null;
        }
        return self::issue('socket_mismatch', 'Procesora ligzda neatbilst mātesplatei',
            "Procesora ligzda ($cpu) neatbilst mātesplates ligzdai ($board).", ['cpu', 'motherboard']);
    }

    private static function checkMemory(array $p): ?array
    {
        $board = $p['motherboard']['memory_type'] ?? null;
        $ram = $p['ram']['memory_type'] ?? null;
        if ($board === null || $ram === null || $board === $ram) {
            return null;
        }
        return self::issue('memory_mismatch', 'Atmiņas tips neatbilst mātesplatei',
            "Mātesplate atbalsta $board, bet izvēlētā atmiņa ir $ram.", ['motherboard', 'ram']);
    }

    private static function checkPower(array $power): ?array
    {
        if ($power['capacity'] === null || $power['used'] <= $power['capacity']) {
            return null;
        }
        return self::issue('psu_underpowered', 'Barošanas bloks ir par vāju',
            "Detaļu kopējā jauda ({$power['used']} W) pārsniedz barošanas bloka jaudu ({$power['capacity']} W).", ['psu']);
    }

    private static function checkGpuLength(array $p): ?array
    {
        $len = $p['gpu']['length_mm'] ?? null;
        $max = $p['case']['max_gpu_mm'] ?? null;
        if ($len === null || $max === null || $len <= $max) {
            return null;
        }
        return self::issue('gpu_too_long', 'Videokarte ir par garu korpusam',
            "Videokartes garums ($len mm) pārsniedz korpusa atļauto garumu ($max mm).", ['gpu', 'case'], ['actual' => (int) $len, 'limit' => (int) $max]);
    }

    private static function checkCoolerHeight(array $p): ?array
    {
        $h = $p['cooler']['height_mm'] ?? null;
        $max = $p['case']['max_cooler_mm'] ?? null;
        if ($h === null || $max === null || $h <= $max) {
            return null;
        }
        return self::issue('cooler_too_tall', 'CPU dzesētājs ir par augstu korpusam',
            "Izvēlētais CPU dzesētājs ($h mm) pārsniedz korpusa atļauto augstumu ($max mm).", ['cooler', 'case'], ['actual' => (int) $h, 'limit' => (int) $max]);
    }

    private static function checkExpo(array $p): ?array
    {
        if (empty($p['ram']['requires_expo'])) {
            return null;
        }
        return self::issue('expo_required', 'Atmiņas ātrumam jāieslēdz EXPO',
            'BIOS iestatījumos aktivizē atmiņas EXPO profilu. Bez tā RAM darbosies pamatātrumā. '
            . 'Tas nav saderības konflikts un netraucē datora salikšanu.', ['ram']);
    }

    private static function issue(string $code, string $title, string $message, array $slots, ?array $data = null): array
    {
        return ['code' => $code, 'title' => $title, 'message' => $message, 'slots' => $slots] + ($data !== null ? ['data' => $data] : []);
    }
}
