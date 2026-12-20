<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?><?php
/** This class regulates the database access for Authors. Several accessors are present that return an Author or 
array of Authors. 

Authors can be known under more than one name, e.g. when they marry, or when they write their name differently in different papers. 
These aliases are known as "synonyms": an author can be synonym_of a primary author (stored in the synonym_of variable)

*/
class Author_db {
  
  
  function __construct()
  {
  }

  function getByID($author_id)
  {
        $CI = &get_instance();
    //retrieve one author row	  
    $Q = $CI->db->get_where('author',array('author_id' =>$author_id));
    if ($Q->num_rows() == 1) 
    {
      //load the author
      return $this->getFromRow($Q->row());
    }
    else 
      return false;
  }

  /** The author with this id or, if it was merged into another one, the author it was merged into.
      For pages that show an author, so that old links keep working; changes use getByID(). */
  function getCurrentByID($author_id)
  {
    $author = $this->getByID($author_id);
    if ($author == null && ctype_digit((string) $author_id)) {
      $CI = &get_instance();
      $Q = $CI->db->query("SELECT new_id FROM ".$this->redirectTable()." WHERE old_id = ".intval($author_id));
      if ($Q->num_rows() == 1) {
        $author = $this->getByID($Q->row()->new_id);
      }
    }
    return $author;
  }

  /** The table that maps the ids of merged authors to the author each one was merged into. It is
      created when first needed: a schema version change would log out every user until an upgrade. */
  function redirectTable() {
    $CI = &get_instance();
    $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."authorredirect (
                      old_id int unsigned NOT NULL,
                      new_id int unsigned NOT NULL,
                      PRIMARY KEY (old_id),
                      KEY new_id (new_id)
                    ) ENGINE=InnoDB");
    return AIGAION_DB_PREFIX."authorredirect";
  }
  
  function getByExactName($firstname = "", $von = "", $surname = "", $jr = '')
  {
    //this function cannot operate on the cleanname; because then we can never have two different authors that just differn in e.g. diacritics.
    $CI = &get_instance();
    $CI->load->library('bibtex2utf8');
    $CI->load->helper('utf8_to_ascii');
    //check if there is input, if not fail
    if (!($firstname || $von || $surname || $jr))
      return false;
      
    //do the query
    if (getConfigurationSetting('CONVERT_BIBTEX_TO_UTF8')!='FALSE') {
      $Q = $CI->db->get_where('author',array('firstname' => $CI->bibtex2utf8->bibCharsToUtf8FromString($firstname)
                                         ,'von' => $CI->bibtex2utf8->bibCharsToUtf8FromString($von)
                                         ,'surname' => $CI->bibtex2utf8->bibCharsToUtf8FromString($surname)
                                         ,'jr' => $CI->bibtex2utf8->bibCharsToUtf8FromString($jr)));
    } else {
      $Q = $CI->db->get_where('author',array('firstname' =>$firstname
                                         ,'von' => $von
                                         ,'surname' => $surname
                                         ,'jr' => $jr));
    }
    //only when a single result is found, load the result. Else fail
    if ($Q->num_rows() == 1)
      return $this->getFromRow($Q->row());
    else
      return null;
  }
  
  function setByName($firstname = "", $von = "", $surname = "", $jr = '')
  {
    $CI = &get_instance();
    $CI->load->library('bibtex2utf8');
    //check if there is input, if not fail
    if (!($firstname || $von || $surname || $jr))
      return null;
    
    //pack into array
    if (getConfigurationSetting('CONVERT_BIBTEX_TO_UTF8')!='FALSE') {
      $authorArray = array("firstname" => $CI->bibtex2utf8->bibCharsToUtf8FromString($firstname), "von" => $CI->bibtex2utf8->bibCharsToUtf8FromString($von), "surname" =>$CI->bibtex2utf8->bibCharsToUtf8FromString($surname), "jr" =>$CI->bibtex2utf8->bibCharsToUtf8FromString($jr));
    } else {
      $authorArray = array("firstname" => $firstname, "von" => $von, "surname" => $surname, "jr" => $jr);
    }
    
    //load from array
    return $this->getFromArray($authorArray);
  }
  
  function getFromArray($authorArray)
  {
    return $this->getFromRow($authorArray);
  }
  
  function getFromRow($R)
  {
    $author = new Author;
    foreach ($R as $key => $value)
    {
        $author->$key = $value;
    }
    return $author;
  }
  
  function getFromPost()
  {
    $CI = &get_instance();
    $CI->load->helper('cleanname');
    $CI->load->library('bibtex2utf8');
    //create the array with variables to retrieve
    $fields = array('author_id',
                    //'specialchars', no! specialchars var is not set in edit form.
                    'cleanname',
                    'firstname',
                    'von',
                    'surname',
                    'jr',
                    'email',
                    'url',
                    'institute',
                    'synonym_of'
                   );
    
    $author = new Author;
    
    //retrieve all fields
    foreach ($fields as $key)
    {
      $author->$key = trim($CI->input->post($key));
    }
    
    //fetch custom fields
    $author->customfields = $CI->customfields_db->getFromPost('author');

    //check for specialchars
    $specialfields = array('firstname', 'von', 'surname', 'jr', 'institute');
    if (getConfigurationSetting('CONVERT_BIBTEX_TO_UTF8')!='FALSE') {
      foreach ($specialfields as $field)
      {
        //remove bibchars
        $author->$field = $CI->bibtex2utf8->bibCharsToUtf8FromString($author->$field);
      }
      foreach($author->customfields as $field => $value)
      {
        $author->customfields[$field]['value'] = $CI->bibtex2utf8->bibCharsToUtf8FromString($value['value']);
      }
    }
    
    $author->cleanname = authorCleanName($author);
    return $author;
  }
  
  function getAuthorCount() {
  	$CI = &get_instance();
  	return $CI->db->count_all("author");

  }
  function add($author)
  {
        $CI = &get_instance();
        $CI ->load->library('bibtex2utf8');
        $CI ->load->helper('cleanname');
    //fields that are to be submitted
    $fields = array('specialchars',
                    'cleanname',
                    'firstname',
                    'von',
                    'surname',
                    'jr',
                    'email',
                    'url',
                    'institute',
                    'synonym_of'
                   );
    
    //check for specialchars
    $specialfields = array('firstname', 'von', 'surname', 'jr', 'institute');
    if (getConfigurationSetting('CONVERT_BIBTEX_TO_UTF8')!='FALSE') {
      foreach ($specialfields as $field)
      {
        //remove bibchars
        $author->$field = $CI->bibtex2utf8->bibCharsToUtf8FromString($author->$field);
      }
      foreach($author->getCustomFields() as $field => $value)
      {
        $author->customfields[$field]['value'] = $CI->bibtex2utf8->bibCharsToUtf8FromString($value['value']);
      }
    }
    
    //create cleanname
    $author->cleanname = authorCleanName($author);
    
    //get the data to store in the database
    $data = array();
    foreach($fields as $field)
      $data[$field] = $author->$field;
    
    //insert into database using active record helper
    $CI->db->insert('author', $data);
    
    //update this author's author_id
    $author->author_id = $CI->db->insert_id();
    
    //add custom fields
    $CI->customfields_db->addForID($author->author_id, $author->getCustomFields());

    return $author;
  }
  
  function update($author)
  {
    $CI = &get_instance();
    $CI->load->library('bibtex2utf8');
    $CI->load->helper('cleanname');
    //fields that are to be updated
    $fields = array('specialchars',
                    'cleanname',
                    'firstname',
                    'von',
                    'surname',
                    'jr',
                    'email',
                    'url',
                    'institute'
                   );
    //synonym data only allowed for authors that are not a primary themselves:
    if (!$this->hasSynonyms($author)) $fields[] = 'synonym_of';
    //check for specialchars
    $specialfields = array('firstname', 'von', 'surname', 'jr', 'institute');
    if (getConfigurationSetting('CONVERT_BIBTEX_TO_UTF8')!='FALSE') {
      foreach ($specialfields as $field)
      {
        $author->$field = $CI->bibtex2utf8->bibCharsToUtf8FromString($author->$field);
      }
      foreach($author->getCustomFields() as $field => $value)
      {
        $author->customfields[$field]['value'] = $CI->bibtex2utf8->bibCharsToUtf8FromString($value['value']);
      }
  }
    
    //create cleanname
    $author->cleanname = authorCleanName($author);
    
    //get the data to store in the database
    $data = array();
    foreach($fields as $field)
      $data[$field] = $author->$field;
    
    //update database using active record helper
    $CI->db->where('author_id', $author->author_id);
    $CI->db->update('author', $data);
    
    //update custom fields
    $CI->customfields_db->updateForID($author->author_id, $author->getCustomFields());

    //update 'cleanauthor' for all publications where this author is author
    $relevantPubsQ = $CI->db->get_where('publicationauthorlink',array('author_id'=>$author->author_id));
    foreach ($relevantPubsQ->result() as $relevantPubR)
    {
      $this->refreshCleanAuthor($relevantPubR->pub_id);
    }
    return $author;
  }
  
    /** delete given object. where necessary cascade. Checks for edit and read rights on this object and all cascades
    in the _db class before actually deleting. 
    Returns TRUE or FALSE depending on whether the operation was successful. */
    function delete($author) {
        $CI = &get_instance();
        $userlogin = getUserLogin();
        //collect all cascaded to-be-deleted-id's: none
        //check rights
        //check, all through the cascade, whether you can read AND edit that object
        if (!$userlogin->hasRights('publication_edit')) {
            //if not, for any of them, give error message and return
            appendErrorMessage(__('Cannot delete author').': '.__('insufficient rights').'.<br/>');
            return;
        }
        if (empty($author->author_id)) {
            appendErrorMessage(__('Cannot delete author').': '.__('erroneous ID').'.<br/>');
            return;
        }
        //no delete for authors with publications. check through tables, not through object
        $Q = $CI->db->get_where('publicationauthorlink',array('author_id'=>$author->author_id));
        if ($Q->num_rows()>0) {
            appendErrorMessage(__('Cannot delete author').': '.__('still has publications (possibly invisible...). Do you need a quick way to delete all publications for an author? Add them to the bookmarklist, then delete them from there...').'.<br/>');
            return false;
        }
        
        //delete customfields
        $CI->customfields_db->deleteForAuthor($author->author_id);
        
        //otherwise, delete all dependent objects by directly accessing the rows in the table 
        $CI->db->delete('author',array('author_id'=>$author->author_id));
        //delete links
        $CI->db->delete('publicationauthorlink',array('author_id'=>$author->author_id));
        // and the research groups, photo and profile of the author
        $this->authorGone($author->author_id, 0);
        //add the information of the deleted rows to trashcan(time, data), in such a way that at least manual reconstruction will be possible
    }    
     
    
  function validate($author)
  {
        $CI = &get_instance();
    $validate_conditional = array();
    
    //we require at least the first or the surname
    $validate_conditional[] = 'firstname';
    $validate_conditional[] = 'surname';

    $validation_message   = '';
    $conditional_field_text = '';
    $conditional_validation = false;
    foreach ($validate_conditional as $key)
    {
      if (trim($author->$key) != '')
      {
        $conditional_validation = true;
      }
      $conditional_field_text .= $key.", ";
    }
    if (!$conditional_validation)
    {
      $validation_message .= sprintf(__("One of the fields %s is required"),$conditional_field_text).".<br/>\n";
    }
  
    if ($validation_message != '')
    {
      appendErrorMessage(__("Changes not committed").":<br/>\n".$validation_message);
      return false;
    }
    else
      return true;
  }

  function deleteAuthor($author)
  {
        $CI = &get_instance();
    //only delete a valid object
    if ($author->author_id == 0)
      return false;
      
    //remove all links to this author
/*
TODO:
- remove publicationauthorlinks
- remove other (new?) authorlinks
*/
    //remove the actual author
    $this->db->where('author_id', $author->author_id);
    $this->db->delete('author');
    
    //if the delete was succesful, only one single row is affected
    //please note: mysql returns 0 affected rows, CI has a work-around
    //in the db class.
    if ($this->db->affected_rows() == 1)
      return true;
    else
      return false;
  }
  
  function getAllAuthors($include_synonyms = true)
  {
    $CI = &get_instance();
    $result = array();
    
    //get all authors from the database, order by cleanname
    $CI->db->orderby('cleanname');
    if (!$include_synonyms) 
    {
      $CI->db->where('synonym_of','0');
    }
      
    $Q = $CI->db->get('author');
    
    //retrieve results or fail
    foreach ($Q->result() as $row)
    {
      $next = $this->getFromRow($row);
      if ($next != null)
      {
        $result[] = $next;
      }
    }
    return $result;
  }
  
  //returns all authors that are visible to the user
  function getAllVisibleAuthors()
  {
    $CI = &get_instance();
    $userlogin=getUserLogin();
    
    if ($userlogin->hasRights('read_all_override'))
      return $this->getAllAuthors();
      
    if ($userlogin->isAnonymous()) //get only public authors
    {
      $Q = $CI->db->query("SELECT DISTINCT ".AIGAION_DB_PREFIX."author.* FROM ".AIGAION_DB_PREFIX."author, ".AIGAION_DB_PREFIX."publicationauthorlink, ".AIGAION_DB_PREFIX."publication
                           WHERE ".AIGAION_DB_PREFIX."publication.derived_read_access_level = 'public'
                           AND ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".AIGAION_DB_PREFIX."publication.pub_id 
                           AND ".AIGAION_DB_PREFIX."author.author_id = ".AIGAION_DB_PREFIX."publicationauthorlink.author_id
                           ORDER BY ".AIGAION_DB_PREFIX."author.cleanname");
    }
    else //get all non-private authors and authors for publications that belong to the user
    {
      $Q = $CI->db->query("SELECT DISTINCT ".AIGAION_DB_PREFIX."author.* FROM ".AIGAION_DB_PREFIX."author, ".AIGAION_DB_PREFIX."publicationauthorlink, ".AIGAION_DB_PREFIX."publication
                           WHERE (".AIGAION_DB_PREFIX."publication.derived_read_access_level != 'private' 
                                  OR ".AIGAION_DB_PREFIX."publication.user_id = ".$userlogin->userId().")
                           AND ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".AIGAION_DB_PREFIX."publication.pub_id 
                           AND ".AIGAION_DB_PREFIX."author.author_id = ".AIGAION_DB_PREFIX."publicationauthorlink.author_id
                           ORDER BY ".AIGAION_DB_PREFIX."author.cleanname");
    }
    
    //retrieve results or fail                       
    foreach ($Q->result() as $row)
    {
      $next = $this->getFromRow($row);
      if ($next != null)
      {
        $result[] = $next;
      }
    }
    return $result;
    
  }  
  
  function getAuthorsLike($cleanname)
  {
    $CI = &get_instance();
    //select all authors from the database where the cleanname begins with the characters
    //as given in $cleanname
    $CI->db->orderby('cleanname');
    $CI->db->like('cleanname',$cleanname);
    $Q = $CI->db->get('author');
    
    //retrieve results or fail
    $result = array();
    foreach ($Q->result() as $row)
    {
      $next = $this->getFromRow($row);
      if ($next != null)
      {
        $result[] = $next;
      }
    }
    
    return $result;

  }
  function getVisibleAuthorsLike($cleanname)
  {
    $CI = &get_instance();
    $userlogin = getUserLogin();
    
    //select all authors from the database where the cleanname begins with the characters
    //as given in $cleanname
    if ($userlogin->hasRights('read_all_override'))
      return $this->getAuthorsLike($cleanname);
      
    if ($userlogin->isAnonymous()) //get only public authors
    {
      $Q = $CI->db->query("SELECT DISTINCT ".AIGAION_DB_PREFIX."author.* FROM ".AIGAION_DB_PREFIX."author, ".AIGAION_DB_PREFIX."publicationauthorlink, ".AIGAION_DB_PREFIX."publication
                           WHERE ".AIGAION_DB_PREFIX."author.cleanname LIKE ".$CI->db->escape('%'.$cleanname.'%')."
                           AND ".AIGAION_DB_PREFIX."publication.derived_read_access_level = 'public'
                           AND ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".AIGAION_DB_PREFIX."publication.pub_id 
                           AND ".AIGAION_DB_PREFIX."author.author_id = ".AIGAION_DB_PREFIX."publicationauthorlink.author_id
                           ORDER BY ".AIGAION_DB_PREFIX."author.cleanname");
    }
    else //get all non-private authors and authors for publications that belong to the user
    {
      $Q = $CI->db->query("SELECT DISTINCT ".AIGAION_DB_PREFIX."author.* FROM ".AIGAION_DB_PREFIX."author, ".AIGAION_DB_PREFIX."publicationauthorlink, ".AIGAION_DB_PREFIX."publication
                           WHERE ".AIGAION_DB_PREFIX."author.cleanname LIKE ".$CI->db->escape('%'.$cleanname.'%')."
                           AND (".AIGAION_DB_PREFIX."publication.derived_read_access_level != 'private' 
                                  OR ".AIGAION_DB_PREFIX."publication.user_id = ".$userlogin->userId().")
                           AND ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".AIGAION_DB_PREFIX."publication.pub_id 
                           AND ".AIGAION_DB_PREFIX."author.author_id = ".AIGAION_DB_PREFIX."publicationauthorlink.author_id
                           ORDER BY ".AIGAION_DB_PREFIX."author.cleanname");
    }
    
    //retrieve results or fail
    $result = array();
    foreach ($Q->result() as $row)
    {
      $next = $this->getFromRow($row);
      if ($next != null)
      {
        $result[] = $next;
      }
    }
    
    return $result;
  }
  
  function getForPublication($pub_id, $is_editor = 'N')
  {
    $CI = &get_instance();
    $result = array();
    
    //retrieve authors and editors
    $Q = $CI->db->query("SELECT ".AIGAION_DB_PREFIX."author.* FROM ".AIGAION_DB_PREFIX."author, ".AIGAION_DB_PREFIX."publicationauthorlink 
                           WHERE ".AIGAION_DB_PREFIX."author.author_id = ".AIGAION_DB_PREFIX."publicationauthorlink.author_id
                           AND ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".$CI->db->escape($pub_id)."
                           AND ".AIGAION_DB_PREFIX."publicationauthorlink.is_editor = ".$CI->db->escape($is_editor)."
                           ORDER BY ".AIGAION_DB_PREFIX."publicationauthorlink.rank");
    
    //retrieve results or fail                       
    foreach ($Q->result() as $row)
    {
      $next = $this->getFromRow($row);
      if ($next != null)
      {
        $result[] = $next;
      }
    }

    return $result;
  }
  
  function getPublicationCount($author_id) {
    $CI = &get_instance();
    $CI->db->select("author_id");
    $CI->db->distinct();
    $CI->db->where(array('author_id'=>$author_id));
    $CI->db->from("publicationauthorlink");
    return $CI->db->count_all_results();
  } 

  /** ensure that all authors in this list are in the database. Also, remove duplicate authors from the list. */  
  function ensureAuthorsInDatabase($authors)
  {
    $CI = &get_instance();
    if (!is_array($authors))
      return null;
      
    $tempresult = array();
    foreach ($authors as $author)
    {
      $current      = $this->getByExactName($author->firstname, $author->von, $author->surname, $author->jr);
      if ($current == null)
        $current    = $this->add($author);
      
      $tempresult[] = $current;
    }
    //silently drop duplicate authors from list
    $authorids = array();
    $authors = array();
    foreach ($tempresult as $a)
    {
      if (!in_array($a->author_id,$authorids))
      {
        $authorids[] = $a->author_id;
        $authors[] = $a;
      }
      else
      {
        appendMessage(__("Dropped duplicate author")."<br/>");
      }
    }

    return $authors;
  }
  
  /** if no similar authors found, returns null.
  else, returns an array with two items:
   [] a review message
   [] an array of arrays of similar author ids (for each author)
  */
  function review($authors)
  {
    $CI = &get_instance();
    $CI->load->helper('author_match');
    if (!is_array($authors))
      return null;
    
    $result_message   = "";
    $all_similar_authors = array();
    
    //get database author array
    $CI->db->select('author_id, firstname, von, surname');
    $Q = $CI->db->get('author');
    $db_authors = $Q->result();
    
    
    //check availability of the authors in the database
    foreach ($authors as $author)
    {
      $similar_authors = array();
      if ($this->getByExactName($author->firstname, $author->von, $author->surname, $author->jr) == null)
      {
        //no exact match, or more than one authors exist in the database
        
        // Likely the same person, best match first
        $db_distances = $this->similarityScores($author, $db_authors);
        //are there similar authors?
        if (count($db_distances) > 0)
        {
          $authorname = $author->getName('lvf');
          if ($author->institute!='')
          {
            $authorname .= ', '.addslashes ($author->institute);
          }
          if ($author->email!='')
          {
            $authorname .= ', '.addslashes ($author->email);
          }

          $result_message .= __("Found similar authors for")." <b>&quot;".$authorname."&quot;</b>:<br/>\n";
          $result_message .= "<ul>\n";
          foreach($db_distances as $key => $value)
          {
            $otherauthor = $this->getByID($key);
            $otherauthorname = $otherauthor->getName('lvf');
            if ($otherauthor->institute!='')
            {
              $otherauthorname .= ', '.addslashes ($otherauthor->institute);
            }
            if ($otherauthor->email!='')
            {
              $otherauthorname .= ', '.addslashes ($otherauthor->email);
            }
            $result_message .= "<li>".$otherauthorname."</li>\n";
            $similar_authors[] = $otherauthor->author_id;
          }
          $result_message .= "</ul>\n";
        }
      } else {
        //exact match! this author exists!
      }
      $all_similar_authors[] = $similar_authors;
    }
    if ($result_message != "")
    {
      $result_message .= __("Please review the entered authors").".<br/>\n";
      return array($result_message,$all_similar_authors);
    }
    else
      return null;
  }

  /** returns a list of the authors that are likely the same person (possibly empty), best match first.
      The method does only check main authors, synonyms are not checked. */
  function getSimilarAuthors($author) {
    $result = array();
    //return when this is a synonym of a main author.
    if ($author->synonym_of != '0')
      return $result;
    $CI = &get_instance();
    $CI->load->helper('author_match');
    $CI->db->select('author_id, firstname, von, surname');
    //do not return synonyms of this author
    $CI->db->where('synonym_of !=', $author->author_id);
    $Q = $CI->db->get('author');
    $distinct = $this->distinctFrom($author->author_id);
    foreach ($this->similarityScores($author, $Q->result()) as $author_id => $score) {
      if (isset($distinct[$author_id])) {
        continue;
      }
      $similar = $this->getByID($author_id);
      if ($similar != null) {
        $result[] = $similar;
      }
    }
    return $result;
  }

  /** Scores (helpers/author_match_helper.php) of the given database rows that are likely the same person
      as $author, by author_id, highest first. $author itself is left out. */
  function similarityScores($author, $rows) {
    $scores = array();
    foreach ($rows as $R) {
      if ($R->author_id != $author->author_id) {
        $score = author_match_score($author, $R);
        if ($score >= AUTHOR_MATCH_SIMILAR) {
          $scores[$R->author_id] = $score;
        }
      }
    }
    arsort($scores, SORT_NUMERIC);
    return $scores;
  }

  /** The parts (firstname, von, surname, jr) of a name typed as text, or null. "Last, First" is read as
      in BibTeX; "First Last" is split where the known names suggest (author_match_split_point()). */
  function guessNameParts($text) {
    $CI = &get_instance();
    $CI->load->helper('author_match');
    $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
    $words = ($text == '') ? array() : $CI->parsecreators->explodeString(' ', $text);  // keeps {braced words} whole
    if (strpos($text, ',') === false && count($words) > 1) {
      $firstCount = array();
      $lastCount = array();
      foreach ($CI->db->query("SELECT firstname, von, surname FROM ".AIGAION_DB_PREFIX."author")->result() as $R) {
        foreach (author_match_first_name_words($R->firstname) as $w) {
          $firstCount[$w] = isset($firstCount[$w]) ? $firstCount[$w] + 1 : 1;
        }
        foreach (author_match_words($R->von.' '.$R->surname) as $w) {
          $lastCount[$w] = isset($lastCount[$w]) ? $lastCount[$w] + 1 : 1;
        }
      }
      $k = author_match_split_point($words, $firstCount, $lastCount);
      $text = implode(' ', array_slice($words, $k)).', '.implode(' ', array_slice($words, 0, $k));
    }
    $parsed = $CI->parsecreators->parse($text);
    return (is_array($parsed) && count($parsed) > 0) ? $parsed[0] : null;
  }

  /** The known author for name parts parsed from BibTeX (parsecreators->parse()), or else a new one, not
      stored yet. A name written "First Last" is tried at every split point against the known authors,
      and without a match it is split as guessNameParts() does. */
  function getOrSetByParsedName($parts) {
    $CI = &get_instance();
    $exact = $this->getByExactName($parts['firstname'], $parts['von'], $parts['surname'], $parts['jr']);
    if ($exact != null) {
      return $exact;
    }
    if (empty($parts['comma']) && $parts['jr'] == '') {
      $text = trim($parts['firstname'].' '.$parts['von'].' '.$parts['surname']);
      $words = $CI->parsecreators->explodeString(' ', $text);
      for ($k = 1; $k < count($words); $k++) {
        $split = $CI->parsecreators->parse(implode(' ', array_slice($words, $k)).', '.implode(' ', array_slice($words, 0, $k)));
        if (is_array($split) && count($split) == 1) {
          $exact = $this->getByExactName($split[0]['firstname'], $split[0]['von'], $split[0]['surname'], $split[0]['jr']);
          if ($exact != null) {
            return $exact;
          }
        }
      }
      $guess = $this->guessNameParts($text);
      if ($guess != null) {
        $parts = $guess;
      }
    }
    return $this->setByName($parts['firstname'], $parts['von'], $parts['surname'], $parts['jr']);
  }

  /** The value of an author in the author lists of the publication form: the author_id, or for a new
      author not stored yet, "new:" and the encoded name parts (read back by getFromFormValue()). */
  function formValue($author) {
    if ($author->author_id) {
      return (string) intval($author->author_id);
    }
    return 'new:'.implode('|', array_map('rawurlencode', array($author->firstname, $author->von, $author->surname, $author->jr)));
  }

  /** The author for a value of formValue(): the stored one, or a new one, not stored yet. Null if unknown. */
  function getFromFormValue($value) {
    $value = trim((string) $value);
    if (strncmp($value, 'new:', 4) == 0) {
      $parts = array_map('rawurldecode', explode('|', substr($value, 4)));
      if (count($parts) != 4) {
        return null;
      }
      $author = $this->getByExactName($parts[0], $parts[1], $parts[2], $parts[3]);
      return ($author != null) ? $author : $this->setByName($parts[0], $parts[1], $parts[2], $parts[3]);
    }
    return ctype_digit($value) ? $this->getByID($value) : null;
  }

  /** Why author_match_score() gave this score, to show next to a possible duplicate. */
  function matchReason($score) {
    $reasons = array(
      100 => __('same name'),
      90  => __('same words, split differently into first name and surname'),
      80  => __('same surnames and compatible first names'),
      60  => __('one surname against two'),
      50  => __('name stored backwards, or without first name'),
    );
    return isset($reasons[$score]) ? $reasons[$score] : '';
  }

  /** "N pubs, first-last year" for each of these authors, by author_id. */
  function publicationSummaries($author_ids) {
    $CI = &get_instance();
    $ids = array_filter(array_map('intval', $author_ids));
    $result = array();
    foreach ($ids as $id) {
      $result[$id] = __('0 pubs');
    }
    if (!$ids) {
      return $result;
    }
    $year = "CASE WHEN p.actualyear REGEXP '^[0-9]{4}$' THEN p.actualyear + 0 END";
    $Q = $CI->db->query("SELECT l.author_id, COUNT(DISTINCT l.pub_id) AS pubs, MIN(".$year.") AS y1, MAX(".$year.") AS y2
                           FROM ".AIGAION_DB_PREFIX."publicationauthorlink l, ".AIGAION_DB_PREFIX."publication p
                          WHERE p.pub_id = l.pub_id AND l.author_id IN (".implode(',', $ids).")
                          GROUP BY l.author_id");
    foreach ($Q->result() as $R) {
      $text = ($R->pubs == 1) ? __('1 pub') : sprintf(__('%d pubs'), $R->pubs);
      if ($R->y1 != null) {
        $text .= ', '.(($R->y1 == $R->y2) ? $R->y1 : $R->y1.'-'.$R->y2);
      }
      $result[$R->author_id] = $text;
    }
    return $result;
  }

  /** The table of pairs of authors marked as different people, so that they are not proposed as
      duplicates again. Created when first needed, as redirectTable(). */
  function distinctTable() {
    $CI = &get_instance();
    $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."authordistinct (
                      author_a int unsigned NOT NULL,
                      author_b int unsigned NOT NULL,
                      PRIMARY KEY (author_a, author_b)
                    ) ENGINE=InnoDB");
    return AIGAION_DB_PREFIX."authordistinct";
  }

  /** Marks two authors as different people. */
  function markDistinct($author_a, $author_b) {
    $CI = &get_instance();
    $a = min(intval($author_a), intval($author_b));
    $b = max(intval($author_a), intval($author_b));
    if ($a > 0 && $a != $b) {
      $CI->db->query("INSERT IGNORE INTO ".$this->distinctTable()." (author_a, author_b) VALUES (".$a.", ".$b.")");
    }
  }

  /** The ids of the authors marked as different people from this one, as keys. */
  function distinctFrom($author_id) {
    $CI = &get_instance();
    $result = array();
    $id = intval($author_id);
    $Q = $CI->db->query("SELECT author_a, author_b FROM ".$this->distinctTable()." WHERE author_a = ".$id." OR author_b = ".$id);
    foreach ($Q->result() as $R) {
      $result[$R->author_a == $id ? $R->author_b : $R->author_a] = true;
    }
    return $result;
  }

  /** Main authors that are likely the same person, for the duplicates page, as groups of authors linked by
      pairs, most likely first. Each group has 'authors' (author_id => array of 'author', 'pubs', 'years')
      and 'pairs' (arrays of 'a' and 'b', the ids with 'a' the more complete name, 'score', 'shared_pubs'
      and 'shared_coauthors', a list of names). Pairs marked as different people are left out. */
  function getPossibleDuplicates() {
    $CI = &get_instance();
    $CI->load->helper('author_match');
    $authors = array();
    $names = array();
    $Q = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."author");
    foreach ($Q->result() as $R) {
      $authors[$R->author_id] = $this->getFromRow($R);
      if ($R->synonym_of == 0) {
        $names[$R->author_id] = author_match_prepare($R);
      }
    }
    $distinct = array();
    foreach ($CI->db->query("SELECT author_a, author_b FROM ".$this->distinctTable())->result() as $R) {
      $distinct[min($R->author_a, $R->author_b).'-'.max($R->author_a, $R->author_b)] = true;
    }
    $pairs = array();
    $ids = array_keys($names);
    $n = count($ids);
    for ($i = 0; $i < $n; $i++) {
      for ($j = $i + 1; $j < $n; $j++) {
        $score = author_match_prepared_score($names[$ids[$i]], $names[$ids[$j]]);
        if ($score >= AUTHOR_MATCH_SIMILAR && !isset($distinct[min($ids[$i], $ids[$j]).'-'.max($ids[$i], $ids[$j])])) {
          $pairs[] = array('a' => $ids[$i], 'b' => $ids[$j], 'score' => $score);
        }
      }
    }
    if (!$pairs) {
      return array();
    }

    // Evidence: publications and years of each author, and the authors they share publications with
    $pubs = array();
    $years = array();
    $pubAuthors = array();
    $Q = $CI->db->query("SELECT l.author_id, l.pub_id, p.actualyear
                           FROM ".AIGAION_DB_PREFIX."publicationauthorlink l, ".AIGAION_DB_PREFIX."publication p
                          WHERE p.pub_id = l.pub_id");
    foreach ($Q->result() as $R) {
      $pubs[$R->author_id][$R->pub_id] = true;
      $pubAuthors[$R->pub_id][$R->author_id] = true;
      if (intval($R->actualyear) > 0) {
        $years[$R->author_id][] = intval($R->actualyear);
      }
    }
    $coauthors = function ($author_id) use (&$pubs, &$pubAuthors) {
      $result = array();
      foreach (isset($pubs[$author_id]) ? array_keys($pubs[$author_id]) : array() as $pub_id) {
        $result += $pubAuthors[$pub_id];
      }
      unset($result[$author_id]);
      return $result;
    };
    // The more complete name first: more full first names and surnames, then accents, then more publications
    $completeness = function ($author_id) use (&$authors, &$names, &$pubs) {
      $full = count(array_filter($names[$author_id][0], function ($w) { return strlen($w) > 1; }));
      $R = $authors[$author_id];
      $accents = preg_match('/[^\x00-\x7f]/', $R->firstname.$R->von.$R->surname) ? 1 : 0;
      return array($full + count($names[$author_id][1]), $accents, isset($pubs[$author_id]) ? count($pubs[$author_id]) : 0);
    };

    // Groups of authors linked by pairs
    $parent = array();
    $find = function ($x) use (&$parent) {
      while (isset($parent[$x]) && $parent[$x] != $x) {
        $x = $parent[$x];
      }
      return $x;
    };
    foreach ($pairs as $pair) {
      $parent[$find($pair['a'])] = $find($pair['b']);
    }
    $groups = array();
    foreach ($pairs as $pair) {
      if ($completeness($pair['b']) > $completeness($pair['a'])) {
        $pair = array('a' => $pair['b'], 'b' => $pair['a'], 'score' => $pair['score']);
      }
      $pair['shared_pubs'] = count(array_intersect_key(isset($pubs[$pair['a']]) ? $pubs[$pair['a']] : array(),
                                                       isset($pubs[$pair['b']]) ? $pubs[$pair['b']] : array()));
      $shared = array_intersect_key($coauthors($pair['a']), $coauthors($pair['b']));
      unset($shared[$pair['a']], $shared[$pair['b']]);
      $pair['shared_coauthors'] = array();
      foreach (array_keys($shared) as $author_id) {
        $pair['shared_coauthors'][] = $authors[$author_id]->getName('vlf');
      }
      sort($pair['shared_coauthors']);
      $root = $find($pair['a']);
      if (!isset($groups[$root])) {
        $groups[$root] = array('score' => 0, 'authors' => array(), 'pairs' => array());
      }
      $groups[$root]['score'] = max($groups[$root]['score'], $pair['score']);
      $groups[$root]['pairs'][] = $pair;
      foreach (array($pair['a'], $pair['b']) as $author_id) {
        if (!isset($groups[$root]['authors'][$author_id])) {
          $groups[$root]['authors'][$author_id] = array(
            'author' => $authors[$author_id],
            'pubs' => isset($pubs[$author_id]) ? count($pubs[$author_id]) : 0,
            'years' => isset($years[$author_id]) ? array(min($years[$author_id]), max($years[$author_id])) : null);
        }
      }
    }
    foreach ($groups as $root => $group) {
      usort($groups[$root]['pairs'], function ($x, $y) { return $y['score'] - $x['score']; });
    }
    $groups = array_values($groups);
    usort($groups, function ($x, $y) {
      if ($x['score'] != $y['score']) {
        return $y['score'] - $x['score'];
      }
      return strcmp($x['authors'][$x['pairs'][0]['a']]['author']->cleanname, $y['authors'][$y['pairs'][0]['a']]['author']->cleanname);
    });
    return $groups;
  }
  //this function steals the publications and kills the similar author.
  //note that we should NOT steal the publications of any SYNONYMS of the source, but the synonyms should be retargeted to the target
  function merge($author, $simauthor_id) {
    $CI = &get_instance();
    //0) get author and simauthor, to verify synonym information! 
    //a synonym can ONLY be merged with its primary as TARGET.
    $simauthor = $CI->author_db->getByID($simauthor_id);
    if ($simauthor == null || $simauthor->author_id == $author->author_id)
    {
      appendErrorMessage(__("Cannot merge authors").": ".__('missing parameters').".<br/>");
      return;
    }
    if ($author->synonym_of != '0')
    {
      appendErrorMessage(__("You cannot merge authors with a synonym author as target").'.<br/>');
      return;
    }
    if (($simauthor->synonym_of != '0') && ($simauthor->synonym_of != $author->author_id))
    {
      appendErrorMessage(__("An author synonym can only be merged with the corresponding primary author").'.<br/>');
      return;
    }
    
    //1) get all publications of old, similar author, one by one.
    $pubs = $CI->publication_db->getForAuthor($simauthor_id);
    //2) reassign the publication, if appropriate rights 
    foreach ($pubs as $pub) {
        if ($CI->accesslevels_lib->canEditObject($pub)) { //reasign this publication, directly in database tables
            // As author and as editor separately: move the link, unless the target already has that role
            foreach (array('N', 'Y') as $is_editor) {
                $simlink = array('author_id' => $simauthor_id, 'pub_id' => $pub->pub_id, 'is_editor' => $is_editor);
                $targetlink = array('author_id' => $author->author_id, 'pub_id' => $pub->pub_id, 'is_editor' => $is_editor);
                if ($CI->db->get_where('publicationauthorlink', $targetlink)->num_rows() > 0) {
                    $CI->db->delete('publicationauthorlink', $simlink);
                } else {
                    $CI->db->update('publicationauthorlink', array('author_id' => $author->author_id), $simlink);
                }
            }
            $this->refreshCleanAuthor($pub->pub_id);
        }
    }
    //3) look if table contains any publication for old author (might have been inaccessible for you!)
    //   if all publications successfully reassigned, kill old similar author, else give warning
    $remainingPubsQ = $CI->db->get_where('publicationauthorlink',array('author_id'=>$simauthor_id));
    if ($remainingPubsQ->num_rows() > 0) {
        appendErrorMessage(__('There are some publications that could not be reassigned due to access rights'));
    } else {
        $CI->db->delete('author',array('author_id'=>$simauthor_id));
        $CI->customfields_db->deleteForAuthor($simauthor_id);
        // Links to the merged author, and to the authors merged into it before, lead to the target now
        $table = $this->redirectTable();
        $CI->db->query("UPDATE ".$table." SET new_id = ".intval($author->author_id)." WHERE new_id = ".intval($simauthor_id));
        $CI->db->query("REPLACE INTO ".$table." (old_id, new_id) VALUES (".intval($simauthor_id).", ".intval($author->author_id).")");
        // Authors marked as different people from the merged author are different from the target too
        foreach ($this->distinctFrom($simauthor_id) as $other_id => $yes) {
          $this->markDistinct($author->author_id, $other_id);
        }
        $CI->db->query("DELETE FROM ".$this->distinctTable()." WHERE author_a = ".intval($simauthor_id)." OR author_b = ".intval($simauthor_id));
        $this->authorGone($simauthor_id, $author->author_id);
    }
    //4) reassign all synonyms of old author  to new author
    $CI->db->update('author',array('synonym_of'=>$author->author_id),array('synonym_of'=>$simauthor_id));
  }

  /** An author was deleted ($to 0) or merged into author $to: its research groups, identifiers and photo go to $to. */
  function authorGone($from, $to) {
    $CI = &get_instance();
    $CI->load->library('researchgroup_db');
    $CI->load->library('authorprofile_db');
    $CI->load->helper('authorphoto');
    if ($to) {
      $CI->researchgroup_db->authorMerged($from, $to);
      $CI->authorprofile_db->authorMerged($from, $to);
      authorphoto_merged($from, $to);
    } else {
      $CI->researchgroup_db->authorDeleted($from);
      $CI->authorprofile_db->authorDeleted($from);
      authorphoto_remove($from);
    }
  }

  /** Rebuilds publication.cleanauthor (clean names of the authors, then of the editors, in rank order)
      after its author links changed outside publication_db->add() / update(). */
  function refreshCleanAuthor($pub_id) {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT ".AIGAION_DB_PREFIX."author.cleanname
                           FROM ".AIGAION_DB_PREFIX."publicationauthorlink, ".AIGAION_DB_PREFIX."author
                          WHERE ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".$CI->db->escape($pub_id)."
                            AND ".AIGAION_DB_PREFIX."author.author_id = ".AIGAION_DB_PREFIX."publicationauthorlink.author_id
                          ORDER BY ".AIGAION_DB_PREFIX."publicationauthorlink.is_editor = 'Y', ".AIGAION_DB_PREFIX."publicationauthorlink.rank");
    $names = array();
    foreach ($Q->result() as $R) {
      $names[] = $R->cleanname;
    }
    $CI->db->update('publication', array('cleanauthor' => implode(' ', $names)), array('pub_id' => $pub_id));
  }
  
  function getKeywordsForAuthor($author_id) {
    # get keywords for this topic
    $CI = &get_instance();
    $query = "SELECT DISTINCT ".AIGAION_DB_PREFIX."keywords.keyword_id, COUNT(".AIGAION_DB_PREFIX."keywords.keyword_id) AS sum
    FROM ".AIGAION_DB_PREFIX."keywords, ".AIGAION_DB_PREFIX."publicationauthorlink, ".AIGAION_DB_PREFIX."publicationkeywordlink
    WHERE ".AIGAION_DB_PREFIX."publicationauthorlink.author_id = ".$CI->db->escape($author_id)."
    AND ".AIGAION_DB_PREFIX."publicationauthorlink.pub_id = ".AIGAION_DB_PREFIX."publicationkeywordlink.pub_id
    AND ".AIGAION_DB_PREFIX."publicationkeywordlink.keyword_id = ".AIGAION_DB_PREFIX."keywords.keyword_id
    GROUP BY ".AIGAION_DB_PREFIX."keywords.keyword_id ORDER BY ".AIGAION_DB_PREFIX."keywords.cleankeyword";

    $Q = $CI->db->query($query);
    $result = array();
    foreach ($Q->result() as $R) {
        $keyword = $CI->keyword_db->getByID($R->keyword_id);
        $keyword->count = $R->sum;
        $result[] = $keyword;
        //$result[] = $CI->keyword_db->getByID($R->keyword_id);
    }        
    return $result;
  }
  
  //this function returns a list of synonyms for a given author.
  //when the given author is a synonym itself, first the main author id is found.
  //the main author itself is not part of the result list, unless $includePrimary==true.
  function getSynonymsForAuthor($author_id, $include_primary=false) {
    $CI = &get_instance();
    $result = array();
    
    #check whether this is the primary author:
    $author = $this->getByID($author_id);
    
    #check if this is the primary author. If not, fetch the primary author first.
    if ($author->synonym_of != '0') { 
      $author_id  = $author->synonym_of;
      $author    = $this->getByID($author_id);
    }

    #add primary to list only if requested
    if ($include_primary)
    {
      $result[] = $author;
    }
    
    
    //now we have the primary author id, we check if it has any synonyms
    $query = "SELECT DISTINCT ".AIGAION_DB_PREFIX."author.author_id
    FROM ".AIGAION_DB_PREFIX."author
    WHERE ".AIGAION_DB_PREFIX."author.synonym_of = ".$CI->db->escape($author_id);

    $Q = $CI->db->query($query);
    
    foreach ($Q->result() as $R) {
        $author = $this->getByID($R->author_id);
        $result[] = $author;
    }        
    return $result;
  }
  
  /**
   set given author as primary of a set of synonyms; old primary (if any) becomes synonym of given author
   */
  function setPrimary($author) 
  {
    $CI = &get_instance();
    if ($author == null) return;
    if ($author->synonym_of=='0') return;
    $syns = $this->getSynonymsForAuthor($author->author_id, false);
    $prim = $this->getByID($author->synonym_of);
    //for new primary: set synonym-link to 0
    $author->synonym_of = '0';
    $author->update();
    foreach ($syns as $syn)
    {
      //for all other synonyms: set link to new primary and update
      if ($syn->author_id != $author->author_id)
      {
        $syn->synonym_of = $author->author_id;
        $syn->update();
      }
    }
    //and finaly, set old primary as alias for new primary (cannot be done earlier, since primary authors cannot be set to be an alias)
    $prim->synonym_of = $author->author_id;
    $prim->update();

  }
  
  /** set syn_author to be a synonym of $author
  BUT:
  - if author and syn_author are the same, refuse
  - if syn_author is a primary itself, refuse
  - if author is a syn itself -> redirect to its primary
  */
  function addSynonymForAuthor($author, $syn_author)
  {
    $CI = &get_instance();
    if ($author == null) return;
    if ($author->author_id==$syn_author->author_id)
    {
      appendErrorMessage(__("Cannot set author as synonym of itself").'.<br/>');
      return;
    }
    if ($this->hasSynonyms($syn_author)) 
    {
      appendErrorMessage(__("Cannot set author as synonym, because it already has synonyms itself").'.<br/>');
      return;
    }
    if ($author->synonym_of!='0')
    {
      // A synonym cannot have synonyms: attach to its primary author instead
      $this->addSynonymForAuthor($CI->author_db->getByID($author->synonym_of),$syn_author);
      return;
    }
    $syn_author->synonym_of = $author->author_id;
    $syn_author->update();
  }
  
  /** return true if this author is set as synonym for other authors */
  /** The ids of the authors that have synonyms, as keys. */
  function getSynonymHolders()
  {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT DISTINCT synonym_of FROM ".AIGAION_DB_PREFIX."author WHERE synonym_of != 0");
    $result = array();
    foreach ($Q->result() as $R) {
      $result[$R->synonym_of] = true;
    }
    return $result;
  }

  function hasSynonyms($author)
  {
    $CI = &get_instance();
    $CI->db->select("*");
    $CI->db->distinct();
    $CI->db->where(array('synonym_of'=>$author->author_id));
    $CI->db->from("author");
	  return ($CI->db->count_all_results() > 0);
  }
}
?>
