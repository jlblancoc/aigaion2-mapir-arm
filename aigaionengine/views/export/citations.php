<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The publications of a list as formatted references (OSBib), numbered, on a page of their own: to copy
   into a word processor, or to download as RTF. Posted from the export menu of the lists to
   export/selected/citations. Parameters: $nonxrefs, $xrefs, $header, $style, $styles, $pub_ids, $list_title. */
$this->load->helper('export');
$this->load->helper('osbib');
$bibformat = new BIBFORMAT(APPPATH.'include/OSBib/format/', TRUE);
$entries = array();
foreach (array($nonxrefs, $xrefs) as $map) {
    foreach ($map as $publication) {
        @set_time_limit(5);  // Restarts the limit for each entry, as long lists take a while
        $entries[] = getOSBibFormattingForPublication($publication, $bibformat, $style, 'html');
    }
}
$hidden = "<input type='hidden' name='pub_ids' value='".e($pub_ids)."' />"
         ."<input type='hidden' name='list_title' value='".e($list_title)."' />";
$text = array('copied' => __('Copied: paste it into your document.'), 'failed' => __('Select the list and copy it with Ctrl+C.'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo e($header); ?></title>
<style>
body { margin: 0; padding: 1.5em; color: #1f2933; background: #e9edf2;
  font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
.toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.6em 1em; max-width: 60em; margin: 0 auto 1em auto; }
.toolbar form { display: flex; align-items: center; gap: 0.5em; margin: 0; }
.toolbar select, .toolbar button { font: inherit; padding: 0.35em 0.7em; border-radius: 6px; border: 1px solid #c3ccd6; background: #fff; }
.toolbar button { cursor: pointer; }
.toolbar button.primary { background: #1b6896; border-color: #1b6896; color: #fff; }
.toolbar .status { color: #2e7d32; }
.page { max-width: 60em; margin: 0 auto; padding: 1.5em 2em; background: #fff; border-radius: 10px;
  box-shadow: 0 1px 3px rgba(16, 24, 40, 0.10); }
h1 { font-size: 1.3em; margin: 0 0 0.2em 0; }
.count { color: #5f6b7a; margin: 0 0 1em 0; }
#citations { font-family: "Times New Roman", Times, serif; font-size: 12pt; padding-left: 2.2em; }
#citations li { margin-bottom: 0.5em; }
@media print { body { background: #fff; padding: 0; } .toolbar { display: none; } .page { box-shadow: none; padding: 0; } }
</style>
</head>
<body>
<div class="toolbar">
  <button type="button" class="primary" id="copy_citations" data-text='<?php echo e(json_encode($text)); ?>'><?php echo __('Copy the list'); ?></button>
  <form method="post" action="<?php echo site_url('export/selected/citations'); ?>">
    <?php echo $hidden; ?>
    <label><?php echo __('Style'); ?>
      <select name="style" onchange="this.form.submit();">
<?php foreach ($styles as $key => $description): ?>
        <option value="<?php echo e($key); ?>" title="<?php echo e($description); ?>"<?php if ($key == $style) echo ' selected'; ?>><?php echo e(export_style_label($key, $description)); ?></option>
<?php endforeach; ?>
      </select></label>
    <noscript><button type="submit"><?php echo __('Apply'); ?></button></noscript>
  </form>
  <form method="post" action="<?php echo site_url('export/selected/formatted'); ?>">
    <?php echo $hidden; ?>
    <input type="hidden" name="style" value="<?php echo e($style); ?>" />
    <input type="hidden" name="format" value="rtf" />
    <button type="submit"><?php echo __('Download for Word (RTF)'); ?></button>
  </form>
  <span class="status" id="copy_status" aria-live="polite"></span>
</div>
<div class="page">
  <h1><?php echo e($header); ?></h1>
  <p class="count"><?php echo sprintf(__('%d publications'), count($entries)); ?></p>
  <ol id="citations">
<?php foreach ($entries as $entry): ?>
    <li><?php echo $entry; ?></li>
<?php endforeach; ?>
  </ol>
</div>
<script>
// Copies the list as rich text, so that a word processor keeps the numbering and the italics
document.getElementById('copy_citations').addEventListener('click', function () {
  var text = JSON.parse(this.getAttribute('data-text'));
  var list = document.getElementById('citations');
  var status = document.getElementById('copy_status');
  var selection = window.getSelection();
  var range = document.createRange();
  range.selectNode(list);
  selection.removeAllRanges();
  selection.addRange(range);
  var ok = false;
  try {
    ok = document.execCommand('copy');
  } catch (e) {
    ok = false;
  }
  status.textContent = ok ? text.copied : text.failed;
  if (ok) {
    selection.removeAllRanges();
  }
});
</script>
</body>
</html>
