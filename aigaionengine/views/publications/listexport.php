<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Export menu of a publication list: the publications shown, after the filter bar and in their order, as
   references to copy into a word processor, BibTeX or RIS (export/selected). webcontent/javascript/listexport.js
   sends the rows shown; without it, or with no filter, the whole list goes. Parameters: $publications, $title. */
$ids = array();
foreach ($publications as $pub) {
  if ($pub != null) {
    $ids[] = intval($pub->pub_id);
  }
}
if (count($ids) == 0) {
  return;
}
$this->load->helper('osbib');
$this->load->helper('export');
$styles = LOADSTYLE::loadDir(APPPATH.'include/OSBib/styles/bibliography');
?>
<details class='listexport'>
  <summary class='button'><?php echo __('Export'); ?></summary>
  <form method='post' action='<?php echo site_url('export/selected/citations'); ?>' target='_blank' class='listexport_form'>
    <input type='hidden' name='pub_ids' value='<?php echo implode(',', $ids); ?>' />
    <input type='hidden' name='list_title' value='<?php echo e($title); ?>' />
    <p class='muted'><?php echo __('The publications shown, after the filter, in their order.'); ?></p>
    <div class='listexport_row'>
      <button type='submit' formaction='<?php echo site_url('export/selected/citations'); ?>'><?php echo __('Text for Word'); ?></button>
      <select name='style' aria-label='<?php echo e(__('Style')); ?>'>
<?php foreach ($styles as $key => $description): ?>
        <option value='<?php echo e($key); ?>' title='<?php echo e($description); ?>'<?php if ($key == 'IEEE') echo ' selected'; ?>><?php echo e(export_style_label($key, $description)); ?></option>
<?php endforeach; ?>
      </select>
    </div>
    <div class='listexport_row'>
      <button type='submit' formaction='<?php echo site_url('export/selected/bibtex'); ?>'>BibTeX</button>
      <button type='submit' formaction='<?php echo site_url('export/selected/ris'); ?>' title='<?php echo e(__('For EndNote, Zotero or Mendeley')); ?>'>RIS</button>
    </div>
  </form>
</details>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/listexport.js'); ?>" defer></script>
