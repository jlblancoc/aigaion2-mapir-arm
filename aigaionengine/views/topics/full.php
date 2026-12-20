<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The head of the page of a topic: name, details, statistics and actions, its subtopics and keywords. A topic
   that is a research project (libraries/project_db.php) also shows the details of the project. The
   publications follow (views/publications/list.php). Parameter: $topic. */
$userlogin  = getUserLogin();
$CI = &get_instance();
$CI->load->library('project_db');
$this->load->helper('utf8');
$project = $CI->project_db->getByTopic($topic->topic_id);
$name = ($topic->name == '') ? __('Topic').' #'.$topic->topic_id : $topic->name;
$canEdit = $userlogin->hasRights('topic_edit') && $this->accesslevels_lib->canEditObject($topic);

// The acronym of the name (a project's), smaller when long, or its initials
$initialsStyle = '';
if (preg_match('/^\W*([A-Z][A-Z0-9]{1,11})\b/', $name, $m)) {
  $initials = $m[1];
  $initialsStyle = (strlen($initials) > 3) ? " style='font-size: ".(strlen($initials) > 8 ? '0.7' : (strlen($initials) > 5 ? '0.85' : '1.1'))."em'" : '';
} else {
  $words = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $name)));
  $initials = utf8_strtoupper(implode('', array_map(function ($w) { return utf8_substr($w, 0, 1); }, array_slice($words, 0, 3))));
}

$authorCount          = $this->topic_db->getAuthorCountForTopic($topic->topic_id);
$topicCount           = count($topic->getChildren());
$publicationCount     = $this->topic_db->getPublicationCountForTopic($topic->topic_id);
$publicationReadCount = $this->topic_db->getReadPublicationCountForTopic($topic->topic_id);
$parent = $topic->getParent();
?>
<div id='singletopic-content-holder' class='topic'>
  <div class='breadcrumb'><?php echo anchor('topics/single/'.$parent->topic_id, e($parent->name)); ?> &rsaquo;</div>
  <div class='profile'>
    <div class='avatar group_avatar<?php if ($project == null) echo ' topic_avatar'; ?>' aria-hidden='true'<?php echo $initialsStyle; ?>><?php echo e($initials); ?></div>
    <div class='profile_main'>
      <h1 class='header profile_name'><?php echo e($name); ?>
<?php if ($project != null): ?>
        <span class='badge <?php echo $CI->project_db->isActive($project) ? '' : 'secondary'; ?>'><?php echo $CI->project_db->isActive($project) ? __('Current project') : __('Finished project'); ?></span>
<?php endif; ?>
      </h1>
<?php if ($project != null && $project->title != ''): ?>
      <div class='project_title_line'><?php echo e($project->title); ?></div>
<?php endif; ?>
      <div class='profile_meta'>
<?php
  $meta = array();
  if ($project != null) {
    if ($project->code != '') {
      $meta[] = e($project->code);
    }
    if ($project->funder != '') {
      $meta[] = e($project->funder);
    }
    if ($project->start_year || $project->end_year) {
      $meta[] = ($project->start_year ? $project->start_year : '?').'&ndash;'.($project->end_year ? $project->end_year : '');
    }
    if ($project->pi != '') {
      $meta[] = __('PI').': '.e($project->pi);
    }
    if ($project->role == 'lead') {
      $meta[] = __('Led by the group');
    } else if ($project->role == 'participant') {
      $meta[] = __('Participation of the group');
    }
  }
  if ($topic->url != '') {
    $url = prep_url($topic->url);
    $shown = preg_replace('#^https?://(www\.)?#i', '', $url);
    if (utf8_strlen($shown) > 40) {
      $shown = utf8_substr($shown, 0, 38).'...';
    }
    $meta[] = "<a title='".e($url)."' href='".e($url)."' class='open_extern'>".e($shown)."</a>";
  }
  echo implode(" <span class='sep'>&middot;</span> ", $meta);
?>
      </div>
      <div class='profile_stats'>
        <?php echo ($publicationCount == 1) ? '1 '.__('publication') : $publicationCount.' '.__('publications'); ?>
        <span class='muted'>(<?php echo $publicationReadCount; ?> read)</span>
        <span class='sep'>&middot;</span>
        <?php echo anchor('authors/fortopic/'.$topic->topic_id, ($authorCount == 1) ? '1 '.__('author') : $authorCount.' '.__('authors'), array('title' => __('view authors for topic'))); ?>
<?php if ($topicCount > 0): ?>
        <span class='sep'>&middot;</span> <?php echo $topicCount.' '.($topicCount == 1 ? __('Subtopic') : __('Subtopics')); ?>
<?php endif; ?>
      </div>
<?php
    $customfields = $topic->getCustomFields();
    if (is_array($customfields) && count($customfields) > 0) {
      $parts = array();
      foreach ($customfields as $customfield) {
        $parts[] = $customfield['fieldname'].': '.$customfield['value'];
      }
      echo "      <div class='profile_meta'>".implode(" <span class='sep'>&middot;</span> ", $parts)."</div>\n";
    }
    if ($topic->description != null) {
      echo "      <p class='group_description'>".$topic->description."</p>\n";
    }
?>
    </div>
    <div class='profile_actions'>
<?php
    if ($canEdit) {
      echo anchor('topics/edit/'.$topic->topic_id, __('edit'), array('class' => 'button secondary'))."\n";
      echo anchor('topics/delete/'.$topic->topic_id, __('delete'), array('class' => 'button secondary danger'))."\n";
      $accesslevels = "r:<img class='rights_icon' src='".getIconurl('rights_'.$topic->derived_read_access_level.'.gif')."' alt='rights icon'/> e:<img class='rights_icon' src='".getIconurl('rights_'.$topic->derived_edit_access_level.'.gif')."' alt='rights_icon'/>";
      echo anchor('accesslevels/edit/topic/'.$topic->topic_id, $accesslevels, array('title' => 'click to modify access levels', 'class' => 'button secondary'))."\n";
    }
    if ($userlogin->hasRights('topic_edit')) {
      echo anchor('topics/add/'.$topic->topic_id, __('create new subtopic'), array('class' => 'button secondary'))."\n";
    }
    if ($userlogin->hasRights('bookmarklist')) {
      echo anchor('bookmarklist/addtopic/'.$topic->topic_id, __('BookmarkAll'), array('class' => 'button secondary'))."\n";
      echo anchor('bookmarklist/removetopic/'.$topic->topic_id, __('UnBookmarkAll'), array('class' => 'button secondary'))."\n";
    }
?>
    </div>
  </div>
<?php if ($topicCount > 0): ?>
  <h2 class='section_heading'><?php echo __('Subtopics'); ?></h2>
<?php
    $this->load->vars(array('subviews'  => array('topics/simpletreerow'=>array())));
    echo "<div id='topictree-holder'>\n<ul class='topictree-list'>\n"
            .$this->load->view('topics/tree',
                              array('topics'   => $topic,
                                    'showroot'  => False,
                                    'depth'     => 2
                                    ),
                              true)."<li></li></ul>\n</div>\n";
  endif;

$keywords = $topic->getKeywords();
if (sizeof($keywords) > 0)
{
  echo "  <details id='tagcloud' class='card'>\n    <summary><span class='card_title'>".__('Keywords')."</span> <span class='card_hint'>".count($keywords)."</span></summary>\n";
  $keywordContent['keywordList'] = $keywords;
  $keywordContent['isCloud'] = true;
  echo $this->load->view('keywords/list_items', $keywordContent, true);
  echo "  </details>\n";
}
?>
</div>
