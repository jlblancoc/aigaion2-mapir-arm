<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/**
| -------------------------------------------------------------------
|  Origin Filter
| -------------------------------------------------------------------
|
|   Refuses form posts, and the links that change data, coming from another
|   site, so that a page elsewhere cannot make a logged in user's browser
|   change data here (cross-site request forgery). See helpers/origin_helper.php.
|*/
class Origin_filter extends Filter {

  function before() {
    // Configured with 'get' => true, the filter checks the GET links that change data instead of the posts
    $checked = empty($this->config['get']) ? 'POST' : 'GET';
    if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) != $checked) {
      return;
    }
    $CI = &get_instance();
    $CI->load->helper('origin');
    if (!aigaion_request_from_site($_SERVER, AIGAION_ROOT_URL)) {
      log_message('error', 'Refused a '.$checked.' request from another site');
      set_status_header(403);
      exit(__('This request came from another site, so it was refused.'));
    }
  }
}
?>
