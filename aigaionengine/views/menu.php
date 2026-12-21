<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<!-- Aigaion menu -->
<?php
  //view parameter: if $sortPrefix is set, the sort options will be shown in the menu as links to $sortPrefix.'title' etc
  //view parameter: if $exportCommand is set, the export block will include an export command for the browse list
  //view parameter: if $exportName is set, this determines the text for the exportCommand menu option
  //The login form and the user's own pages are in the header (views/usermenu.php).
  
  $userlogin = getUserLogin();
?>
<nav id="menu_holder" aria-label="<?php echo e(__('Menu')); ?>">
  <ul class="mainmenu">
    <li class="mainmenu-header"><?php echo utf8_strtoupper(__('Browse')); ?></li>
    <li><ul class="mainmenu">
    <li class="mainmenu"><?php echo anchor('topics', __('My Topics')); ?></li>
    <?php
    if ($userlogin->hasRights('bookmarklist')) 
    {
      ?>
      <li class="mainmenu"><?php echo anchor('bookmarklist', __('My Bookmarks')); ?></li>
      <?php
    }
    ?>
    <li class="mainmenu"><?php echo anchor('topics/all', __('All Topics')); ?></li>
    <li class="mainmenu"><?php echo anchor('publications', __('All Publications')); ?></li>
    <li class="mainmenu"><?php echo anchor('authors', __('All Authors')); ?></li>
    <li class="mainmenu"><?php echo anchor('researchgroups', __('Research groups')); ?></li>
    <li class="mainmenu"><?php echo anchor('topics/projects', __('Research projects')); ?></li>
    <li class="mainmenu"><?php echo anchor('keywords', __('All Keywords')); ?></li>
    <li class="mainmenu"><?php echo anchor('publications/unassigned', __('Unassigned')); ?></li>
    <li class="mainmenu"><?php echo anchor('publications/showlist/recent', __('Recent')); ?></li>
    <li class="mainmenu"><?php echo anchor('search', __('Search')); ?></li>
    </ul></li>
    <li class="mainmenu-header"><?php echo utf8_strtoupper(__('Export')); ?></li>
    <li><ul class="mainmenu">
    <li class="mainmenu"><?php echo anchor('export', __('Export all publications')); ?></li>
    <?php
    if (isset($exportCommand)&&($exportCommand!=''))
    {
      ?>
      <li class="mainmenu"><?php echo anchor($exportCommand, $exportName); ?></li>
      <?php
    }
    ?>
    </ul></li>

    <?php
    //the sort options are only available if the view is called with a 'sortPrefix' option that is not ''
    //
    if (isset($sortPrefix)&&($sortPrefix!=''))
    {
      ?>
      <li class="mainmenu-header"><?php echo utf8_strtoupper(__('Sort by')); ?></li>
      <li><ul class="mainmenu">
      <li class="mainmenu"><?php echo anchor($sortPrefix.'author', __('Author')); ?></li>
      <li class="mainmenu"><?php echo anchor($sortPrefix.'title',  __('Title')); ?></li>
      <li class="mainmenu"><?php echo anchor($sortPrefix.'type',   __('Type/Journal')); ?></li>
      <li class="mainmenu"><?php echo anchor($sortPrefix.'year',   __('Year')); ?></li>
      <li class="mainmenu"><?php echo anchor($sortPrefix.'recent', __('Recently added')); ?></li>
      </ul></li>
      <?php
    }
    ?>
    <?php

    //you need the proper userrrights to create new items
    if ($userlogin->hasRights('publication_edit'))
    {
      ?>  
      <li class="mainmenu-header"><?php echo utf8_strtoupper(__('New Data')); ?></li>
      <li><ul class="mainmenu">
      <li class='mainmenu'><?php echo anchor('publications/add', __('New Publication')); ?></li>
      <li class='mainmenu'><?php echo anchor('authors/add', __('New Author')); ?></li>
      <?php
        if ($userlogin->hasRights('topic_edit'))
        {
          ?>
          <li class='mainmenu'><?php echo anchor('topics/add', __('New Topic')); ?></li>
          <?php
        } 
      ?>
      <li class='mainmenu'><?php echo anchor('import', __('Import')); ?></li>
      <li class='mainmenu'><?php echo anchor('authors/duplicates', __('Duplicate Authors')); ?></li>
      <li class='mainmenu'><?php echo anchor('publications/duplicates', __('Duplicate Publications')); ?></li>
      </ul></li>
      <?php
    }

?>

    <li class="mainmenu-header"><?php echo utf8_strtoupper(__('Site')); ?></li>
    <li><ul class="mainmenu">
    <li class="mainmenu"><?php echo anchor('help/', __('Help')); ?></li>
    <li class="mainmenu"><?php echo anchor('help/viewhelp/about', __('About this site')); ?></li>
<?php
if ($userlogin->hasRights('database_manage')) {
?>
    <li class="mainmenu"><?php echo anchor('site/configure', __('Site Configuration')); ?></li>
    <li class="mainmenu"><?php echo anchor('site/maintenance', __('Site Maintenance')); ?></li>
<?php
}
if ($userlogin->hasRights('user_edit_all')) {
    echo "    <li class='mainmenu'>".anchor('users/manage', __('Manage All Accounts'))."</li>\n";
}
?>
    </ul></li>
  </ul>
</nav>

<!-- End of menu -->
