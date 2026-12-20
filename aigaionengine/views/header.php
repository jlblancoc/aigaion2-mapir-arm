<?php header("Content-Type: text/html; charset=UTF-8"); ?>
<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="<?php echo e(substr($this->userlanguage->get(), 0, 2)); ?>">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php 
        echo $title; 
        if (getConfigurationSetting('WINDOW_TITLE')!='')
            echo ' - '.getConfigurationSetting('WINDOW_TITLE'); 
    ?> - Aigaion</title>
    <link href="<?php echo webcontent_url('themes/default/css/positioning.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="<?php echo webcontent_url('themes/default/css/styling.css'); ?>"     rel="stylesheet" type="text/css" />
    <link href="<?php echo webcontent_url('themes/default/css/stats.css'); ?>"       rel="stylesheet" type="text/css" />
<?php echo custom_html('head'); ?>
  </head>
  <body>
<?php
    //view parameter to be passed to menu: a prefix for the sort options. See views/menu.php for more info
    if (!isset($sortPrefix))
      $sortPrefix = '';
    //view parameter to be passed to menu: a command relevant for the menu export option. See views/menu.php for more info
    if (!isset($exportCommand))
      $exportCommand = '';
    if (!isset($exportName))
      $exportName = __('Aigaion export list');
    //view parameter: the javascripts that should be linked
    if (!isset($javascripts))
      $javascripts = array();
    elseif (!is_array($javascripts))
      $javascripts = array($javascripts);
    foreach ($javascripts as $jsName):
?>
    <script type="text/javascript" src="<?php echo webcontent_url('javascript/'.$jsName); ?>"></script>
<?php
    endforeach;
?>
    <script type="text/javascript" src="<?php echo webcontent_url('javascript/updater.js'); ?>" defer></script>
    <script type="text/javascript" src="<?php echo webcontent_url('javascript/quicksearch.js'); ?>" defer></script>
    <script type="text/javascript">
      //<![CDATA[
      base_url = '<?php echo base_url();?>index.php/';
      //]]>
    </script>

    <div id="main_holder">
      <!-- Aigaion header: menu button (narrow screens), name, search, login or user menu -->
      <header id="header_holder">
        <button type="button" id="menu_toggle" aria-controls="menu_holder" aria-expanded="false" title="<?php echo e(__('Menu')); ?>"
          onclick="var open = document.body.classList.toggle('menu-open'); this.setAttribute('aria-expanded', open);"><span></span><span></span><span></span></button>
        <?php
          $siteName = getConfigurationSetting('WINDOW_TITLE');
          echo anchor('', "<span class='brand_name'>Aigaion</span>".($siteName != '' ? "<span class='brand_site'>".e($siteName)."</span>" : ''), 'id="page_title"');
        ?>
        <div id='quicksearch'>
          <?php
          // The suggestions under the box come from search/suggest (webcontent/javascript/quicksearch.js)
          echo form_open('search/quicksearch', array('role' => 'search', 'data-suggest' => e(site_url('search/suggest')),
            'data-base' => e(site_url('').'/'), 'data-text' => e(json_encode(array('authors' => __('Authors'),
            'publications' => __('Publications'), 'topics' => __('Topics'), 'none' => __('No quick matches.'),
            'all' => __('All results for "%s"'))))))."\n";
          echo form_hidden('formname','simplesearch');
          echo "<input type='search' name='searchstring' aria-label='".e(__('Search'))."' placeholder='".e(__('Search publications, authors, topics...'))."' autocomplete='off' />";
          echo "<button type='submit' name='submit_search' value='1'>".__('Search')."</button>\n";
          echo form_close();
          ?>
        </div>
        <?php $this->load->view('usermenu'); ?>
      </header>
      <!-- End of header -->

      <?php
        //load menu
        $this->load->view('menu', array('sortPrefix'=>$sortPrefix,'exportCommand'=>$exportCommand,'exportName'=>$exportName));
      ?>

      <!-- Aigaion main content -->
      <main id="content_holder">
      
      <?php
            $err = getErrorMessage();
            $msg = getMessage();
            // The messages can be closed, so that they leave room for the page
            $close = "<button type='button' class='message_close' title='".e(__('Close'))."' aria-label='".e(__('Close'))."' onclick='this.parentNode.remove();'>&times;</button>";
            if ($err != "") {
                echo "<div class='errormessage'>".$close.$err."</div>";
                clearErrorMessage();
            }
            if ($msg != "") {
                echo "<div class='message'>".$close.$msg."</div>";
                clearMessage();
            }      

        ?>
