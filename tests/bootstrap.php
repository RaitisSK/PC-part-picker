<?php
declare(strict_types=1);

// Vienkāršs testu pamats bez ārējām atkarībām: autoload + assert palīgi.
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/../src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
require_once __DIR__ . '/../src/helpers.php';

final class SkipTest extends RuntimeException {}

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($msg !== '' ? $msg . ': ' : '')
            . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assertTrue(bool $cond, string $msg = ''): void
{
    if (!$cond) {
        throw new RuntimeException($msg !== '' ? $msg : 'assertTrue failed');
    }
}

/** Datu bāzes testi tiek izlaisti, ja nav norādīts PCPP_TEST_DSN. */
function needDb(): void
{
    if (getenv('PCPP_TEST_DSN') === false) {
        throw new SkipTest('PCPP_TEST_DSN not set');
    }
}
