<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/* The thumbnail of a publication in the image lists, where it comes from, and for editors the forms to make it
   from the PDF, upload one or remove it (publications/thumbnail). Parameters: $publication, $canEdit. */
$this->load->helper('thumbnail');
include_once(APPPATH.'helpers/my_userfields.php');
$userfields = my_parse_pub_userfields($publication);
$imgUrl = isset($userfields['img_url']) ? $userfields['img_url'] : '';
$chosen = thumbnail_choose($publication->pub_id, $imgUrl);
$src = thumbnail_src($publication->pub_id, $imgUrl);
$files = thumbnail_files();
$own = isset($files[intval($publication->pub_id)]) ? $files[intval($publication->pub_id)] : array();
$kinds = array(
  'upload' => __('An uploaded image.'),
  'url' => __('A local copy of the image in img_url.'),
  'external' => __('The image in img_url.'),
  'pdf' => __('The first page of the PDF.'),
);
$from = isset($own[$publication->pub_id.'-pdf.from']) ? trim(@file_get_contents(thumbnail_dir().'/'.$publication->pub_id.'-pdf.from')) : '';
$fail = isset($own[$publication->pub_id.'-pdf.fail']) ? trim(@file_get_contents(thumbnail_dir().'/'.$publication->pub_id.'-pdf.fail')) : '';
$dead = ($imgUrl != '' && isset($own[$publication->pub_id.'-url-'.thumbnail_url_hash($imgUrl).'.dead']));
?>
<div class='thumbnailbox'>
  <img class='thumbnail' alt='' src='<?php echo e($src != '' ? $src : AIGAION_ROOT_URL.'export_css/default_pub_icon.png'); ?>' />
  <div class='thumbnail_about'>
    <div><?php echo $chosen === null ? __('None: the image lists show the default icon.') : $kinds[$chosen['kind']];
      if ($chosen !== null && $chosen['kind'] == 'pdf' && $from != '') {
        echo ' '.sprintf(__('From %s.'), "<a href='".e($from)."' class='open_extern'>".e(parse_url($from, PHP_URL_HOST))."</a>");
      } ?></div>
<?php if ($dead): ?>
    <div class='errortext'><?php echo sprintf(__('The img_url address is not found any more: %s'), e($imgUrl)); ?></div>
<?php endif; ?>
<?php if ($fail != '' && ($chosen === null || $chosen['kind'] != 'pdf')): ?>
    <div class='muted'><?php echo sprintf(__('It could not be made from the PDF: %s'), e($fail)); ?></div>
<?php endif; ?>
<?php if ($canEdit): ?>
    <div class='thumbnail_actions'>
<?php if (thumbnail_has_pdf_source($publication)): ?>
      <?php echo form_open('publications/thumbnail', array('class' => 'inline')); ?>
        <input type='hidden' name='pub_id' value='<?php echo intval($publication->pub_id); ?>' />
        <button type='submit' name='action' value='pdf' class='secondary'><?php echo isset($own[$publication->pub_id.'-pdf.jpg']) ? __('Make it again from the PDF') : __('Make it from the PDF'); ?></button>
      </form>
<?php endif; ?>
      <?php echo form_open_multipart('publications/thumbnail', array('class' => 'inline thumbnail_upload')); ?>
        <input type='hidden' name='pub_id' value='<?php echo intval($publication->pub_id); ?>' />
        <input type='hidden' name='action' value='upload' />
        <label class='button secondary'><?php echo __('Upload an image'); ?>
          <input type='file' name='image' accept='image/*' onchange='this.form.submit()' /></label>
      </form>
<?php if (isset($own[$publication->pub_id.'-upload.jpg']) || isset($own[$publication->pub_id.'-pdf.jpg'])): ?>
      <?php echo form_open('publications/thumbnail', array('class' => 'inline')); ?>
        <input type='hidden' name='pub_id' value='<?php echo intval($publication->pub_id); ?>' />
        <button type='submit' name='action' value='remove' class='secondary'><?php echo isset($own[$publication->pub_id.'-upload.jpg']) ? __('Remove the uploaded image') : __('Remove'); ?></button>
      </form>
<?php endif; ?>
    </div>
<?php endif; ?>
  </div>
</div>
