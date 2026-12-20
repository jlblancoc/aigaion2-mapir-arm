<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Research projects: topics with the details of a project (code, title, funder, years, principal
    investigator, and whether the group leads it or takes part). The topic gives the name (the acronym),
    the address, the description and the publications. The table is created when first needed. */
class Project_db {

  var $tableChecked = false;

  function __construct()
  {
  }

  function table()
  {
    $CI = &get_instance();
    if (!$this->tableChecked) {
      $CI->db->query("CREATE TABLE IF NOT EXISTS ".AIGAION_DB_PREFIX."topicproject (
                        topic_id int unsigned NOT NULL,
                        code varchar(100) NOT NULL DEFAULT '',
                        title varchar(500) NOT NULL DEFAULT '',
                        funder varchar(255) NOT NULL DEFAULT '',
                        start_year smallint unsigned DEFAULT NULL,
                        end_year smallint unsigned DEFAULT NULL,
                        pi varchar(255) NOT NULL DEFAULT '',
                        role varchar(32) NOT NULL DEFAULT '',
                        PRIMARY KEY (topic_id)
                      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3");
      $this->tableChecked = true;
    }
    return AIGAION_DB_PREFIX.'topicproject';
  }

  /** The project details of a topic, or null when it is not a project. */
  function getByTopic($topic_id)
  {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT * FROM ".$this->table()." WHERE topic_id = ".intval($topic_id));
    return ($Q->num_rows() > 0) ? $Q->row() : null;
  }

  /** All projects the user can read, newest first, each with its topic (name, url, description) and
      its number of publications. */
  function getAll()
  {
    $CI = &get_instance();
    $Q = $CI->db->query("SELECT p.*, (SELECT COUNT(*) FROM ".AIGAION_DB_PREFIX."topicpublicationlink l WHERE l.topic_id = p.topic_id) AS pubs
                           FROM ".$this->table()." p
                          ORDER BY p.end_year IS NULL DESC, p.end_year DESC, p.start_year DESC, p.code");
    $result = array();
    foreach ($Q->result() as $row) {
      $config = array();
      $topic = $CI->topic_db->getByID($row->topic_id, $config);
      if ($topic != null) {
        $row->topic = $topic;
        $result[] = $row;
      }
    }
    return $result;
  }

  /** Whether a project is running in the given year: by its years, when known. */
  function isActive($project, $year = null)
  {
    $year = ($year === null) ? intval(date('Y')) : $year;
    return (!$project->start_year || $project->start_year <= $year) && (!$project->end_year || $project->end_year >= $year);
  }

  /** Stores the project details posted with the topic form (project_*), or removes them when the topic
      is not marked as a project. */
  function saveFromPost($topic_id)
  {
    $CI = &get_instance();
    if (!$CI->input->post('is_project')) {
      $this->remove($topic_id);
      return;
    }
    $year = function ($value) {
      $value = intval($value);
      return ($value >= 1950 && $value <= 2200) ? $value : null;
    };
    $text = function ($name, $max) use ($CI) {
      return mb_substr(trim((string) $CI->input->post($name)), 0, $max, 'UTF-8');
    };
    $role = $CI->input->post('project_role');
    $start = $year($CI->input->post('project_start'));
    $end = $year($CI->input->post('project_end'));
    $CI->db->query("REPLACE INTO ".$this->table()." (topic_id, code, title, funder, start_year, end_year, pi, role) VALUES ("
      .intval($topic_id).", ".$CI->db->escape($text('project_code', 100)).", ".$CI->db->escape($text('project_title', 500)).", "
      .$CI->db->escape($text('project_funder', 255)).", ".($start ? $start : 'NULL').", ".($end ? $end : 'NULL').", "
      .$CI->db->escape($text('project_pi', 255)).", ".$CI->db->escape(in_array($role, array('lead', 'participant')) ? $role : '').")");
  }

  function remove($topic_id)
  {
    $CI = &get_instance();
    $CI->db->delete($this->table(), array('topic_id' => intval($topic_id)));
  }
}
