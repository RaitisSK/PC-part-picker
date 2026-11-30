<?php
declare(strict_types=1);

/** Vienkāršs HTTP GET ar cURL (izmanto cenu nolasītāji). */
final class Http
{
    /** @throws RuntimeException ja lapu nevar ielādēt */
    public static function get(string $url): string
    {
        if (!Url::isSafeHttp($url)) {
            throw new RuntimeException('Nedroša adrese: ' . $url);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_ENCODING       => '',                       // gzip/deflate
            CURLOPT_USERAGENT      => (string) config('user_agent'),
            CURLOPT_HTTPHEADER     => ['Accept-Language: lv,en;q=0.8'],
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code !== 200) {
            throw new RuntimeException("Nolasīšana neizdevās (HTTP $code) $err");
        }
        return (string) $body;
    }
}
