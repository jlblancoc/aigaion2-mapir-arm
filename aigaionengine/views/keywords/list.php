<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>

<div class='keyword_list'>
  <div class='header'><?php echo $header ?></div>
<?php 
if (isset($searchbox)&&$searchbox) {
    echo "    ".form_open('keywords/searchlist')."\n";
    echo "    ".form_input(array('name' => 'keyword_search', 'id' => 'keyword_search', 'size' => '50', 'autocomplete' => 'off'));
    echo "    ".form_submit('submit', __('Show'))."\n";
    // The typed text is posted instead of being put in the URL, where CodeIgniter rejects commas and quotes
    echo "    <script type='text/javascript'>(function () {\n"
        ."      var box = document.getElementById('keyword_search');\n"
        ."      var timer = null;\n"
        ."      box.addEventListener('input', function () {\n"
        ."        clearTimeout(timer);\n"
        ."        timer = setTimeout(function () { updateFrom('autocomplete_results', ".json_encode(site_url('keywords/searchlist')).", {keyword_search_live: box.value}); }, 200);\n"
        ."      });\n"
        ."    })();</script>\n";
    echo "    ".form_close()."\n";
}
?>
  <div id='autocomplete_results'>
<?php 
$this->load->view('keywords/list_items', array('keywordList' => $keywordList, 'useHeaders' => true, 'isCloud' => false));
?>
  </div>
</div>
