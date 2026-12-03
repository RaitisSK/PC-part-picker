<?php
declare(strict_types=1);

/** Rakstīšana mapē storage (žurnāli). Kļūme netiek slēpta: funkcija atgriež false, un izsaucējs to parāda lietotājam. */
final class Storage
{
    public static function path(string $name): string
    {
        return dirname(__DIR__) . '/storage/' . $name;
    }

    /** Pievieno tekstu faila beigās. false, ja nav tiesību rakstīt vai nav mapes (nekādu PHP brīdinājumu lapā). */
    public static function append(string $file, string $data): bool
    {
        if (@file_put_contents($file, $data, FILE_APPEND | LOCK_EX) === false) {
            error_log('Storage: nevar ierakstīt failā ' . $file . ' (pārbaudi, vai tīmekļa servera lietotājam ir rakstīšanas tiesības)');
            return false;
        }
        return true;
    }
}
