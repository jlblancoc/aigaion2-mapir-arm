<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<div id="help-holder">
  <p class='header1'>About</p>
  <p>
<?php
        $Q = $this->db->get('aigaiongeneral');
        if ($Q->num_rows()>0) {
          $R = $Q->row();
            $version = $R->version;
        } else {
            $version = '0.0';
        }
        echo "Administrator of this installation: <a href='mailto: \"".getConfigurationSetting("CFG_ADMIN")."\" ".'<'.getConfigurationSetting("CFG_ADMINMAIL").'>'."?subject=About ".getConfigurationSetting("WINDOW_TITLE")." Aigaion database'>".getConfigurationSetting("CFG_ADMIN")."</a><br/>";
        echo "URL of this installation: ".AIGAION_ROOT_URL."<br/>";
        echo "Aigaion version: ".AIGAION_RELEASE."<br/>";
        echo "PHP version: ".phpversion()."<br/>";
        echo "Aigaion Database Version: ".$version."<br/>";
        echo "Based on the <a href='http://codeigniter.com/' target=_blank>CodeIgniter</a> framework<br/>";
        
?>
  </p>
  <span class='header2'>Version history</span> 
  <br/>
  <table class='tablewithborder'>
    <tr>
        <td class='tablewithborder'></td>
        <td class='tablewithborder' colspan=4>Types of update</td>
        <td class='tablewithborder'></td>
    </tr>
    <tr>
        <td class='tablewithborder'>Version</td>
        <td class='tablewithborder'>bugfix</td>
        <td class='tablewithborder'>features</td>
        <td class='tablewithborder'>layout</td>
        <td class='tablewithborder'>security</td>
        <td class='tablewithborder'>Description</td>
    </tr>
    <tr>
        <td class='tablewithborder'><?php echo AIGAION_RELEASE; ?></td>
<?php foreach (array('bugfix', 'features', 'layout', 'security') as $type) { ?>
        <td class='tablewithborder'><img class="icon" alt="<?php echo $type; ?>" src="<?php echo getIconUrl('check.gif'); ?>"/></td>
<?php } ?>
        <td class='tablewithborder'>Aigaion 3, maintained by the MAPIR and ARM research groups of the University of Almería:<br/>
            Runs on PHP 8.4 and MySQL 8.4, with a new look that also works on phones<br/>
            Research groups and projects, with their own pages<br/>
            Lists of publications, and cards with their figures per year, type and quartile, to embed in other web pages<br/>
            New publications from a DOI, an arXiv id, BibTeX or OpenAlex, with warnings about possible duplicate authors and publications<br/>
            Any list exported as BibTeX, RIS or formatted references to paste into a text editor<br/>
            Author photos, thumbnails of publications and rankings of journals<br/>
            Security fixes: passwords stored as hashes, checks of the requests from other sites, escaping of what pages show<br/>
            Faster pages for visitors</td>
    </tr>
<?php
    $this->db->orderby('version','desc');
    $Q = $this->db->get('changehistory');
    foreach ($Q->result() as $R) {
        echo '<tr>';
        echo '<td class="tablewithborder">'.$R->version.'</td>';
        echo '<td class="tablewithborder">';
        if (!(strpos($R->type,'bugfix')===false)) {
            echo '<img class="icon" title="Some bugs were fixed this release" src="'.getIconUrl('check.gif').'"/>';
        }
        echo '</td><td class="tablewithborder">';
        if (!(strpos($R->type,'features')===false)) {
            echo '<img class="icon" title="Some features were added this release" src="'.getIconUrl('check.gif').'"/>';
        }
        echo '</td><td class="tablewithborder">';
        if (!(strpos($R->type,'layout')===false)) {
            echo '<img class="icon" title="Some layout elements were changed this release" src="'.getIconUrl('check.gif').'"/>';
        }
        echo '</td><td class="tablewithborder">';
        if (!(strpos($R->type,'security')===false)) {
            echo '<img class="icon" title="This release contains security fixes!" src="'.getIconUrl('check.gif').'"/>';
        }
        echo '</td>';
        echo '<td class="tablewithborder">'.str_replace("\n","<br/>",$R->description).'</td>';
        echo '</tr>';
    }
?>
  </table>
</div>
