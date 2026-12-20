<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<?php
include_once('aigaionengine/helpers/my_userfields.php');
$this->load->helper('thumbnail');

/*
 * mapir_formatted_image_list_embed.php
 * =====================================
 * EMBEDDABLE version of mapir_formatted_image_list.php
 * 
 * This view outputs ONLY the publication list content (no HTML/HEAD/BODY tags),
 * making it suitable for embedding inside other views like the tabbed author view.
 *
 * Input parameters:
 *   nonxrefs: map of [id=>publication] for non-crossreffed-publications
 *   xrefs: map of [id=>publication] for crossreffed-publications (optional)
 *   withlinks: 1 for showing links to aigaion in each publication, 0 for not
 *   hide_bullets: true/false - whether to hide bullet points
 *   sort: 'type' or 'year' - how to organize the publications
 *   maxyearsfromnow: filter publications by year (optional)
 */

// Definitions
$pathaigaion = rtrim(AIGAION_ROOT_URL, '/');  // Paths below are appended with a leading '/'

if (!isset($withlinks)) {
    $withlinks = '1';
}
if (!isset($sort)) {
    $sort = 'type';
}
if (!isset($maxyearsfromnow) || ($maxyearsfromnow == 'none') || empty($maxyearsfromnow)) {
    $maxyearsfromnow = 100;
}
if (!isset($hide_bullets)) {
    $hide_bullets = FALSE;
}
if (!isset($xrefs)) {
    $xrefs = array();
}

$thisYear = date("Y");
$maxyeartopublish = (intval($thisYear) - intval($maxyearsfromnow));

$this->load->helper('export');
$typenames = mapir_export_typenames();  // Section title of each publication type, in display order

// Load helpers
$this->load->helper('export');
$this->load->helper('osbib');

$bibformat = new BIBFORMAT(APPPATH."include/OSBib/format/", TRUE);

$yearold = "";

/*=======================================================================================================*/

// Build index of publications by type
$myPubsIndex = array();
foreach ($typenames as $pubtypforcmp => $pubtype) {
    $myPubsIndex[$pubtype] = array();
}

foreach ($typenames as $pubtypforcmp => $pubtype) {
    foreach ($nonxrefs as $pub_id => $publication) {
        if (!strcmp($nonxrefs[$pub_id]->pub_type, $pubtypforcmp)) {
            if (intval($nonxrefs[$pub_id]->year) >= intval($maxyeartopublish)) {
                $myPubsIndex[$pubtype][$pub_id] = $pub_id;
            }
        }
    }
}

// Output the publication list (NO full HTML wrapper - just the list)
echo '<ul class="aigaion_publist">' . "\n";

if (strcmp($sort, "year") == 0) {
    // Sort by year
    $yearold = 0;
    foreach ($nonxrefs as $pub_id => $publication) {
        if (intval($nonxrefs[$pub_id]->year) >= intval($maxyeartopublish)) {
            $pubtype = $nonxrefs[$pub_id]->pub_type;
            mapir_export_image_entry($nonxrefs[$pub_id], $pathaigaion, $withlinks, $pubtype, $hide_bullets, $yearold);
        }
    }
} else {
    // Sort by type (default)
    $begindivtype = '<div class="aigaion_divtype">';
    $beginline_no_bullet = '<li class="aigaion_nobulletline">' . "\n";
    $enddivtype = "</div>\n";
    $endline = "</li>\n";

    foreach ($typenames as $pubtypforcmp => $pubtype) {
        $pubscount = count($myPubsIndex[$pubtype]);
        if ($pubscount == 0)
            continue;

        // Header of this publication type
        echo $beginline_no_bullet . $begindivtype . "<h2>";
        echo "$pubtype (" . strval($pubscount) . ")" . "</h2>" . $enddivtype . $endline;

        $yearold = 0;
        foreach ($myPubsIndex[$pubtype] as $pub_id) {
            mapir_export_image_entry($nonxrefs[$pub_id], $pathaigaion, $withlinks, $pubtype, $hide_bullets, $yearold);
        }
    }
}

echo "</ul>\n";

?>
