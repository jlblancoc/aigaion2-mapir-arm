<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
      </main>
      <!-- End of content_holder -->

    	<footer id="footer_holder">
    	  <div class="languages">
<?php
global $AIGAION_SHORTLIST_LANGUAGES;
$links = array();
foreach ($AIGAION_SHORTLIST_LANGUAGES as $lang)
{
  $links[] = anchor('language/set/'.$lang.'/'.implode('/',$this->uri->segment_array()),$this->userlanguage->getLanguageName($lang));
}
$links[] = anchor('language/choose/',__('more')."...");
echo implode(' · ', $links);
?>
    	  </div>
    		<div class="processing_time"><a href="http://www.aigaion.nl/" class="open_extern">Aigaion</a> &middot; <?php echo sprintf(__('processing time: %s'), format_duration(floatval($this->benchmark->elapsed_time('total_execution_time_start', 'footer', 6))));?>.</div>
    	</footer>

    </div>
    <!-- End of main_holder -->
    
<?php echo custom_html('footer'); ?>
  </body>
</html>
