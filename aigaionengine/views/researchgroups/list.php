<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The research groups, as cards. Parameter: $groups (from researchgroup_db->getAll(), with pubs and people). */
$userlogin = getUserLogin();
?>
<div class='researchgroups'>
  <div class='page_title_row'>
    <h1 class='header'><?php echo __('Research groups'); ?></h1>
<?php if ($userlogin->hasRights('publication_edit')): ?>
    <?php echo anchor('researchgroups/add', __('New research group'), array('class' => 'button')); ?>
<?php endif; ?>
  </div>
<?php if (count($groups) == 0): ?>
  <p class='muted'><?php echo __('There are no research groups yet. A group gathers the publications of its members, with their statistics, and lists that can be embedded in other pages.'); ?></p>
<?php endif; ?>
  <div class='group_cards'>
<?php foreach ($groups as $group): ?>
    <a class='card group_card' href='<?php echo site_url('researchgroups/show/'.$group->group_id); ?>'>
<?php $logo = grouplogo_src($group->group_id); ?>
<?php if ($logo != ''): ?>
      <img class='avatar group_avatar group_card_logo' src='<?php echo e($logo); ?>' alt='' />
<?php endif; ?>
      <span class='group_card_name'><?php echo e($group->name); ?></span>
<?php if ($group->description != ''): ?>
      <span class='group_card_desc'><?php echo e(mb_strimwidth($group->description, 0, 180, '...', 'UTF-8')); ?></span>
<?php endif; ?>
      <span class='avatar_stack'>
<?php foreach ($group->people as $member): ?>
        <?php echo author_avatar($member->author, 'small'); ?>
<?php endforeach; ?>
      </span>
      <span class='group_card_stats'><?php echo sprintf(__('%d members'), $group->members).' &middot; '.sprintf(__('%d publications'), $group->pubs); ?></span>
    </a>
<?php endforeach; ?>
  </div>
</div>
