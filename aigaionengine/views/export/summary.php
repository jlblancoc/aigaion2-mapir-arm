<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The summary shown above a publication list, as a page of its own to embed in other sites (export/summary,
   see the export controller): how many publications and of which years, the publications per year and type,
   and the quartiles and terciles of the articles. Parameters: $name, $page (its page in this site),
   $publications, $parts ('all', 'years' or 'ranking'), $maxyearsfromnow (0 for all years) and $accent ('' or
   a color for the bars). The cards are views/publications/yearstats.php and rankingstats.php. */
if (!isset($publications, $parts)) {
  show_404('export/summary');  // Asked for as the view of a list
}
include_once(APPPATH.'helpers/my_userfields.php');
$ranking = pub_ranking_counts($publications);
$years = array();
foreach ($publications as $pub) {
  if (intval($pub->actualyear) > 0) {
    $years[] = intval($pub->actualyear);
  }
}
$count = count($publications);
if ($count == 0) {
  $total = __('No publications');
} else {
  $total = "<a href='".e(site_url($page))."' target='_blank' rel='noopener'><b>".$count.'</b> '.($count == 1 ? __('publication') : __('publications')).'</a>';
  if ($years) {
    $total .= ' · '.(min($years) == max($years) ? min($years) : min($years).'–'.max($years));
  }
  if ($maxyearsfromnow > 0) {
    $total .= ' · '.sprintf(__('last %d years'), $maxyearsfromnow);
  }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e(sprintf(__('Publications of %s'), $name)); ?></title>
<link href="<?php echo AIGAION_WEBCONTENT_URL; ?>themes/default/css/stats.css" rel="stylesheet" type="text/css">
<style>
body { margin: 0; padding: 1px; background: transparent; color: #1f2933;
  font: 14px/1.4 system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
<?php if ($accent != ''): ?>
:root { --accent: <?php echo $accent; ?>; --accent-dark: <?php echo $accent; ?>; }
<?php endif; ?>
.summary_total { margin: 0 0 0.6em 0; color: #5f6b7a; }
.summary_total a { color: inherit; text-decoration: none; }
.summary_total a:hover { text-decoration: underline; }
.summary_total b { color: #1f2933; font-size: 1.3em; }
.summary_cards { display: flex; flex-wrap: wrap; gap: 0 1em; align-items: flex-start; }
.card { flex: 1 1 20em; min-width: 0; box-sizing: border-box; margin: 0 0 1em 0; padding: 0.9em 1.1em;
  border: 1px solid #d9dfe6; border-radius: 10px; background: #fff; }
.card_title { font-weight: 600; font-size: 1.05em; }
.card_hint { color: #5f6b7a; font-size: 0.9em; }
</style>
</head>
<body>
<?php if ($parts == 'all' || $count == 0): ?>
<div class='summary_total'><?php echo $total; ?></div>
<?php endif; ?>
<div class='summary_cards'>
<?php
if ($parts != 'ranking') {
  $this->load->view('publications/yearstats', array('publications' => $publications));
}
if ($parts != 'years' && $ranking['count'] > 0) {
  $this->load->view('publications/rankingstats', array('article_stats_count' => $ranking['count'],
    'article_stats_Q' => $ranking['Q'], 'article_stats_T' => $ranking['T']));
}
?>
</div>
</body>
</html>
