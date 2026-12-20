<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo $title; ?></title>
    <link href="<?php echo webcontent_url('themes/default/css/positioning.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="<?php echo webcontent_url('themes/default/css/styling.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="<?php echo webcontent_url('themes/default/css/stats.css'); ?>" rel="stylesheet" type="text/css" />
<?php
    //view parameter: the javascripts that should be linked
    if (!isset($javascripts))
      $javascripts = array();
    elseif (!is_array($javascripts))
      $javascripts = array($javascripts);
    foreach ($javascripts as $jsName):
?>
    <script type="text/javascript" src="<?php echo AIGAION_WEBCONTENT_URL."javascript/".$jsName; ?>"></script>
<?php
    endforeach;
?>
    <script type="text/javascript" src="<?php echo webcontent_url('javascript/updater.js'); ?>" defer></script>
    <script type="text/javascript">
      //<![CDATA[
      base_url = '<?php echo base_url();?>index.php/';
      //]]>
    </script>

<?php echo custom_html('head'); ?>
  </head>
    