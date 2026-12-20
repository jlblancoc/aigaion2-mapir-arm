<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Adding attachments from the publication page: drop a file (or choose one) and it is uploaded to
   attachments/commit, or paste the address of a remote file. webcontent/javascript/attachdrop.js does the upload
   with a progress bar; without JavaScript the forms work as plain forms. Parameter: $publication. */
$userlogin = getUserLogin();
// The largest upload that PHP accepts
$toBytes = function ($value) {
  $value = trim((string) $value);
  $n = floatval($value);
  switch (strtolower(substr($value, -1))) {
    case 'g': $n *= 1024;
    case 'm': $n *= 1024;
    case 'k': $n *= 1024;
  }
  return intval($n);
};
$limits = array_filter(array($toBytes(ini_get('upload_max_filesize')), $toBytes(ini_get('post_max_size'))));
$maxBytes = count($limits) ? min($limits) : 0;
$extensions = getConfigurationSetting('ALLOWED_ATTACHMENT_EXTENSIONS');
if (!is_array($extensions)) {
  $extensions = array_filter(array_map('trim', explode(',', (string) $extensions)));
}
$hidden = array('formname' => 'attachment', 'action' => 'add', 'pub_id' => $publication->pub_id, 'ismain' => '',
                'user_id' => $userlogin->userId(), 'note' => '');
?>
<div class='dropzone_holder'>
<?php if (getConfigurationSetting('SERVER_NOT_WRITABLE') != 'TRUE'): ?>
  <?php echo form_open_multipart('attachments/commit', array('class' => 'dropzone', 'id' => 'attachdrop',
          'data-max' => $maxBytes, 'data-allowed' => e(strtolower(implode(' ', $extensions))),
          'data-text' => e(json_encode(array('large' => __('The file is too large: at most %s.'),
          'type' => __('Files of type %s cannot be uploaded here. Allowed:'), 'uploading' => __('Uploading %s...'),
          'failed' => __('The upload failed.')))))); ?>
<?php foreach ($hidden as $name => $value): ?>
    <input type='hidden' name='<?php echo $name; ?>' value='<?php echo e($value); ?>' />
<?php endforeach; ?>
    <input type='hidden' name='isremote' value='' />
    <input type='hidden' name='name' value='' />
    <label class='dropzone_label'>
      <input type='file' name='upload' onchange='this.form.submit()' />
      <span class='dropzone_main'><?php echo __('Drop a file here, or click to choose one'); ?></span>
      <span class='dropzone_hint'><?php
        echo ($maxBytes > 0 ? sprintf(__('At most %s.'), round($maxBytes / 1048576, 1).' MB').' ' : '')
          .(count($extensions) ? sprintf(__('Allowed: %s.'), e(implode(', ', $extensions))) : ''); ?></span>
    </label>
    <div class='dropzone_progress' hidden><div class='dropzone_bar'></div><span class='dropzone_status'></span></div>
  </form>
<?php endif; ?>
  <?php echo form_open('attachments/commit', array('class' => 'attachlink')); ?>
<?php foreach ($hidden as $name => $value): ?>
    <input type='hidden' name='<?php echo $name; ?>' value='<?php echo e($value); ?>' />
<?php endforeach; ?>
    <input type='hidden' name='isremote' value='1' />
    <input type='url' name='location' required placeholder='<?php echo e(__('Or the address of a file or page: https://...')); ?>' aria-label='<?php echo e(__('Address of a file or page')); ?>' />
    <input type='text' name='name' placeholder='<?php echo e(__('Name (optional)')); ?>' aria-label='<?php echo e(__('Name')); ?>' />
    <button type='submit' class='secondary'><?php echo __('Add link'); ?></button>
  </form>
</div>
<script type="text/javascript" src="<?php echo AIGAION_WEBCONTENT_URL; ?>javascript/attachdrop.js" defer></script>
