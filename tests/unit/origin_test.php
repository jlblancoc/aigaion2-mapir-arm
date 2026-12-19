<?php
// helpers/origin_helper.php: refusing form posts from other sites

require_once APPPATH.'helpers/origin_helper.php';

$root = 'https://ingmec.example.org/aigaion2/';
$from = function ($headers) use ($root) {
    return aigaion_request_from_site($headers, $root);
};
check_same(true, $from(array('HTTP_ORIGIN' => 'https://ingmec.example.org')), 'a post from the site itself');
check_same(true, $from(array('HTTP_ORIGIN' => 'https://INGMEC.example.org:443')), 'host case and default port do not matter');
check_same(false, $from(array('HTTP_ORIGIN' => 'https://evil.example.com')), 'a post from another site is refused');
check_same(false, $from(array('HTTP_ORIGIN' => 'https://www2.example.org')), 'also from a sibling subdomain');
check_same(false, $from(array('HTTP_ORIGIN' => 'http://ingmec.example.org')), 'and over plain HTTP');
check_same(false, $from(array('HTTP_ORIGIN' => 'https://ingmec.example.org.evil.com')), 'or from a look-alike host');
check_same(false, $from(array('HTTP_ORIGIN' => 'null')), 'a hidden origin is refused');
check_same(true, $from(array('HTTP_ORIGIN' => 'null', 'HTTP_SEC_FETCH_SITE' => 'same-origin')),
    'unless the browser says it is the same site');
check_same(false, $from(array('HTTP_SEC_FETCH_SITE' => 'cross-site')), 'without Origin, Sec-Fetch-Site decides');
check_same(false, $from(array('HTTP_SEC_FETCH_SITE' => 'same-site')), 'a sibling subdomain is another site here');
check_same(true, $from(array('HTTP_SEC_FETCH_SITE' => 'none')), 'a request the user typed is fine');
check_same(true, $from(array('HTTP_REFERER' => 'https://ingmec.example.org/aigaion2/index.php/x')), 'then the Referer');
check_same(false, $from(array('HTTP_REFERER' => 'https://evil.example.com/form.html')), 'from another site, refused');
check_same(true, $from(array()), 'clients that send none of them are accepted');
