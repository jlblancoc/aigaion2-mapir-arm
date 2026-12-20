<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------------
| Hooks
| -------------------------------------------------------------------------
| This file lets you define "hooks" to extend CI without hacking the core
| files.  Please see the user guide for info...
|
*/

// Before anything else: the buffer of the cache of guests' pages
$hook['pre_system'][] = array(
                                'class'    => '',
                                'function' => 'pagecache_buffer',
                                'filename' => 'pagecache.php',
                                'filepath' => 'hooks',
                                'params'   => array()
                                );
// Before the controller is built: no session for the guests of the embedded lists that have none
$hook['pre_controller'][] = array(
                                'class'    => '',
                                'function' => 'guest_session',
                                'filename' => 'init.php',
                                'filepath' => 'hooks/filters',
                                'params'   => array()
                                );
$hook['post_controller_constructor'][] = array(
                                'class'    => '',
                                'function' => 'pre_filter',
                                'filename' => 'init.php',
                                'filepath' => 'hooks/filters',
                                'params'   => array()
                                );

$hook['post_controller'][] = array(
                                'class'    => '',
                                'function' => 'post_filter',
                                'filename' => 'init.php',
                                'filepath' => 'hooks/filters',
                                'params'   => array()
                                );
                                
?>