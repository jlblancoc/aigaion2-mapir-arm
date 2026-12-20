<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Research groups: named sets of authors, each with a role and optionally the years of membership. The
    publications of a group are those of its members (as authors or editors) from the years they were in it.
    Not to be confused with the user groups of the access levels (group_db). The tables are created when
    first needed, so that no schema upgrade is required. */
class Researchgroup_db {

  var $tablesChecked = false;

  function __construct()
  {
  }

  function tables()
  {
    $CI = &get_instance();
    if (!$this->tablesChecked) {
      $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."researchgroup (
                        group_id int unsigned NOT NULL AUTO_INCREMENT,
                        name varchar(255) NOT NULL,
                        shortname varchar(64) NOT NULL DEFAULT '',
                        description text NOT NULL,
                        url varchar(255) NOT NULL DEFAULT '',
                        PRIMARY KEY (group_id)
                      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3");
      $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."researchgroupmember (
                        group_id int unsigned NOT NULL,
                        author_id int unsigned NOT NULL,
                        role varchar(64) NOT NULL DEFAULT '',
                        since_year smallint unsigned DEFAULT NULL,
                        until_year smallint unsigned DEFAULT NULL,
                        PRIMARY KEY (group_id, author_id),
                        KEY author_id (author_id)
                      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3");
      $this->tablesChecked = true;
    }
    return array(AIGAION_DB_PREFIX.'researchgroup', AIGAION_DB_PREFIX.'researchgroupmember');
  }

  /** All groups, by name, each with its number of members. */
  function getAll()
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $Q = $CI->db->query("SELECT g.*, COUNT(m.author_id) AS members FROM ".$groups." g
                           LEFT JOIN ".$members." m ON m.group_id = g.group_id
                          GROUP BY g.group_id ORDER BY g.name");
    return $Q->result();
  }

  function getByID($group_id)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $Q = $CI->db->query("SELECT * FROM ".$groups." WHERE group_id = ".intval($group_id));
    return ($Q->num_rows() > 0) ? $Q->row() : null;
  }

  /** The members: objects with author (an Author), role, since_year and until_year; current members first. */
  function getMembers($group_id)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $Q = $CI->db->query("SELECT m.* FROM ".$members." m, ".AIGAION_DB_PREFIX."author a
                          WHERE m.group_id = ".intval($group_id)." AND a.author_id = m.author_id
                          ORDER BY m.until_year IS NOT NULL, a.cleanname");
    $result = array();
    foreach ($Q->result() as $row) {
      $author = $CI->author_db->getByID($row->author_id);
      if ($author != null) {
        $row->author = $author;
        $result[] = $row;
      }
    }
    return $result;
  }

  /** The groups an author is in: group_id => name. */
  function getForAuthor($author_id)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $Q = $CI->db->query("SELECT g.group_id, g.name, g.shortname FROM ".$groups." g, ".$members." m
                          WHERE m.author_id = ".intval($author_id)." AND g.group_id = m.group_id ORDER BY g.name");
    return $Q->result();
  }

  /** Adds (group_id null) or changes a group; returns its id. */
  function save($group_id, $name, $shortname, $description, $url)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $data = array('name' => $name, 'shortname' => $shortname, 'description' => $description, 'url' => $url);
    if ($group_id) {
      $CI->db->update($groups, $data, array('group_id' => intval($group_id)));
      return intval($group_id);
    }
    $CI->db->insert($groups, $data);
    return $CI->db->insert_id();
  }

  function delete($group_id)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $CI->db->delete($members, array('group_id' => intval($group_id)));
    $CI->db->delete($groups, array('group_id' => intval($group_id)));
  }

  /** Adds or changes a member. Years are numbers or null. */
  function setMember($group_id, $author_id, $role, $since, $until)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $CI->db->query("REPLACE INTO ".$members." (group_id, author_id, role, since_year, until_year) VALUES ("
      .intval($group_id).", ".intval($author_id).", ".$CI->db->escape((string) $role).", "
      .($since ? intval($since) : 'NULL').", ".($until ? intval($until) : 'NULL').")");
  }

  function removeMember($group_id, $author_id)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $CI->db->delete($members, array('group_id' => intval($group_id), 'author_id' => intval($author_id)));
  }

  /** After merging author $from into $to: $to takes the memberships of $from it did not have. */
  function authorMerged($from, $to)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $CI->db->query("UPDATE IGNORE ".$members." SET author_id = ".intval($to)." WHERE author_id = ".intval($from));
    $CI->db->delete($members, array('author_id' => intval($from)));
  }

  function authorDeleted($author_id)
  {
    $CI = &get_instance();
    list($groups, $members) = $this->tables();
    $CI->db->delete($members, array('author_id' => intval($author_id)));
  }

  /** The SQL condition that selects the publications of the group, on the publication table as p. */
  function publicationCondition($group_id)
  {
    list($groups, $members) = $this->tables();
    return "p.pub_id IN (SELECT l.pub_id FROM ".AIGAION_DB_PREFIX."publicationauthorlink l, ".$members." m
                          WHERE m.group_id = ".intval($group_id)." AND l.author_id = m.author_id
                            AND (m.since_year IS NULL OR p.actualyear >= m.since_year)
                            AND (m.until_year IS NULL OR p.actualyear <= m.until_year))";
  }

  /** The publications of the group that the user can read, in the order of publication_db->getForAuthor(). */
  function getPublications($group_id, $order = 'year')
  {
    $CI = &get_instance();
    $orders = array('year' => 'actualyear DESC, cleantitle',
                    'type' => 'pub_type, actualyear DESC, cleanjournal, cleantitle',
                    'recent' => 'pub_id DESC', 'title' => 'cleantitle', 'author' => 'cleanauthor, actualyear DESC');
    $orderby = isset($orders[$order]) ? $orders[$order] : $orders['year'];
    return $this->publicationsWhere($this->publicationCondition($group_id), $orderby);
  }

  /** For the exports: the publications as pub_id => publication, of one type if $type is not empty. */
  function getPublicationsAsOrderedMap($group_id, $order, $type)
  {
    $orderby = ($order == 'year') ? 'year DESC, pub_id DESC' : (($order == 'type') ? 'pub_type, year DESC, pub_id DESC' : 'bibtex_id, pub_id DESC');
    $result = array();
    foreach ($this->publicationsWhere($this->publicationCondition($group_id), $orderby) as $pub) {
      if ($type == '' || strtoupper($pub->pub_type) == strtoupper($type)) {
        $result[$pub->pub_id] = $pub;
      }
    }
    return $result;
  }

  /** Number of publications of the group, readable or not. */
  function countPublications($group_id)
  {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT COUNT(*) AS n FROM ".AIGAION_DB_PREFIX."publication p WHERE ".$this->publicationCondition($group_id));
    return intval($Q->row()->n);
  }

  function publicationsWhere($condition, $orderby)
  {
    $CI = &get_instance();
    $CI->publication_db->crossref_cache = array();
    $Q = $CI->db->query("SELECT p.* FROM ".AIGAION_DB_PREFIX."publication p WHERE ".$condition." ORDER BY ".$orderby);
    $result = array();
    foreach ($Q->result() as $row) {
      $next = $CI->publication_db->getFromRow($row);
      if ($next != null) {
        $result[] = $next;
      }
    }
    unset($CI->publication_db->crossref_cache);
    return $result;
  }
}
