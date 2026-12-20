<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The login form (for the anonymous guest) or the menu of the logged in user, at the right of the header. */
$userlogin = getUserLogin();
?>
<div id="usermenu">
<?php if ($userlogin->isAnonymous()):
    $anonusers = $this->user_db->getAllAnonUsers();
    if (count($anonusers) > 1) {
      // more than one guest user: choose between them
      $options = array();
      foreach ($anonusers as $anon) {
        $options[$anon->user_id] = $anon->login;
      }
      echo form_dropdown('anonlogin', $options, $userlogin->userId(),
        "onchange='window.location = ".e(e_js(site_url('/login/anonymous/').'/'))." + this.value;' id='anonlogin' aria-label='".e(__('Guest User'))."'");
    }
    $postfix = $this->uri->uri_string();
    if ((strlen($postfix) > 0) && ($postfix[0] != '/')) {
      $postfix = '/'.$postfix;
    }
?>
  <details class="dropdown">
    <summary class="button"><?php _e('Login'); ?></summary>
    <div class="dropdown_panel">
      <?php echo form_open('login/dologin'.$postfix, array('class' => 'loginbox')); ?>
        <label><?php _e('Name'); ?> <input type="text" name="loginName" autocomplete="username" /></label>
        <label><?php _e('Password'); ?> <input type="password" name="loginPass" autocomplete="current-password" /></label>
        <label class="checkbox"><input name="remember" type="checkbox" /> <?php _e('Remember me'); ?></label>
        <button type="submit"><?php _e('Login'); ?></button>
      <?php echo form_close(); ?>
    </div>
  </details>
<?php else: ?>
  <details class="dropdown">
    <summary class="button user_button" title="<?php echo e(__('Logged In')); ?>"><?php echo e($userlogin->loginName()); ?></summary>
    <div class="dropdown_panel">
      <ul>
<?php if ($userlogin->hasRights('user_edit_self')): ?>
        <li><?php echo anchor('users/edit/'.$userlogin->userId(), __('My Profile')); ?></li>
        <li><?php echo anchor('users/setpassword/'.$userlogin->userId(), __('Set password')); ?></li>
<?php endif; ?>
<?php if ($userlogin->hasRights('topic_subscription')): ?>
        <li><?php echo anchor('users/topicreview/', __('Topic Subscribe')); ?></li>
<?php endif; ?>
        <li><?php echo anchor('login/dologout', __('Logout')); ?></li>
      </ul>
    </div>
  </details>
<?php endif; ?>
</div>
