<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Opens, before the framework does anything, the output buffer from which helpers/pagecache_helper.php
    stores the pages it caches. Opened this early, it does not change how the framework buffers views.
    Large output (downloads) goes on to the browser in parts, and is only kept when the page is cached. */
function pagecache_buffer()
{
    ob_start('pagecache_output', 4194304);
}

function pagecache_output($buffer, $phase)
{
    static $body = '';
    if (!empty($GLOBALS['PAGECACHE_TARGET'])) {
        $body .= $buffer;
        if ($phase & PHP_OUTPUT_HANDLER_FINAL) {
            list($dir, $file, $generation) = $GLOBALS['PAGECACHE_TARGET'];
            pagecache_store($body, $dir, $file, $generation);
        }
    }
    return $buffer;
}
