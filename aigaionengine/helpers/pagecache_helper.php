<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Cache of the pages that visitors (the guest account) see: embedded lists, public pages and searches.

    A page is stored the first time a guest asks for it and served from the file afterwards. Any change of
    the data makes every stored page out of date at once: each write to the database (other than the
    bookkeeping of logins) and each new or removed photo, logo or thumbnail starts a new generation, and only
    pages of the current generation are served. Pages also expire after a day, as some depend on the date.
    Users who log in never get cached pages: theirs depend on their rights.

    Turned off with define('AIGAION_PAGECACHE', false) in index.php. */

define('PAGECACHE_TTL', 86400);
define('PAGECACHE_MAX_PAGES', 3000);

function pagecache_dir()
{
    return AIGAION_ATTACHMENT_DIR.'/cache';
}

/** The current generation, which changes whenever the data does. */
function pagecache_generation()
{
    $gen = @file_get_contents(pagecache_dir().'/generation');
    return ($gen !== false && preg_match('/^[0-9a-f]{12}$/', $gen)) ? $gen : 'none';
}

/** Called after each query that writes, with its SQL, and with no SQL when files change. Starts a new
    generation on the first change of a request, and again when the request ends, so that pages read
    while the change was half done do not outlive it. */
function pagecache_data_changed($sql = '')
{
    static $changed = false;
    if ($sql !== '') {
        // SET NAMES, CREATE TABLE IF NOT EXISTS, locks and failed logins change no page
        if (!preg_match('/^\s*(INSERT|UPDATE|DELETE|REPLACE|TRUNCATE|ALTER|DROP|LOAD)\b/i', $sql)
            || preg_match('/^\s*\w+\s+(\w+\s+)?`?\w*loginattempts\b/i', $sql)) {
            return;
        }
    }
    if ($changed && $sql !== '') {
        return;
    }
    if (!$changed) {
        $changed = true;
        register_shutdown_function('pagecache_new_generation');
    }
    pagecache_new_generation();
}

/** Changes when the code of the site is updated (each git pull writes .git/FETCH_HEAD) and when its own
    HTML (custom/) is edited, so that cached pages do not outlive them. */
function pagecache_code_version()
{
    $root = dirname(FCPATH);
    $times = array();
    foreach (array('/.git/FETCH_HEAD', '/custom/head.html', '/custom/footer.html') as $file) {
        $times[] = (int) @filemtime($root.$file);
    }
    return implode(',', $times);
}

function pagecache_new_generation()
{
    $dir = pagecache_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return;
    }
    $tmp = $dir.'/generation.'.getmypid();
    if (@file_put_contents($tmp, bin2hex(random_bytes(6))) !== false) {
        @rename($tmp, $dir.'/generation');
    }
}

/** Run by the pagecache filter, after the login: serves the page from the cache and ends the request, or
    keeps its output to store it. Only for guests, and only for GET requests (searches are posts). */
function pagecache_start()
{
    if (defined('AIGAION_PAGECACHE') && !AIGAION_PAGECACHE) {
        return;
    }
    $CI = &get_instance();
    $userlogin = getUserLogin();
    if (!$userlogin->isLoggedIn() || !$userlogin->isAnonymous()) {
        return;
    }
    $search = ($CI->uri->segment(1) == 'search');
    if ($_SERVER['REQUEST_METHOD'] != ($search ? 'POST' : 'GET')) {
        return;
    }
    // Pages with the site's menu show the messages of the session once: those are not shared
    if ($CI->uri->segment(1) != 'export' && (getMessage() != '' || getErrorMessage() != '')) {
        return;
    }
    $key = sha1(serialize(array(base_url(), pagecache_code_version(), $CI->uri->uri_string(), $userlogin->userId(), $userlogin->effectivePreferences,
                                $search ? trim((string) $CI->input->post('searchstring')) : '')));
    $generation = pagecache_generation();
    $dir = pagecache_dir().'/pages/'.$generation;
    $file = $dir.'/'.$key;

    $stored = @file_get_contents($file);
    if ($stored !== false && @filemtime($file) > time() - PAGECACHE_TTL) {
        $stored = @gzdecode($stored);
        $cut = ($stored !== false) ? strpos($stored, "\n") : false;
        $headers = ($cut !== false) ? json_decode(substr($stored, 0, $cut), true) : null;
        if (is_array($headers)) {
            foreach ($headers as $header) {
                header($header);
            }
            header('X-Aigaion-Cache: hit');
            echo substr($stored, $cut + 1);
            exit;
        }
    }

    // The output is kept by the buffer that hooks/pagecache.php opens before anything else
    $GLOBALS['PAGECACHE_TARGET'] = array($dir, $file, $generation);
}

/** Stores a page that went well: not a redirect, a download, an error or an empty page. */
function pagecache_store($body, $dir, $file, $generation)
{
    if (http_response_code() != 200 || $body === '' || strlen($body) > 20000000
        || strpos($body, 'A PHP Error was encountered') !== false || strpos($body, 'A Database Error Occurred') !== false
        || $generation != pagecache_generation()) {
        return;
    }
    $headers = array();
    foreach (headers_list() as $header) {
        if (preg_match('/^(Location|Content-Disposition|Refresh):/i', $header)) {
            return;
        }
        if (preg_match('/^(Content-Type|Content-Language|X-Robots-Tag):/i', $header)) {
            $headers[] = $header;
        }
    }
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0775, true)) {
            return;
        }
        // A new generation: the pages of the others are out of date
        foreach (glob(dirname($dir).'/*', GLOB_ONLYDIR) ?: array() as $old) {
            if ($old != $dir) {
                foreach (glob($old.'/*') ?: array() as $name) {
                    @unlink($name);
                }
                @rmdir($old);
            }
        }
    }
    if (count(glob($dir.'/*') ?: array()) >= PAGECACHE_MAX_PAGES) {
        return;
    }
    $tmp = $file.'.'.getmypid();
    if (@file_put_contents($tmp, gzencode(json_encode($headers)."\n".$body, 6)) !== false) {
        @rename($tmp, $file);
    }
}
