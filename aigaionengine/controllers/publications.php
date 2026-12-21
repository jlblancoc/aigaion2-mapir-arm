<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');

class Publications extends Controller {

	function __construct()
	{
		parent::__construct();
		
		$this->load->helper('publication');
	}
	
  /** Default function: list publications */
  function index()
	{
    $this->showlist();
	}

  /** 
    publications/show
    
    Calls single publication view
    
	  Fails with error message when one of:
	    insufficient user rights
	    publication does not exist
	    
	  Parameters passed via URL segments:
	    pub_id
	         
    Returns:
        A single publication overview
  */
  function show($pub_id)
  {
    if (!is_numeric($pub_id))
    {
      //retrieve publication ID
      $pub_id   = $this->uri->segment(3);
    }
    $categorize = $this->uri->segment(4,'');
    if (!$pub_id)
      redirect('');

    
    //load publication
    $publication = $this->publication_db->getCurrentByID($pub_id);
    if ($publication == null)
    {
      //attempt to retrieve by bibtex_id
      if ($pub_id == 'bibtex_id') {
        $bibtex_id = $this->uri->segment(4,'');
        $categorize = $this->uri->segment(5,'');
        if ($bibtex_id!='')
            $publication = $this->publication_db->getByBibtexID($bibtex_id);
        
      }
      if ($publication == null)
      {
        appendErrorMessage(__("View publication").": ".__("non-existing id passed").".<br/>");
        redirect('');
      }
    }
    
    //set header data
    $header ['title']       = $publication->title;
    $header ['javascripts'] = array('tree.js', 'externallinks.js');
    $content['publication'] = $publication;
    $content['categorize']  = $categorize=='categorize';
    
    //get output
    $output  = $this->load->view('header',              $header,  true);
    $output .= $this->load->view('publications/single', $content, true);
    $output .= $this->load->view('footer',              '',       true);
    
    //set output
    $this->output->set_output($output);
  }
  

  /** 
    publications/showcite
    
    Calls single publication view for bibtex cite_id rather than pub_id
    No other parameters besides bibtex_id are possible (such as e.g. 'categorize')
    because bibtex_id may contain slashes so we need to take all of the URI-remainder
    For such, use 'show' controller.
    
    
	  Fails with error message when one of:
	    insufficient user rights
	    publication does not exist
	    
	  Parameters passed via URL segments:
	    bibtex_id
	         
    Returns:
        A single publication overview
  */
  function showcite()
  {
    $segments = $this->uri->segment_array();
    //remove first two elements
    array_shift($segments);
    array_shift($segments);

    $bibtex_id   = implode('/',$segments);
    
    
    //load publication
    $publication = $this->publication_db->getByBibtexID($bibtex_id);
    if ($publication == null)
    {
      appendErrorMessage(__("View publication").": ".sprintf(__("non-existing BibTeX id \"%s\" was passed"),$bibtex_id));
      redirect('');
    }
    
    //set header data
    $header ['title']       = $publication->title;
    $header ['javascripts'] = array('tree.js', 'externallinks.js');
    $content['publication'] = $publication;
    
    //get output
    $output  = $this->load->view('header',              $header,  true);
    $output .= $this->load->view('publications/single', $content, true);
    $output .= $this->load->view('footer',              '',       true);
    
    //set output
    $this->output->set_output($output);
  }
  
  /** 
  publications/showlist
  
  Entry point for showing a list of publications.
  
  fails with error message when one of:
    insufficient user rights
	    
  Parameters passed via URL segments:
      3rd: order by info
	  4rth: page number
	         
  Returns:
      A full HTML page with all a list of all publications
    */
  function showlist()
  {
 	    $this->load->helper('publication');
        $order   = $this->uri->segment(3,'year');
        if (!in_array($order,array('year','type','recent','title','author'))) {
          $order='';
        }
        $page   = $this->uri->segment(4,0);
        //get output
        $headerdata                 = array();
        $headerdata['title']        = __('Publication list');
        $headerdata ['javascripts'] = array('tree.js', 'externallinks.js');//, 'publicationlists.js');
        $headerdata['sortPrefix']        = 'publications/showlist/';
        
        $userlogin = getUserLogin();
        $content['header']          = __('All publications');
        switch ($order) {
            case 'type':
                $content['header']          = __('All publications').' '.__('sorted by journal and type');
                break;
            case 'recent':
                $content['header']          = __('All publications').' '.__('sorted by recency');
                break;
            case 'title':
                $content['header']          = __('All publications').' '.__('sorted by title');
                break;
            case 'author':
                $content['header']          = __('All publications').' '.__('sorted by author');
                break;
        }
        
        
        if ($userlogin->getPreference('liststyle')>0) {
            //set these parameters when you want to get a good multipublication list display
            $content['multipage']       = True;
            $content['pubCount']        = $this->topic_db->getPublicationCountForTopic('1');
            $content['currentpage']     = $page;
            $content['multipageprefix'] = 'publications/showlist/'.$order.'/';
        }
        $content['publications']    = $this->publication_db->getForTopic('1',$order,$page);
        $content['order'] = $order;
        
        $output = $this->load->view('header', $headerdata, true);
        $output .= $this->load->view('publications/list', $content, true);
        
        
        
        $output .= $this->load->view('footer','', true);

        //set output
        $this->output->set_output($output);

  }
  /** 
  publications/unassigned
  
  Entry point for showing a list of publications that are not assigned to a topic.
  
  fails with error message when one of:
    insufficient user rights
	    
  Parameters passed via URL segments:
      3rd: order by info
	  4rth: page number
	         
  Returns:
      A full HTML page with all a list of all publications that are not assigned to a topic.
    */
  function unassigned()
  {
 	    $this->load->helper('publication');
        $order   = $this->uri->segment(3,'year');
        if (!in_array($order,array('year','type','recent','title','author'))) {
          $order='';
        }
        $page   = $this->uri->segment(4,0);
        //get output
        $headerdata                 = array();
        $headerdata['title']        = __('Publication list');
        $headerdata ['javascripts'] = array('tree.js', 'externallinks.js');//, 'publicationlists.js');
        $headerdata['sortPrefix']        = 'publications/unassigned/';
        
        $userlogin = getUserLogin();
        $content['header']          = __('All publications not assigned to a topic');
        switch ($order) {
            case 'type':
                $content['header']          = __('All publications not assigned to a topic').' '.__('sorted by journal and type');
                break;
            case 'recent':
                $content['header']          = __('All publications not assigned to a topic').' '.__('sorted by recency');
                break;
            case 'title':
                $content['header']          = __('All publications not assigned to a topic').' '.__('sorted by title');
                break;
            case 'author':
                $content['header']          = __('All publications not assigned to a topic').' '.__('sorted by author');
                break;
        }
        
        
        if ($userlogin->getPreference('liststyle')>0) {
            //set these parameters when you want to get a good multipublication list display
            $content['multipage']       = True;
            $content['currentpage']     = $page;
            $content['multipageprefix'] = 'publications/unassigned/'.$order.'/';
        }
        $content['publications']    = $this->publication_db->getUnassigned($order);
        $content['order'] = $order;
        
        $output = $this->load->view('header', $headerdata, true);
        $output .= $this->load->view('publications/list', $content, true);
        
        
        
        $output .= $this->load->view('footer','', true);

        //set output
        $this->output->set_output($output);

  }  
  
  /** download the cover image of this publication */
  function coverimage()
  {
      $pub_id = $this->uri->segment(3,-1);
      
      $publication = $this->publication_db->getByID($pub_id);
      if ($publication == null) {
          appendErrorMessage(__('Show cover image').': '.__('non-existing id passed').'.<br/>');
          return;
      }
      $output = $this->load->view('publications/coverimage',array('publication'=>$publication), true);

      //set output
      $this->output->set_output($output);
  }
  /** edit form to upload new cover images */
  function uploadcoverimage()
  {
      $pub_id = $this->uri->segment(3,-1);
      
      $publication = $this->publication_db->getByID($pub_id);
      if ($publication == null) {
          appendErrorMessage(__('Upload cover image').': '.__('non-existing id passed').'.<br/>');
          redirect('');
      }
  
      $userlogin  = getUserLogin();
      if (    (!$userlogin->hasRights('publication_edit'))
           || !$this->accesslevels_lib->canEditObject($publication)           
          ) 
      {
        appendErrorMessage(__('Upload cover image').': '.__('insufficient rights').'.<br/>');
        redirect('publications/show/'.$publication->pub_id);
      }

      //set header data
      $header ['title']       = __('Upload cover image');
      $header ['javascripts'] = array('tree.js', 'externallinks.js');
      $content['publication'] = $publication;
      
      //get output
      $output  = $this->load->view('header',              $header,  true);
      $output .= $this->load->view('publications/uploadcoverimage', $content, true);
      $output .= $this->load->view('footer',              '',       true);
      

      //set output
      $this->output->set_output($output);
  }
  /** edit form to commit new cover images */
  function commitcoverimage()
  {
      $pub_id = $this->input->post('pub_id');
      
      $publication = $this->publication_db->getByID($pub_id);
      if ($publication == null) {
          appendErrorMessage(__('Upload cover image').': '.__('non-existing id passed').'.<br/>');
          redirect('');
      }
  
      $userlogin  = getUserLogin();
      if (    (!$userlogin->hasRights('publication_edit'))
           || !$this->accesslevels_lib->canEditObject($publication)           
          ) 
      {
        appendErrorMessage(__('Upload cover image').': '.__('insufficient rights').'.<br/>');
        redirect('publications/show/'.$publication->pub_id);
      }
      
      $this->publication_db->commitcoverimage($publication);
      
      redirect('publications/show/'.$publication->pub_id);
  }  
  /** edit form to delete cover images */
  function deletecoverimage()
  {
      $pub_id = $this->uri->segment(3,-1);
      
      $publication = $this->publication_db->getByID($pub_id);
      if ($publication == null) {
          appendErrorMessage(__('Delete cover image').': '.__('non-existing id passed').'.<br/>');
          redirect('');
      }
  
      $userlogin  = getUserLogin();
      if (    (!$userlogin->hasRights('publication_edit'))
           || !$this->accesslevels_lib->canEditObject($publication)           
          ) 
      {
        appendErrorMessage(__('Delete cover image').': '.__('insufficient rights').'.<br/>');
        redirect('publications/show/'.$publication->pub_id);
      }

      //set header data
      $header ['title']       = __('Delete cover image');
      $header ['javascripts'] = array('tree.js', 'externallinks.js');
      $content['publication'] = $publication;
      
      //get output
      $output  = $this->load->view('header',              $header,  true);
      $output .= $this->load->view('publications/deletecoverimage', $content, true);
      $output .= $this->load->view('footer',              '',       true);
      

      //set output
      $this->output->set_output($output);
  }
    /** delete cover images */
  function commitdeletecoverimage()
  {
      $pub_id = $this->input->post('pub_id');
      
      $publication = $this->publication_db->getByID($pub_id);
      if ($publication == null) {
          appendErrorMessage(__('Delete cover image').': '.__('non-existing id passed').'.<br/>');
          redirect('');
      }
  
      $userlogin  = getUserLogin();
      if (    (!$userlogin->hasRights('publication_edit'))
           || !$this->accesslevels_lib->canEditObject($publication)           
          ) 
      {
        appendErrorMessage(__('Delete cover image').': '.__('insufficient rights').'.<br/>');
        redirect('publications/show/'.$publication->pub_id);
      }
      
      $this->publication_db->deletecoverimage($publication);
      
      redirect('publications/show/'.$publication->pub_id);
  }  
  //Calls an empty publication edit form
  function add()
  {
    $this->edit();
  }
  
  //edit() - Call publication edit form. When no ID is given: new publicationform
  function edit($publication = "")
  {
    if (is_object($publication))
    {
      //there was a publication post, retrieve the edit type from the post.
      $this->_editForm($publication, $this->input->post('edit_type'));
    }
    else
    {
      $this->_editForm($publication, null);
    }
  }

  /** The edit form. $publication: an id, empty for a new publication, or a publication object, as posted
      or prefilled. $extra: the text the form was prefilled from ('startfrom'), and the choices offered for
      its authors and editors ('writerhints', see _writerHints()). */
  function _editForm($publication, $edit_type, $extra = array())
  {
    $this->publication_db->suppressMerge = True;//note: in the edit form, we should NOT see the data from the crossreferenced publication, so suppress merging
    if (is_numeric($publication))
    {
      $pub_id = $publication;
      $publication = $this->publication_db->getByID($pub_id);
      if ($publication == null)
      {
        appendErrorMessage(__("Edit publication").": ".__("non-existing id passed").".<br/>");
        redirect('');
      }
      $publication->getKeywords();
      $publication->getCustomFields();
      
      //set header data
      $edit_type = "edit";
    }
    else if (empty($publication))
    {
      //php4 compatiblity: new $this->publication won't work
      $publication = $this->publication;
      $edit_type = "add";
    }

    $userlogin  = getUserLogin();
    $user       = $this->user_db->getByID($userlogin->userID());
    if (    (!$userlogin->hasRights('publication_edit'))
         || !$this->accesslevels_lib->canEditObject($publication)           
        ) 
    {
      appendErrorMessage(__('Edit publication').': '.__('insufficient rights').'.<br/>');
      redirect('');
    }
    
    switch ($edit_type) 
    {
      case 'add': 
        $header ['title']       = __("Add publication");
        break;
      case 'edit': 
        $header ['title']       = __("Edit publication");
        break;
    }        
    if (!isset($extra['writerhints']))
    {
      //authors and editors posted as new names, not stored yet
      list($publication->authors, $hints) = $this->_writerHints($publication->authors, 'authors', false);
      list($publication->editors, $hints2) = $this->_writerHints($publication->editors, 'editors', false);
      $extra['writerhints'] = array_merge($hints, $hints2);
    }
    $header ['javascripts'] = array('publications.js', 'externallinks.js');
    $content['edit_type']   = $edit_type;
    $content['publication'] = $publication;
    $content['startfrom']   = isset($extra['startfrom']) ? $extra['startfrom'] : '';
    $content['writerhints'] = $extra['writerhints'];
    
    //get output
    $output  = $this->load->view('header',              $header,  true);
    $output .= $this->load->view('publications/edit',   $content, true);
    $output .= $this->load->view('footer',              '',       true);
    
    //set output
    $this->output->set_output($output);
  }

  /**
    publications/prefill

    The new publication form, filled in from what was posted in 'startfrom': a DOI, an arXiv id or a
    BibTeX entry. The metadata of DOIs and arXiv ids is asked from doi.org. Nothing is stored until the
    form is saved: authors not known by exactly the same name are shown with the known authors that are
    likely the same person, and the best of them is chosen when it is clearly the same.
  */
  function prefill()
  {
    $userlogin = getUserLogin();
    if (!$userlogin->hasRights('publication_edit'))
    {
      appendErrorMessage(__('Add publication').': '.__('insufficient rights').'.<br/>');
      redirect('');
    }
    $this->load->helper('metadata_lookup');
    $text = trim((string) $this->input->post('startfrom'));
    $what = metadata_detect($text);
    $publication = null;
    if ($what == null)
    {
      appendErrorMessage(__('Paste a DOI, an arXiv id or a BibTeX entry.').'<br/>');
    }
    else if ($what[0] == 'bibtex')
    {
      $this->load->library('parser_import');
      $this->load->library('parseentries');
      $this->parser_import->loadData(getConfigurationSetting('BIBTEX_STRINGS_IN')."\n".$what[1]);
      $this->parser_import->parse($this->parseentries);
      $found = $this->parser_import->getPublications();
      if (count($found) == 0)
      {
        appendErrorMessage(__('Could not read the BibTeX entry.').'<br/>');
      }
      else
      {
        $publication = $found[0];
        if (count($found) > 1)
        {
          appendMessage(__('Only the first BibTeX entry was used. Use Import to add several publications at once.').'<br/>');
        }
      }
    }
    else
    {
      $doi = ($what[0] == 'arxiv') ? '10.48550/arXiv.'.$what[1] : $what[1];
      $csl = metadata_fetch_doi($doi);
      if (!is_array($csl))
      {
        appendErrorMessage(e($csl).'<br/>');
      }
      else
      {
        $record = metadata_fields($csl, ($what[0] == 'arxiv') ? $what[1] : '');
        $publication = new Publication;
        $publication->pub_type = $record['pub_type'];
        foreach ($record['fields'] as $field => $value)
        {
          $publication->$field = $value;
        }
        if ($what[0] == 'doi' && isset($record['fields']['doi']) && strcasecmp($record['fields']['doi'], $doi) == 0)
        {
          $publication->doi = $doi;  // as typed: DOIs are case-insensitive, and agencies may lowercase them
        }
        $publication->authors = $this->_peopleFromRecord($record['authors']);
        $publication->editors = $this->_peopleFromRecord($record['editors']);
      }
    }
    if ($publication == null)
    {
      $this->_editForm('', 'add', array('startfrom' => $text));
      return;
    }
    $publication->pub_id = 0;
    foreach ($this->publication_db->findDuplicates($publication) as $other)
    {
      appendErrorMessage(sprintf(__('This publication may already be in the database: %s'),
        anchor('publications/show/'.$other->pub_id, e($other->title)).' ('.e($other->year).')').'<br/>');
    }
    list($publication->authors, $hints) = $this->_writerHints($publication->authors, 'authors', true);
    list($publication->editors, $hints2) = $this->_writerHints($publication->editors, 'editors', true);
    $this->_editForm($publication, 'add', array('startfrom' => $text, 'writerhints' => array_merge($hints, $hints2)));
  }

  /** Authors for the people of a metadata record (metadata_fields()): the known ones, or new ones not
      stored yet. Names are split as in BibTeX "Last, First", so that particles go to "von". */
  function _peopleFromRecord($people)
  {
    $this->load->library('parsecreators');
    $result = array();
    foreach ($people as $person)
    {
      if (isset($person['literal']))
      {
        $parts = array('firstname' => '', 'von' => '', 'surname' => $person['literal'], 'jr' => '', 'comma' => true);
      }
      else
      {
        $parsed = $this->parsecreators->parse(str_replace(array('{', '}', ','), '', $person['family'])
          .($person['given'] != '' ? ', '.str_replace(array('{', '}', ','), '', $person['given']) : ''));
        if (!is_array($parsed) || count($parsed) != 1)
        {
          continue;
        }
        $parts = $parsed[0];
        $parts['comma'] = true;
      }
      $author = $this->author_db->getOrSetByParsedName($parts);
      if ($author != null)
      {
        $result[] = $author;
      }
    }
    return $result;
  }

  /** For the authors (or editors) of a form that are not stored yet, the known authors that are likely
      the same person. With $choose, the best of them replaces the new name when it shares the surnames,
      its first names fit, and no other one is as good (as in the import review). Returns the list of
      authors and the hints for the form: one per new name, with 'key' (that marks its option in the
      form), 'name', 'token' (the form value of the new name, see author_db->formValue()), 'chosen' (the
      form value used now) and 'choices' (id => description). */
  function _writerHints($people, $list, $choose)
  {
    $this->load->helper('author_match');
    $hints = array();
    if (!is_array($people))
    {
      return array(array(), $hints);
    }
    $rows = null;
    foreach ($people as $j => $person)
    {
      if ($person->author_id)
      {
        continue;
      }
      if ($rows === null)
      {
        $rows = $this->db->query('SELECT author_id, firstname, von, surname FROM '.AIGAION_DB_PREFIX.'author')->result();
      }
      $scores = array_slice($this->author_db->similarityScores($person, $rows), 0, 5, true);
      $info = $this->author_db->publicationSummaries(array_keys($scores));
      $choices = array();
      foreach ($scores as $author_id => $score)
      {
        $other = $this->author_db->getByID($author_id);
        if ($other != null)
        {
          $choices[$author_id] = array('name' => $other->getName('vlf'), 'info' => $info[$author_id],
                                       'reason' => $this->author_db->matchReason($score));
        }
      }
      $token = $this->author_db->formValue($person);
      $hint = array('key' => $list.'_'.$j, 'name' => $person->getName('vlf'), 'token' => $token,
                    'chosen' => $token, 'choices' => $choices);
      $ids = array_keys($scores);
      if ($choose && $ids && $scores[$ids[0]] >= 80 && (count($ids) == 1 || $scores[$ids[1]] < $scores[$ids[0]])
          && isset($choices[$ids[0]]))
      {
        $people[$j] = $this->author_db->getByID($ids[0]);
        $hint['chosen'] = $ids[0];
      }
      $hints[] = $hint;
    }
    return array($people, $hints);
  }
  
  //import() - Call publication import page
  //DR: is this controller ever called?
  function import()
  {
    $userlogin  = getUserLogin();
    $user       = $this->user_db->getByID($userlogin->userID());
    if (!$userlogin->hasRights('publication_edit'))
    {
      appendErrorMessage(__('Import publication').': '.__('insufficient rights').'.<br/>');
      redirect('');
    }
    
    $header ['title']       = __("Import publications");
    $header ['javascripts'] = array();
    
    $content = "";
    //get output
    $output  = $this->load->view('header',              $header,  true);
    $output .= $this->load->view('publications/import', $content, true);
    $output .= $this->load->view('footer',              '',       true);
    
    //set output
    $this->output->set_output($output);
  }
  
	/** 
	publications/delete
	
	Entry point for deleting a publication.
	Depending on whether 'commit' is specified in the url, confirmation may be requested before actually
	deleting. 
	
	Fails with error message when one of:
	    delete requested for non-existing publication
	    insufficient user rights
	    
	Parameters passed via URL segments:
	    3rd: pub_id, the id of the to-be-deleted-publication
	    4th: if the 4th segment is the string 'commit', no confirmation is requested.
	         if not, a confirmation form is shown; upon choosing 'confirm' this same controller will be 
	         called with 'commit' specified
	         
    Returns:
        A full HTML page showing a 'request confirmation' form for the delete action, if no 'commit' was specified
        Redirects somewhere (?) after deleting, if 'commit' was specified
	*/
	function delete()
	{
	    $pub_id = $this->uri->segment(3);
	    $publication = $this->publication_db->getByID($pub_id);
	    $commit = $this->uri->segment(4,'');

	    if ($publication==null) {
	        appendErrorMessage(__('Delete publication').': '.__('non-existing id passed').'.<br/>');
	        redirect('');
	    }

	    //besides the rights needed to READ this publication, checked by publication_db->getByID, we need to check:
	    //edit_access_level and the user edit rights
        $userlogin  = getUserLogin();

        if (    (!$userlogin->hasRights('publication_edit'))
             || 
                !$this->accesslevels_lib->canEditObject($publication)        
            ) 
        {
	        appendErrorMessage(__('Delete publication').': '.__('insufficient rights').'.<br/>');
	        redirect('');
        }
        
        if ($commit=='commit') {
            //do delete, redirect somewhere
            if ($publication->delete()) {
                redirect('');
            } else {
                redirect('publications/show/'.$publication->pub_id);
            }
        } else {
            //get output
            $headerdata = array();
            $headerdata['title'] = __('Delete publication');
            $headerdata['javascripts'] = array('tree.js', 'externallinks.js');
            
            $output = $this->load->view('header', $headerdata, true);
    
            $output .= $this->load->view('publications/delete',
                                          array('publication'=>$publication),  
                                          true);
            
            $output .= $this->load->view('footer','', true);
    
            //set output
            $this->output->set_output($output);
        }
    }  
  
  //commit() - Commit the posted publication to the database
  function commit()
  {
    
    $publication = $this->publication_db->getFromPost();
    
    $oldpublication = $this->publication_db->getByID($publication->pub_id); //needed to check access levels, as post data may be rigged
    //check the submit type, if 'type_change', we redirect to the edit form
    $submit_type = $this->input->post('submit_type');
    
    if ($submit_type == 'type_change')
    {
      $this->edit($publication);
    }
    else 
    {
      if (!$this->publication_db->validate($publication)) 
      {
        //there were validation errors
        appendErrorMessage(__("There are validation errors with this entry. You may want to correct them.")."\n");
      }
      $edit_type = $this->input->post('edit_type');
      $bReview = false;
      if ($submit_type != 'review')
      {
        //review cite id
        $review['bibtex_id']   = $this->publication_db->reviewBibtexID($publication);
        
        //review keywords
        $review['keywords']  = $this->keyword_db->review($publication->keywords);

        //publications that may be the same one: when adding, or when the title, year or DOI change
        $review['duplicates'] = array();
        if ($oldpublication == null || $edit_type == 'add'
            || $oldpublication->title != $publication->title || $oldpublication->year != $publication->year
            || strtolower(trim($oldpublication->doi)) != strtolower(trim($publication->doi)))
        {
          $review['duplicates'] = $this->publication_db->findDuplicates($publication);
        }

        if (($review['bibtex_id']   != null) ||
            ($review['keywords']  != null) ||
            (count($review['duplicates']) > 0)) 
        {
          $bReview = true;
          $review['edit_type'] = $edit_type;
          //month: the field has been parsed to internal format, but the review form needs to contain the month in bibtex format
          $publication->month = formatMonthBibtexForEdit($publication->month);
          $this->review($publication, $review);
        }
      }
      if (!$bReview)
      {
        
        //do actual commit, depending on the edit_type, choose add or update
        $userlogin  = getUserLogin();
        $user       = $this->user_db->getByID($userlogin->userID());
        if ( (!$userlogin->hasRights('publication_edit'))
          || (($oldpublication == null) && ($edit_type != 'add'))
          || (!$this->accesslevels_lib->canEditObject($oldpublication) && ($oldpublication != null))
          ) 
        {
          appendErrorMessage(__('Commit publication').': '.__('insufficient rights').'.<br/>');
          redirect('');
        }
        
        if ($edit_type == 'add')
          $publication = $this->publication_db->add($publication);
        else
          $publication = $this->publication_db->update($publication);

        //keep a local copy of the image in img_url, for the image lists
        $this->load->helper('thumbnail');
        include_once(APPPATH.'helpers/my_userfields.php');
        $userfields = my_parse_pub_userfields($publication);
        $copied = thumbnail_follow_url($publication->pub_id, isset($userfields['img_url']) ? $userfields['img_url'] : '');
        if ($copied !== true) {
          appendErrorMessage(sprintf(__('The image in img_url could not be copied: %s'), e($copied)).'<br/>');
        }
              
        //show publication
        redirect('publications/show/'.$publication->pub_id);
      }
    }
  }
  
  /** publications/duplicates: publications that are likely the same, to merge them or mark them as different
      publications. */
  function duplicates()
  {
    $userlogin = getUserLogin();
    if (!$userlogin->hasRights('publication_edit'))
    {
      appendErrorMessage(__('Possible duplicate publications').": ".__('insufficient rights').'.<br/>');
      redirect('');
    }
    $this->load->library('publicationmerge_db');
    $content['pairs'] = $this->publicationmerge_db->getPossibleDuplicates();
    $content['publications'] = $this->_publicationsOf($content['pairs']);
    $header ['title'] = __('Publications').": ".__('Possible duplicates');
    $output  = $this->load->view('header',                  $header,  true);
    $output .= $this->load->view('publications/duplicates', $content, true);
    $output .= $this->load->view('footer',                  '',       true);
    $this->output->set_output($output);
  }

  /** The publications of some pairs, as pub_id => Publication. */
  function _publicationsOf($pairs)
  {
    $publications = array();
    foreach ($pairs as $pair) {
      foreach (array($pair['keep'], $pair['other']) as $id) {
        if (!isset($publications[$id])) {
          $publications[$id] = $this->publication_db->getByID($id);
        }
      }
    }
    return $publications;
  }

  /** publications/mergewith/<pub_id>: the likely duplicates of a publication, and a field for the id or the
      link of any other one (post 'other'), to merge them. */
  function mergewith()
  {
    $publication = $this->publication_db->getByID($this->uri->segment(3));
    $userlogin = getUserLogin();
    if ($publication == null || !$userlogin->hasRights('publication_edit') || !$this->accesslevels_lib->canEditObject($publication))
    {
      appendErrorMessage(__('Cannot merge publications').": ".__('insufficient rights').'.<br/>');
      redirect('');
    }
    $other = trim((string) $this->input->post('other'));
    if ($other != '') {
      if (preg_match('#^([0-9]+)$#', $other, $m) || preg_match('#/(?:publications/show|export/byid)/([0-9]+)#', $other, $m)) {
        redirect('publications/merge/'.$publication->pub_id.'/'.$m[1]);
      }
      appendErrorMessage(__('Write the number of the other publication, or the address of its page.').'<br/>');
    }
    $this->load->library('publicationmerge_db');
    $pairs = array();
    foreach ($this->publicationmerge_db->getPossibleDuplicates() as $pair) {
      if ($pair['keep'] == $publication->pub_id || $pair['other'] == $publication->pub_id) {
        $pairs[] = $pair;
      }
    }
    $header ['title']        = __('Publications').": ".__('Merge');
    $content['publication']  = $publication;
    $content['pairs']        = $pairs;
    $content['publications'] = $this->_publicationsOf($pairs);
    $output  = $this->load->view('header',                 $header,  true);
    $output .= $this->load->view('publications/mergewith', $content, true);
    $output .= $this->load->view('footer',                 '',       true);
    $this->output->set_output($output);
  }

  /** The two publications to merge, if the user may merge them; otherwise null, with an error message. */
  function _mergePair($keep_id, $other_id)
  {
    $keep = $this->publication_db->getByID($keep_id);
    $other = $this->publication_db->getByID($other_id);
    if ($keep == null || $other == null || $keep->pub_id == $other->pub_id) {
      appendErrorMessage(__('Cannot merge publications').": ".__('non-existing id passed').".<br/>");
      return null;
    }
    $userlogin = getUserLogin();
    if (!$userlogin->hasRights('publication_edit') || !$this->accesslevels_lib->canEditObject($keep)
        || !$this->accesslevels_lib->canEditObject($other)) {
      appendErrorMessage(__('Cannot merge publications').": ".__('insufficient rights').".<br/>");
      return null;
    }
    $this->load->library('publicationmerge_db');
    return array($keep, $other);
  }

  /** publications/merge/<keep>/<other>[/duplicates]: the form to merge publication <other> into <keep>,
      choosing the value of each field that differs. */
  function merge()
  {
    $pair = $this->_mergePair($this->uri->segment(3), $this->uri->segment(4));
    if ($pair == null) {
      redirect('publications/duplicates');
    }
    list($keep, $other) = $pair;
    $content['keep']        = $keep;
    $content['other']       = $other;
    $content['differences'] = $this->publicationmerge_db->differences($this->publicationmerge_db->row($keep->pub_id),
                                                                       $this->publicationmerge_db->row($other->pub_id));
    $content['counts']      = array();
    foreach (array('topicpublicationlink', 'publicationkeywordlink', 'attachments', 'notes') as $table) {
      $where = array('pub_id' => $other->pub_id);
      if ($table == 'topicpublicationlink') {
        $where['topic_id >'] = 1;  // the root, which every publication is in
      }
      $content['counts'][$table] = $this->db->get_where($table, $where)->num_rows();
    }
    $content['return']      = ($this->uri->segment(5) == 'duplicates') ? 'duplicates' : '';
    $header ['title']       = __('Publications').": ".__('Merge');
    $output  = $this->load->view('header',             $header,  true);
    $output .= $this->load->view('publications/merge', $content, true);
    $output .= $this->load->view('footer',             '',       true);
    $this->output->set_output($output);
  }

  /** publications/mergecommit (post keep_id, other_id, choice_<name> = keep or other for each difference,
      return): merges the publications. */
  function mergecommit()
  {
    $pair = $this->_mergePair($this->input->post('keep_id'), $this->input->post('other_id'));
    if ($pair == null) {
      redirect('publications/duplicates');
    }
    list($keep, $other) = $pair;
    $choices = array();
    foreach ($this->publicationmerge_db->differences($this->publicationmerge_db->row($keep->pub_id),
                                                     $this->publicationmerge_db->row($other->pub_id)) as $row) {
      $choices[$row['name']] = ($this->input->post('choice_'.$row['name']) == 'other') ? 'other' : 'keep';
    }
    $result = $this->publicationmerge_db->merge($keep, $other, $choices);
    if ($result !== true) {
      appendErrorMessage(__('Cannot merge publications').": ".e($result).'<br/>');
      redirect('publications/merge/'.$keep->pub_id.'/'.$other->pub_id);
    }
    appendMessage(sprintf(__('Publication %d was merged into publication %d.'), $other->pub_id, $keep->pub_id).'<br/>');
    redirect(($this->input->post('return') == 'duplicates') ? 'publications/duplicates' : 'publications/show/'.$keep->pub_id);
  }

  /** publications/distinct (post pub_a, pub_b): marks two publications as different ones, so that they are not
      proposed as duplicates again. */
  function distinct()
  {
    $userlogin = getUserLogin();
    if (!$userlogin->hasRights('publication_edit'))
    {
      appendErrorMessage(__('Possible duplicate publications').": ".__('insufficient rights').'.<br/>');
      redirect('');
    }
    $a = $this->publication_db->getByID($this->input->post('pub_a'));
    $b = $this->publication_db->getByID($this->input->post('pub_b'));
    if ($a == null || $b == null) {
      appendErrorMessage(__('Possible duplicate publications').": ".__('non-existing id passed').".<br/>");
    } else {
      $this->load->library('publicationmerge_db');
      $this->publicationmerge_db->markDistinct($a->pub_id, $b->pub_id);
    }
    redirect('publications/duplicates');
  }

  /** publications/thumbnail (POST pub_id, action): makes the thumbnail of a publication for the image lists
      from the first page of its PDF ('pdf'), from an uploaded image ('upload', file 'image'), or removes the
      uploaded or made one ('remove'). See helpers/thumbnail_helper.php. */
  function thumbnail()
  {
    $this->load->helper('thumbnail');
    $publication = $this->publication_db->getByID(intval($this->input->post('pub_id')));
    if ($publication == null)
    {
      appendErrorMessage(__('Thumbnail').': '.__('non-existing id passed').'.<br/>');
      redirect('');
    }
    $userlogin = getUserLogin();
    if (!$userlogin->hasRights('publication_edit') || !$this->accesslevels_lib->canEditObject($publication))
    {
      appendErrorMessage(__('Thumbnail').': '.__('insufficient rights').'.<br/>');
      redirect('publications/show/'.$publication->pub_id);
    }
    $pub_id = intval($publication->pub_id);
    switch ($this->input->post('action'))
    {
      case 'pdf':
        $result = thumbnail_generate($publication, 60);  // asked for by hand: large PDFs too
        break;
      case 'upload':
        if (!isset($_FILES['image']) || $_FILES['image']['error'] != UPLOAD_ERR_OK || !is_uploaded_file($_FILES['image']['tmp_name'])) {
          $tooLarge = isset($_FILES['image']) && in_array($_FILES['image']['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE));
          $result = $tooLarge ? __('The image is too large.') : __('No image was received.');
        } else {
          $result = thumbnail_from_image($_FILES['image']['tmp_name'], thumbnail_dir().'/'.$pub_id.'-upload.jpg');
        }
        break;
      case 'remove':
        $files = thumbnail_files();
        thumbnail_remove($pub_id, isset($files[$pub_id][$pub_id.'-upload.jpg']) ? 'upload' : 'pdf');
        $result = true;
        break;
      default:
        $result = __('Unknown action.');
    }
    if ($result === true) {
      appendMessage(__('The thumbnail was updated.').'<br/>');
    } else {
      appendErrorMessage(__('Thumbnail').': '.e($result).'<br/>');
    }
    redirect('publications/show/'.$pub_id);
  }

  /** publications/fieldvalues: the values stored for a field of the edit form (POST 'field'), with how many
      publications use each, most used first, for its suggestions. JSON: [[value, count], ...]. */
  function fieldvalues()
  {
    $userlogin = getUserLogin();
    $field = (string) $this->input->post('field');
    $fields = array('journal', 'booktitle', 'publisher', 'series', 'school', 'institution', 'location', 'address',
                    'organization', 'howpublished');
    $counts = array();
    if (!$userlogin->hasRights('publication_edit')) {
      $counts = array();
    } else if ($field == 'keywords') {
      $Q = $this->db->query("SELECT k.keyword, COUNT(l.pub_id) AS n FROM ".AIGAION_DB_PREFIX."keywords k
                             LEFT JOIN ".AIGAION_DB_PREFIX."publicationkeywordlink l ON l.keyword_id = k.keyword_id
                             GROUP BY k.keyword_id, k.keyword");
      foreach ($Q->result() as $row) {
        $counts[$row->keyword] = (isset($counts[$row->keyword]) ? $counts[$row->keyword] : 0) + intval($row->n);
      }
    } else if (in_array($field, $fields)) {
      // Counted here, so that spellings that differ only in case or accents stay apart
      $Q = $this->db->query("SELECT ".$field." AS value FROM ".AIGAION_DB_PREFIX."publication WHERE ".$field." != ''");
      foreach ($Q->result() as $row) {
        $value = trim($row->value);
        $counts[$value] = (isset($counts[$value]) ? $counts[$value] : 0) + 1;
      }
    }
    arsort($counts);
    $result = array();
    foreach (array_slice($counts, 0, 3000, true) as $value => $n) {
      $result[] = array((string) $value, $n);
    }
    $this->output->set_header('Content-Type: application/json; charset=utf-8');
    $this->output->set_header('Cache-Control: no-store');
    $this->output->set_output(json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE));
  }

  /** publications/rankingfor: the journal ranking stored with another article of the same journal (POST
      'journal'), of the same year (POST 'year') or else the closest one, to copy it into the form. JSON:
      {year, pub_id, title, fields: {rank_*, impact_factor}}, or null. */
  function rankingfor()
  {
    include_once(APPPATH.'helpers/my_userfields.php');
    $userlogin = getUserLogin();
    $journal = trim((string) $this->input->post('journal'));
    $year = intval($this->input->post('year'));
    $result = null;
    if ($userlogin->hasRights('publication_edit') && $journal != '') {
      $Q = $this->db->query("SELECT pub_id, title, year, userfields FROM ".AIGAION_DB_PREFIX."publication
                             WHERE pub_type = 'Article' AND journal = ".$this->db->escape($journal)."
                               AND pub_id != ".intval($this->input->post('pub_id'))."
                               AND userfields LIKE '%rank_pos_in_category=%'
                             ORDER BY ".($year > 0 ? "ABS(CAST(year AS SIGNED) - ".$year."), " : "")."year DESC, pub_id DESC");
      foreach ($Q->result() as $row) {
        $map = my_parse_pub_userfields($row);
        if (count(pub_get_ranking($map)) == 0) {
          continue;
        }
        $fields = array();
        foreach (array('rank_indexname', 'rank_pos_in_category', 'rank_num_in_category', 'rank_cat_name', 'impact_factor') as $name) {
          $fields[$name] = isset($map[$name]) ? $map[$name] : '';
        }
        $result = array('year' => $row->year, 'pub_id' => intval($row->pub_id), 'title' => $row->title, 'fields' => $fields);
        break;
      }
    }
    $this->output->set_header('Content-Type: application/json; charset=utf-8');
    $this->output->set_header('Cache-Control: no-store');
    $this->output->set_output(json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE));
  }

  function review($publication, $review_data)
  {
    $oldpublication = $this->publication_db->getByID($publication->pub_id); //needed to check access levels, as post data may be rigged
    $userlogin      = getUserLogin();
    $user           = $this->user_db->getByID($userlogin->userID());
    if ((!$userlogin->hasRights('publication_edit'))
         || (($oldpublication == null) && ($review_data['edit_type']!='add'))
         || (!$this->accesslevels_lib->canEditObject($oldpublication) && ($oldpublication != null))
        ) 
    {
      appendErrorMessage(__('Review publication').': '.__('insufficient rights').'.<br/>');
      redirect('');
    }

    $header ['title']       = __("Review publication");
    $header ['javascripts'] = array();
    $content['publication'] = $publication;
    $content['review']      = $review_data;
    
    //get output
    $output  = $this->load->view('header',              $header,  true);
    $output .= $this->load->view('publications/review', $content, true);
    $output .= $this->load->view('footer',              '',       true);
    
    //set output
    $this->output->set_output($output);
  }

/**
    publications/subscribe
    
    Susbcribes a publication to a topic. Is normally called async, without processing the
    returned partial, by clicking a subscribe link in a topic tree rendered by 
    subview 'publicationsubscriptiontreerow' 
    
	Fails with error message when one of:
	    susbcribe requested for non-existing topic or publication
	    insufficient user rights
	    
	Parameters passed via URL:
	    3rd segment: topic_id
	    4rd segment: publication_id 
	         
    Returns a partial html fragment:
        an empty div if successful
        an div containing an error message, otherwise
    
    */
    function subscribe() {    
        $topic_id = $this->uri->segment(3,-1);
        $pub_id = $this->uri->segment(4,-1);
        
        $publication = $this->publication_db->getByID($pub_id);
        if ($publication == null) {
            echo "<div class='errormessage'>".__("Subscribe topic").": ".__("non-existing id passed").".</div>";
            return;
        }

        $config = array('publicationId'=>$pub_id);
        $topic = $this->topic_db->getByID($topic_id,$config);
        
        if ($topic == null) {
            echo "<div class='errormessage'>".__("Subscribe topic").": ".__("non-existing id passed").".</div>";
            return;
        }
        //do subscribe
        $topic->subscribePublication();

        echo "<div/>";
    }    
    
        
    /**
    publications/unsubscribe
    
    Unsusbcribes a publication from a topic. Is normally called async, without processing the
    returned partial, by clicking a subscribe link in a topic tree rendered by 
    subview 'publicationsubscriptiontreerow' 
    
	Fails with error message when one of:
	    unsusbcribe requested for non-existing topic or publication
	    insufficient user rights
	    
	Parameters passed via URL:
	    3rd segment: topic_id
	    4rd segment: publication_id 
	         
    Returns a partial html fragment:
        an empty div if successful
        an div containing an error message, otherwise
    
    */
    function unsubscribe() {    
        $topic_id = $this->uri->segment(3,-1);
        $pub_id = $this->uri->segment(4,-1);
        
        $publication = $this->publication_db->getByID($pub_id);
        if ($publication == null) {
            echo "<div class='errormessage'>".__("Unsubscribe topic").": ".__("non-existing id passed").".</div>";
            return;
        }
        $config = array('publicationId'=>$pub_id);
        $topic = $this->topic_db->getByID($topic_id,$config);
        
        if ($topic == null) {
            echo "<div class='errormessage'>".__("Unsubscribe topic").": ".__("non-existing id passed").".</div>";
            return;
        }
        //do subscribe
        $topic->unsubscribePublication();

        echo "<div/>";
    }    
    
    /**
    publications/read
    
    marks a publication as read
    
	Fails with error message when one of:
	    read requested for non-existing publication
	    insufficient user rights
	    
	Parameters passed via URL:
	    3rd segment: publication_id 
	    possibly through post: mark
	         
    Redirects to publication view
    */
    function read() {
        $pub_id = $this->uri->segment(3,-1);
        
        $publication = $this->publication_db->getByID($pub_id);
        if ($publication == null) {
            appendErrorMessage(__('Mark publication').': '.__('non-existing id passed').'.<br/>');
            redirect ('');
        }
        $userlogin = getUserLogin();
        if (!$userlogin->hasRights('note_edit')) {
            appendErrorMessage(__('Mark publication').': '.__('insufficient rights').'.<br/>');
            redirect ('publications/show/'.$publication->pub_id);
        }
        $mark = $this->input->post('mark','');
        if ($mark==0)$mark='';
        $publication->read($mark);
        redirect ('publications/show/'.$publication->pub_id);
    }
    /**
    publications/unread
    
    marks a publication as not-read
    
	Fails with error message when one of:
	    unread requested for non-existing publication
	    insufficient user rights
	    
	Parameters passed via URL:
	    3rd segment: publication_id 
	         
    Redirects to publication view
    */
    function unread() {
        $pub_id = $this->uri->segment(3,-1);
        
        $publication = $this->publication_db->getByID($pub_id);
        if ($publication == null) {
            appendErrorMessage(__('Mark publication').': '.__('non-existing id passed').'.<br/>');
            redirect ('');
        }
        $userlogin = getUserLogin();
        if (!$userlogin->hasRights('note_edit')) {
            appendErrorMessage(__('Mark publication').': '.__('insufficient rights').'.<br/>');
            redirect ('publications/show/'.$publication->pub_id);
        }
        $publication->unread();
        redirect ('publications/show/'.$publication->pub_id);
    }
    
	/**
	publications/exportEmail

	Sends the selected publication to the spesified email address(es).

	Fails with error message when one of:
		no publication selected

	Parameters passed via POST segments:
		email_pdf
		email_bibtex
		email_ris
		email_address
		email_formatted

		pub_id by url

	*/

	function exportEmail()
	{
	  $userlogin = getUserLogin();
	  if (!$userlogin->hasRights('export_email')) {
	    appendErrorMessage(__('Export through email').': '.__('insufficient rights').'.<br/>');
	    redirect('');
    }
    $this->load->library('email_export');
			
		$email_pdf = $this->input->post('email_pdf');
		$email_bibtex = $this->input->post('email_bibtex');
		$email_ris = $this->input->post('email_ris');
		$email_address = $this->input->post('email_address');
		$email_formatted = $this->input->post('email_formatted');
		$order='year';
		$recipientaddress   = $this->uri->segment(4,-1);
		$pub_id   = $this->uri->segment(3,-1);
		$publications = array($this->publication_db->getByID($pub_id));


		if (!isset($pub_id) || $pub_id == -1)
		{
		  appendErrorMessage(__('Export publication').': '.__('non-existing id passed').'.<br/>');
			redirect('');
		}
		if ($this->publication_db->getByID($pub_id)==null) //Unexpected construction. we already need the publicatino for later, no? Why not store it?
		{
			appendErrorMessage(__('Export publication').': '.__('non-existing id passed').'.<br/>');
			redirect('');
		}


		/*
			IF the recipient's address is missing or if none of the data formats are selected THEN show the format selection form.
		*/
		if(!(($email_pdf !='' || $email_bibtex !='' || $email_ris!='' || $email_formatted!='') && $email_address != ''))
		{
			$header ['title']       = __("Select export format");
			$header ['javascripts'] = array('externallinks.js');


			$content['attachmentsize']  = $this->email_export->attachmentSize($publications);
			$content['controller']	='publications/exportEmail/'.$pub_id;
			if(isset($recipientaddress))
			{
				$replace = array("AROBA", "KOMMA");
				$with   = array("@", ",");
				$content['recipientaddress'] = str_replace($replace, $with, $recipientaddress);;
			}

			//get output
			$output = $this->load->view('header',        $header,  true);
			$output .= $this->load->view('export/chooseformatEmail', $content, true);
			$output .= $this->load->view('footer',        '',       true);

			//set output
			$this->output->set_output($output);
			return;
		}
		/*
			ELSE process the request and send the email.
		*/
		else
		{
		  
			//get output
			$this->load->helper('publication');

			$headerdata = array();
			$headerdata['title'] = __('Export publication');
			$headerdata['javascripts'] = array('tree.js');
			$headerdata['exportCommand']    = 'publications/exportEmail';
			$headerdata['exportName']    = __('Export publication');

			$content['header']          = __('Export by email');
			$output = $this->load->view('header', $headerdata, true);
			$content['publications']    = $publications;

			$content['order'] = $order;




			$messageBody = __('Export from Aigaion');

			if($email_formatted || $email_bibtex)
			{
				$this->publication_db->enforceMerge = True;
				$publications = array($this->publication_db->getByID($pub_id));
				$splitpubs = $this->publication_db->resolveXref($publications,false);
				$pubs = $splitpubs[0];
				$xrefpubs = $splitpubs[1];

				$exportdata['nonxrefs'] = $pubs;
				$exportdata['xrefs']    = $xrefpubs;
				$exportdata['header']   = __('Exported publication');
				$exportdata['exportEmail']   = true;
			}


			/*
				FORMATTED text is added first. HTML format is selected because this gave nice readable text without having to change or make any views.
			*/
			if($email_formatted)
			{
				$messageBody .= "\n";
				$messageBody .= __('Formatted');
				$messageBody .= "\n";

				$exportdata['format'] = 'html';
				$exportdata['sort'] = $this->input->post('sort');
				$exportdata['style'] = $this->input->post('style');
				$messageBody .= strip_tags($this->load->view('export/'.'formattedEmail', $exportdata, True));
			}

			/*
				BIBTEX added.
			*/
			if($email_bibtex)
			{
				$messageBody .= "\n";
				$messageBody .= 'BibTeX';
				$messageBody .= "\n";
				$messageBody .= strip_tags($this->load->view('export/'.'bibtexEmail', $exportdata, True));
			}
			/*
				RIS added.
			*/
			if($email_ris)
			{
				$messageBody .= "\n";
				$messageBody .= 'RIS';
				$messageBody .= "\n";

				$this->publication_db->suppressMerge = False;
				$publications = array($this->publication_db->getByID($pub_id));
				$splitpubs = $this->publication_db->resolveXref($publications,false);
				$pubs = $splitpubs[0];
				$xrefpubs = $splitpubs[1];

				#send to right export view
				$exportdata['nonxrefs'] = $pubs;
				$exportdata['xrefs']    = $xrefpubs;
				$exportdata['header']   = __('Exported publication');
				$exportdata['exportEmail']   = true;

				$messageBody .= strip_tags($this->load->view('export/'.'risEmail', $exportdata, True));

			}


			/*
				If PDFs are not selected the publication array is removed and no attachments will be added.
			*/
			if(!$email_pdf)
			{
				$publications = array();
			}

			/*
				Sending MAIL.
			*/
			if($this->email_export->sendEmail($email_address, $messageBody, $publications))
			{
				$output .= __('Mail sent successfully');
			}
			else
			{
				appendErrorMessage(__('Something went wrong when exporting the publications. Did you input a correct email address?').' <br />');
				redirect('');
			}

			$output .= $this->load->view('footer','', true);

			//set output
			$this->output->set_output($output);
		}
	}
}
?>