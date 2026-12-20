<?php
if (PHP_SAPI !== 'cli') {
    exit;  // Only from the command line
}
/*
 * Runs every tests/unit/*_test.php file. From the repository root:
 *   php tests/run_unit.php
 * or, without a local PHP, inside the test image:
 *   docker compose -f dev/compose.yaml run --rm --no-deps -w /src --entrypoint php web tests/run_unit.php
 */

require __DIR__.'/bootstrap.php';

$files = glob(__DIR__.'/unit/*_test.php');
sort($files);
foreach ($files as $file) {
    $before = count($GLOBALS['TEST_FAILURES']);
    try {
        require $file;
    } catch (Throwable $e) {
        $GLOBALS['TEST_FAILURES'][] = basename($file).': '.get_class($e).': '.$e->getMessage()
            .' at '.$e->getFile().':'.$e->getLine();
    }
    $failed = count($GLOBALS['TEST_FAILURES']) - $before;
    echo ($failed ? 'FAIL' : 'ok  ').'  '.basename($file).($failed ? " ($failed)" : '')."\n";
}

foreach ($GLOBALS['TEST_FAILURES'] as $failure) {
    echo "\n- ".$failure."\n";
}
echo "\n".$GLOBALS['TEST_CHECKS'].' checks, '.count($GLOBALS['TEST_FAILURES'])." failures\n";
exit(count($GLOBALS['TEST_FAILURES']) ? 1 : 0);
