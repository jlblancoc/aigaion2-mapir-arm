<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Quartiles and terciles of the journal rankings of the articles of a list (see helpers/my_userfields.php),
   as bars, the longest of each group filling its track, with the count and the share of the articles.
   Parameters: $article_stats_count, $article_stats_Q (4 counts) and $article_stats_T (3 counts). */
$rows = array(
  'Q' => array_merge($article_stats_Q, array($article_stats_count - array_sum($article_stats_Q))),
  'T' => array_merge($article_stats_T, array($article_stats_count - array_sum($article_stats_T))),
);
?>
<div class='card rankingstats' data-hint='<?php echo e(__('Article count: %d')); ?>'>
  <div class='card_title'><?php echo __('Publication ranking (quartiles, terciles)'); ?></div>
  <div class='card_hint'><?php echo sprintf(__('Article count: %d'), $article_stats_count); ?></div>
  <div class='rank_groups'>
<?php foreach ($rows as $letter => $counts):
    $max = max($counts); ?>
    <div class='rank_group'>
<?php foreach ($counts as $i => $n):
    $last = ($i == count($counts) - 1);
    $label = $last ? __('Unknown') : $letter.($i + 1);
    $pct = ($article_stats_count > 0) ? round(100 * $n / $article_stats_count) : 0;
    $width = ($max > 0) ? round(100 * $n / $max) : 0;
?>
      <div class='rank_row<?php if ($last) echo ' unknown'; ?>' title='<?php echo e($label.': '.$n.' ('.$pct.'%)'); ?>'>
        <span class='rank_label'><?php echo e($label); ?></span>
        <span class='rank_bar'><span class='rank_fill <?php echo $last ? 'rank_unknown' : 'rank_'.$i; ?>' style='width: <?php echo $width; ?>%'></span></span>
        <span class='rank_n'><?php echo intval($n); ?></span>
        <span class='rank_pct'><?php echo $pct; ?>%</span>
      </div>
<?php endforeach; ?>
    </div>
<?php endforeach; ?>
  </div>
</div>
