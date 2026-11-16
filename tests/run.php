<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

foreach (glob(__DIR__ . '/*Test.php') ?: [] as $file) {
    require_once $file;
}

$total = $failed = $skipped = 0;
foreach (get_defined_functions()['user'] as $fn) {
    if (!str_starts_with($fn, 'test_')) {
        continue;
    }
    $total++;
    try {
        $fn();
    } catch (SkipTest $s) {
        $skipped++;
        echo "SKIP $fn: {$s->getMessage()}\n";
    } catch (Throwable $t) {
        $failed++;
        echo "FAIL $fn: {$t->getMessage()}\n";
    }
}
echo "$total tests, $failed failed, $skipped skipped\n";
exit($failed > 0 ? 1 : 0);
