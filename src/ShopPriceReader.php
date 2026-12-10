<?php
declare(strict_types=1);

/**
 * Nolasa produkta cenu no veikala produkta lapas, izmantojot STANDARTA datus, nevis konkrētas vietnes CSS:
 *   1) schema.org JSON-LD (<script type="application/ld+json">, pirmais Product, zemākā EUR cena),
 *   2) Open Graph meta (product:price:amount / og:price:amount),
 *   3) schema.org microdata (itemprop="price").
 * Citas valūtas par EUR netiek pieņemtas. Atgriež ['price'=>float,'method'=>string] vai null.
 */
final class ShopPriceReader
{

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
    
    public static function read(string $html): ?array
    {
        $dom = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new DOMXPath($dom);

        foreach (['json-ld' => 'fromJsonLd', 'meta' => 'fromMeta', 'microdata' => 'fromMicrodata'] as $method => $fn) {
            $price = self::$fn($xp);
            if ($price !== null) {
                return ['price' => $price, 'method' => $method];
            }
        }
        return null;
    }

    private static function fromJsonLd(DOMXPath $xp): ?float
    {
        foreach ($xp->query("//script[@type='application/ld+json']") ?: [] as $node) {
            $data = json_decode(trim($node->textContent), true);
            if (!is_array($data)) {
                continue;
            }
            $product = self::findProduct($data);
            $prices = $product === null ? [] : self::offerPrices($product['offers'] ?? null);
            if ($prices !== []) {
                return min($prices);
            }
        }
        return null;
    }

    /** Pirmais Product mezgls dokumenta secībā (saistītie produkti lapas beigās netiek ņemti). */
    private static function findProduct(array $node): ?array
    {
        $type = $node['@type'] ?? null;
        if ($type === 'Product' || (is_array($type) && in_array('Product', $type, true))) {
            return $node;
        }
        foreach ($node as $child) {
            if (is_array($child) && ($found = self::findProduct($child)) !== null) {
                return $found;
            }
        }
        return null;
    }

    /** @return list<float> derīgas EUR cenas no Offer / AggregateOffer / piedāvājumu saraksta */
    private static function offerPrices(mixed $offer): array
    {
        if (!is_array($offer)) {
            return [];
        }
        $out = [];
        if (array_key_exists('price', $offer) || array_key_exists('lowPrice', $offer) || isset($offer['priceSpecification'])) {
            $spec = is_array($offer['priceSpecification'] ?? null) ? $offer['priceSpecification'] : [];
            $currency = $offer['priceCurrency'] ?? $spec['priceCurrency'] ?? null;
            if ($currency === null || strtoupper((string) $currency) === 'EUR') {
                $price = self::toPrice($offer['price'] ?? $offer['lowPrice'] ?? $spec['price'] ?? null);
                if ($price !== null) {
                    $out[] = $price;
                }
            }
        }
        if (isset($offer['offers'])) {
            $out = array_merge($out, self::offerPrices($offer['offers']));
        }
        if (array_is_list($offer)) {
            foreach ($offer as $item) {
                $out = array_merge($out, self::offerPrices($item));
            }
        }
        return $out;
    }

    private static function fromMeta(DOMXPath $xp): ?float
    {
        $amount = $xp->query("//meta[@property='product:price:amount' or @property='og:price:amount']")->item(0);
        if (!$amount instanceof DOMElement) {
            return null;
        }
        $cur = $xp->query("//meta[@property='product:price:currency' or @property='og:price:currency']")->item(0);
        if ($cur instanceof DOMElement && strtoupper(trim($cur->getAttribute('content'))) !== 'EUR') {
            return null;
        }
        return self::toPrice($amount->getAttribute('content'));
    }

    private static function fromMicrodata(DOMXPath $xp): ?float
    {
        $node = $xp->query("//*[@itemprop='price']")->item(0);
        if (!$node instanceof DOMElement) {
            return null;
        }
        $cur = $xp->query("//*[@itemprop='priceCurrency']")->item(0);
        if ($cur instanceof DOMElement && strtoupper(trim(self::valueOf($cur))) !== 'EUR') {
            return null;
        }
        return self::toPrice(self::valueOf($node));
    }

    private static function valueOf(DOMElement $e): string
    {
        return $e->hasAttribute('content') ? $e->getAttribute('content') : $e->textContent;
    }

    private static function toPrice(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return $raw > 0 ? (float) $raw : null;
        }
        return is_string($raw) ? self::parsePrice($raw) : null;
    }
}
