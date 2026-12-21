<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Possible duplicate publications (publications/duplicates). Parameters: $pairs from
   publicationmerge_db->getPossibleDuplicates(), $publications (pub_id => Publication). */
?>
<div class='publication'>
  <div class='header'><?php _e('Possible duplicate publications'); ?></div>
  <p><?php _e('Publications that may be the same one: the same DOI, similar titles in any year, or a preprint and another version with authors and most words of the title in common. Merging keeps one of them, with the value chosen for each field that differs, moves the topics, keywords, attachments and notes of the other one to it, and deletes the other one. Links to the deleted one lead to the kept one.'); ?></p>
<?php if (!$pairs): ?>
  <p><?php _e('No possible duplicates found.'); ?></p>
<?php else: ?>
  <p><?php echo (count($pairs) == 1) ? __('1 pair, most likely first.') : sprintf(__('%d pairs, most likely first.'), count($pairs)); ?></p>
<?php endif; ?>
<?php $this->load->view('publications/duplicatepairs', array('pairs' => $pairs, 'publications' => $publications)); ?>
</div>
