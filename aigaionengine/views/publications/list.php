<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); 
include_once('aigaionengine/helpers/my_userfields.php');  // JLBC

//required parameters:
//$publications[] - array with publication objects
//
//optional parameters
//$order - Element for sub header content, defaults to 'year'
//$noBookmarkList - bool, show no bookmarking icons
//$noNotes - bool, show no notes
//


//first we get all necessary values required for displaying
  $userlogin  = getUserLogin();

  //Switch off the bookmarklist buttons by passing the parameter $noBookmarkList=True to this view, else default from rights
  if (isset($noBookmarkList) && ($noBookmarkList == true))
    $useBookmarkList = false;
  else
    $useBookmarkList = $userlogin->hasRights('bookmarklist');
    
  //note that when 'order' is set, this view supposes that the data is actually ordered in that way!
  //use 'none' or other nonexisting fieldname for no headers.
  if (!isset($order))
    $order = 'year';
  
  if (!isset($pubCount) || ($pubCount==0))
    $pubCount = sizeof($publications);
  
  //retrieve the publication summary and list stype preferences (author first or title first etc)
  $summarystyle = $userlogin->getPreference('summarystyle');  
  $liststyle    = $userlogin->getPreference('liststyle');

  
  //this block of code is used to generate the multi-page-links. See the publications/showlist controller for how to use this - and make sure you set all parameters used there!
  $multipagelinks='';
  // The page 'all' shows the whole list: the filter bar goes there, to filter every page ($allUrl)
  $showAll = isset($currentpage) && ($currentpage === 'all');
  $allUrl = '';
  if (isset($multipage) && ($multipage == True))
  {
    $page = 0;
    $liststyle = $userlogin->getPreference('liststyle');
    if ($liststyle > 0) 
    {
      if (($pubCount > 0) && ($pubCount > $liststyle))
      {
        $multipagelinks.= '<div class="aligncenter">';
        while ($page*$liststyle < $pubCount) 
        {
          $multipagelinks.= ' | ';
          $linktext = ($page*$liststyle+1).'-';
          if (($page+1)*$liststyle > $pubCount) {
              $linktext .= $pubCount;
          } else {
              $linktext .= (($page+1)*$liststyle);
          }
          if ($showAll || ($page != intval($currentpage))) {
              $multipagelinks.= anchor($multipageprefix.$page,$linktext);
          } else {
              $multipagelinks.= '<b>'.$linktext.'</b>';
          }
          $page++;
        }
        $multipagelinks.= ' | '.($showAll ? '<b>'.__('All').'</b>' : anchor($multipageprefix.'all', __('All')));
        $multipagelinks.= " |</div>\n<br/>\n";
        if (!$showAll) {
          $allUrl = site_url($multipageprefix.'all');
        }
      }
    }
  }
  
  // Journal rankings of the articles (helpers/my_userfields.php)
  $ranking = pub_ranking_counts($publications);
  $article_stats_count = $ranking['count'];
  $article_stats_Q = $ranking['Q'];
  $article_stats_T = $ranking['T'];
  $rankOf = $ranking['rankOf'];
  
  // Ranking of the articles, and the builder of embedding links for author, topic and research group pages
  echo "<div class='list_cards'>\n";
  if (isset($author) || isset($topic) || isset($researchgroup)) {
    $this->load->view('publications/yearstats', array('publications' => $publications));
  }
  if ($article_stats_count > 0) {
    $this->load->view('publications/rankingstats', array('article_stats_count' => $article_stats_count,
      'article_stats_Q' => $article_stats_Q, 'article_stats_T' => $article_stats_T));
  }
  if (isset($author)) {
    $this->load->view('publications/embedbuilder', array('kind' => 'author', 'id' => $author->author_id));
  } else if (isset($topic)) {
    $this->load->view('publications/embedbuilder', array('kind' => 'topic', 'id' => $topic->topic_id));
  } else if (isset($researchgroup)) {
    $this->load->view('publications/embedbuilder', array('kind' => 'group', 'id' => $researchgroup->group_id));
  }
  echo "</div>\n";
  
  //here the output starts
  echo "<div class='publication_list'>\n";
  
  if (isset($header) && ($header != '')) {
    echo "  <div class='header'>".$header."</div>\n";
  }
  $this->load->view('publications/listexport', array('publications' => $publications,
    'title' => isset($header) ? trim(html_entity_decode(strip_tags($header), ENT_QUOTES, 'UTF-8')) : ''));
  $this->load->view('publications/listfilter', array('publications' => $publications, 'order' => $order,
    'sortPrefix' => isset($sortPrefix) ? $sortPrefix : '', 'allUrl' => $allUrl, 'showAll' => $showAll));
  echo $multipagelinks;
  
  $b_even = true;
  $subheader = '';
  $subsubheader = '';
  // With multi-page output, show only the current page; the counts above still cover the whole list
  $pubno = 0;
  $paged = isset($multipage) && ($multipage == True) && ($liststyle > 0) && !$showAll;
  foreach ($publications as $publication)
  {
    $pubno++;
    if ($paged && (($pubno <= intval($currentpage) * $liststyle) || ($pubno > (intval($currentpage) + 1) * $liststyle))) {
        continue;
    }
    if ($publication!=null) {
      $b_even = !$b_even;
    if ($b_even)
      $even = 'even';
    else
      $even = 'odd';
   
    //check whether we should display a new header/subheader, depending on the $order parameter
    switch ($order) {
      case 'year':
        $newsubheader = $publication->actualyear;
        if ($newsubheader!=$subheader) {
          $subheader = $newsubheader;
          echo '<div class="header">'.$subheader.'</div>';
        }
        break;
      case 'title':
        $newsubheader = "";
        if (strlen($publication->cleantitle)>0)
            $newsubheader = $publication->cleantitle[0];
        if ($newsubheader!=$subheader) {
          $subheader = $newsubheader;
          echo '<div class="header">'.strtoupper($subheader).'</div>';
        }
        break;
      case 'author':
        $newsubheader = "";
        if (strlen($publication->cleanauthor)>0)
            $newsubheader = $publication->cleanauthor[0];
        if ($newsubheader!=$subheader) {
          $subheader = $newsubheader;
          echo '<div class="header">'.strtoupper($subheader).'</div>';
        }
        break;
      case 'type':
        $newsubheader = $publication->pub_type;
        if ($newsubheader!=$subheader) {
          $subheader = $newsubheader;
          if ($publication->pub_type!='Article')
            echo '<div class="header">'.sprintf(__('Publications of type %s'),$subheader).'</div>';
        }
        if ($publication->pub_type=='Article') {
            $newsubsubheader = $publication->cleanjournal;
            if ($newsubsubheader!=$subsubheader) {
              $subsubheader = $newsubsubheader;
              echo '<div class="header sub">'.$publication->journal.'</div>';
            }
        } else {
            $newsubsubheader = $publication->actualyear;
            if ($newsubsubheader!=$subsubheader) {
              $subsubheader = $newsubsubheader;
              echo '<div class="header sub">'.$subsubheader.'</div>';
            }
        }
        break;
      case 'recent':
        break;
      default:
        break;
    }
    
    $summaryfields = getPublicationSummaryFieldArray($publication->pub_type);
    $attachments = $publication->getAttachments();

echo "
<div class='publication_summary ".$even."' id='publicationsummary".$publication->pub_id."' data-year='".e($publication->actualyear)."' data-type='".e($publication->pub_type)."' data-att='".(count($attachments) > 0 ? 1 : 0)."' data-doi='".(utf8_trim($publication->doi) != '' ? 1 : 0)."'".(isset($rankOf[$publication->pub_id]) ? " data-q='".$rankOf[$publication->pub_id][0]."' data-t='".$rankOf[$publication->pub_id][1]."'" : '').">
<table width='100%'>
  <tr>
    <td>";
$displayTitle = $publication->title;
//remove braces in list display
if ( (strpos($displayTitle,'$')===false) 
    &&
     (strpos($displayTitle,"\\")===false)     //insert here condition that says 'no replacing if latex code' (i.e. any remaining backslash)
     ) {
  $displayTitle = str_replace(array('{','}'),'',$displayTitle);
}

$num_authors    = count($publication->authors);

if ($summarystyle == 'title') {
    echo "<span class='title'>".anchor('publications/show/'.$publication->pub_id, $displayTitle, array('title' => __('View publication details')))."</span>";
}
    
$current_author = 1;

foreach ($publication->authors as $author)
{
  if (($current_author == $num_authors) & ($num_authors > 1)) {
    echo " ".__('and')." ";
  }
  else if ($current_author>1 || ($summarystyle == 'title')) {
    echo ", ";
  }

  echo  "<span class='author'>".anchor('authors/show/'.$author->author_id, $author->getName(), array('title' => sprintf(__('All information on %s'),$author->cleanname)))."</span>";
  $current_author++;
}

if ($summarystyle == 'author') {
    if ($num_authors > 0) {
        echo ', ';
    }
    echo "<span class='title'>".anchor('publications/show/'.$publication->pub_id, $displayTitle, array('title' => __('View publication details')))."</span>";
}

echo "<span class='pub_details'>";
foreach ($summaryfields as $key => $prefix) {
  $val = utf8_trim($publication->getFieldValue($key));

  if ($key=="month")$val=formatMonthText($val);
  $postfix='';
  if (is_array($prefix)) {
    $postfix = $prefix[1];
    $prefix = $prefix[0];
  }
  if ($val) {
    echo $prefix.$val.$postfix;
  }
}
echo "</span>";

if (!(isset($noNotes) && ($noNotes == true)))
{
  $notes = $publication->getNotes();
  if ($notes != null) {
  echo "<br/>
        <ul class='notelist'>";
    foreach ($notes as $note) {
      echo "
          <li>".$this->load->view('notes/summary', array('note' => $note), true)."</li>";
    }
    echo "
        </ul>";
  }
}
echo "
    </td>
    <td class='alignright aligntop fivepercentwidth'>
      <span id='bookmark_pub_".$publication->pub_id."'>";
      
if ($useBookmarkList) {
  if ($publication->isBookmarked) {
    echo '<span title="'.__('Click to UnBookmark publication').'">'
         .$this->ajax->link_to_remote("<img class='large_icon' src='".getIconUrl('bookmarked.gif')." ' alt='bookmarked' />",
          array('url'     => site_url('/bookmarklist/removepublication/'.$publication->pub_id),
                'update'  => 'bookmark_pub_'.$publication->pub_id
                )
          ).'</span>';
  } 
  else {
    echo '<span title="'.__('Click to Bookmark publication').'">'
         .$this->ajax->link_to_remote("<img class='large_icon' src='".getIconUrl('nonbookmarked.gif')."' alt='nonbookmarked' />",
          array('url'     => site_url('/bookmarklist/addpublication/'.$publication->pub_id),
                'update'  => 'bookmark_pub_'.$publication->pub_id
                )
          ).'</span>';
  }
}
echo "</span>";
if (count($attachments) != 0)
{
    if ($attachments[0]->isremote) {
        echo "<br/><a href='".prep_url($attachments[0]->location)."' class='open_extern'><img class='large_icon' title='".sprintf(__('Download %s'),htmlentities($attachments[0]->name,ENT_QUOTES, 'utf-8'))."' src='".getIconUrl("attachment_html.gif")."' alt='download' /></a>\n";
    } else {
        $iconUrl = getIconUrl("attachment.gif");
        //might give problems if location is something containing UFT8 higher characters! (stringfunctions)
        //however, internal file names were created using transliteration, so this is not a problem
        $extension=strtolower(substr(strrchr($attachments[0]->location,"."),1));
        if (iconExists("attachment_".$extension.".gif")) {
            $iconUrl = getIconUrl("attachment_".$extension.".gif");
        }
        $params = array('title'=>sprintf(__('Download %s'),$attachments[0]->name));
        if ($userlogin->getPreference('newwindowforatt')=='TRUE')
            $params['class'] = 'open_extern';
        echo '<br/>'.anchor('attachments/single/'.$attachments[0]->att_id,"<img class='large_icon' src='".$iconUrl."' alt='attachment' />" ,$params)."\n";
    }
}  
if (utf8_trim($publication->doi)!='') {
    echo "<br/>[<a title='".__('Click to follow Digital Object Identifier link to online publication')."' class='open_extern' href='http://dx.doi.org/".$publication->doi."'>DOI</a>]";
}
if (utf8_trim($publication->url)!='') {
    echo "<br/>[<a title='".prep_url($publication->url)."' class='open_extern' href='".prep_url($publication->url)."'>URL</a>]";
}

echo "
    </td>
  </tr>";

echo "
</table>
</div>

"; //end of publication_summary div

    }
  }

echo $multipagelinks;
?>
</div>
