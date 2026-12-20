<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Import from OpenAlex: the search form and, after a search, the works found with what is already stored
   (controllers/import.php, works()). Parameters: $author (or null), $source, $from_year, $works (null before
   a search), $statuses (openalex_classify()). */
$labels = array(
  'new'      => __('New'),
  'stored'   => __('Already stored'),
  'similar'  => __('Possibly stored'),
  'repeated' => __('Repeated in the list'),
  'other'    => __('Not a publication'),
);
?>
<div class='import_works'>
  <h1 class='header'><?php echo __('Import from OpenAlex or ORCID'); ?></h1>
  <p class='muted'><?php echo __('Finds the publications of an author in OpenAlex, an open catalog of scholarly works that also knows ORCID iDs, and shows which of them are already stored. The chosen ones go through the usual import review, where their authors are matched with the stored ones.'); ?></p>
  <?php echo form_open('import/works', array('class' => 'works_search')); ?>
<?php if ($author != null): ?>
    <input type='hidden' name='author_id' value='<?php echo intval($author->author_id); ?>' />
    <span><?php echo __('Author').': '.anchor('authors/show/'.$author->author_id, e($author->getName())); ?></span>
<?php else: ?>
    <label><?php echo __('ORCID iD or OpenAlex author'); ?> <input type='text' name='source' size='34' value='<?php echo e($source); ?>' placeholder='0000-0002-1825-0097' required /></label>
<?php endif; ?>
    <label><?php echo __('From year'); ?> <input type='number' name='from_year' min='1900' max='2200' value='<?php echo e($from_year); ?>' /></label>
    <button type='submit'><?php echo __('Find publications'); ?></button>
  </form>
<?php if ($works !== null):
  $counts = array_count_values(array_map(function ($s) { return $s['status']; }, $statuses));
  // Newest first for reading; the order of $works put published versions before preprints
  $order = array_keys($works);
  usort($order, function ($a, $b) use ($works) {
    return (intval($works[$b]['publication_year']) - intval($works[$a]['publication_year'])) ?: ($a - $b);
  });
?>
  <div class='works_summary'>
    <?php echo sprintf(__('%d works found'), count($works)); ?>:
<?php foreach ($labels as $status => $label): if (!empty($counts[$status])): ?>
    <span class='work_status status_<?php echo $status; ?>'><?php echo $label.' '.$counts[$status]; ?></span>
<?php endif; endforeach; ?>
  </div>
<?php if ($works): ?>
  <?php echo form_open('import/worksreview', array('id' => 'works_form')); ?>
    <div class='works_tools'>
      <?php echo __('Select'); ?>:
      <button type='button' class='secondary' data-select='new'><?php echo __('the new ones'); ?></button>
      <button type='button' class='secondary' data-select='all'><?php echo __('all'); ?></button>
      <button type='button' class='secondary' data-select='none'><?php echo __('none'); ?></button>
      <span class='works_count'></span>
      <button type='submit'><?php echo __('Review the selected ones'); ?></button>
    </div>
    <table class='works_table'>
      <thead><tr><th></th><th><?php echo __('Year'); ?></th><th><?php echo __('Publication'); ?></th><th><?php echo __('Status'); ?></th></tr></thead>
      <tbody>
<?php foreach ($order as $i):
    $work = $works[$i];
    $status = $statuses[$i];
    $id = openalex_short_id($work['id']);
    $doi = openalex_doi($work);
    list($venue, $publisher) = openalex_venue($work);
    $type = openalex_pub_type($work);
    $authors = array_map(function ($a) { return openalex_text($a['author']['display_name']); }, $work['authorships']);
    if (count($authors) > 6) {
      $authors = array_merge(array_slice($authors, 0, 5), array(sprintf(__('and %d more'), count($authors) - 5)));
    }
?>
        <tr class='work status_<?php echo $status['status']; ?>' data-status='<?php echo $status['status']; ?>'>
          <td><input type='checkbox' name='work[]' value='<?php echo e($id); ?>' aria-label='<?php echo e(__('Import')); ?>' <?php if ($status['status'] == 'new') echo 'checked'; ?> /></td>
          <td><?php echo intval($work['publication_year']); ?></td>
          <td>
            <a class='open_extern work_title' href='<?php echo e($doi != '' ? 'https://doi.org/'.$doi : $work['id']); ?>'><?php echo e(openalex_text($work['display_name'])); ?></a>
            <div class='muted'><?php echo e(implode(', ', $authors)); ?></div>
            <div class='muted'><?php echo e(($type != '' ? $type : $work['type']).($venue != '' ? ' · '.$venue : '')); ?></div>
          </td>
          <td><span class='work_status status_<?php echo $status['status']; ?>'><?php echo $labels[$status['status']]; ?></span>
<?php if ($status['pub_id']): ?>
            <?php echo anchor('publications/show/'.$status['pub_id'], '#'.$status['pub_id']); ?>
<?php endif; ?>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </form>
<?php endif; ?>
<?php endif; ?>
</div>
