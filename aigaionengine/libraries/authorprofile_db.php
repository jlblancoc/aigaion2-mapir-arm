<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Identifiers of an author in other services (ORCID, Google Scholar, OpenAlex), for links on the author
    page and for importing publications. The table is created when first needed. */
class Authorprofile_db {

  var $tableChecked = false;

  function __construct()
  {
  }

  function table()
  {
    $CI = &get_instance();
    if (!$this->tableChecked) {
      $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."authorprofile (
                        author_id int unsigned NOT NULL,
                        orcid varchar(19) NOT NULL DEFAULT '',
                        scholar varchar(32) NOT NULL DEFAULT '',
                        openalex varchar(32) NOT NULL DEFAULT '',
                        PRIMARY KEY (author_id),
                        KEY orcid (orcid)
                      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3");
      $this->tableChecked = true;
    }
    return AIGAION_DB_PREFIX.'authorprofile';
  }

  /** The identifiers of an author: an object with orcid, scholar and openalex ('' when unknown). */
  function get($author_id)
  {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT * FROM ".$this->table()." WHERE author_id = ".intval($author_id));
    if ($Q->num_rows() > 0) {
      return $Q->row();
    }
    return (object) array('author_id' => intval($author_id), 'orcid' => '', 'scholar' => '', 'openalex' => '');
  }

  /** The ORCID iD in a text (an address or the bare iD), or '' when there is none or its check digit fails. */
  static function parseOrcid($text)
  {
    if (!preg_match('/([0-9]{4})-?([0-9]{4})-?([0-9]{4})-?([0-9]{3}[0-9Xx])/', (string) $text, $m)) {
      return '';
    }
    $digits = $m[1].$m[2].$m[3].strtoupper($m[4]);
    // ISO 7064 11,2 check digit
    $total = 0;
    for ($i = 0; $i < 15; $i++) {
      $total = ($total + intval($digits[$i])) * 2;
    }
    $check = (12 - ($total % 11)) % 11;
    if (($check == 10 ? 'X' : (string) $check) != $digits[15]) {
      return '';
    }
    return $m[1].'-'.$m[2].'-'.$m[3].'-'.strtoupper($m[4]);
  }

  /** The Google Scholar user id in a profile address (user=...) or alone, or ''. */
  static function parseScholar($text)
  {
    $text = trim((string) $text);
    if (preg_match('/[?&]user=([A-Za-z0-9_-]{12})/', $text, $m) || preg_match('/^([A-Za-z0-9_-]{12})$/', $text, $m)) {
      return $m[1];
    }
    return '';
  }

  /** The OpenAlex author id (A followed by digits) in an address or alone, or ''. */
  static function parseOpenalex($text)
  {
    if (preg_match('/(?:^|\/)(A[0-9]{4,12})\s*$/i', trim((string) $text), $m)) {
      return strtoupper($m[1]);
    }
    return '';
  }

  function save($author_id, $orcid, $scholar, $openalex)
  {
    $CI = &get_instance();
    $CI->db->query("REPLACE INTO ".$this->table()." (author_id, orcid, scholar, openalex) VALUES (".intval($author_id).", "
      .$CI->db->escape($orcid).", ".$CI->db->escape($scholar).", ".$CI->db->escape($openalex).")");
  }

  /** The names of the stored authors that have identifiers, as BibTeX writes them ("von Surname, Jr,
      First"), by OpenAlex id and by ORCID iD. */
  function knownNames()
  {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT p.orcid, p.openalex, a.firstname, a.von, a.surname, a.jr FROM ".$this->table()." p, "
                        .AIGAION_DB_PREFIX."author a WHERE a.author_id = p.author_id");
    $names = array();
    foreach ($Q->result() as $row) {
      $name = trim($row->von.' '.$row->surname).($row->jr != '' ? ', '.$row->jr : '').($row->firstname != '' ? ', '.$row->firstname : '');
      foreach (array($row->openalex, $row->orcid) as $id) {
        if ($id != '') {
          $names[$id] = $name;
        }
      }
    }
    return $names;
  }

  /** After merging author $from into $to: $to keeps its identifiers and takes those it lacked. */
  function authorMerged($from, $to)
  {
    $CI = &get_instance();
    $a = $this->get($to);
    $b = $this->get($from);
    if ($b->orcid != '' || $b->scholar != '' || $b->openalex != '') {
      $this->save($to, $a->orcid != '' ? $a->orcid : $b->orcid, $a->scholar != '' ? $a->scholar : $b->scholar,
                  $a->openalex != '' ? $a->openalex : $b->openalex);
    }
    $this->authorDeleted($from);
  }

  function authorDeleted($author_id)
  {
    $CI = &get_instance();
    $CI->db->delete($this->table(), array('author_id' => intval($author_id)));
  }
}
