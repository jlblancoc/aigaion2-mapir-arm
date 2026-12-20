<?php
if (PHP_SAPI !== 'cli') {
    exit;  // Only from the command line
}
/*
 * Minimal environment for unit tests of code that normally runs inside
 * CodeIgniter. Any PHP warning or notice fails the test. Deprecations are
 * ignored, as the application's own error handler does (see _exception_handler
 * in codeigniter/codeigniter/Common.php).
 */

define('TEST_ERROR_LEVEL', E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
error_reporting(TEST_ERROR_LEVEL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
}, TEST_ERROR_LEVEL);

chdir(dirname(__DIR__));
define('BASEPATH', './codeigniter/');
define('APPPATH', './aigaionengine/');
define('EXT', '.php');
define('AIGAION_ROOT_URL', 'https://example.org/aigaion2/');

require_once APPPATH.'include/utf8/utf8.php';
require_once APPPATH.'include/utf8/trim.php';

$GLOBALS['TEST_CHECKS'] = 0;
$GLOBALS['TEST_FAILURES'] = array();

/** Records a failure unless $expected and $actual are identical */
function check_same($expected, $actual, $what)
{
    $GLOBALS['TEST_CHECKS']++;
    if ($expected !== $actual) {
        $GLOBALS['TEST_FAILURES'][] = $what."\n    expected: ".var_export($expected, true)."\n    actual:   ".var_export($actual, true);
    }
}

/** Records a failure unless $haystack contains $needle */
function check_contains($needle, $haystack, $what)
{
    $GLOBALS['TEST_CHECKS']++;
    if (strpos($haystack, $needle) === false) {
        $GLOBALS['TEST_FAILURES'][] = $what."\n    missing: ".$needle."\n    in: ".substr($haystack, 0, 600);
    }
}

/**
 * Runs a standalone PHP script of the repository in a separate process, with
 * the given $_GET and $_SERVER values. Returns its output.
 */
function run_php_script($path, $get, $server = array())
{
    $server += array('HTTP_HOST' => 'example.org', 'SCRIPT_NAME' => '/aigaion2/'.basename($path));
    $code = '<?php $_GET = '.var_export($get, true).'; $_SERVER = array_merge($_SERVER, '.var_export($server, true).'); ?>'
        .file_get_contents($path);
    $proc = proc_open(array(PHP_BINARY, '-d', 'display_errors=stderr', '-d', 'error_reporting='.TEST_ERROR_LEVEL),
        array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes);
    fwrite($pipes[0], $code);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    check_same('', $err, 'no PHP errors from '.$path);
    return $out;
}
