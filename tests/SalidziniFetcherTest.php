<?php
declare(strict_types=1);

function sal_offer(string $shop, float $price, int $stars, string $url = 'https://shop.lv/x'): array
{
    return ['shop' => $shop, 'price' => $price, 'stars' => $stars, 'url' => $url];
}

function test_salidzini_parse_price_latvian_formats(): void
{
    assertSame(1599.2, SalidziniFetcher::parsePrice("1\u{00A0}599,20\u{00A0}€"));
    assertSame(1599.2, SalidziniFetcher::parsePrice('1 599,20 €'));
    assertSame(349.9, SalidziniFetcher::parsePrice('349,90 €'));
    assertSame(1599.2, SalidziniFetcher::parsePrice('1.599,20'));
    assertSame(349.0, SalidziniFetcher::parsePrice('349 €'));
}

function test_salidzini_parse_price_rejects_garbage(): void
{
    assertSame(null, SalidziniFetcher::parsePrice('cena'));
    assertSame(null, SalidziniFetcher::parsePrice(''));
    assertSame(null, SalidziniFetcher::parsePrice('0,00 €'));
    assertSame(null, SalidziniFetcher::parsePrice('-5,00 €'));
}

function test_salidzini_parse_offers_from_fixture(): void
{
    $offers = SalidziniFetcher::parseOffers((string) file_get_contents(__DIR__ . '/fixtures/salidzini_sample.html'));
    assertSame(3, count($offers));
    assertSame('Dateks', $offers[0]['shop']);
    assertSame(1599.2, $offers[0]['price']);
    assertSame(5, $offers[0]['stars']);
    assertSame('https://www.dateks.lv/p/7800x3d', $offers[0]['url']);
}

function test_salidzini_lowest_five_star_ignores_cheaper_lower_rated(): void
{
    $offers = SalidziniFetcher::parseOffers((string) file_get_contents(__DIR__ . '/fixtures/salidzini_sample.html'));
    $best = SalidziniFetcher::lowestFiveStar($offers);
    assertSame('Dateks', $best['shop']);
    assertSame(1599.2, $best['price']);
}

function test_salidzini_no_five_star_returns_null(): void
{
    assertSame(null, SalidziniFetcher::lowestFiveStar([sal_offer('A', 10.0, 4), sal_offer('B', 9.0, 3)]));
    assertSame(null, SalidziniFetcher::lowestFiveStar([]));
}

function test_salidzini_unsafe_offer_url_is_skipped(): void
{
    $best = SalidziniFetcher::lowestFiveStar([
        sal_offer('Ļaunais', 1.0, 5, 'javascript:alert(1)'),
        sal_offer('Labais', 2.0, 5, 'https://labais.lv/p'),
    ]);
    assertSame('Labais', $best['shop']);
}

function test_salidzini_garbage_and_incomplete_html_never_throw(): void
{
    assertSame([], SalidziniFetcher::parseOffers('<<<'));
    assertSame([], SalidziniFetcher::parseOffers(''));
    assertSame([], SalidziniFetcher::parseOffers('<div class="offer" data-stars="5"><span class="price">nav</span></div>'));
    assertSame([], SalidziniFetcher::parseOffers('<div class="offer" data-stars="5"><a class="shop" href="https://x.lv/">X</a></div>'));
}
