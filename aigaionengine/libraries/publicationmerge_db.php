<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Duplicate publications: finding them (helpers/publication_match_helper.php), marking pairs as different
    publications, and merging one publication into another. The ids of merged publications keep leading to the
    publication they were merged into (publication_db->getCurrentByID()). The tables are created when first
    needed: a schema version change would log out every user until an upgrade. */
class Publicationmerge_db {

  /** The fields of a publication that a merge can take from either one, in the order the form shows them. */
  var $fields = array('pub_type', 'title', 'year', 'month', 'journal', 'booktitle', 'edition', 'series', 'volume',
                      'number', 'chapter', 'pages', 'firstpage', 'lastpage', 'publisher', 'location', 'institution',
                      'organization', 'school', 'address', 'report_type', 'howpublished', 'note', 'abstract', 'issn',
                      'isbn', 'url', 'doi', 'crossref', 'bibtex_id', 'status');

  /** Fields worth taking from a publication of another type when the kept one has none. */
  var $generic = array('abstract', 'url', 'issn', 'isbn', 'bibtex_id');

  function __construct()
  {
  }

  /** The table that maps the ids of merged publications to the publication each one was merged into. */
  function redirectTable() {
    $CI = &get_instance();
    $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."publicationredirect (
                      old_id int unsigned NOT NULL,
                      new_id int unsigned NOT NULL,
                      PRIMARY KEY (old_id),
                      KEY new_id (new_id)
                    ) ENGINE=InnoDB");
    return AIGAION_DB_PREFIX."publicationredirect";
  }

  /** The table of pairs of publications marked as different, so that they are not proposed again. */
  function distinctTable() {
    $CI = &get_instance();
    $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."publicationdistinct (
                      pub_a int unsigned NOT NULL,
                      pub_b int unsigned NOT NULL,
                      PRIMARY KEY (pub_a, pub_b)
                    ) ENGINE=InnoDB");
    return AIGAION_DB_PREFIX."publicationdistinct";
  }

  /** Marks two publications as different ones. */
  function markDistinct($pub_a, $pub_b) {
    $CI = &get_instance();
    $a = min(intval($pub_a), intval($pub_b));
    $b = max(intval($pub_a), intval($pub_b));
    if ($a > 0 && $a != $b) {
      $CI->db->query("INSERT IGNORE INTO ".$this->distinctTable()." (pub_a, pub_b) VALUES (".$a.", ".$b.")");
    }
  }

  /** Publications that are likely the same, among those the user can edit, as publication_match_pairs()
      gives them. */
  function getPossibleDuplicates() {
    $CI = &get_instance();
    $CI->load->helper('publication_match');
    $columns = array('pub_type', 'title', 'year', 'month', 'doi', 'journal', 'booktitle', 'howpublished', 'note',
                     'volume', 'number', 'pages', 'publisher', 'school', 'institution', 'abstract', 'url');
    $pubs = array();
    $Q = $CI->db->query("SELECT * FROM ".AIGAION_DB_PREFIX."publication");
    foreach ($Q->result() as $R) {
      if ($CI->accesslevels_lib->canEditObject($R)) {
        foreach ($columns as $column) {
          $pubs[$R->pub_id][$column] = (string) $R->$column;
        }
      }
    }
    $authors = array();
    $Q = $CI->db->query("SELECT pub_id, author_id FROM ".AIGAION_DB_PREFIX."publicationauthorlink");
    foreach ($Q->result() as $R) {
      if (isset($pubs[$R->pub_id])) {
        $authors[$R->pub_id][] = $R->author_id;
      }
    }
    $distinct = array();
    $Q = $CI->db->query("SELECT pub_a, pub_b FROM ".$this->distinctTable());
    foreach ($Q->result() as $R) {
      $distinct[$R->pub_a.'-'.$R->pub_b] = true;
    }
    return publication_match_pairs($pubs, $authors, $distinct);
  }

  /** The stored row of a publication. */
  function row($pub_id) {
    $CI = &get_instance();
    return $CI->db->get_where('publication', array('pub_id' => intval($pub_id)))->row();
  }

  /** The userfields of a stored row, as key => value. */
  function userfields($row) {
    include_once(APPPATH.'helpers/my_userfields.php');
    return my_parse_pub_userfields($row);
  }

  /** What differs between the publication kept ($keep) and the one merged into it ($other), both stored rows,
      for the merge form: a list of array('name', 'keep', 'other', 'default'), where name is a field, 'uf_<key>'
      for a userfield, or 'authors' / 'editors' (values: lists of names), and default is the side proposed:
      the kept value, or the other one where the kept publication has none (between different types, only
      for the fields that mean the same in every type). */
  function differences($keep, $other) {
    $CI = &get_instance();
    $sameType = ($keep->pub_type == $other->pub_type);
    $rows = array();
    $add = function ($name, $a, $b, $fill) use (&$rows) {
      $empty = function ($value) {
        return is_array($value) ? !$value : trim((string) $value) == '';
      };
      if ($a !== $b && !($empty($a) && $empty($b))) {
        $rows[] = array('name' => $name, 'keep' => $a, 'other' => $b, 'default' => ($fill && $empty($a)) ? 'other' : 'keep');
      }
    };
    foreach ($this->fields as $field) {
      $add($field, (string) $keep->$field, (string) $other->$field,
           $field != 'pub_type' && ($sameType || in_array($field, $this->generic)));
    }
    foreach (array('authors' => 'N', 'editors' => 'Y') as $name => $is_editor) {
      $names = array();
      foreach (array($keep, $other) as $n => $row) {
        $names[$n] = array();
        foreach ($CI->author_db->getForPublication($row->pub_id, $is_editor) as $author) {
          $names[$n][] = $author->getName('vlf');
        }
      }
      $add($name, $names[0], $names[1], true);
    }
    $a = $this->userfields($keep);
    $b = $this->userfields($other);
    foreach (array_keys($a + $b) as $key) {
      $add('uf_'.$key, isset($a[$key]) ? $a[$key] : '', isset($b[$key]) ? $b[$key] : '', true);
    }
    return $rows;
  }

  /** Merges publication $other into $keep (Publication objects): the fields named 'other' in $choices (as
      differences() names them) take the value of $other; its topics, keywords, bookmarks, marks,
      attachments, notes and images go to $keep; then $other is deleted and its id leads to $keep.
      Returns true or a message. */
  function merge($keep, $other, $choices) {
    $CI = &get_instance();
    $userlogin = getUserLogin();
    if (!$userlogin->hasRights('publication_edit') || !$CI->accesslevels_lib->canEditObject($keep)
        || !$CI->accesslevels_lib->canEditObject($other)) {
      return __('insufficient rights');
    }
    $keep_id = intval($keep->pub_id);
    $other_id = intval($other->pub_id);
    $K = $this->row($keep_id);
    $O = $this->row($other_id);
    if ($K == null || $O == null || $keep_id == $other_id) {
      return __('non-existing id passed');
    }
    $CI->load->helper('cleanname');
    $CI->load->helper('thumbnail');
    $take = function ($name) use ($choices) {
      return isset($choices[$name]) && $choices[$name] == 'other';
    };
    $prefix = AIGAION_DB_PREFIX;

    // Fields
    $data = array();
    foreach ($this->fields as $field) {
      if ($take($field) && $K->$field !== $O->$field) {
        $data[$field] = $O->$field;
      }
    }
    $mine = $this->userfields($K);
    $theirs = $this->userfields($O);
    $merged = array();
    $changed = false;
    foreach (array_keys($mine + $theirs) as $key) {
      $value = $take('uf_'.$key) ? (isset($theirs[$key]) ? $theirs[$key] : '') : (isset($mine[$key]) ? $mine[$key] : '');
      $changed = $changed || $value !== (isset($mine[$key]) ? $mine[$key] : '');
      if (trim($value) != '') {
        $merged[] = $key.'='.rawurlencode($value);
      }
    }
    if ($changed) {
      $data['userfields'] = implode(',', $merged);
    }
    if (trim((string) $K->coverimage) == '' && trim((string) $O->coverimage) != '') {
      $data['coverimage'] = $O->coverimage;
    }
    $final = (object) array_merge((array) $K, $data);
    if (isset($data['title'])) {
      $data['cleantitle'] = cleanTitle($final->title);
    }
    if (isset($data['journal'])) {
      $data['cleanjournal'] = cleanTitle($final->journal);
    }
    if (isset($data['year']) && trim($final->year) != '') {
      $data['actualyear'] = $final->year;
    }
    if ($data) {
      $CI->db->update('publication', $data, array('pub_id' => $keep_id));
    }

    // Authors and editors: those of the side chosen
    foreach (array('authors' => 'N', 'editors' => 'Y') as $name => $is_editor) {
      if ($take($name)) {
        $CI->db->delete('publicationauthorlink', array('pub_id' => $keep_id, 'is_editor' => $is_editor));
        $CI->db->update('publicationauthorlink', array('pub_id' => $keep_id), array('pub_id' => $other_id, 'is_editor' => $is_editor));
      }
    }
    $CI->author_db->refreshCleanAuthor($keep_id);

    // References to the BibTeX ids, in notes and crossrefs
    foreach (array(array($keep_id, $K->bibtex_id), array($other_id, $O->bibtex_id)) as $old) {
      if (trim($old[1]) != '' && $old[1] !== $final->bibtex_id && trim($final->bibtex_id) != '') {
        $CI->note_db->changeAllCrossrefs($old[0], $final->bibtex_id);
        $CI->publication_db->changeAllCrossrefs($old[0], $old[1], $final->bibtex_id);
      }
    }

    // Links of both, without repeating any
    foreach (array('topicpublicationlink', 'publicationkeywordlink', 'userbookmarklists', 'userpublicationmark', 'notecrossrefid') as $table) {
      $column = ($table == 'notecrossrefid') ? 'xref_id' : 'pub_id';
      $CI->db->query("UPDATE IGNORE ".$prefix.$table." SET ".$column." = ".$keep_id." WHERE ".$column." = ".$other_id);
      $CI->db->query("DELETE FROM ".$prefix.$table." WHERE ".$column." = ".$other_id);
    }
    $CI->publication_db->recalcTotalMark($keep_id);

    // Attachments and notes; the main attachment stays the kept one's, if it has any
    $moved = $CI->db->get_where('attachments', array('pub_id' => $other_id))->num_rows();
    if ($moved > 0) {
      if ($CI->db->get_where('attachments', array('pub_id' => $keep_id))->num_rows() > 0) {
        $CI->db->update('attachments', array('ismain' => 'FALSE'), array('pub_id' => $other_id));
      }
      $CI->db->update('attachments', array('pub_id' => $keep_id), array('pub_id' => $other_id));
    }
    $CI->db->update('notes', array('pub_id' => $keep_id), array('pub_id' => $other_id));

    // Images: the kept ones, else those of the other publication
    $dir = thumbnail_dir();
    $files = thumbnail_files(true);
    $own = isset($files[$keep_id]) ? $files[$keep_id] : array();
    $from = isset($files[$other_id]) ? $files[$other_id] : array();
    if (!isset($own[$keep_id.'-upload.jpg']) && isset($from[$other_id.'-upload.jpg'])) {
      @rename($dir.'/'.$other_id.'-upload.jpg', $dir.'/'.$keep_id.'-upload.jpg');
    }
    if (!isset($own[$keep_id.'-pdf.jpg']) && isset($from[$other_id.'-pdf.jpg'])) {
      @rename($dir.'/'.$other_id.'-pdf.jpg', $dir.'/'.$keep_id.'-pdf.jpg');
      @unlink($dir.'/'.$keep_id.'-pdf.from');
      if (isset($from[$other_id.'-pdf.from'])) {
        @rename($dir.'/'.$other_id.'-pdf.from', $dir.'/'.$keep_id.'-pdf.from');
      }
    }
    if ($moved > 0 || isset($data['url']) || isset($data['doi'])) {
      @unlink($dir.'/'.$keep_id.'-pdf.fail');  // new sources for its first page
    }
    thumbnail_remove($other_id);
    if (isset($data['userfields'])) {
      $now = $this->userfields($this->row($keep_id));
      thumbnail_follow_url($keep_id, isset($now['img_url']) ? $now['img_url'] : '');
    }

    if (!$CI->publication_db->delete($other)) {
      return __('The other publication could not be deleted.');
    }
    if (function_exists('refreshBibtexIdLinks')) {
      refreshBibtexIdLinks();
    }

    // Links to the merged publication, and to those merged into it before, lead to the kept one now
    $table = $this->redirectTable();
    $CI->db->query("UPDATE ".$table." SET new_id = ".$keep_id." WHERE new_id = ".$other_id);
    $CI->db->query("REPLACE INTO ".$table." (old_id, new_id) VALUES (".$other_id.", ".$keep_id.")");
    $table = $this->distinctTable();
    $Q = $CI->db->query("SELECT pub_a, pub_b FROM ".$table." WHERE pub_a = ".$other_id." OR pub_b = ".$other_id);
    foreach ($Q->result() as $R) {
      $this->markDistinct($keep_id, ($R->pub_a == $other_id) ? $R->pub_b : $R->pub_a);
    }
    $CI->db->query("DELETE FROM ".$table." WHERE pub_a = ".$other_id." OR pub_b = ".$other_id);
    return true;
  }
}
