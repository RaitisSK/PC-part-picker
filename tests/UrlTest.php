<?php
declare(strict_types=1);

function test_url_safe_http_accepts_http_and_https(): void
{
    assertTrue(Url::isSafeHttp('https://www.salidzini.lv/cena?q=ryzen'), 'https ok');
    assertTrue(Url::isSafeHttp('http://www.dateks.lv/'), 'http ok');
}

function test_url_safe_http_rejects_other_schemes_and_garbage(): void
{
    assertTrue(!Url::isSafeHttp('javascript:alert(1)'), 'javascript');
    assertTrue(!Url::isSafeHttp('ftp://x.lv/a'), 'ftp');
    assertTrue(!Url::isSafeHttp('http://'), 'no host');
    assertTrue(!Url::isSafeHttp(''), 'empty');
    assertTrue(!Url::isSafeHttp("https://x.lv/\"onclick=alert(1)"), 'quote injection');
}
