<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?><?php
/**
views/topics/edit

Shows a form for editing topics.

Parameters:
    $topic=>the Topic object to be edited
    
If $topic is null, the edit for will be restyled as an 'add new topic' form
if $topic is not null, but $action == 'add', the edit form will be restyled as a
pre filled 'add new topic' form
*/

$this->load->helper('form');
echo "<div class='editform'>";
echo form_open('topics/commit');
//formname is used to check whether the POST data is coming from the right form.
//not as security mechanism, but just to avoid painful bugs where data was submitted 
//to the wrong commit and the database is corrupted
echo form_hidden('formname','topic');
$customfieldkeys    = $this->customfields_db->getCustomFieldKeys('topic');
$isAddForm = False;
$userlogin  = getUserLogin();
$user       = $this->user_db->getByID($userlogin->userID());

if (!isset($topic)||($topic==null)||(isset($action)&&$action=='add')) {
    $isAddForm = True;
    echo form_hidden('action','add');
    if (!isset($action)||$action!='add')
        $topic = new Topic;
    echo form_hidden('user_id',$userlogin->userId());
} else {
    echo form_hidden('action','edit');
    echo form_hidden('topic_id',$topic->topic_id);
    echo form_hidden('user_id',$topic->user_id);
}


if ($isAddForm) {
    echo "<p class='header2'>".__('Add a topic')."</p>";
} else {
    echo "<p class='header2'>".sprintf(__('Change topic "%s"'), $topic->name)."</p>";
}
//validation feedback
echo $this->validation->error_string;
?>
    <table>
        <tr><td><label for='name'><?php echo __('Name');?></label></td>
            <td>
<?php echo form_input(array('name'=>'name','size'=>'45','value'=>$topic->name)); ?>
            </td>
        </tr>
        <tr><td><label for='url'><?php echo __('URL');?></label></td>
            <td>
<?php
echo form_input(array('name'=>'url','size'=>'45','value'=>$topic->url));
?>
            </td>
        </tr>    
<?php
    //do the custom fields
    $customFields = $topic->getCustomFields();
    foreach ($customfieldkeys as $field_id => $field_name) {
      if (array_key_exists($field_id, $customFields)) {
        $value = $customFields[$field_id]['value'];
      }
      else {
        $value = '';
      }
      ?>
    <tr>
      <td><?php echo $field_name; ?>:</td>
      <td><?php echo form_input(array('name' => 'CUSTOM_FIELD_'.$field_id, 'id' => 'CUSTOM_FIELD_'.$field_id, 'size' => '45'), $value); ?></td>
    </tr>
      <?php
    }
    ?>

        <tr><td><label for='parent_id'><?php echo __('Parent');?></label></td>
            <td>
<?php     

    $config = array('onlyIfUserSubscribed'=>True,
                    'includeGroupSubscriptions'=>True,
                    'user'=>$user);
if (isset($parent)) {
    $parent_id = $parent->topic_id;
} else {
    $parent_id = $topic->parent_id;
}
echo $this->load->view('topics/optiontree',
                       array('topics'   => $this->topic_db->getByID(1,$config),
                            'showroot'  => True,
                            'depth'     => -1,
                            'selected'  => $parent_id
                            ),  
                       true)."\n";
?>
            </td>
        </tr>
        <tr><td><label for='description'><?php echo __('Description');?></label></td>
            <td>
<?php
    echo form_textarea(array('name'=>'description','cols'=>'70','rows'=>'7','value'=>$topic->description));
?>
            </td>
        </tr>                
<?php
    // A topic can be a research project, with its details (libraries/project_db.php)
    $CI = &get_instance();
    $CI->load->library('project_db');
    $project = (!$isAddForm && $topic->topic_id) ? $CI->project_db->getByTopic($topic->topic_id) : null;
    $pv = function ($field) use ($project) {
        return e($project != null ? (string) $project->$field : '');
    };
?>
        <tr><td></td>
            <td>
              <details class='projectbox' <?php if ($project != null) echo 'open'; ?>>
                <summary><label><input type='checkbox' name='is_project' value='1' <?php if ($project != null) echo 'checked'; ?>
                  onclick='if (this.checked) { this.closest("details").open = true; }' /> <?php echo __('This topic is a research project'); ?></label></summary>
                <div class='project_fields'>
                  <label><?php echo __('Code or reference'); ?> <input type='text' name='project_code' maxlength='100' value='<?php echo $pv('code'); ?>' placeholder='PID2021-122560OB-I00' /></label>
                  <label class='wide'><?php echo __('Full title'); ?> <input type='text' name='project_title' maxlength='500' value='<?php echo $pv('title'); ?>' /></label>
                  <label><?php echo __('Funded by'); ?> <input type='text' name='project_funder' maxlength='255' value='<?php echo $pv('funder'); ?>' placeholder='<?php echo e(__('For instance: MCIN/AEI, European Union')); ?>' /></label>
                  <label><?php echo __('Principal investigator(s)'); ?> <input type='text' name='project_pi' maxlength='255' value='<?php echo $pv('pi'); ?>' /></label>
                  <label><?php echo __('From year'); ?> <input type='number' name='project_start' min='1950' max='2200' value='<?php echo $pv('start_year'); ?>' /></label>
                  <label><?php echo __('To year'); ?> <input type='number' name='project_end' min='1950' max='2200' value='<?php echo $pv('end_year'); ?>' /></label>
                  <label><?php echo __('The group'); ?> <select name='project_role'>
                    <option value=''></option>
                    <option value='lead' <?php if ($project != null && $project->role == 'lead') echo 'selected'; ?>><?php echo __('leads it'); ?></option>
                    <option value='participant' <?php if ($project != null && $project->role == 'participant') echo 'selected'; ?>><?php echo __('takes part in it'); ?></option>
                  </select></label>
                </div>
              </details>
            </td>
        </tr>
        <tr><td>
<?php
if ($isAddForm) {
    echo form_submit('submit',__('Add'));
} else {
    echo form_submit('submit',__('Change'));
}
?>
        </td>
        </tr>
    </table>
<?php
echo form_close();
echo form_open('');
echo form_submit('cancel',__('Cancel'));
echo form_close();
?>
</div>

