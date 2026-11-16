<?php
declare(strict_types=1);

/**
 * Nolasa salidzini.lv produkta lapu un atlasa zemāko cenu no veikaliem ar 5 zvaigznēm.
 * Viss lapas formāta darbs ir tikai parseOffers(): ja salidzini.lv maina lapu, jālabo tikai tā.
 * UZMANĪBA: parseOffers() darbojas uz testa paraugu (tests/fixtures); atlasītāji jāsalāgo ar īsto lapu,
 * un pirms lietošanas jāpārbauda salidzini.lv lietošanas noteikumi (skat. dizaina dokumenta 9. punktu).
 */
final class SalidziniFetcher
{
    /** "1 599,20 €" / "1.599,20" / "349 €" -> float; nederīgs vai <= 0 -> null. */
    public static function parsePrice(string $text): ?float
    {
        if (preg_match('/-\s*\d/u', $text)) {
            return null;   // negatīva cena nav derīga
        }
        $t = preg_replace('/[^\d.,]/u', '', str_replace("\u{00A0}", ' ', $text)) ?? '';
        if ($t === '' || !preg_match('/\d/', $t)) {
            return null;
        }
        if (str_contains($t, ',')) {
            $t = str_replace('.', '', $t);       // punkts = tūkstošu atdalītājs
            $t = str_replace(',', '.', $t);      // komats = decimālzīme
        }
        if (substr_count($t, '.') > 1 || !is_numeric($t)) {
            return null;
        }
        $v = (float) $t;
        return $v > 0 ? $v : null;
    }

    /** @return list<array{shop:string,price:float,url:string,stars:int}> nepilnīgi piedāvājumi tiek izlaisti */
    public static function parseOffers(string $html): array
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xp = new DOMXPath($dom);
        $has = static fn (string $class): string => "contains(concat(' ', normalize-space(@class), ' '), ' $class ')";
        $out = [];
        foreach ($xp->query("//*[{$has('offer')}]") ?: [] as $node) {
            $shop = $xp->query(".//a[{$has('shop')}]", $node)->item(0);
            $price = $xp->query(".//*[{$has('price')}]", $node)->item(0);
            if (!$shop instanceof DOMElement || $price === null) {
                continue;
            }
            $value = self::parsePrice($price->textContent);
            $name = trim($shop->textContent);
            if ($value === null || $name === '') {
                continue;
            }
            $out[] = [
                'shop' => $name, 'price' => $value, 'url' => trim($shop->getAttribute('href')),
                'stars' => (int) ($node instanceof DOMElement ? $node->getAttribute('data-stars') : 0),
            ];
        }
        return $out;
    }

    /** Zemākā cena starp 5★ veikaliem ar drošu saiti; citādi null. */
    public static function lowestFiveStar(array $offers): ?array
    {
        $best = null;
        foreach ($offers as $o) {
            if ($o['stars'] !== 5 || !Url::isSafeHttp((string) $o['url'])) {
                continue;
            }
            if ($best === null || $o['price'] < $best['price']) {
                $best = $o;
            }
        }
        return $best;
    }

    /** @throws RuntimeException ja lapu nevar ielādēt */
    public function fetch(string $url): string
    {
        if (!Url::isSafeHttp($url)) {
            throw new RuntimeException('Nedroša adrese: ' . $url);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERAGENT      => (string) config('user_agent'),
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false || $code !== 200) {
            throw new RuntimeException("Nolasīšana neizdevās ($code) $err");
        }
        return (string) $body;
    }
}
