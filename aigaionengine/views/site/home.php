<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The start panel, above the topic tree: figures that open the lists, quick links, the research groups and
   the latest publications. */
$CI = &get_instance();
$CI->load->library('researchgroup_db');
$CI->load->library('project_db');
$CI->load->helper('authorphoto');
$userlogin = getUserLogin();

$groups = $CI->researchgroup_db->getAll();
$tiles = array(
  array('publications', $CI->topic_db->getPublicationCountForTopic(1), __('Publications')),
  array('authors', $CI->author_db->getAuthorCount(), __('Authors')),
  array('researchgroups', count($groups), __('Research groups')),
  array('topics/projects', count($CI->project_db->getAll()), __('Research projects')),
  array('topics/all', $CI->topic_db->getMainTopicCount(), __('Topics')),
);
$links = array();
if ($userlogin->hasRights('publication_edit')) {
  $links[] = array('publications/add', __('New Publication'), 'button');
  $links[] = array('import', __('Import'), 'button secondary');
}
$links[] = array('publications/showlist/recent', __('Recently added'), 'button secondary');
$links[] = array('search', __('Advanced search'), 'button secondary');
$links[] = array('export', __('Export all publications'), 'button secondary');
$latest = $CI->publication_db->getLatest(5);
?>
<section class='home' aria-label='<?php echo e(__('Start')); ?>'>
  <div class='home_tiles'>
<?php foreach ($tiles as $tile): ?>
    <a class='home_tile' href='<?php echo site_url($tile[0]); ?>'><span class='home_tile_number'><?php echo intval($tile[1]); ?></span><span class='home_tile_label'><?php echo e($tile[2]); ?></span></a>
<?php endforeach; ?>
  </div>
  <div class='home_links'>
<?php foreach ($links as $link): ?>
    <?php echo anchor($link[0], e($link[1]), array('class' => $link[2])); ?>
<?php endforeach; ?>
  </div>
<?php if (count($groups) > 0): ?>
  <div class='group_cards home_groups'>
<?php foreach ($groups as $group): ?>
    <a class='card group_card' href='<?php echo site_url('researchgroups/show/'.$group->group_id); ?>'>
<?php $logo = grouplogo_src($group->group_id); ?>
<?php if ($logo != ''): ?>
      <img class='avatar group_avatar group_card_logo' src='<?php echo e($logo); ?>' alt='' />
<?php endif; ?>
      <span class='group_card_name'><?php echo e($group->name); ?></span>
      <span class='group_card_stats'><?php echo sprintf(__('%d members'), $group->members).' &middot; '
        .sprintf(__('%d publications'), $CI->researchgroup_db->countPublications($group->group_id)); ?></span>
    </a>
<?php endforeach; ?>
  </div>
<?php endif; ?>
<?php if (count($latest) > 0): ?>
  <div class='card home_latest_card'>
    <div class='card_title'><?php echo e(__('Latest publications')); ?></div>
    <ul class='home_latest'>
<?php foreach ($latest as $publication): ?>
<?php
  $venue = '';
  foreach (array('journal', 'booktitle', 'publisher', 'school', 'institution', 'howpublished') as $field) {
    if ($venue == '' && isset($publication->$field)) {
      $venue = trim($publication->$field);
    }
  }
?>
<?php $title = html_entity_decode(strip_tags(str_replace(array('{', '}'), '', $publication->title)), ENT_QUOTES, 'UTF-8'); ?>
      <li><?php echo anchor('publications/show/'.$publication->pub_id, e($title)); ?>
        <span class='muted'><?php echo e(($venue != '' ? $venue.', ' : '').$publication->actualyear); ?></span></li>
<?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>
</section>
