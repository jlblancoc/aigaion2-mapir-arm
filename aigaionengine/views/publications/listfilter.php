<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Filter bar of a publication list: words, type, the last years or a range of years, with PDF or DOI, the
   order (when the page can sort, $sortPrefix) and compact rows. webcontent/javascript/listfilter.js filters the
   rows of the page, which carry their year, type, ranking and whether they have an attachment or a DOI, and
   updates the charts above the list. On a list split in pages ($allUrl, its page with every row), a filter
   goes to that page, so that it covers the whole list. Parameters: $publications, $order, $sortPrefix,
   $allUrl, $showAll (this is that page). */
$this->load->helper('export');
$years = array();
$types = array();
foreach ($publications as $pub) {
  if ($pub == null) {
    continue;
  }
  if (intval($pub->actualyear) > 0) {
    $years[intval($pub->actualyear)] = true;
  }
  $types[$pub->pub_type] = (isset($types[$pub->pub_type]) ? $types[$pub->pub_type] : 0) + 1;
}
if (count($publications) < 5) {
  return;
}
krsort($years);
arsort($types);
$typeNames = mapir_export_typenames();
$orders = array('year' => __('Year'), 'type' => __('Type/Journal'), 'title' => __('Title'), 'author' => __('First author'), 'recent' => __('Recently added'));
?>
<form class='listfilter' id='listfilter' role='search' onsubmit='return false;'
<?php if (!empty($allUrl)): ?>
  data-all='<?php echo e($allUrl); ?>'
<?php endif; ?>
<?php if (!empty($showAll)): ?>
  data-page='all'
<?php endif; ?>
  data-text='<?php echo e(json_encode(array('count' => __('%d publications'), 'some' => __('%d of %d publications'),
    'page' => __('on this page')))); ?>'>
  <input type='search' name='q' placeholder='<?php echo e(__('Filter by title, author, journal...')); ?>' aria-label='<?php echo e(__('Filter by title, author, journal...')); ?>' />
  <select name='type' aria-label='<?php echo e(__('Type')); ?>'>
    <option value=''><?php echo __('All types'); ?></option>
<?php foreach ($types as $type => $n): ?>
    <option value='<?php echo e($type); ?>'><?php echo e((isset($typeNames[$type]) ? $typeNames[$type] : $type).' ('.$n.')'); ?></option>
<?php endforeach; ?>
  </select>
  <select name='last' aria-label='<?php echo e(__('Years')); ?>'>
    <option value=''><?php echo __('All years'); ?></option>
<?php foreach (array(3, 5, 10, 20) as $n): ?>
    <option value='<?php echo $n; ?>'><?php echo sprintf(__('Last %d years'), $n); ?></option>
<?php endforeach; ?>
  </select>
  <span class='years'>
    <select name='from' aria-label='<?php echo e(__('From year')); ?>'>
      <option value=''><?php echo __('From'); ?></option>
<?php foreach (array_keys($years) as $y): ?>
      <option><?php echo $y; ?></option>
<?php endforeach; ?>
    </select>
    <select name='to' aria-label='<?php echo e(__('To year')); ?>'>
      <option value=''><?php echo __('To'); ?></option>
<?php foreach (array_keys($years) as $y): ?>
      <option><?php echo $y; ?></option>
<?php endforeach; ?>
    </select>
  </span>
  <label><input type='checkbox' name='att' /> <?php echo __('with PDF'); ?></label>
  <label><input type='checkbox' name='doi' /> <?php echo __('with DOI'); ?></label>
<?php if ($sortPrefix != ''): ?>
  <select name='order' aria-label='<?php echo e(__('Sort by')); ?>' data-prefix='<?php echo e(site_url($sortPrefix)); ?>'>
<?php foreach ($orders as $value => $label): ?>
    <option value='<?php echo $value; ?>' <?php if ($order == $value) echo 'selected'; ?>><?php echo e(__('Sort by').': '.$label); ?></option>
<?php endforeach; ?>
  </select>
<?php endif; ?>
  <label class='compact'><input type='checkbox' name='compact' /> <?php echo __('Compact'); ?></label>
  <span class='listfilter_count' aria-live='polite'></span>
  <button type='button' class='secondary' name='clear' hidden><?php echo __('Clear'); ?></button>
</form>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/listfilter.js'); ?>" defer></script>
