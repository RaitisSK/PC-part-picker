<?php
declare(strict_types=1);

/**
 * Detaļu bildes (administratora augšupielāde).
 * Drošība: (1) faila saturs tiek pārbaudīts kā īsta bilde (getimagesize), nevis pēc nosaukuma;
 * (2) atļauti tikai JPG/PNG/WebP, līdz 2 MB un 5000 px; (3) faila nosaukumu un paplašinājumu izvēlas serveris
 * (nejauši), lietotāja nosaukums netiek lietots nekad; (4) JPG/PNG tiek pārkodēti ar GD (ja pieejams),
 * kas noņem iebūvētos datus un samazina lielus attēlus līdz 1200 px; (5) DB vērtība pirms lietošanas
 * tiek pārbaudīta ar isSafeName(), tāpēc ceļu manipulācijas nav iespējamas.
 */
final class ImageStore
{
    public const MAX_BYTES = 2_097_152;   // 2 MB
    public const MAX_SIDE = 5000;         // pieņemamais izmērs (px)
    public const MAX_OUT = 1200;          // saglabātais lielums (px)

    public static function dir(): string
    {
        return dirname(__DIR__) . '/public/uploads/components';
    }

    public static function newName(string $ext): string
    {
        return bin2hex(random_bytes(12)) . '.' . $ext;
    }

    /** Tikai paša ģenerēta forma: 24 hex rakstzīmes + jpg/png/webp. */
    public static function isSafeName(string $name): bool
    {
        return (bool) preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $name);
    }

    public static function urlFor(?string $file): ?string
    {
        return ($file !== null && self::isSafeName($file)) ? url('uploads/components/' . $file) : null;
    }

    /** @return array{ok:bool,ext:?string,width:int,height:int,error:?string} */
    public static function inspect(string $path, int $size): array
    {
        $fail = static fn (string $msg): array => ['ok' => false, 'ext' => null, 'width' => 0, 'height' => 0, 'error' => $msg];
        if ($size <= 0) {
            return $fail('Fails ir tukšs.');
        }
        if ($size > self::MAX_BYTES) {
            return $fail('Bilde ir par lielu (atļauts līdz 2 MB).');
        }
        $info = @getimagesize($path);
        if ($info === false) {
            return $fail('Fails nav derīga bilde (atļauts JPG, PNG vai WebP).');
        }
        [$w, $h, $type] = $info;
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$type] ?? null;
        if ($ext === null) {
            return $fail('Atļauti tikai JPG, PNG un WebP faili.');
        }
        if ($w < 1 || $h < 1 || $w > self::MAX_SIDE || $h > self::MAX_SIDE) {
            return $fail('Bildes izmēri ir par lieliem (līdz ' . self::MAX_SIDE . ' px katrā virzienā).');
        }
        return ['ok' => true, 'ext' => $ext, 'width' => $w, 'height' => $h, 'error' => null];
    }

    /**
     * Pārbauda $_FILES ierakstu. Atgriež kļūdas tekstu vai null, ja viss kārtībā.
     * $requireUploaded = false tikai testiem (pagaidu fails nav nācis ar HTTP augšupielādi).
     */
    public static function checkUpload(array $file, bool $requireUploaded = true): ?string
    {
        $code = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($code !== UPLOAD_ERR_OK) {
            return match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Fails ir par lielu (līdz 2 MB; serveris var ierobežot vēl mazāk).',
                UPLOAD_ERR_PARTIAL => 'Fails augšupielādējās nepilnīgi, mēģini vēlreiz.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Serveris nevar saglabāt augšupielādēto failu (pagaidu mape).',
                default => 'Faila augšupielāde neizdevās.',
            };
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($requireUploaded && !is_uploaded_file($tmp)) {
            return 'Faila augšupielāde neizdevās.';
        }
        return self::inspect($tmp, (int) @filesize($tmp))['error'];
    }

    /** @return array{file:?string,error:?string} saglabātā faila nosaukums mapē uploads/components */
    public static function saveUpload(array $file): array
    {
        $error = self::checkUpload($file);
        if ($error !== null) {
            return ['file' => null, 'error' => $error];
        }
        $tmp = (string) $file['tmp_name'];
        $info = self::inspect($tmp, (int) filesize($tmp));
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return ['file' => null, 'error' => 'Mapi public/uploads/components nevar izveidot (pārbaudi tiesības).'];
        }
        $name = self::newName((string) $info['ext']);
        $dest = $dir . '/' . $name;

        $ok = in_array($info['ext'], ['jpg', 'png'], true) && function_exists('imagecreatefromstring')
            ? self::reencode($tmp, $dest, (string) $info['ext'], $info['width'], $info['height'])
            : move_uploaded_file($tmp, $dest);
        if (!$ok) {
            return ['file' => null, 'error' => 'Bildi neizdevās saglabāt (vai mapei public/uploads/components ir rakstīšanas tiesības?).'];
        }
        @chmod($dest, 0644);
        return ['file' => $name, 'error' => null];
    }

    public static function delete(?string $file): void
    {
        if ($file !== null && self::isSafeName($file)) {
            @unlink(self::dir() . '/' . $file);
        }
    }

    /** Pārkodē JPG/PNG ar GD: noņem iebūvētos datus un samazina līdz MAX_OUT. */
    private static function reencode(string $src, string $dest, string $ext, int $w, int $h): bool
    {
        $data = @file_get_contents($src);
        $img = $data === false ? false : @imagecreatefromstring($data);
        if ($img === false) {
            return false;
        }
        $scale = min(1.0, self::MAX_OUT / max($w, $h));
        if ($scale < 1.0) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if ($ext === 'png') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagefilledrectangle($dst, 0, 0, $nw, $nh, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            }
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        } elseif ($ext === 'png') {
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }
        $ok = $ext === 'jpg' ? imagejpeg($img, $dest, 85) : imagepng($img, $dest, 6);
        imagedestroy($img);
        return $ok;
    }
}
