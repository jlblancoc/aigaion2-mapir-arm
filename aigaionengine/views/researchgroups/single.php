<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The head of the page of a research group: its name, description and members. The publications follow
   (views/publications/list.php). Parameters: $group, $members, $publications. */
$userlogin = getUserLogin();
$this->load->helper('utf8');
$years = array();
foreach ($publications as $pub) {
  if (intval($pub->actualyear) > 0) {
    $years[] = intval($pub->actualyear);
  }
}
// The acronym of the short name (ARM in "ARM (TEP-197)"), or the initials of the name
if (preg_match('/^\s*([A-Za-z0-9]{2,5})\b/', $group->shortname, $m)) {
  $initials = strtoupper($m[1]);
} else {
  $words = preg_split('/\s+/', trim(preg_replace('/\b(of|and|the|de|del|y|la|el)\b|[,.]/i', ' ', $group->name)));
  $initials = utf8_strtoupper(implode('', array_map(function ($w) { return utf8_substr($w, 0, 1); }, array_slice($words, 0, 3))));
}
// The principal investigators first, then the other roles in this order, then by surname. Roles are stored as
// written: the suggested ones in English or in the language of whoever wrote them.
$roleNames = array('Principal investigator', 'Member', 'Postdoctoral researcher', 'PhD student', 'Technician', 'Collaborator');
$roleOrder = array();
foreach ($roleNames as $i => $name) {
  $roleOrder[$name] = $i;
  $roleOrder[__($name)] = $i;
}
usort($members, function ($a, $b) use ($roleOrder) {
  $ra = isset($roleOrder[$a->role]) ? $roleOrder[$a->role] : count($roleOrder);
  $rb = isset($roleOrder[$b->role]) ? $roleOrder[$b->role] : count($roleOrder);
  return ($ra != $rb) ? $ra - $rb : strcmp($a->author->cleanname, $b->author->cleanname);
});
$current = array();
$former = array();
foreach ($members as $member) {
  if ($member->until_year && $member->until_year < intval(date('Y'))) {
    $former[] = $member;
  } else {
    $current[] = $member;
  }
}
$showMembers = function ($list) use ($roleNames) {
  foreach ($list as $member) {
    $years = ($member->since_year || $member->until_year)
      ? ($member->since_year ? $member->since_year : '').'&ndash;'.($member->until_year ? $member->until_year : '') : '';
    echo "    <a class='member' href='".site_url('authors/show/'.$member->author->author_id)."'>"
      .author_avatar($member->author)
      ."<span class='member_name'>".e($member->author->getName('fvl'))."</span>"
      ."<span class='member_role'>".e(in_array($member->role, $roleNames) ? __($member->role) : $member->role).($years != '' ? ' &middot; '.$years : '')."</span></a>\n";
  }
};
?>
<div class='researchgroup'>
  <div class='profile'>
<?php $logo = grouplogo_src($group->group_id); ?>
<?php if ($logo != ''): ?>
    <img class='avatar group_avatar' src='<?php echo e($logo); ?>' alt='<?php echo e(sprintf(__('Logo of %s'), $group->name)); ?>' />
<?php else: ?>
    <div class='avatar group_avatar' aria-hidden='true'><?php echo e($initials); ?></div>
<?php endif; ?>
    <div class='profile_main'>
      <h1 class='header profile_name'><?php echo e($group->name); ?></h1>
      <div class='profile_meta'>
<?php
  $meta = array();
  if ($group->shortname != '') {
    $meta[] = e($group->shortname);
  }
  if ($group->url != '') {
    $meta[] = "<a href='".e($group->url)."' class='open_extern'>".e(preg_replace('#^https?://(www\.)?#i', '', rtrim($group->url, '/')))."</a>";
  }
  echo implode(" <span class='sep'>&middot;</span> ", $meta);
?>
      </div>
      <div class='profile_stats'><?php
  echo sprintf(__('%d members'), count($current)).' &middot; '.sprintf(__('%d publications'), count($publications));
  if ($years) {
    echo ' &middot; '.min($years).'&ndash;'.max($years);
  }
?></div>
<?php if ($group->description != ''): ?>
      <p class='group_description'><?php echo nl2br(e($group->description)); ?></p>
<?php endif; ?>
    </div>
    <div class='profile_actions'>
<?php if ($userlogin->hasRights('publication_edit')): ?>
      <?php echo anchor('researchgroups/edit/'.$group->group_id, __('edit'), array('class' => 'button secondary')); ?>
<?php endif; ?>
      <?php echo anchor('researchgroups', __('All groups'), array('class' => 'button secondary')); ?>
    </div>
  </div>
<?php if ($current): ?>
  <h2 class='section_heading'><?php echo __('Members'); ?></h2>
  <div class='member_grid'>
<?php $showMembers($current); ?>
  </div>
<?php endif; ?>
<?php if ($former): ?>
  <details class='former_members'>
    <summary><?php echo sprintf(__('Former members (%d)'), count($former)); ?></summary>
    <div class='member_grid'>
<?php $showMembers($former); ?>
    </div>
  </details>
<?php endif; ?>
<?php if (!$members): ?>
  <p class='muted'><?php echo __('This group has no members yet.'); ?></p>
<?php endif; ?>
</div>
