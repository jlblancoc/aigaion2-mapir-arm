<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Choosing the publication to merge with $publication (publications/mergewith). Parameters: $publication,
   $pairs (its likely duplicates), $publications (pub_id => Publication). */
?>
<div class='publication'>
  <div class='header'><?php printf(__('Merge #%d with another publication'), intval($publication->pub_id)); ?></div>
  <p><?php echo anchor('publications/show/'.$publication->pub_id, e($publication->title)); ?></p>
<?php if ($pairs): ?>
  <p><?php _e('Likely duplicates of this publication:'); ?></p>
<?php   $this->load->view('publications/duplicatepairs', array('pairs' => $pairs, 'publications' => $publications)); ?>
<?php else: ?>
  <p><?php _e('No likely duplicates of this publication were found.'); ?></p>
<?php endif; ?>
  <?php echo form_open('publications/mergewith/'.$publication->pub_id); ?>
    <p>
      <label for='merge_other'><?php _e('Another publication (its number, or the address of its page):'); ?></label>
      <input type='text' id='merge_other' name='other' size='40' required/>
      <?php echo form_submit('submit', __('Continue')); ?>
    </p>
  <?php echo form_close(); ?>
</div>
