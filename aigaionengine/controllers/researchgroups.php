<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/** Research groups (libraries/researchgroup_db.php): a list, a page per group with the statistics and the
    publications of its members, and their editing. */
class Researchgroups extends Controller {

  function __construct()
  {
    parent::__construct();
    $this->load->library('researchgroup_db');
    $this->load->helper('authorphoto');
  }

  function index()
  {
    $groups = $this->researchgroup_db->getAll();
    foreach ($groups as $group) {
      $group->pubs = $this->researchgroup_db->countPublications($group->group_id);
      $group->people = array_slice($this->researchgroup_db->getMembers($group->group_id), 0, 12);
    }
    $output  = $this->load->view('header', array('title' => __('Research groups')), true);
    $output .= $this->load->view('researchgroups/list', array('groups' => $groups), true);
    $output .= $this->load->view('footer', '', true);
    $this->output->set_output($output);
  }

  /** researchgroups/show/<group_id>/<order> */
  function show()
  {
    $group = $this->researchgroup_db->getByID($this->uri->segment(3));
    if ($group == null) {
      appendErrorMessage(__('Research group').': '.__('non-existing id passed').'.<br/>');
      redirect('researchgroups');
    }
    $order = $this->uri->segment(4, 'year');
    if (!in_array($order, array('year', 'type', 'recent', 'title', 'author'))) {
      $order = 'year';
    }
    $this->load->helper('publication');
    $header = array('title' => $group->name,
                    'javascripts' => array('tree.js', 'prototype.js', 'scriptaculous.js', 'builder.js', 'externallinks.js'),
                    'sortPrefix' => 'researchgroups/show/'.$group->group_id.'/');
    $publications = $this->researchgroup_db->getPublications($group->group_id, $order);
    $members = $this->researchgroup_db->getMembers($group->group_id);

    $output  = $this->load->view('header', $header, true);
    $output .= $this->load->view('researchgroups/single', array('group' => $group, 'members' => $members,
                                   'publications' => $publications), true);
    if (count($publications) > 0) {
      $output .= $this->load->view('publications/list', array('publications' => $publications, 'order' => $order,
                                     'researchgroup' => $group,
                                     'header' => sprintf(__('Publications of %s'), e($group->name))), true);
    }
    $output .= $this->load->view('footer', '', true);
    $this->output->set_output($output);
  }

  function add()
  {
    $this->_editform(null);
  }

  function edit()
  {
    $group = $this->researchgroup_db->getByID($this->uri->segment(3));
    if ($group == null) {
      appendErrorMessage(__('Research group').': '.__('non-existing id passed').'.<br/>');
      redirect('researchgroups');
    }
    $this->_editform($group);
  }

  function _editform($group)
  {
    if (!getUserLogin()->hasRights('publication_edit')) {
      appendErrorMessage(__('Research group').': '.__('insufficient rights').'.<br/>');
      redirect('researchgroups');
    }
    $members = ($group != null) ? $this->researchgroup_db->getMembers($group->group_id) : array();
    $output  = $this->load->view('header', array('title' => ($group != null) ? $group->name : __('New research group')), true);
    $output .= $this->load->view('researchgroups/edit', array('group' => $group, 'members' => $members), true);
    $output .= $this->load->view('footer', '', true);
    $this->output->set_output($output);
  }

  /** The form of researchgroups/edit: the group, its logo (an uploaded logo, or logo_url, or logo_remove),
      its members (member_<author_id>_role, _since, _until, _remove) and the new ones (add_members, ids
      separated by commas). */
  function commit()
  {
    if (!getUserLogin()->hasRights('publication_edit')) {
      appendErrorMessage(__('Research group').': '.__('insufficient rights').'.<br/>');
      redirect('researchgroups');
    }
    $group_id = intval($this->input->post('group_id'));
    if ($group_id && $this->researchgroup_db->getByID($group_id) == null) {
      redirect('researchgroups');
    }
    $name = trim((string) $this->input->post('name'));
    if ($name == '') {
      appendErrorMessage(__('The research group needs a name.').'<br/>');
      redirect($group_id ? 'researchgroups/edit/'.$group_id : 'researchgroups/add');
    }
    $url = trim((string) $this->input->post('url'));
    if ($url != '' && !preg_match('#^https?://#i', $url)) {
      $url = 'https://'.$url;
    }
    $group_id = $this->researchgroup_db->save($group_id, $name, trim((string) $this->input->post('shortname')),
                                              trim((string) $this->input->post('description')), $url);
    $logo = isset($_FILES['logo']) ? $_FILES['logo'] : null;
    $result = true;
    if ($this->input->post('logo_remove')) {
      grouplogo_remove($group_id);
    } else if ($logo != null && $logo['error'] != UPLOAD_ERR_NO_FILE) {
      if ($logo['error'] == UPLOAD_ERR_INI_SIZE || $logo['error'] == UPLOAD_ERR_FORM_SIZE) {
        $result = __('The image is too large.');
      } else if ($logo['error'] != UPLOAD_ERR_OK || !is_uploaded_file($logo['tmp_name'])) {
        $result = __('The image could not be uploaded.');
      } else {
        $result = grouplogo_save($group_id, file_get_contents($logo['tmp_name']));
      }
    } else if (trim((string) $this->input->post('logo_url')) != '') {
      $result = grouplogo_from_url($group_id, $this->input->post('logo_url'));
    }
    if ($result !== true) {
      appendErrorMessage(__('Logo').': '.e($result).'<br/>');
    }
    $year = function ($value) {
      $value = intval($value);
      return ($value >= 1900 && $value <= 2200) ? $value : null;
    };
    foreach ($this->researchgroup_db->getMembers($group_id) as $member) {
      $key = 'member_'.$member->author_id.'_';
      if ($this->input->post($key.'remove')) {
        $this->researchgroup_db->removeMember($group_id, $member->author_id);
      } else if ($this->input->post($key.'role') !== false) {
        $this->researchgroup_db->setMember($group_id, $member->author_id, trim((string) $this->input->post($key.'role')),
                                           $year($this->input->post($key.'since')), $year($this->input->post($key.'until')));
      }
    }
    foreach (explode(',', (string) $this->input->post('add_members')) as $author_id) {
      $author = $this->author_db->getByID(intval($author_id));
      if ($author != null) {
        $this->researchgroup_db->setMember($group_id, $author->author_id, __('Member'), null, null);
      }
    }
    redirect('researchgroups/show/'.$group_id);
  }

  /** Deletes a group (not its members nor their publications); posted from the edit form. */
  function delete()
  {
    $group = $this->researchgroup_db->getByID($this->input->post('group_id'));
    if ($group == null || !getUserLogin()->hasRights('publication_edit')) {
      redirect('researchgroups');
    }
    $this->researchgroup_db->delete($group->group_id);
    grouplogo_remove($group->group_id);
    appendMessage(sprintf(__('The research group "%s" was deleted.'), e($group->name)).'<br/>');
    redirect('researchgroups');
  }
}
