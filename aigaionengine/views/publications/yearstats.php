<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Publications per year (as columns) and per type, of a whole list. Parameter: $publications. */
$this->load->helper('export');
$byYear = array();
$byType = array();
foreach ($publications as $pub) {
  if ($pub == null) {
    continue;
  }
  $year = intval($pub->actualyear);
  if ($year > 0) {
    $byYear[$year] = (isset($byYear[$year]) ? $byYear[$year] : 0) + 1;
  }
  $byType[$pub->pub_type] = (isset($byType[$pub->pub_type]) ? $byType[$pub->pub_type] : 0) + 1;
}
if (count($byYear) > 0):
  $first = min(array_keys($byYear));
  $last = max(array_keys($byYear));
  $max = max($byYear);
  arsort($byType);
  $typeNames = mapir_export_typenames();
?>
<div class='card yearstats' data-names='<?php echo e(json_encode($typeNames)); ?>'>
  <div class='card_title'><?php echo __('Publications per year'); ?></div>
  <div class='year_columns' role='img' aria-label='<?php echo e(__('Publications per year')); ?>'>
<?php for ($y = $first; $y <= $last; $y++):
    $n = isset($byYear[$y]) ? $byYear[$y] : 0;
?>
    <div class='year_col' title='<?php echo $y.': '.$n; ?>'><span class='year_bar' style='height: <?php echo round(100 * $n / $max); ?>%'></span></div>
<?php endfor; ?>
  </div>
  <div class='year_axis'><span><?php echo $first; ?></span><span><?php echo $last; ?></span></div>
  <div class='type_counts'>
<?php foreach ($byType as $type => $n): ?>
    <span class='chip'><?php echo e(isset($typeNames[$type]) ? $typeNames[$type] : $type); ?> <b><?php echo intval($n); ?></b></span>
<?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
