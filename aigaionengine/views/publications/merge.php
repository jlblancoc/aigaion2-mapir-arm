<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The form to merge publication $other into $keep (publications/merge). Parameters: $keep and $other
   (Publication), $differences from publicationmerge_db->differences(), $counts (table => rows of $other),
   $return ('duplicates' to go back to that page). */
$this->load->helper('translation');
$label = function ($name) {
  $names = array('pub_type' => __('Type'), 'bibtex_id' => __('BibTeX id'), 'report_type' => __('Report type'),
                 'status' => __('Status'), 'authors' => __('Authors'), 'editors' => __('Editors'),
                 'doi' => 'DOI', 'url' => 'URL', 'issn' => 'ISSN', 'isbn' => 'ISBN');
  if (isset($names[$name])) {
    return $names[$name];
  }
  if (strncmp($name, 'uf_', 3) == 0) {
    return translateField('userfields', true).': '.substr($name, 3);
  }
  return translateField($name, true);
};
$show = function ($name, $value) {
  if (is_array($value)) {
    $value = implode('; ', $value);
  } else if ($name == 'pub_type') {
    $value = translateType($value, true);
  }
  if (trim($value) == '') {
    return "<span class='muted'>".__('(empty)')."</span>";
  }
  return (strlen($value) > 300) ? "<span class='merge-long'>".e($value)."</span>" : e($value);
};
$keep_id = intval($keep->pub_id);
$other_id = intval($other->pub_id);
$suffix = ($return == 'duplicates') ? '/duplicates' : '';
?>
<div class='publication'>
  <div class='header'><?php _e('Merge publications'); ?></div>
  <p><?php printf(__('Publication #%d is kept and #%d is deleted. Choose the value of each field that differs. Links to #%d will lead to #%d.'),
                  $keep_id, $other_id, $other_id, $keep_id); ?>
     <?php echo anchor('publications/merge/'.$other_id.'/'.$keep_id.$suffix, sprintf(__('Keep #%d instead'), $other_id)); ?></p>
  <?php echo form_open('publications/mergecommit', '', array('keep_id' => $keep_id, 'other_id' => $other_id, 'return' => $return)); ?>
  <table class='merge-fields'>
    <tr>
      <th></th>
      <th><?php echo sprintf(__('#%d, kept'), $keep_id); ?><br/><?php echo anchor('publications/show/'.$keep_id, e($keep->title)); ?></th>
      <th><?php echo sprintf(__('#%d, deleted'), $other_id); ?><br/><?php echo anchor('publications/show/'.$other_id, e($other->title)); ?></th>
    </tr>
<?php foreach ($differences as $row):
        $field = 'choice_'.$row['name']; ?>
    <tr>
      <th><?php echo e($label($row['name'])); ?></th>
<?php   foreach (array('keep', 'other') as $side): ?>
      <td><label><input type='radio' name='<?php echo e($field); ?>' value='<?php echo $side; ?>'<?php echo ($row['default'] == $side) ? " checked='checked'" : ''; ?>/>
          <?php echo $show($row['name'], $row[$side]); ?></label></td>
<?php   endforeach; ?>
    </tr>
<?php endforeach; ?>
  </table>
<?php if (!$differences): ?>
  <p><?php _e('All their fields are the same.'); ?></p>
<?php endif; ?>
<?php
$moved = array();
foreach (array('topicpublicationlink'   => array(__('1 topic'), __('%d topics')),
               'publicationkeywordlink' => array(__('1 keyword'), __('%d keywords')),
               'attachments'            => array(__('1 attachment'), __('%d attachments')),
               'notes'                  => array(__('1 note'), __('%d notes'))) as $table => $words) {
  if ($counts[$table] > 0) {
    $moved[] = ($counts[$table] == 1) ? $words[0] : sprintf($words[1], $counts[$table]);
  }
}
$moved[] = __('its bookmarks');
?>
  <p><?php printf(__('Also moved from #%d to #%d, without repeating any: %s.'), $other_id, $keep_id, implode(', ', $moved)); ?></p>
  <p>
    <?php echo form_submit('submit', __('Merge')); ?>
    <?php echo anchor(($return == 'duplicates') ? 'publications/duplicates' : 'publications/show/'.$keep_id, __('Cancel'), array('class' => 'button secondary')); ?>
  </p>
  <?php echo form_close(); ?>
</div>
