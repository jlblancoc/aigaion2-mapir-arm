<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* "Embed this list": builds the export URL of the publications of an author, topic or research group, or of
   their summary (see the export controller and AGENTS.md for its segments) from a few choices, with a copy
   button, the HTML of an iframe and a preview. Parameters: $kind ('author', 'topic' or 'group') and $id. webcontent/javascript/embedbuilder.js
   keeps the fields up to date; without JavaScript the URL of the default choices is shown. */
$this->load->helper('export');
$styles = array();
foreach (glob(dirname(FCPATH).'/export_css/*.css') as $file) {
  $name = basename($file);
  if (strncmp($name, 'old_', 4) != 0) {
    $styles[] = $name;
  }
}
sort($styles);
$defaultStyle = 'aigaion_pubs_for_joomlawrapper_images.css';
$base = AIGAION_ROOT_URL.'index.php/export/';
$default = $base.'by'.$kind.'_tabbed/'.intval($id).'/1/'.$defaultStyle.'/none/mapir_formatted_image_list/50';
$types = mapir_export_typenames();
?>
<details class='card embedbuilder' id='embedbuilder' data-base='<?php echo e($base); ?>' data-kind='<?php echo e($kind); ?>' data-id='<?php echo intval($id); ?>'>
  <summary><span class='card_title'><?php echo __('Embed this list in a web page'); ?></span>
    <span class='card_hint'><?php echo __('The list or its summary: choose how it looks, then copy the link or the HTML code'); ?></span></summary>
  <div class='embed_grid'>
    <label><?php echo __('What'); ?>
      <select name='embed_what'>
        <option value='list' selected><?php echo __('The publications'); ?></option>
        <option value='all'><?php echo __('Summary: count, per year and ranking'); ?></option>
        <option value='years'><?php echo __('Summary: publications per year and type'); ?></option>
        <option value='ranking'><?php echo __('Summary: quartiles and terciles'); ?></option>
      </select>
    </label>
    <label><?php echo __('Layout'); ?>
      <select name='embed_layout'>
        <option value='tabbed' selected><?php echo __('Tabs: by type and by year, with thumbnails'); ?></option>
        <option value='mapir_formatted_image_list'><?php echo __('List with thumbnails'); ?></option>
        <option value='mapir_formatted_list'><?php echo __('Text list'); ?></option>
      </select>
    </label>
    <label><?php echo __('Order'); ?>
      <select name='embed_order'>
        <option value='type'><?php echo __('By type'); ?></option>
        <option value='year'><?php echo __('By year'); ?></option>
      </select>
    </label>
    <label><?php echo __('Publications'); ?>
      <select name='embed_type'>
        <option value='none'><?php echo __('All types'); ?></option>
<?php foreach ($types as $value => $label): ?>
        <option value='<?php echo e($value); ?>'><?php echo e($label); ?></option>
<?php endforeach; ?>
      </select>
    </label>
    <label><?php echo __('Years'); ?>
      <select name='embed_years'>
        <option value='none'><?php echo __('All years'); ?></option>
        <option value='5'><?php echo sprintf(__('Last %d years'), 5); ?></option>
        <option value='10'><?php echo sprintf(__('Last %d years'), 10); ?></option>
        <option value='20'><?php echo sprintf(__('Last %d years'), 20); ?></option>
      </select>
    </label>
    <label><?php echo __('Style'); ?>
      <select name='embed_css'>
<?php foreach ($styles as $style): ?>
        <option value='<?php echo e($style); ?>' <?php if ($style == $defaultStyle) echo 'selected'; ?>><?php echo e(preg_replace('/^aigaion_pubs_for_|\.css$/', '', $style)); ?></option>
<?php endforeach; ?>
      </select>
    </label>
    <label><?php echo __('Color of the bars'); ?>
      <input type='color' name='embed_accent' value='#1b6896' />
    </label>
    <label class='checkbox'><input type='checkbox' name='embed_links' checked /> <?php echo __('Links to PDF, DOI and BibTeX'); ?></label>
  </div>
  <div class='embed_output'>
    <label for='embed_url'><?php echo __('Link'); ?></label>
    <div class='copyrow'>
      <input type='text' id='embed_url' readonly value='<?php echo e($default); ?>' />
      <button type='button' class='secondary' data-copy='embed_url'><?php echo __('Copy'); ?></button>
      <a class='button secondary' id='embed_open' href='<?php echo e($default); ?>' target='_blank' rel='noopener'><?php echo __('Open'); ?></a>
    </div>
    <label for='embed_html'><?php echo __('HTML code'); ?></label>
    <div class='copyrow'>
      <input type='text' id='embed_html' readonly value='<?php echo e('<iframe src="'.$default.'" style="width:100%;height:900px;border:0" loading="lazy"></iframe>'); ?>' />
      <button type='button' class='secondary' data-copy='embed_html'><?php echo __('Copy'); ?></button>
    </div>
  </div>
  <details class='embed_preview'>
    <summary><?php echo __('Preview'); ?></summary>
    <iframe title='<?php echo e(__('Preview')); ?>' loading='lazy'></iframe>
  </details>
</details>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/embedbuilder.js'); ?>" defer></script>
