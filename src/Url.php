<?php
declare(strict_types=1);

/** Ārējo saišu pārbaude: tikai http/https ar saimniekdatoru (drošība pret javascript: u.c.). */
final class Url
{
    public static function isSafeHttp(string $url): bool
    {
        if ($url === '' || strlen($url) > 500 || preg_match('/[\s"\'<>]/', $url)) {
            return false;
        }
        $parts = parse_url($url);
        if ($parts === false) {
            return false;
        }
        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && ($parts['host'] ?? '') !== '';
    }
}
