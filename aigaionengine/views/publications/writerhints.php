<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The choices for the authors and editors of the publication form that were not known by exactly the same
   name (publications->_writerHints()): keep the new name, or use a known author that is likely the same
   person. Choosing one changes the option with the same key in the author or editor list (ChooseWriter()).
   Names without likely matches are only listed. */
$plain = array();
foreach ($writerhints as $h) {
  if (!$h['choices']) {
    $plain[] = e($h['name']);
  }
}
?>
<div class='writerhints'>
<?php foreach ($writerhints as $h):
    if (!$h['choices']) {
      continue;
    }
    $list = (strncmp($h['key'], 'editors_', 8) == 0) ? 'selectededitors' : 'selectedauthors';
    $newLabel = $h['name'].' ('.__('new').')';
    $radio = 'writerhint_'.$h['key'];
?>
  <div class='writerhint'>
    <div class='writerhint_name'><?php echo sprintf(($list == 'selectededitors') ? __('Editor "%s" may be a known author:') : __('Author "%s" may be a known author:'), e($h['name'])); ?></div>
<?php foreach ($h['choices'] as $author_id => $c): ?>
    <label><input type='radio' name='<?php echo e($radio); ?>' <?php if ($h['chosen'] == $author_id) echo 'checked'; ?>
      onclick="ChooseWriter(<?php echo e(e_js($list)); ?>, <?php echo e(e_js($h['key'])); ?>, <?php echo e(e_js((string) $author_id)); ?>, <?php echo e(e_js($c['name'])); ?>)"/>
      <?php echo e($c['name']); ?> <span class='writerhint_info'>[<?php echo e($c['info']); ?>] <?php echo e($c['reason']); ?></span></label>
<?php endforeach; ?>
    <label><input type='radio' name='<?php echo e($radio); ?>' <?php if ($h['chosen'] == $h['token']) echo 'checked'; ?>
      onclick="ChooseWriter(<?php echo e(e_js($list)); ?>, <?php echo e(e_js($h['key'])); ?>, <?php echo e(e_js($h['token'])); ?>, <?php echo e(e_js($newLabel)); ?>)"/>
      <?php echo __('none of these: add as a new author'); ?></label>
  </div>
<?php endforeach; ?>
<?php if ($plain): ?>
  <div class='writerhint'><?php echo __('New authors, added when the publication is saved:').' '.implode('; ', $plain); ?></div>
<?php endif; ?>
</div>
