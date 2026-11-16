<?php
declare(strict_types=1);

// Kopīgs sākums visām lapām: autoload, palīgfunkcijas, kopīgie skatu fragmenti, sesija.
require_once __DIR__ . '/autoload.php';
require_once dirname(__DIR__) . '/public/partials/header.php';
require_once dirname(__DIR__) . '/public/partials/footer.php';
require_once dirname(__DIR__) . '/public/partials/prices.php';
require_once dirname(__DIR__) . '/public/partials/build_panel.php';
Auth::start();
