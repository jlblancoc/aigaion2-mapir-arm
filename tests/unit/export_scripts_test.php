<?php
// mapir_pub_export.php and jafmaexport.php: URL building and escaping

$css = 'aigaion_pubs_for_joomlawrapper_images.css';

$out = run_php_script('mapir_pub_export.php', array('mode' => 'byauthor', 'idparm' => '12', 'css' => $css,
    'formattype' => 'mapir_formatted_image_list', 'orderby' => 'year'));
check_contains('url=http://example.org/aigaion2/index.php/export/byauthor/12/0/'.$css.'/none/mapir_formatted_image_list/year/none"',
    $out, 'mapir_pub_export: byauthor with defaults for the missing parameters');

$out = run_php_script('mapir_pub_export.php', array('mode' => 'byid', 'idparm' => '229', 'css' => $css,
    'formattype' => 'mapir_formatted_image_list', 'filtertype' => 'Article', 'withlinks' => '1'));
check_contains('url=http://example.org/aigaion2/index.php/export/byid/229/1/'.$css.'/mapir_formatted_image_list"',
    $out, 'mapir_pub_export: byid puts the view right after the CSS file');

$out = run_php_script('mapir_pub_export.php', array('mode' => 'all', 'idparm' => '1', 'css' => $css));
check_contains('MODE invalid', $out, 'mapir_pub_export: unsupported mode');

$out = run_php_script('mapir_pub_export.php', array('mode' => 'bytopic', 'idparm' => '3abc',
    'css' => 'a.css"><script>alert(1)</script>', 'iframe' => '900" onload="alert(2)'));
check_contains('/export/bytopic/3/0/a.css%22%3E%3Cscript%3Ealert%281%29%3C%2Fscript%3E/', $out,
    'mapir_pub_export: parameters are URL-encoded');
check_contains('height="900"', $out, 'mapir_pub_export: the iframe height is a number');
check_same(false, strpos($out, '<script>'), 'mapir_pub_export: no injected markup');

$out = run_php_script('mapir_pub_export.php', array('mode' => 'bytopic', 'idparm' => '1', 'css' => $css),
    array('HTTPS' => 'on', 'HTTP_HOST' => 'ingmec.example', 'SCRIPT_NAME' => '/sub/mapir_pub_export.php'));
check_contains('url=https://ingmec.example/sub/index.php/export/bytopic/1/', $out,
    'mapir_pub_export: root URL derived from the request');

$out = run_php_script('jafmaexport.php', array('mode' => 'byid', 'idparm' => '7', 'css' => $css, 'filtertype' => 'Article'));
check_contains('url=http://example.org/aigaion2/index.php/export/byid/7/0/'.$css.'"', $out,
    'jafmaexport: no filter segment for byid');

$out = run_php_script('jafmaexport.php', array('mode' => 'bytopic', 'idparm' => '7', 'css' => $css, 'filtertype' => 'x"y'));
check_contains('/export/bytopic/7/0/'.$css.'/x%22y"', $out, 'jafmaexport: the filter is URL-encoded');
