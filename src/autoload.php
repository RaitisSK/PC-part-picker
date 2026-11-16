<?php
declare(strict_types=1);

// Klašu ielāde no src/ un palīgfunkcijas (bez sesijas — der arī komandrindas skriptiem).
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
require_once __DIR__ . '/helpers.php';
