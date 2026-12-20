<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?><?php
$publicationFields  = getFullFieldArray();
$importCount        = count($publications);
$formAttributes     = array('ID' => 'import_review');
echo form_open('import/commit',   $formAttributes)."\n";
echo form_hidden('import_count',  $importCount)."\n";
echo form_hidden('formname','import');
$mark = '';
if ($markasread) $mark = 'markasread'; //commit controller expects not a boolean, but the value 'markasread'
echo form_hidden('markasread',  $mark)."\n";
$b_even = true;

echo "<div class='publication'>\n";
echo "  <div class='header'>".__('Review publications')."</div>\n";

for ($i = 0; $i < $importCount; $i++)
{

  $b_even = !$b_even;
  if ($b_even)
  $even = 'even';
  else
  $even = 'odd';

    echo "<div class='publication_summary ".$even."' id='publicationsummary".$i."'>\n";
    echo "<table width='100%'>\n";
    //open the edit form
    echo form_hidden('pub_type_'.$i,    $publications[$i]->pub_type)."\n";
    //bibtex_id

    ?>
    <tr>
      <td colspan = 2><?php
        echo form_checkbox(array('name' => 'do_import_'.$i, 'id' => 'import_'.$i, 'value'=>'CHECKED', 'checked' => TRUE));
        echo __('Import:')." <b>".$publications[$i]->title."</b>\n"; 
        
        if ($reviews[$i]['title'] != null)
          echo "<div class='errormessage'>".$reviews[$i]['title']."</div>\n";
        ?>
        </td>
    </tr>
    <?php
    if ($reviews[$i]['bibtex_id'] != null)
    {
    ?>
    <tr>
      <td colspan = 2><div class='errormessage'><?php echo $reviews[$i]['bibtex_id'] ?></div></td>
    </tr>
    <?php
    }
    ?>
    <tr>
      <td style='width:2em;'></td>
      <td><?php echo __('Citation')." ".form_input(array('name' => 'bibtex_id_'.$i, 'id' => 'bibtex_id_'.$i, 'size' => '45'), $publications[$i]->bibtex_id); ?></td>
    </tr>
    <?php

    // Authors and editors: one known by exactly that name is used; the others are reviewed, with the known
    // authors that are likely the same person and the parts of the new name
    foreach (array('author', 'editor') as $kind)
    {
      $persons = is_array($publications[$i]->{$kind.'s'}) ? array_values($publications[$i]->{$kind.'s'}) : array();
      echo form_hidden($kind.'count_'.$i, count($persons));
      $similar = ($reviews[$i][$kind.'s'] != null) ? $reviews[$i][$kind.'s'][1] : array();
      if (!$persons) {
        continue;
      }
      echo "<tr><td></td><td>\n";
      foreach ($persons as $j => $person) {
        echo $this->load->view('import/review_person', array('kind' => $kind, 'i' => $i, 'j' => $j, 'person' => $person,
                                                             'similar' => isset($similar[$j]) ? $similar[$j] : array()), true);
      }
      echo "</td></tr>\n";
    }

    if ($reviews[$i]['keywords'] != null)
    {
      $keywords = $publications[$i]->keywords;
      $keyword_string = "";
      if (is_array($keywords))
      foreach ($keywords as $keyword)
      {
        $keyword_string .= $keyword->keyword.", ";
      }
      $keywords = $keyword_string;

      ?>
      <tr>
        <td colspan = 2><div class='errormessage'><?php echo $reviews[$i]['keywords'] ?></div></td>
      </tr>
      <tr>
        <td valign='top'><?php echo __('Keywords')?>:</td>
        <td valign='top'>
          <?php
          // The stored keywords are suggested while typing (webcontent/javascript/fieldsuggest.js)
          echo form_input(array('name' => 'keywords_'.$i, 'id' => 'keywords_'.$i, 'size' => '45', 'alt' => 'keywords', 'autocomplete' => 'off', 'data-suggest' => 'keywords'), $keywords);
          ?>
        </td>
      </tr>
    <?php
    }
    foreach ($publicationFields as $field)
    {
      if ($field =="month")
      {
        echo form_hidden($field."_".$i,     formatMonthBibtexForEdit($publications[$i]->$field))."\n";
      } else if ($field != "keywords") {
        echo form_hidden($field."_".$i,     $publications[$i]->$field)."\n";
      }
      else if ($reviews[$i]['keywords'] == null)
      {
        if (is_array($publications[$i]->keywords))
        {
          $keywords = $publications[$i]->keywords;
          $keyword_string = "";
          foreach ($keywords as $keyword)
          {
            $keyword_string .= $keyword->keyword.", ";
          }
          $keywords = substr($keyword_string, 0, -2);
          echo form_hidden('keywords_'.$i, $keywords)."\n";
        }
        else
        echo form_hidden('keywords_'.$i, $publications[$i]->keywords)."\n";
      }
    }
    echo form_hidden("actualyear_".$i,     $publications[$i]->actualyear)."\n"; //don't forget to remember this one... as during import, actualyear is determined in parser_import.php
    echo form_hidden("old_bibtex_id_".$i,     $publications[$i]->bibtex_id)."\n"; //don't forget to remember this one... when the bibtexID is changed in the edit box, we need to know whether we should change any crossrefs (later on in controller import.php#commit() )

    ?>
  </table>
  </div>
  <?php

} //end for each publication

echo form_submit('publication_submit', __('Import'))."\n";
echo form_close()."\n";
?>
</div>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/fieldsuggest.js'); ?>" defer
  data-url='<?php echo e(site_url('publications/fieldvalues')); ?>'
  data-text='<?php echo e(json_encode(array('usually' => __('Usually written:'), 'one' => __('1 publication'), 'times' => __('%d publications')))); ?>'></script>
