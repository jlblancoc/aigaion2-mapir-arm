<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Pairs of publications that are likely the same, for publications/duplicates and publications/mergewith.
   Parameters: $pairs from publicationmerge_db->getPossibleDuplicates(), $publications (pub_id => Publication). */
$this->load->helper('translation');
$reasons = array('doi'      => __('Same DOI.'),
                 'title'    => __('Similar titles.'),
                 'preprint' => __('A preprint and another version with authors and most words of the title in common.'));
$venue = function ($pub) {
  foreach (array('journal', 'booktitle', 'school', 'institution', 'howpublished', 'publisher', 'note') as $field) {
    if (trim((string) $pub->$field) != '') {
      return $pub->$field;
    }
  }
  return '';
};
foreach ($pairs as $pair):
  $keep = isset($publications[$pair['keep']]) ? $publications[$pair['keep']] : null;
  $other = isset($publications[$pair['other']]) ? $publications[$pair['other']] : null;
  if ($keep == null || $other == null) {
    continue;
  }
  $notes = array();
  if ($keep->year != $other->year) {
    $notes[] = sprintf(__('Years %s and %s.'), e($keep->year != '' ? $keep->year : '?'), e($other->year != '' ? $other->year : '?'));
  }
  if ($keep->pub_type != $other->pub_type) {
    $notes[] = __('Different types.');
  }
?>
  <div class='duplicate-pair'>
    <table class='duplicate-pubs'>
<?php foreach (array($keep, $other) as $pub):
        $names = array();
        foreach ((array) $pub->authors as $author) {
          $names[] = $author->getName('vlf');
        } ?>
      <tr>
        <td class='duplicate-id'>#<?php echo intval($pub->pub_id); ?></td>
        <td class='duplicate-type'><?php echo e(translateType($pub->pub_type, true)); ?><br/><?php echo e($pub->year); ?></td>
        <td>
          <?php echo anchor('publications/show/'.$pub->pub_id, e($pub->title), array('class' => 'duplicate-title')); ?><br/>
          <?php echo e(implode('; ', array_slice($names, 0, 6)).(count($names) > 6 ? '...' : '')); ?><br/>
          <span class='duplicate-venue'><?php echo e($venue($pub)).(trim($pub->doi) != '' ? ' &middot; DOI '.e($pub->doi) : ''); ?></span>
        </td>
      </tr>
<?php endforeach; ?>
    </table>
    <div class='duplicate-reason'>
      <?php echo implode(' ', array_map(function ($r) use ($reasons) { return $reasons[$r]; }, $pair['reasons'])).($notes ? ' '.implode(' ', $notes) : ''); ?>
    </div>
    <div class='duplicate-actions'>
      <?php echo anchor('publications/merge/'.$keep->pub_id.'/'.$other->pub_id.'/duplicates', sprintf(__('Merge, keeping #%d'), $keep->pub_id), array('class' => 'button')); ?>
      <?php echo anchor('publications/merge/'.$other->pub_id.'/'.$keep->pub_id.'/duplicates', sprintf(__('Merge, keeping #%d'), $other->pub_id), array('class' => 'button secondary')); ?>
      <?php echo form_open('publications/distinct', array('style' => 'display: inline;'))
                 .form_hidden('pub_a', $keep->pub_id).form_hidden('pub_b', $other->pub_id)
                 .form_submit('distinct', __('Not the same publication')).form_close(); ?>
    </div>
  </div>
<?php endforeach; ?>
