<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The research projects (topics with project details, libraries/project_db.php), as cards: current ones
   first. Parameter: $projects (from project_db->getAll()). */
$CI = &get_instance();
$current = array();
$finished = array();
foreach ($projects as $project) {
  if ($CI->project_db->isActive($project)) {
    $current[] = $project;
  } else {
    $finished[] = $project;
  }
}
$cards = function ($list) {
  foreach ($list as $project) {
    $years = ($project->start_year || $project->end_year)
      ? ($project->start_year ? $project->start_year : '?').'&ndash;'.($project->end_year ? $project->end_year : '') : '';
    echo "    <a class='card project_card' href='".site_url('topics/single/'.$project->topic_id)."'>\n";
    echo "      <span class='project_card_head'><span class='project_acronym'>".e($project->topic->name)."</span>"
      .($years != '' ? "<span class='project_years'>".$years."</span>" : '')."</span>\n";
    if ($project->title != '') {
      echo "      <span class='project_title'>".e($project->title)."</span>\n";
    }
    $meta = array_filter(array(e($project->code), e($project->funder)));
    if ($meta) {
      echo "      <span class='muted'>".implode(' &middot; ', $meta)."</span>\n";
    }
    echo "      <span class='project_card_foot'>";
    if ($project->role == 'lead') {
      echo "<span class='badge'>".__('Led by the group')."</span> ";
    } else if ($project->role == 'participant') {
      echo "<span class='badge secondary'>".__('Participation')."</span> ";
    }
    if ($project->pi != '') {
      echo "<span class='muted'>".__('PI').": ".e($project->pi)."</span> ";
    }
    echo "<span class='muted'>".sprintf(__('%d publications'), $project->pubs)."</span></span>\n";
    echo "    </a>\n";
  }
};
?>
<div class='projects'>
  <div class='page_title_row'>
    <h1 class='header'><?php echo __('Research projects'); ?></h1>
<?php if (getUserLogin()->hasRights('topic_edit')): ?>
    <?php echo anchor('topics/add', __('New topic'), array('class' => 'button')); ?>
<?php endif; ?>
  </div>
<?php if (!$projects): ?>
  <p class='muted'><?php echo __('No topic is marked as a research project yet. Edit a topic and tick "This topic is a research project" to add its code, funder, years and investigator; its page then shows them, with the charts and the embeddable lists of its publications.'); ?></p>
<?php endif; ?>
<?php if ($current): ?>
  <h2 class='section_heading'><?php echo sprintf(__('Current projects (%d)'), count($current)); ?></h2>
  <div class='group_cards'>
<?php $cards($current); ?>
  </div>
<?php endif; ?>
<?php if ($finished): ?>
  <h2 class='section_heading'><?php echo sprintf(__('Finished projects (%d)'), count($finished)); ?></h2>
  <div class='group_cards'>
<?php $cards($finished); ?>
  </div>
<?php endif; ?>
</div>
