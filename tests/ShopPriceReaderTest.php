<?php
declare(strict_types=1);

function shop_page(string $head = '', string $body = ''): string
{
    return "<!doctype html><html><head><meta charset=\"utf-8\">$head</head><body>$body</body></html>";
}
function shop_ld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE) . '</script>';
}

function test_shop_reader_json_ld_single_offer(): void
{
    $html = shop_page(shop_ld(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'X',
        'offers' => ['@type' => 'Offer', 'price' => '349.90', 'priceCurrency' => 'EUR']]));
    $r = ShopPriceReader::read($html);
    assertSame(349.9, $r['price']);
    assertSame('json-ld', $r['method']);
}

function test_shop_reader_json_ld_graph_and_lowest_of_many_offers(): void
{
    $html = shop_page(shop_ld(['@graph' => [
        ['@type' => 'WebSite', 'name' => 'Veikals'],
        ['@type' => ['Product', 'Thing'], 'offers' => [['price' => 359.99, 'priceCurrency' => 'EUR'], ['price' => '349,90', 'priceCurrency' => 'EUR']]],
    ]]));
    assertSame(349.9, ShopPriceReader::read($html)['price']);
}

function test_shop_reader_uses_first_product_not_related_items(): void
{
    $html = shop_page(shop_ld(['@graph' => [
        ['@type' => 'Product', 'offers' => ['price' => 100, 'priceCurrency' => 'EUR']],
        ['@type' => 'Product', 'offers' => ['price' => 5, 'priceCurrency' => 'EUR']],
    ]]));
    assertSame(100.0, ShopPriceReader::read($html)['price']);
}

function test_shop_reader_aggregate_offer_low_price_and_thousands_string(): void
{
    $agg = shop_page(shop_ld(['@type' => 'Product', 'offers' => ['@type' => 'AggregateOffer', 'lowPrice' => '299.00', 'priceCurrency' => 'EUR']]));
    assertSame(299.0, ShopPriceReader::read($agg)['price']);
    $big = shop_page(shop_ld(['@type' => 'Product', 'offers' => ['price' => '1 599,00', 'priceCurrency' => 'EUR']]));
    assertSame(1599.0, ShopPriceReader::read($big)['price']);
}

function test_shop_reader_rejects_other_currency_and_bad_prices(): void
{
    $usd = shop_page(shop_ld(['@type' => 'Product', 'offers' => ['price' => '349.90', 'priceCurrency' => 'USD']]));
    assertSame(null, ShopPriceReader::read($usd), 'USD is not accepted');
    foreach (['0', '-5', 'abc', ''] as $bad) {
        $html = shop_page(shop_ld(['@type' => 'Product', 'offers' => ['price' => $bad, 'priceCurrency' => 'EUR']]));
        assertSame(null, ShopPriceReader::read($html), "price '$bad'");
    }
}

function test_shop_reader_meta_tags(): void
{
    $html = shop_page('<meta property="product:price:amount" content="159.90"><meta property="product:price:currency" content="EUR">');
    $r = ShopPriceReader::read($html);
    assertSame(159.9, $r['price']);
    assertSame('meta', $r['method']);
    $usd = shop_page('<meta property="og:price:amount" content="159.90"><meta property="og:price:currency" content="USD">');
    assertSame(null, ShopPriceReader::read($usd));
}

function test_shop_reader_microdata(): void
{
    $html = shop_page('', '<div itemscope itemtype="https://schema.org/Product"><meta itemprop="priceCurrency" content="EUR"><span itemprop="price" content="89.90">89,90 €</span></div>');
    $r = ShopPriceReader::read($html);
    assertSame(89.9, $r['price']);
    assertSame('microdata', $r['method']);
}

function test_shop_reader_falls_through_when_json_ld_is_broken(): void
{
    $html = shop_page('<script type="application/ld+json">{ nav json </script><meta property="product:price:amount" content="10.5">');
    assertSame(10.5, ShopPriceReader::read($html)['price']);
}

function test_shop_reader_garbage_never_throws(): void
{
    assertSame(null, ShopPriceReader::read('<<<'));
    assertSame(null, ShopPriceReader::read(''));
    assertSame(null, ShopPriceReader::read(shop_page('', '<p>Nav cenas</p>')));
}
