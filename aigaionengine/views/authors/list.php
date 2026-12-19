<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>

<div class='author_list'>
  <div class='header'><?php echo $header ?></div>
<?php 
if (isset($searchbox)&&$searchbox) {
    echo "    ".form_open('authors/searchlist')."\n";
    echo "    ".form_input(array('name' => 'author_search', 'id' => 'author_search', 'size' => '50', 'autocomplete' => 'off'));
    echo "    ".form_submit('submit', __('Show'))."\n";
    // The typed text is posted instead of being put in the URL, where CodeIgniter rejects commas and quotes
    echo "    <script type='text/javascript'>new Form.Element.Observer('author_search', 0.2, function (element, value) { "
        ."new Ajax.Updater('autocomplete_results', ".json_encode(site_url('authors/searchlist')).", {asynchronous:true, evalScripts:true, parameters:{author_search_live:value}}); });</script>\n";
    echo "    ".form_close()."\n";
}
?>
  <div id='autocomplete_results'>
<?php 
$this->load->view('authors/list_items', $authorlist);
?>
  </div>
</div>
