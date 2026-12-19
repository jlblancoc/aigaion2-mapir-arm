<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* One author or editor in the import review. Parameters: $kind ('author' or 'editor'), $i and $j (the numbers
   of the publication and of the person), $person (as imported) and $similar (ids of the known authors that are
   likely the same person, from author_db->review()).
   Posts <kind>_<i>_<j>_alternative: the author_id to use, or -1 for a new author with the name parts
   <kind>_<i>_<j>_inputfirst, _inputvon, _inputlast and _inputjr. */
$this->load->helper('author_match');
$prefix = $kind.'_'.$i.'_'.$j;
echo form_hidden($prefix.'_inputvon', $person->von);
echo form_hidden($prefix.'_inputjr', $person->jr);
$exact = $this->author_db->getByExactName($person->firstname, $person->von, $person->surname, $person->jr);
if ($exact != null) {
  // Already known by exactly this name: nothing to review
  echo form_hidden($prefix.'_inputfirst', $person->firstname);
  echo form_hidden($prefix.'_inputlast', $person->surname);
  echo form_hidden($prefix.'_alternative', $exact->author_id);
  return;
}

$known = array();
$scores = array();
foreach ($similar as $author_id) {
  $other = $this->author_db->getByID($author_id);
  if ($other != null) {
    $known[$author_id] = $other;
    $scores[$author_id] = author_match_score($person, $other);
  }
}
arsort($scores);
$ids = array_keys($scores);
// The best match is chosen when it shares the surnames, its first names fit, and no other one is as good
$chosen = -1;
if ($ids && $scores[$ids[0]] >= 80 && (count($ids) == 1 || $scores[$ids[1]] < $scores[$ids[0]])) {
  $chosen = $ids[0];
}
$info = $this->author_db->publicationSummaries($ids);
$label = ($kind == 'author') ? __('Author "%s", not yet in the database:') : __('Editor "%s", not yet in the database:');
?>
<div class='import_person' style='margin: 4px 0;'>
  <?php echo sprintf($label, e($person->getName('vlf'))); ?><br/>
<?php foreach ($ids as $author_id): ?>
  <label><?php echo form_radio(array('name' => $prefix.'_alternative', 'value' => $author_id, 'checked' => ($chosen == $author_id)))
    .' '.e($known[$author_id]->getName('vlf')).' ['.e($info[$author_id]).'] ('.e($this->author_db->matchReason($scores[$author_id])).')'; ?></label><br/>
<?php endforeach; ?>
<?php if ($ids): ?>
  <label><?php echo form_radio(array('name' => $prefix.'_alternative', 'value' => '-1', 'checked' => ($chosen == -1))).' '.__('new author').':'; ?></label>
<?php else: ?>
  <?php echo form_hidden($prefix.'_alternative', -1).__('new author').':'; ?>
<?php endif; ?>
  <?php echo __('First name(s)').' '.form_input(array('name' => $prefix.'_inputfirst', 'size' => '20'), $person->firstname)
    .' '.__('Last name(s)').' '.form_input(array('name' => $prefix.'_inputlast', 'size' => '24'), $person->surname); ?>
</div>
