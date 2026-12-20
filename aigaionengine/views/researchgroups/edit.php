<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Form of a research group and its members (posted to researchgroups/commit). New members are chosen with
   webcontent/javascript/researchgroupedit.js. Parameters: $group (null for a new one), $members. */
$roles = array(__('Principal investigator'), __('Member'), __('Postdoctoral researcher'), __('PhD student'), __('Collaborator'), __('Technician'));
?>
<div class='researchgroup_edit'>
  <h1 class='header'><?php echo ($group != null) ? sprintf(__('Edit %s'), e($group->name)) : __('New research group'); ?></h1>
  <?php echo form_open_multipart('researchgroups/commit', array('id' => 'researchgroup_form', 'class' => 'stacked_form')); ?>
    <input type='hidden' name='group_id' value='<?php echo ($group != null) ? intval($group->group_id) : ''; ?>' />
    <label><?php echo __('Name'); ?> <input type='text' name='name' required maxlength='255' value='<?php echo e($group != null ? $group->name : ''); ?>' /></label>
    <label><?php echo __('Short name or code'); ?> <input type='text' name='shortname' maxlength='64' value='<?php echo e($group != null ? $group->shortname : ''); ?>' placeholder='<?php echo e(__('For instance: ARM, TEP-197')); ?>' /></label>
    <label><?php echo __('Web page'); ?> <input type='url' name='url' maxlength='255' value='<?php echo e($group != null ? $group->url : ''); ?>' placeholder='https://' /></label>
    <label><?php echo __('Description'); ?> <textarea name='description' rows='3'><?php echo e($group != null ? $group->description : ''); ?></textarea></label>
<?php $logo = ($group != null) ? grouplogo_src($group->group_id) : ''; ?>
    <label><?php echo __('Logo'); ?> <input type='file' name='logo' accept='image/png,image/jpeg,image/gif,image/webp' /></label>
    <label><?php echo __('Or the address of the logo'); ?> <input type='url' name='logo_url' maxlength='1000' placeholder='https://' /></label>
    <p class='muted'><?php echo __('A logo that is not square gets white bands to make it so.'); ?></p>
<?php if ($logo != ''): ?>
    <div class='logo_current'><img class='avatar group_avatar' src='<?php echo e($logo); ?>' alt='' />
      <label><input type='checkbox' name='logo_remove' value='1' /> <?php echo __('Remove the logo'); ?></label></div>
<?php endif; ?>

    <h2 class='section_heading'><?php echo __('Members'); ?></h2>
    <p class='muted'><?php echo __('The publications of the group are those of its members. With years, only those of the years in the group count.'); ?></p>
    <datalist id='member_roles'>
<?php foreach ($roles as $role): ?>
      <option value='<?php echo e($role); ?>'></option>
<?php endforeach; ?>
    </datalist>
    <table class='member_table'>
      <thead><tr><th></th><th><?php echo __('Author'); ?></th><th><?php echo __('Role'); ?></th><th><?php echo __('Since'); ?></th><th><?php echo __('Until'); ?></th><th><?php echo __('Remove'); ?></th></tr></thead>
      <tbody>
<?php foreach ($members as $member):
  $key = 'member_'.intval($member->author->author_id).'_';
?>
        <tr>
          <td><?php echo author_avatar($member->author, 'small'); ?></td>
          <td><?php echo anchor('authors/show/'.$member->author->author_id, e($member->author->getName('vlf'))); ?></td>
          <td><input type='text' name='<?php echo $key; ?>role' list='member_roles' size='18' value='<?php echo e($member->role); ?>' aria-label='<?php echo e(__('Role')); ?>' /></td>
          <td><input type='number' name='<?php echo $key; ?>since' min='1900' max='2200' value='<?php echo e($member->since_year); ?>' aria-label='<?php echo e(__('Since')); ?>' /></td>
          <td><input type='number' name='<?php echo $key; ?>until' min='1900' max='2200' value='<?php echo e($member->until_year); ?>' aria-label='<?php echo e(__('Until')); ?>' /></td>
          <td><input type='checkbox' name='<?php echo $key; ?>remove' value='1' aria-label='<?php echo e(__('Remove')); ?>' /></td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
    <div class='add_members' id='add_members_box' data-url='<?php echo e(site_url('search/suggest')); ?>'>
      <label><?php echo __('Add members'); ?>
        <input type='search' id='member_search' autocomplete='off' placeholder='<?php echo e(__('Type a name...')); ?>' /></label>
      <ul class='member_suggestions' id='member_suggestions' hidden></ul>
      <ul class='members_to_add' id='members_to_add'></ul>
      <input type='hidden' name='add_members' id='add_members' value='' />
    </div>
    <div class='form_buttons'>
      <button type='submit'><?php echo ($group != null) ? __('Save') : __('Create'); ?></button>
      <?php echo anchor($group != null ? 'researchgroups/show/'.$group->group_id : 'researchgroups', __('Cancel'), array('class' => 'button secondary')); ?>
    </div>
  </form>
<?php if ($group != null): ?>
  <details class='danger_zone'>
    <summary><?php echo __('Delete this group'); ?></summary>
    <?php echo form_open('researchgroups/delete'); ?>
      <input type='hidden' name='group_id' value='<?php echo intval($group->group_id); ?>' />
      <p><?php echo __('The group is deleted; its members and their publications stay.'); ?></p>
      <button type='submit' class='danger'><?php echo __('Delete the group'); ?></button>
    </form>
  </details>
<?php endif; ?>
</div>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/researchgroupedit.js'); ?>" defer></script>
