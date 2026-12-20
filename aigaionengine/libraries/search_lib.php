<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?><?php
/** This class provides calls for performing searchs both complex and simple.

Note, esp. for the simple search:
- search input is debibtexxed
- search input is transliterated from utf8 to ascii, as search takes place in clean fields

*/
class Search_lib {

  function __construct()
  {
  }

  /** A simple search on all types of data using a single string of query.
  Returns an array map ('type'=>$resultArray) like this:
  ('authors'=>$arrayOfAuthors,
  'topics'=>$arrayOfTopics,
  'keywords'=>$arrayOfKeywords,
  'publications_titles'=>$arrayOfPubs,
  'publications_notes'=>$arrayOfPubs,
  'publications_bibtex_id'=>$arrayOfPubs,
  ) */
  function simpleSearch($query, $searchtypes = null, $topicCondition = "") {
    $result = array();
    
    if ($searchtypes == null) {
        $searchtypes = array('authors',
                             'topics',
                             'keywords',
                             'publications_titles',
                             'publications_notes',
                             'publications_bibtex_id',
                             'publications_abstracts'); //default searches fot simplesearch
    }
    
    $keywordArray = $this->queryToKeywords($query);
    if (count($keywordArray)==0) {
      return $result;
    }

    if (in_array('authors',$searchtypes)) {
        $authorResult = $this->findAuthorsLike($keywordArray);
        if ($authorResult != null)
          $result['authors'] = $authorResult;
        unset($authorResult);
    }
    
    if (in_array('topics',$searchtypes)) {
        $topicResult = $this->findTopicsLike($keywordArray);
        if ($topicResult != null)
          $result['topics'] = $topicResult;
        unset($topicResult);
    }
    
    
    if (in_array('keywords',$searchtypes)) {
        $keywordResult = $this->findKeywordsLike($keywordArray);
        if ($keywordResult != null)
          $result['keywords'] = $keywordResult;
        unset($keywordResult);
    }
        
    
    if (in_array('publications_titles',$searchtypes)) {
        $publicationResult = $this->findPublicationsLike($keywordArray, $topicCondition);
        if ($publicationResult != null)
          $result['publications_titles'] = $publicationResult;
        unset($publicationResult);
    }
    
    
    if (in_array('publications_bibtex_id',$searchtypes)) {
        $publicationResult = $this->findPublicationsCiteIDLike($keywordArray, $topicCondition);
        if ($publicationResult != null)
          $result['publications_bibtex_id'] = $publicationResult;
        unset($publicationResult);
    }
    
    
    if (in_array('publications_notes',$searchtypes)) {
        $publicationResult = $this->findPublicationsNotesLike($keywordArray, $topicCondition);
        if ($publicationResult != null)
          $result['publications_notes'] = $publicationResult;
        unset($publicationResult);
    }
    
    
    if (in_array('publications_abstracts',$searchtypes)) {
        $publicationResult = $this->findPublicationsAbstractsLike($keywordArray, $topicCondition);
        if ($publicationResult != null)
          $result['publications_abstracts'] = $publicationResult;
        unset($publicationResult);
    }
    
    //return result
    return $result;
  }

  /** A search on all types of data using a single string of query plus a number of topic conditions
  Returns an array map ('type'=>$resultArray) like this:
  ('authors'=>$arrayOfAuthors,
  'topics'=>$arrayOfTopics,
  'keywords'=>$arrayOfKeywords,
  'publications_titles'=>$arrayOfPubs,
  'publications_notes'=>$arrayOfPubs,
  'publications_bibtex_id'=>$arrayOfPubs,
  ) */
  function topicConditionSearch($query, $searchtypes,$doConditions,$dontConditions,$anyAll) {
  
      $topicCondition = ""; 
      if ($anyAll=="Any") {
        
        if (count($doConditions)>0) {
          foreach ($doConditions as $topic) {
            if ($topicCondition !='')$topicCondition.='OR ';
            $topicCondition .= "EXISTS     (
                                 SELECT * FROM ".AIGAION_DB_PREFIX."topicpublicationlink 
                                 WHERE ".AIGAION_DB_PREFIX."publication.pub_id = ".AIGAION_DB_PREFIX."topicpublicationlink.pub_id   
                                   AND ".AIGAION_DB_PREFIX."topicpublicationlink.topic_id = ".$topic->topic_id."
                             ) ";
          }
        }
        if (count($dontConditions)>0) {
          foreach ($dontConditions as $topic) {
            if ($topicCondition !='')$topicCondition.='OR ';
            $topicCondition .= " NOT EXISTS     (
                                 SELECT * FROM ".AIGAION_DB_PREFIX."topicpublicationlink 
                                 WHERE ".AIGAION_DB_PREFIX."publication.pub_id = ".AIGAION_DB_PREFIX."topicpublicationlink.pub_id   
                                   AND ".AIGAION_DB_PREFIX."topicpublicationlink.topic_id = ".$topic->topic_id."
                             ) ";
          }
        }         
        if ($topicCondition != "") {
          $topicCondition = "AND (".$topicCondition.") ";
        }         
      } else {
        if (count($doConditions)>0) {
          foreach ($doConditions as $topic) {
            if ($topicCondition !='')$topicCondition.='AND ';
            $topicCondition .= "EXISTS     (
                                 SELECT * FROM ".AIGAION_DB_PREFIX."topicpublicationlink 
                                 WHERE ".AIGAION_DB_PREFIX."publication.pub_id = ".AIGAION_DB_PREFIX."topicpublicationlink.pub_id   
                                   AND ".AIGAION_DB_PREFIX."topicpublicationlink.topic_id = ".$topic->topic_id."
                             ) ";
          }
        }
        if (count($dontConditions)>0) {
          foreach ($dontConditions as $topic) {
            if ($topicCondition !='')$topicCondition.='AND ';
            $topicCondition .= " NOT EXISTS     (
                                 SELECT * FROM ".AIGAION_DB_PREFIX."topicpublicationlink 
                                 WHERE ".AIGAION_DB_PREFIX."publication.pub_id = ".AIGAION_DB_PREFIX."topicpublicationlink.pub_id   
                                   AND ".AIGAION_DB_PREFIX."topicpublicationlink.topic_id = ".$topic->topic_id."
                             ) ";
          }
        }         
        if ($topicCondition != "") {
          $topicCondition = "AND (".$topicCondition.")";
        }
      }
      $result = $this->simpleSearch($query, $searchtypes,$topicCondition);
      return $result;
  }
  //find author hits on 'like' clause for cleanname
  //DR note: here we could also enforce that the author should publish on a subscribed topic. Would make things a lot slower,
  //but I think people will want this.
  function findAuthorsLike($query)
  {
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;
      
    $authorQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."author WHERE ".$this->keywordsToLikeQuery($keywordArray,'cleanname')." ORDER BY cleanname;");
    if ($authorQ->num_rows()>0) {
      $arrayOfAuthors = array();
      foreach ($authorQ->result() as $R) {
        $nextAuthor = $CI->author_db->getFromRow($R); //create author from row
        //if ($nextAuthor->synonym_of != '0') $nextAuthor = $CI->author_db->getByID($nextAuthor->synonym_of); //synonyms are redirected to the primary?
        $arrayOfAuthors[] = $nextAuthor;
      }
      return $arrayOfAuthors;
    }
    else
      return null;
  }
  
  //find topic hits on 'like' clause for cleanname
  function findTopicsLike($query)
  {
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;
   
    //find topic hits on 'like' clause for cleanname
    $userlogin = getUserLogin();
    $user = $CI->user_db->getByID($userlogin->userId());
    //by default: only search for subscribed topics
    $config = array('onlyIfUserSubscribed'=>True,
    'user'=>$user,
    'includeGroupSubscriptions'=>True
    );
    $topicQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."topics WHERE ".$this->keywordsToLikeQuery($keywordArray,'cleanname')." ORDER BY name;");
    if ($topicQ->num_rows()>0) {
      $arrayOfTopics = array();
      foreach ($topicQ->result() as $R) {
        $next = $CI->topic_db->getFromRow($R,$config); //create topic from row
        if ($next != null)
        $arrayOfTopics[] = $next;
      }
      return $arrayOfTopics;
    }
    else
      return null;
  }

  //find keywords hits on 'like' clause for keyword
  function findKeywordsLike($query)
  {
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;
  
  //find keywords hits on 'like' clause for keyword
    $keywordQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."keywords WHERE ".$this->keywordsToLikeQuery($keywordArray,'cleankeyword')." ORDER BY keyword;");
    if ($keywordQ->num_rows()>0) {
      $arrayOfKeywords = array();
      foreach ($keywordQ->result() as $R) {
        $kw = new stdClass();
        $kw->keyword_id = $R->keyword_id;
        $kw->keyword = $R->keyword;
        $arrayOfKeywords[] = $kw;
        unset($kw);
      }
      return $arrayOfKeywords;
    }
    else
      return null;
  }
  
  //find publication hits on 'like' clause for cleantitle, bibtex_id, cleanjournal
  //DR note: here we could also enforce that the publicaiton should be in a subscribed topic. Would make things a lot slower,
  //but I think people will want this.
  function findPublicationsLike($query, $topicCondition= "")
  {
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;

    $pubQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."publication WHERE ("
    .$this->keywordsToLikeQuery($keywordArray,'cleantitle')
    .$topicCondition
    .') OR ('
    .$this->keywordsToLikeQuery($keywordArray,'cleanjournal')
    .$topicCondition
    .") ORDER BY actualyear DESC, cleantitle;");
    if ($pubQ->num_rows()>0) {
      $arrayOfPubs = array();
      foreach ($pubQ->result() as $R) {
        $next = $CI->publication_db->getFromRow($R); //create publication from row
        if ($next != null)
        $arrayOfPubs[] = $next;
      }
      return $arrayOfPubs;
    }
    else
      return null;
  }
  
  function findPublicationsCiteIDLike($query, $topicCondition= "")
  {
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;

    $pubQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."publication WHERE "
    .$this->keywordsToLikeQuery($keywordArray,'bibtex_id')
    .$topicCondition
    ." ORDER BY actualyear DESC, cleantitle;");
    if ($pubQ->num_rows()>0) {
      $arrayOfPubs = array();
      foreach ($pubQ->result() as $R) {
        $next = $CI->publication_db->getFromRow($R); //create publication from row
        if ($next != null)
        $arrayOfPubs[] = $next;
      }
      return $arrayOfPubs;
    }
    else
      return null;
  }
  
  function findPublicationsNotesLike($query, $topicCondition= "")
  {
    if ($topicCondition!='')return null;
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;

    $pubQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."notes WHERE "
    .$this->keywordsToLikeQuery($keywordArray,'text'));
    if ($pubQ->num_rows()>0) {
      $arrayOfPubs = array();
      foreach ($pubQ->result() as $R) {
        $note = $CI->note_db->getByID($R->note_id);
        //the user may not have access to the note, so check if null is returned
        if ($note != null)
        {
          $next = $CI->publication_db->getByID($note->pub_id);
          if ($next != null)
          $arrayOfPubs[] = $next;
        }
      }
      return $arrayOfPubs;
    }
    else
      return null;
  }
  
  function findPublicationsAbstractsLike($query, $topicCondition= "")
  {
    $CI = &get_instance();
    
    if (!is_array($query))
      $keywordArray = $this->queryToKeywords($query);
    else
      $keywordArray = $query;

    $pubQ = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."publication WHERE "
    .$this->keywordsToLikeQuery($keywordArray,'abstract')
    .$topicCondition
    ." ORDER BY actualyear DESC, cleantitle;");
    if ($pubQ->num_rows()>0) {
      $arrayOfPubs = array();
      foreach ($pubQ->result() as $R) {
        $next = $CI->publication_db->getFromRow($R); //create publication from row
        if ($next != null)
        $arrayOfPubs[] = $next;
      }
      return $arrayOfPubs;
    }
    else
      return null;
  }


  /** A few matches of a quick search, for the suggestions under the search box of the header: up to
      $limit authors (most publications first), publications (newest first) and topics. Every word of
      the query must start a word of the author name; or of the title, authors, journal or cite id of
      the publication (or be its year); or of the topic name. Returns
      array('authors' => [{id, name, info}], 'publications' => [{id, title, year, authors}],
      'topics' => [{id, name}]), only with what the user may read. */
  function suggest($query, $limit = 6) {
    $CI = &get_instance();
    $result = array('authors' => array(), 'publications' => array(), 'topics' => array());
    $words = array_slice(array_filter($this->queryToKeywords(str_replace(array('"', "'"), ' ', $query)),
                                      function ($w) { return trim($w) != ''; }), 0, 8);
    if (!$words) {
      return $result;
    }
    $match = function ($fields) use ($CI, $words) {
      $all = array();
      foreach ($words as $w) {
        $re = $CI->db->escape('\\b'.preg_replace('/[^A-Za-z0-9 ]/', '\\\\$0', trim($w)));
        $any = array();
        foreach ($fields as $f) {
          $any[] = $f.' REGEXP '.$re;
        }
        if (ctype_digit(trim($w)) && strlen(trim($w)) == 4 && in_array('p.cleantitle', $fields)) {
          $any[] = 'p.actualyear = '.$CI->db->escape(trim($w));
        }
        $all[] = '('.implode(' OR ', $any).')';
      }
      return implode(' AND ', $all);
    };
    $limit = intval($limit);

    $Q = $CI->db->query("SELECT a.author_id, a.firstname, a.von, a.surname, a.jr, COUNT(l.pub_id) AS pubs
                           FROM ".AIGAION_DB_PREFIX."author a
                           LEFT JOIN ".AIGAION_DB_PREFIX."publicationauthorlink l ON l.author_id = a.author_id
                          WHERE ".$match(array('a.cleanname'))."
                          GROUP BY a.author_id, a.firstname, a.von, a.surname, a.jr
                          ORDER BY pubs DESC, a.cleanname LIMIT ".$limit);
    $ids = array();
    foreach ($Q->result() as $R) {
      $ids[] = $R->author_id;
    }
    $info = $CI->author_db->publicationSummaries($ids);
    foreach ($Q->result() as $R) {
      $author = $CI->author_db->getFromRow($R);
      $result['authors'][] = array('id' => intval($R->author_id), 'name' => $author->getName('vlf'),
                                   'info' => $info[$R->author_id]);
    }

    $Q = $CI->db->query("SELECT p.* FROM ".AIGAION_DB_PREFIX."publication p
                          WHERE ".$match(array('p.cleantitle', 'p.cleanauthor', 'p.cleanjournal', 'p.bibtex_id'))."
                          ORDER BY p.actualyear DESC, p.cleantitle LIMIT ".($limit * 3));
    $pubs = array();
    foreach ($Q->result() as $R) {
      $publication = new Publication;
      foreach ($R as $key => $value) {
        $publication->$key = $value;
      }
      if ($CI->accesslevels_lib->canReadObject($publication) && count($pubs) < $limit) {
        $pubs[$R->pub_id] = array('id' => intval($R->pub_id), 'title' => $R->title, 'year' => $R->actualyear, 'authors' => '');
      }
    }
    if ($pubs) {
      $names = array();
      $Q = $CI->db->query("SELECT l.pub_id, a.surname, a.von FROM ".AIGAION_DB_PREFIX."publicationauthorlink l, ".AIGAION_DB_PREFIX."author a
                            WHERE a.author_id = l.author_id AND l.is_editor = 'N' AND l.pub_id IN (".implode(',', array_keys($pubs)).")
                            ORDER BY l.pub_id, l.rank");
      foreach ($Q->result() as $R) {
        $names[$R->pub_id][] = trim($R->von.' '.$R->surname);
      }
      foreach ($names as $pub_id => $list) {
        $pubs[$pub_id]['authors'] = implode(', ', array_slice($list, 0, 3)).(count($list) > 3 ? ' et al.' : '');
      }
    }
    $result['publications'] = array_values($pubs);

    $config = array('onlyIfUserSubscribed' => False, 'includeGroupSubscriptions' => False);
    $Q = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."topics t WHERE t.topic_id > 1 AND ".$match(array('t.cleanname'))."
                          ORDER BY t.name LIMIT ".$limit);
    foreach ($Q->result() as $R) {
      $topic = $CI->topic_db->getFromRow($R, $config);
      if ($topic != null) {
        $result['topics'][] = array('id' => intval($R->topic_id), 'name' => $R->name);
      }
    }
    return $result;
  }

  /** returns a list of keyword strings from a 'quick search query'.
  Main point is that it 1) separates on space and 2) allows 'exact match phrases' using quotes and
  3) it converts the keywords to de-bibtexxed transliterated utf8_to_ascii values. */
  function queryToKeywords($query)
  {
    $CI = &get_instance();
    $CI->load->library('bibtex2utf8');
    $CI->load->helper('utf8_to_ascii');

    //DR: current implementation uses substr, not entirely UTF8-safe!
    $keywordArray = array();
    // Each word becomes a regular expression on several tables: long queries would keep the database busy
    $tmpKeywordArray = explode(' ', mb_substr((string) $query, 0, 200, 'UTF-8'));
    $bGroup = false;
    $groupKeyword = "";
    $groupSeparator = "";
    foreach ($tmpKeywordArray as $keyword)
    {
      $keyword = trim($keyword);

      if ((substr($keyword, 0,1) == '"') | (substr($keyword, 0,1) == "'")) {
        $groupSeparator = substr($keyword, 0,1);
        if (strlen($keyword) > 1):
        $keyword = substr($keyword, 1, (strlen($keyword)-1));
        elseif ($bGroup == true):
        $keyword = " ".$groupSeparator;
        else:
        $keyword = " ";
        endif;

        $bGroup = true;
      }

      if ($bGroup) {
        if (substr($keyword, -1, 1) == $groupSeparator) {
          $bGroup = false;
          $keyword = substr($keyword, 0, strlen($keyword) - 1);
          $groupKeyword .= $keyword;
          if (trim($groupKeyword)!="") {
            if (getConfigurationSetting('CONVERT_BIBTEX_TO_UTF8')!='FALSE') {
              $keywordArray[] = utf8_to_ascii($CI->bibtex2utf8->bibCharsToUtf8FromString($groupKeyword));
            } else {
              $keywordArray[] = utf8_to_ascii($groupKeyword);
            }
          }
          $groupKeyword = "";
        }
        else {
          $groupKeyword .= $keyword." ";
        }
      }
      else {
        if (trim($keyword) != "")
        $keywordArray[] = utf8_to_ascii($CI->bibtex2utf8->bibCharsToUtf8FromString($keyword));
      }
    }
    return array_slice($keywordArray, 0, 10);
  }

  /** Constructs a compound LIKE sql phrase for use in the WHERE clause, like this:
  ($fieldname LIKE '%$keyword1% OR $fieldname LIKE '%$keyword2% ... ) */
  function keywordsToLikeQuery($keywords, $fieldname) {
    $CI = &get_instance();
    $result = "";
    foreach ($keywords as $keyword) {
      if ($result != "") $result .= ' OR ';
      {
/*        //explicit anchoring to match word beginning with ^ and word en also with ^
        $prefix_wildcard = $suffix_wildcard = "";
        if (strlen($keyword) > 2)
        {
          if (substr($keyword, 0, 1) == "^")
          {
            $prefix_wildcard = '[[:<:]]';
            $keyword = substr($keyword, 1);
          }
          if (substr($keyword, -1) == "^")
          {
            $suffix_wildcard = '[[:>:]]';
            $keyword = substr($keyword, 0, -1);
          }
        }
        $result .= $fieldname." REGEXP '".$prefix_wildcard.mysql_real_escape_string($keyword).$suffix_wildcard."' ";
*/
        //nonexplicit anchoring: match only word beginnings, * for open ends
        //(MySQL 8 uses ICU regular expressions, where a word boundary is \b instead of [[:<:]])
        $prefix_wildcard = '\\\\b';
      }
      // A trailing * is the open end that words have anyway; other symbols are searched as they are
      $keyword = preg_replace('/[\\\\.+*?\[\]^$(){}|]/', '\\\\$0', rtrim($keyword, '*'));
      $result .= $fieldname." REGEXP '".$prefix_wildcard.mysql_real_escape_string($keyword)."' ";
    }
    
    return '('.$result.')';
  }
}
?>