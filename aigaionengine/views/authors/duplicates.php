<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<?php
/* Possible duplicate authors (authors/duplicates). Parameters: $groups from author_db->getPossibleDuplicates(),
   $synonyms (rows with author_id and synonym_of). */
$reasons = array(
  100 => __('same name'),
  90  => __('same words, split differently into first name and surname'),
  80  => __('same surnames and compatible first names'),
  60  => __('one surname against two'),
  50  => __('name stored backwards, or without first name'),
);
$link = function ($author) {
  return anchor('authors/show/'.$author->author_id, e($author->getName('vlf')), array('title' => __('Click to show details')));
};
$years = function ($range) {
  if ($range == null) {
    return '';
  }
  return ($range[0] == $range[1]) ? $range[0] : $range[0].'-'.$range[1];
};
?>
<div class='author'>
  <div class='header'><?php echo __('Possible duplicate authors'); ?></div>
  <p><?php echo __('Authors whose names may belong to the same person, most likely first. Merging moves the publications of one author to the other and deletes it. Links to the deleted author keep leading to the other one.'); ?></p>
<?php if (!$groups): ?>
  <p><?php echo __('No possible duplicates found.'); ?></p>
<?php endif; ?>
<?php foreach ($groups as $group): ?>
  <div class='duplicate-group' style='border: 1px solid #ccc; padding: 4px 8px; margin: 8px 0;'>
    <table>
<?php   foreach ($group['authors'] as $info): ?>
      <tr>
        <td><?php echo $link($info['author']); ?></td>
        <td style='padding-left: 1em;'><?php echo ($info['pubs'] == 1) ? __('1 publication') : sprintf(__('%d publications'), $info['pubs']); ?></td>
        <td style='padding-left: 1em;'><?php echo $years($info['years']); ?></td>
      </tr>
<?php   endforeach; ?>
    </table>
<?php   foreach ($group['pairs'] as $pair):
          $a = $group['authors'][$pair['a']]['author'];
          $b = $group['authors'][$pair['b']]['author']; ?>
    <div class='duplicate-pair' style='margin-top: 4px;'>
      <?php echo '<b>'.e($a->getName('vlf')).'</b> / <b>'.e($b->getName('vlf')).'</b>: '.$reasons[$pair['score']]; ?>.
<?php     if ($pair['shared_coauthors']): ?>
      <?php echo ((count($pair['shared_coauthors']) == 1) ? __('1 coauthor in common') : sprintf(__('%d coauthors in common'), count($pair['shared_coauthors']))).' ('.e(implode('; ', array_slice($pair['shared_coauthors'], 0, 3))).(count($pair['shared_coauthors']) > 3 ? '...' : '').').'; ?>
<?php     endif; ?>
<?php     if ($pair['shared_pubs'] > 0): ?>
      <span class='errortext'><?php echo sprintf(__('Both are authors of %d of the same publications, so they are probably different people.'), $pair['shared_pubs']); ?></span>
<?php     endif; ?>
      <br/>
      [<?php echo anchor('authors/merge/'.$a->author_id.'/'.$b->author_id.'/duplicates', sprintf(__('merge into %s'), e($a->getName('vlf')))); ?>]
      [<?php echo anchor('authors/merge/'.$b->author_id.'/'.$a->author_id.'/duplicates', sprintf(__('merge into %s'), e($b->getName('vlf')))); ?>]
      <?php echo form_open('authors/distinct', array('style' => 'display: inline;'))
                 .form_hidden('author_a', $a->author_id).form_hidden('author_b', $b->author_id)
                 .form_submit('distinct', __('Not the same person')).form_close(); ?>
    </div>
<?php   endforeach; ?>
  </div>
<?php endforeach; ?>
<?php if ($synonyms): ?>
  <p class='header2'><?php echo __('Synonyms'); ?></p>
  <p><?php echo __('Authors entered as synonyms of another author. The embedded publication lists of the main author leave their publications out: merge them unless they are a real change of name.'); ?></p>
  <ul>
<?php   foreach ($synonyms as $row):
          $synonym = $this->author_db->getByID($row->author_id);
          $main = $this->author_db->getByID($row->synonym_of);
          if ($synonym == null || $main == null) {
            continue;
          } ?>
    <li><?php echo $link($synonym).' &rarr; '.$link($main)
                   .' ['.anchor('authors/merge/'.$main->author_id.'/'.$synonym->author_id.'/duplicates', __('merge')).']'; ?></li>
<?php   endforeach; ?>
  </ul>
<?php endif; ?>
</div>
