<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); 
$userlogin = getUserLogin();
$this->load->helper('utf8');
// A URL may have been stored with the scheme twice ("http://https://...")
$authorUrl = ($author->url != '') ? preg_replace('#^https?://(?=https?://)#i', '', prep_url(trim($author->url))) : '';
$summary = $this->author_db->publicationSummaries(array($author->author_id));
$this->load->helper('authorphoto');
$CI = &get_instance();
$CI->load->library('researchgroup_db');
$researchgroups = $CI->researchgroup_db->getForAuthor($author->author_id);
$CI->load->library('authorprofile_db');
$profile = $CI->authorprofile_db->get($author->author_id);
$canEdit = $userlogin->hasRights('publication_edit');
?>
<div class='author'>
  <div class='profile'>
    <?php echo author_avatar($author); ?>
    <div class='profile_main'>
      <h1 class='header profile_name'><?php echo $author->getName() ?></h1>
      <div class='profile_meta'>
<?php
      $meta = array();
      if (trim($author->institute) != '') {
        $meta[] = e($author->institute);
      }
      if (trim($author->email) != '') {
        $meta[] = "<a href='mailto:".e($author->email)."'>".e($author->email)."</a>";
      }
      if ($authorUrl != '') {
        $shown = preg_replace('#^https?://(www\.)?#i', '', $authorUrl);
        if (utf8_strlen($shown) > 40) {
          $shown = utf8_substr($shown, 0, 38).'...';
        }
        $meta[] = "<a href='".e($authorUrl)."' class='open_extern' title='".e($authorUrl)."'>".e($shown)."</a>";
      }
      echo implode(" <span class='sep'>&middot;</span> ", $meta);
?>
      </div>
<?php
      $ids = array();
      if ($profile->orcid != '') {
        $ids[] = "<a class='id_link orcid open_extern' href='https://orcid.org/".e($profile->orcid)."' title='ORCID ".e($profile->orcid)."'><span class='id_icon'>iD</span>ORCID</a>";
      }
      if ($profile->scholar != '') {
        $ids[] = "<a class='id_link scholar open_extern' href='https://scholar.google.com/citations?user=".e($profile->scholar)."'><span class='id_icon'>G</span>Google Scholar</a>";
      }
      if ($profile->openalex != '') {
        $openalex = Authorprofile_db::openalexIds($profile);
        $ids[] = "<a class='id_link openalex open_extern' href='https://openalex.org/".e($openalex[0])."'><span class='id_icon'>OA</span>OpenAlex</a>";
      }
      if ($ids) {
        echo "      <div class='profile_ids'>".implode(' ', $ids)."</div>\n";
      }
?>
      <div class='profile_stats'><?php echo e($summary[$author->author_id]); ?>
        <span class='sep'>&middot;</span> <span class='muted'><?php echo __('Indexed as').': '.e($author->getName('lvf')); ?></span></div>
<?php if ($researchgroups): ?>
      <div class='profile_meta'><?php echo __('Research groups').': ';
        echo implode(', ', array_map(function ($g) { return anchor('researchgroups/show/'.$g->group_id, e($g->name)); }, $researchgroups)); ?></div>
<?php endif; ?>
<?php
    $customfields = $author->getCustomFields();
    if (is_array($customfields) && count($customfields) > 0)
    {
      echo "      <div class='profile_meta'>";
      $parts = array();
      foreach ($customfields as $customfield)
      {
        $parts[] = $customfield['fieldname'].': '.$customfield['value'];
      }
      echo implode(" <span class='sep'>&middot;</span> ", $parts);
      echo "</div>\n";
    }
?>
    </div>
    <div class='profile_actions'>
<?php
if ($userlogin->hasRights('publication_edit'))
{
  echo anchor('authors/edit/'.$author->author_id, __('edit'), array('title' => __('Edit this author'), 'class' => 'button secondary'))."\n";
  if ( (getConfigurationSetting('USE_AUTHOR_SYNONYMS') == 'TRUE') && $author->synonym_of == '0')
  {
    echo anchor('authors/addsynonym/'.$author->author_id, __('add synonym'), array('title' => __('Add synonym for this author'), 'class' => 'button secondary'))."\n";
  }
  echo anchor('authors/delete/'.$author->author_id, __('delete'), array('title' => __('Delete this author'), 'class' => 'button secondary danger'))."\n";
  if ($profile->orcid != '' || $profile->openalex != '') {
    echo form_open('import/works', array('class' => 'inline_form'))."<input type='hidden' name='author_id' value='".intval($author->author_id)."' />"
      ."<button type='submit' class='secondary' title='".e(__('Find the publications of this author in OpenAlex'))."'>".__('Import publications')."</button></form>\n";
  }
}
if ($userlogin->hasRights('bookmarklist')) {
  echo anchor('bookmarklist/addauthor/'.$author->author_id, __('BookmarkAll'), array('class' => 'button secondary'))."\n";
  echo anchor('bookmarklist/removeauthor/'.$author->author_id, __('UnBookmarkAll'), array('class' => 'button secondary'))."\n";
}
?>
    </div>
  </div>
<?php if ($canEdit && getConfigurationSetting('SERVER_NOT_WRITABLE') != 'TRUE'): ?>
  <details class='photobox'>
    <summary><?php echo authorphoto_src($author->author_id) != '' ? __('Change the photo') : __('Add a photo'); ?></summary>
    <?php echo form_open_multipart('authors/photo', array('id' => 'authorphoto_form')); ?>
      <input type='hidden' name='author_id' value='<?php echo intval($author->author_id); ?>' />
      <label><?php echo __('Image file'); ?> <input type='file' name='photo' accept='image/*' /></label>
      <label><?php echo __('or its address'); ?> <input type='url' name='photo_url' size='40' placeholder='https://...' /></label>
      <button type='submit' name='photo_action' value='set'><?php echo __('Use this image'); ?></button>
<?php if ($profile->scholar != ''): ?>
      <button type='submit' name='photo_action' value='scholar' class='secondary'><?php echo __('Take it from Google Scholar'); ?></button>
<?php endif; ?>
<?php if (authorphoto_src($author->author_id) != ''): ?>
      <button type='submit' name='photo_action' value='remove' class='secondary danger'><?php echo __('Remove the photo'); ?></button>
<?php endif; ?>
      <p class='muted'><?php echo __('It is cropped to a square, a bit above the center, and shown wherever the author appears.'); ?></p>
    </form>
  </details>
<?php endif; ?>
<?php
    if (getConfigurationSetting('USE_AUTHOR_SYNONYMS') == 'TRUE')
    {
      //check if this is a synonym of another author
      if ($author->synonym_of != '0') {
        echo "<div class='message'>".__('This author entry is a synonym of another author entry.').' '.sprintf(__('Click %s to go to the main entry to see any additional publications of this author'), anchor('authors/show/'.$author->synonym_of, "here", array('title' => __('Click to show details'))))."</div>\n";
      }
      else {
        $synonyms = $author->getSynonyms();
        if (count($synonyms) > 0)
        {
          echo "<div class='message'>".__('This author is also known under the following synonyms').":<br/>\n<ul>";
          foreach ($synonyms as $synonym)
          {
            echo "<li>".anchor('authors/show/'.$synonym->author_id, $synonym->getName(), array('title' => __('Click to show details')));
            if ($synonym->institute != '')
              echo ", ".$synonym->institute;
            echo ' ['.anchor('authors/merge/'.$author->author_id.'/'.$synonym->author_id, 'merge', array('title' => __('Click to merge')))."]".'&nbsp;['.anchor('authors/setprimary/'.$synonym->author_id, 'set as primary', array('title' => __('Click to set this one as primary')))."]</li>\n";
          }
          echo "</ul>\n";
          echo ' ('.__('All publications of this author under all names are included in the publication list below').')';
          echo "</div>\n";
        }       
      }
    }
if ($userlogin->hasRights("publication_edit")) {
    
    $similar = $author->getSimilarAuthors();
    if (count($similar)>0) {
        echo "<div class='message'>".__('Found authors with very similar names. You can choose to merge the following authors with this author by clicking on the merge link.')."<br/>\n";
        foreach ($similar as $simauth) {
            echo anchor('authors/show/'.$simauth->author_id, $simauth->getName(), array('title' => __('Click to show details')))."\n";
		    echo '('.anchor('authors/merge/'.$author->author_id.'/'.$simauth->author_id, 'merge', array('title' => __('Click to merge'))).")<br/>\n";
		}
		echo "</div>\n";
    }
}
?>
</div>
<?php
$keywords = $author->getKeywords();
if (sizeof($keywords) > 0)
{
  echo "<details id='tagcloud' class='card'>\n";
  echo "<summary><span class='card_title'>".__('Keywords')."</span> <span class='card_hint'>".sizeof($keywords)."</span></summary>\n";
  $keywordContent['keywordList'] = $keywords;
  $keywordContent['isCloud'] = true;
  echo $this->load->view('keywords/list_items', $keywordContent, true);
  echo "</details>\n"; //tagcloud
}
?>
