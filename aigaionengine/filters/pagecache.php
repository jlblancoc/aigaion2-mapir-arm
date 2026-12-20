<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Serves the pages that guests see from the cache, or stores them (helpers/pagecache_helper.php). */
class Pagecache_filter extends Filter {
  function before() {
    pagecache_start();
  }
}
