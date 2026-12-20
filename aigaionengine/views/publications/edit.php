<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); 
  $publicationfields  = getPublicationFieldArray($publication->pub_type);
  $customfieldkeys    = $this->customfields_db->getCustomFieldKeys('publication');
  $formAttributes = array('id' => "publication_{$publication->pub_id}_edit", 'onsubmit' => "submitPublicationForm('publication_{$publication->pub_id}_edit');");
  $userlogin          = getUserLogin();
  $user               = $this->user_db->getByID($userlogin->userID());

$this->load->helper('translation');

echo "<script language='javascript'>";
include_once(AIGAION_WEBCONTENT_DIR.'javascript/authorselection.js');
echo "</script>";

include_once('aigaionengine/helpers/my_userfields.php');

?>
<div class='publication'>
<script language="javascript">
    function monthFieldSwitch(simpleMonth) {
        if (simpleMonth)
        {
          document.getElementById('monthbox').outerHTML = '<div id="monthbox" name="monthbox"><?php echo str_replace("\"","\\\"",str_replace("\n","",form_dropdown('month', getMonthsInternalNoQuotes(), formatMonthBibtexForEdit($publication->month))."&nbsp;".$this->ajax->button_to_function(__("Special"),"monthFieldSwitch(false);")));?></div>';
        }
        else 
        {
          document.getElementById('monthbox').outerHTML = '<?php echo "<div id=\"monthbox\" name=\"monthbox\">".__('In the input field below, you can enter a month using bibtex codes containing things such as the default month abbreviations. Do not forget to use outer braces or quotes for literal strings.')." <br/> ".__('Examples').": <ul><li>aug</li><li>nov#{~1st}</li><li>{".__('Between January and May')."}</li></ul> <br/><span title=\"".__('optional field')."\">".str_replace("\"","\\\"",str_replace("\n","",form_input(array('name' => 'month','id' => 'month','size' => '90','alt' => __('optional'),'autocomplete' => 'off','class' => 'optional'),formatMonthBibtexForEdit($publication->month))."&nbsp;".$this->ajax->button_to_function(__("Simple"),"monthFieldSwitch(true);")))."</span></div>"; ?>';
        }
    }
</script>
  <div class='header'><?php
    switch ($edit_type) {
      case 'add':
        echo __('New Publication');
        break;
      case 'edit':
      default:
        echo __('Edit Publication');
        break;
    }
    ?>
    </div>
<?php
  $isAddForm = $edit_type=='add';
  if ($isAddForm) {
    // Prefill from a DOI, arXiv id or BibTeX entry (publications/prefill). Outside the main form, as forms cannot nest.
    echo form_open('publications/prefill', array('class' => 'startfrom'))."\n";
?>
  <label for='startfrom'><?php echo __('Start from a DOI, an arXiv id or a BibTeX entry'); ?></label>
  <div class='startfrom_row'>
    <textarea name='startfrom' id='startfrom' rows='<?php echo (strpos($startfrom, "\n") !== false) ? 6 : 1; ?>' spellcheck='false'
      placeholder='<?php echo e(__('For instance:').' 10.1109/LRA.2018.2852785, arXiv:1706.03762 '.__('or').' @article{...}'); ?>'><?php echo e($startfrom); ?></textarea>
    <button type='submit'><?php echo __('Fill in the form'); ?></button>
  </div>
  <div class='startfrom_help'><?php echo __('The metadata is fetched from Crossref, DataCite or arXiv. Nothing is saved until you press Add below.'); ?></div>
<?php
    echo form_close()."\n";
  }
  //open the edit form
  echo form_open('publications/commit', $formAttributes)."\n";
  echo "<div>\n";
  echo form_hidden('edit_type',   $edit_type)."\n";
  echo form_hidden('pub_id',      $publication->pub_id)."\n";
  echo form_hidden('user_id',     $publication->user_id)."\n";
  echo form_hidden('submit_type', 'submit')."\n";
  echo form_hidden('formname','publication')."\n";
  //form helper does not support ids, therefore by hand:
  echo "<input type='hidden' name='pubform_authors' id='pubform_authors' value=''/>\n";//into this field, the selectedauthors box will be parsed upon commit
  echo "<input type='hidden' name='pubform_editors' id='pubform_editors' value=''/>\n";//into this field, the selectededitors box will be parsed upon commit
  echo "</div>\n";
?>
<?php
    // The fields of every type are in the form, in sections; webcontent/javascript/pubform.js shows those of the
    // chosen type (data-classes: the class of the field for each type) and checks a few values while typing.
    $classesByType = array();
    foreach (array_keys(getPublicationTypes()) as $type) {
      foreach (getPublicationFieldArray($type) as $key => $class) {
        $classesByType[$key][$type] = $class;
      }
    }
    $capitalfields = getCapitalFieldArray();
    $fieldRows = array();
    foreach ($publicationfields as $key => $class):
      //fields that are hidden but non empty are shown nevertheless
      if (($class == 'hidden') && ($publication->$key != '')) {
        $class = 'nonstandard';
      }
      if ($key=='namekey') {
        $fieldCol = __('Key').' <span title="'.__('This is the bibtex `key` field, used to define sorting keys').'">(?)</span>'; //stored in the databse as namekey, it is actually the bibtex field 'key'
      } else if (in_array($key,$capitalfields)) {
        $fieldCol = utf8_strtoupper(translateField($key));
      } else {
        $fieldCol = translateField($key,true);
      }
      $fieldCol = "<label for='".$key."'>".$fieldCol."</label><span class='nonstandard_mark' title='".__('This field might not be used by BibTeX for this publication type')."'> (*)</span>";
      $valCol = "";
      if ($key == "month")
      {
        //note: the script must be placed outside the div. IE crashes on replacing the content of the div, when it includes the script, while the script is still running
        $valCol .= "
            <div id='monthbox' name='monthbox'>
            </div>
            <script language='javascript'>monthFieldSwitch(".(array_key_exists($publication->month, getMonthsInternal()) ? 'true' : 'false').");</script>
            ";
      }
      elseif ($key == "abstract")
      {
          $valCol .= form_textarea(array('name' => $key, 'id' => $key, 'cols' => '87', 'rows' => '4', 'alt' => $class,
                                         'autocomplete' => 'off', 'class' => $class), $publication->$key)."\n";
      }
      elseif ($key == "userfields" )
      {
          // 1st) The full raw content, filled in from the fields below on submit (getAllUserFields())
          $valCol .= form_textarea(array('name' => $key, 'id' => $key, 'cols' => '78', 'rows' => '3', 'alt' => $class,
                                         'autocomplete' => 'off', 'class' => $class), $publication->$key, ' style="display: none;" ')."\n";

          // 2nd) Split in fields like: "KEY=VALUE, KEY=VALUE", ...
          $userfields_map = my_parse_pub_userfields($publication);
          $valCol .="<table class='userfields_table'>\n";
          foreach($USERFIELDS_DEFINITIONS as $field_def)
          {
            $field_name = $field_def['name'];
            $field_value = array_key_exists($field_name, $userfields_map) ? $userfields_map[$field_name] : '';
            $valCol .= "<tr>".
                  "<td><label for='".$key.'_'.$field_name."'><code>".$field_name."</code></label></td>".
                  "<td>".form_input(array('name' => $key.'_'.$field_name, 'id' => $key.'_'.$field_name, 'size' => '30',
                                          'alt' => $field_name, 'autocomplete' => 'on', 'class' => $class), $field_value)."</td>".
                  "<td class='muted'>".$field_def['desc']."</td>".
                  "</tr>\n";
          }
          $valCol .="</table>\n";
      }
      else
      {
          $valCol .= form_input(array('name' => $key, 'id' => $key, 'size' => '90', 'alt' => $class,
                                      'autocomplete' => 'off', 'class' => $class), $publication->$key)."\n";
      }
      $fieldRows[$key] = "<tr class='field_row field_".$class."' data-field='".$key."' data-classes='".e(json_encode($classesByType[$key]))."'>
        <td valign='top' class='field_label'>".$fieldCol."</td>
        <td valign='top' class='field_value'>".$valCol."</td>
      </tr>
";
    endforeach;

    // The sections, and the fields in each one; fields not named here go to the last one
    $sections = array(
      'venue'   => array(__('Where it was published'), array('journal', 'booktitle', 'chapter', 'pages', 'volume', 'number', 'series',
                         'edition', 'publisher', 'organization', 'institution', 'school', 'howpublished', 'type', 'address',
                         'location', 'crossref')),
      'links'   => array(__('Identifiers and links'), array('doi', 'url', 'issn', 'isbn', 'namekey')),
      'content' => array(__('Abstract and note'), array('abstract', 'note')),
      'image'   => array(__('Image and journal ranking'), array('userfields')),
    );
    $placed = array('year', 'month');
    foreach ($sections as $section) {
      $placed = array_merge($placed, $section[1]);
    }
    $sections['venue'][1] = array_merge($sections['venue'][1], array_diff(array_keys($fieldRows), $placed));
    $sectionTitle = function ($title) {
      return "    <tr class='section_title'><td colspan='2'><h3>".$title."</h3></td></tr>\n";
    };
?>
  <table class='publication_edit_form' width='100%'>
    <tbody class='form_section' data-section='basics'>
    <tr>
      <td class='field_label'><label for='pub_type'><?php echo __('Type of publication');?></label></td>
      <td><?php echo form_dropdown('pub_type', getPublicationTypes(), $publication->pub_type, "id='pub_type'"); ?></td>
    </tr>
    <tr>
      <td class='field_label'><label for='status'><?php echo __('Publication status');?></label></td>
      <td><?php echo form_dropdown('status', getPublicationStatusTypes(), $publication->status, "id='status'"); ?></td>
    </tr>
    <tr class='field_row field_required'>
      <td class='field_label'><label for='title'><?php echo __('Title');?></label></td>
      <td class='field_value'><?php echo form_input(array('name' => 'title',
                                      'id'   => 'title',
                                      'size' => '90',
                                      'class'=> 'required'), $publication->title); ?></td>
    </tr>
<?php
    echo $fieldRows['year'].$fieldRows['month'];
?>
    <tr>
      <td class='field_label'><label for='bibtex_id'><?php echo __('Citation');?></label></td>
      <td><?php echo form_input(array('name' => 'bibtex_id', 'id' => 'bibtex_id', 'size' => '90'), $publication->bibtex_id); ?></td>
    </tr>
    </tbody>
    <tbody class='form_section' data-section='authors'>
<?php echo $sectionTitle(__('Authors and editors')); ?>
    <tr>
        <td colspan='2'>
    	<table width='100%'>
			<tr>
				<td  width='55%' valign='top'>
					<table width='100%'>
						<tr><td width='80%' align='left'><?php echo __('Authors');?></td>
							<td width='20%'></td></tr>
						<tr><td align='right'>
							<select name='selectedauthors' id='selectedauthors' style='width:100%;' size='5'>
<?php
                                if (is_array($publication->authors))
                                {
                                  foreach ($publication->authors as $j => $author)
                                  {
                                    // New names (not stored yet) have a text form value, see author_db->formValue()
                                    echo "<option value='".e($this->author_db->formValue($author))."' data-key='authors_".intval($j)."'>"
                                      .e($author->getName('vlf').($author->author_id ? '' : ' ('.__('new').')'))."</option>\n";
                            	  }
                            	}
?>
							</select>
						</td>
						<td align='center'>
<?php
                            echo '['.$this->ajax->link_to_function('&lt;&lt;&nbsp;'.__('add'),'AddAuthor();').']<br/>';
                            echo '['.$this->ajax->link_to_function(__('rem').'&nbsp;&gt;&gt;','RemoveAuthor();').']<br/>';
?>
                        </td>
                        </tr>
						<tr><td align='right'>
<?php
                            echo '['.$this->ajax->link_to_function(__('up'),'AuthorUp();').']';
                            echo '['.$this->ajax->link_to_function(__('down'),'AuthorDown();').']';
?>
						</td><td></td></tr>
						<tr><td align='left'><?php echo __('Editors');?></td><td></td></tr>
						<tr>
						<td align='right'>
							<select name='selectededitors' id='selectededitors' style='width: 100%;' size='5'>
<?php
                                if (is_array($publication->editors))
                                {
                                  foreach ($publication->editors as $j => $editor)
                                  {
                                    // New names (not stored yet) have a text form value, see author_db->formValue()
                                    echo "<option value='".e($this->author_db->formValue($editor))."' data-key='editors_".intval($j)."'>"
                                      .e($editor->getName('vlf').($editor->author_id ? '' : ' ('.__('new').')'))."</option>\n";
                            	  }
                            	}
?>
							</select></td>
						<td align='center'>
<?php
                            echo '['.$this->ajax->link_to_function('&lt;&lt;&nbsp;'.__('add'),'AddEditor();').']<br/>';
                            echo '['.$this->ajax->link_to_function(__('rem').'&nbsp;&gt;&gt;','RemoveEditor();').']<br/>';
?>
                        </td>
					    </tr>
						<tr><td align='right'>
<?php
                            echo '['.$this->ajax->link_to_function(__('up'),'EditorUp();').']';
                            echo '['.$this->ajax->link_to_function(__('down'),'EditorDown();').']';
?>
						</td><td></td></tr>
					</table>
				</td>
				<td width='45%' valign='top'>
					<table width='100%'>
						<tr><td align='center'><div id='addnewauthorbutton'>[<a href="#" onclick="AddNewAuthor(); return false;"><?php echo __('Create as new name');?></a>]</div></td></tr>
						<tr><td><div id='newauthorpanel' style='display: none; border: 1px solid #ccc; padding: 4px; margin-bottom: 4px;'>
							<?php // No name attributes: these fields are not part of the publication ?>
							<table>
							<tr><td><?php echo __('First name(s)');?>:</td><td><input type='text' id='newauthorfirst' size='22' onkeydown="if (event.key == 'Enter') { CreateNewAuthor(); return false; }"/></td></tr>
							<tr><td><?php echo __('Last name(s)');?>:</td><td><input type='text' id='newauthorlast' size='22' onkeydown="if (event.key == 'Enter') { CreateNewAuthor(); return false; }"/></td></tr>
							</table>
							<input type='hidden' id='newauthorjr'/>
							<div id='newauthorsimilar'></div>
							[<a href='#' id='newauthorcreate' onclick='CreateNewAuthor(); return false;'><?php echo __('create');?></a>]
							[<a href='#' onclick="document.getElementById('newauthorpanel').style.display = 'none'; return false;"><?php echo __('cancel');?></a>]
						</div></td></tr>
						<tr><td><?php echo __('Search');?>: <input title=<?php echo "'".__('Type any part of the name: surnames, first names or initials, with or without accents')."'";?> type='text' onkeyup='AuthorSearch();' name='authorinputtext' id='authorinputtext' size='31'></td></tr>
						<tr><td><select style='width:22em;' size='12' name='authorinputselect' id='authorinputselect'></select></td></tr>
						<tr><td align='right'></td></tr>
					</table>
				</td>
				
			</tr>
		</table>
<?php
    if (!empty($writerhints)) {
      $this->load->view('publications/writerhints', array('writerhints' => $writerhints));
    }
?>
	    <script language='JavaScript'>Init();</script>
	    </td>
    </tr>
    </tbody>
<?php
    foreach ($sections as $name => $section) {
      echo "    <tbody class='form_section' data-section='".$name."'>\n".$sectionTitle($section[0]);
      foreach ($section[1] as $key) {
        if (isset($fieldRows[$key])) {
          echo $fieldRows[$key];
        }
      }
      echo "    </tbody>\n";
    }

    $keywords = $publication->getKeywords();
    if (is_array($keywords))
    {
      $keyword_string = "";
      foreach ($keywords as $keyword)
      {
        $keyword_string .= $keyword->keyword.", ";
      }
      $keywords = substr($keyword_string, 0, -2);
    }
    else
      $keywords = "";
?>
    <tbody class='form_section' data-section='more'>
<?php echo $sectionTitle(__('Keywords and more')); ?>
    <tr>
      <td valign='top' class='field_label'><label for='keywords'><?php echo __('Keywords');?></label></td>
      <td valign='top'><?php echo form_input(array('name' => 'keywords', 'id' => 'keywords', 'size' => '90', 'alt' => 'optional', 'autocomplete' => 'off', 'class' => 'optional'), $keywords);?>
        <div class='muted'><?php echo __('Separated by commas.'); ?></div></td>
    </tr>
<?php
    //the custom fields
    $customFields = $publication->getCustomFields();
    foreach ($customfieldkeys as $field_id => $field_name) {
      $value = array_key_exists($field_id, $customFields) ? $customFields[$field_id]['value'] : '';
?>
    <tr>
      <td class='field_label'><label for='CUSTOM_FIELD_<?php echo $field_id; ?>'><?php echo $field_name; ?></label></td>
      <td><?php echo form_input(array('name' => 'CUSTOM_FIELD_'.$field_id, 'id' => 'CUSTOM_FIELD_'.$field_id, 'size' => '90'), $value); ?></td>
    </tr>
<?php
    }
?>
    <tr>
      <td></td>
      <td><label class='showall'><input type='checkbox' id='showallfields' /> <?php echo __('Show also the fields that BibTeX does not use for this type'); ?></label></td>
    </tr>
    </tbody>
  </table>
<?php
     

if ($edit_type=='edit') {
  echo $this->ajax->button_to_function(__('Change'),"submitPublicationForm('publication_".$publication->pub_id."_edit');")."\n";
} else {
  echo $this->ajax->button_to_function(__('Add'),"submitPublicationForm('publication_".$publication->pub_id."_edit');")."\n";
}
  echo form_close()."\n";

if ($edit_type=='edit') {
  echo form_open('publications/show/'.$publication->pub_id);
} else {
  echo form_open('');
}
  echo form_submit('cancel', __('Cancel'));
  echo form_close()."\n";

?>
</div>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/pubform.js'); ?>" defer
  data-text='<?php echo e(json_encode(array('title' => __('The title is needed.'), 'required' => __('This field is needed for this type.'),
    'year' => __('The year should have four digits.'), 'pages' => __('Pages are written like 12--34.'),
    'doi' => __('A DOI looks like 10.1234/abcd.')))); ?>'></script>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/fieldsuggest.js'); ?>" defer
  data-url='<?php echo e(site_url('publications/fieldvalues')); ?>'
  data-text='<?php echo e(json_encode(array('usually' => __('Usually written:'), 'one' => __('1 publication'), 'times' => __('%d publications')))); ?>'></script>
<script type="text/javascript" src="<?php echo webcontent_url('javascript/rankinghelper.js'); ?>" defer
  data-url='<?php echo e(site_url('publications/rankingfor')); ?>'
  data-text='<?php echo e(json_encode(array('none' => __('No journal ranking yet.'), 'invalid' => __('The position must be between 1 and the number of journals.'),
    'position' => __('position %d of %d'), 'incat' => __('in %s'), 'found' => __('Another article of this journal and year has the ranking'),
    'foundother' => __('Another article of this journal, from %s, has the ranking'), 'copy' => __('Copy it')))); ?>'></script>
