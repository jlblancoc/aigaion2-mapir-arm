<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Origin of a request, against cross-site request forgery.
| -------------------------------------------------------------------
|  Browsers say where a request comes from: Origin on every POST, and
|  Sec-Fetch-Site on all requests in current versions. Referer is the
|  fallback for older ones; a request without any of them is accepted.
*/

/** "scheme://host:port" of a URL, or null if it has none. */
function aigaion_origin_of($url)
{
    $p = parse_url((string) $url);
    if (!$p || empty($p['scheme']) || empty($p['host'])) {
        return null;
    }
    $scheme = strtolower($p['scheme']);
    $port = isset($p['port']) ? $p['port'] : ($scheme == 'https' ? 443 : 80);
    return $scheme.'://'.strtolower($p['host']).':'.$port;
}

/** Whether the request whose headers are in $server ($_SERVER) comes from the site at $root_url. */
function aigaion_request_from_site($server, $root_url)
{
    $site = aigaion_origin_of($root_url);
    $origin = isset($server['HTTP_ORIGIN']) ? $server['HTTP_ORIGIN'] : '';
    if ($origin !== '' && $origin !== 'null') {
        return aigaion_origin_of($origin) === $site;
    }
    if (!empty($server['HTTP_SEC_FETCH_SITE'])) {
        return in_array($server['HTTP_SEC_FETCH_SITE'], array('same-origin', 'none'), true);
    }
    if ($origin === 'null') {
        return false;  // Hidden on purpose, as in a sandboxed frame
    }
    if (!empty($server['HTTP_REFERER'])) {
        return aigaion_origin_of($server['HTTP_REFERER']) === $site;
    }
    return true;
}
?>
