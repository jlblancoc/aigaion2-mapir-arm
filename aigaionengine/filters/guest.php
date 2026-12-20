<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** The embedded lists and their images, for visitors that are not logged in: served as the guest right away,
    instead of through the redirects of the login. A visitor without a session (a page of another site that
    embeds a list: browsers do not send the session cookie to frames of other sites; or a bot) gets a session
    of this request only, which is neither stored nor sent as a cookie (guest_session() in hooks/filters/init.php). */
class Guest_filter extends Filter {
  function before() {
    $userlogin = getUserLogin();
    if (!$userlogin->isLoggedIn()) {
      $userlogin->loginAnonymous();
    }
  }
}
