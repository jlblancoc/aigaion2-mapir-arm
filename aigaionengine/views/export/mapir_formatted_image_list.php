<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?>
<?php
include_once('aigaionengine/helpers/my_userfields.php');
$this->load->helper('thumbnail');

/*
---------------- JLBC JAN/2017 ------------------
-- Use new userfields data to generate stats for journal rankings

---------------- MLOPEZ 13/10/2016 ------------------
-- note" field is shown in parentheses

--------------- JGMONROY 11/05/2015 -----------------
-- Change reference format based on user options.
-- New configuration options to choose the order of publications, and format.

--------------- JAFMA 16/05/2008 --------------------
-- JLBC 1/02/2010: A few changes to avoid calling the Aigaion slow formatting functions

views/export/mapir_formatted

displays osbib formatted data for given publications

input parameters:
nonxref: map of [id=>publication] for non-crossreffed-publications
xref: map of [id=>publication] for crossreffed-publications
header: not used here.
style: APA | IEEETRANS, etc (available OSBib styles)
withlinks: 1 for showing links to aigaion in each publication, 0 for not showing them.
cssfile: CSS file name (with extension, without path), that must be in http://babel.isa.uma.es/_utils/aigaion/export_css
*/

// Definitions
$pathaigaion = rtrim(AIGAION_ROOT_URL, '/');  // Paths below are appended with a leading '/'
if (!isset($header) || ($header == null)) {
    $header = '';
}
if (!isset($withlinks)) {
    $withlinks = '1';
}
if (!isset($sort)) {
    $sort = 'type';
}
if (!isset($maxyearsfromnow) || ($maxyearsfromnow == 'none')) {
    $maxyearsfromnow = 100;
}
// Initialize $hide_bullets
if (!isset($hide_bullets)) {
    $hide_bullets = FALSE;
}
$thisYear = date("Y");
$maxyeartopublish = (intval($thisYear) - intval($maxyearsfromnow));
$this->load->helper('export');
$typenames = mapir_export_typenames();  // Section title of each publication type, in display order
// Start composing the page
$ext = "html";
$mime = "text/html";
$pre = "<!DOCTYPE html>\n";
$pre.="<html>\n<head>\n<meta charset=\"utf-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<title>".$header."</title>\n";
if (strlen($cssfile)>0)
	$pre.='<link rel="stylesheet" href="'.$pathaigaion.'/export_css/'.$cssfile.'" type="text/css">'."\n";
$pre.="</head>\n<body>\n";
if (strlen($cssfile)>0)
{
	$pi=pathinfo($cssfile);
	$nf='export_css/'.$pi['filename'].'.head';
	if (file_exists($nf))
	{
        if (false === $fh = fopen($nf, 'rb', FALSE)) $txt='';
		else
		{
          clearstatcache();
          if ($fsize = @filesize($nf)) $txt = fread($fh, $fsize);
		  else
		  {
              $txt = '';
              while (!feof($fh)) $txt .= fread($fh, 8192);
          }
          fclose($fh);
		}
		//$txt=file_get_contents($pi['filename'].'.head');
		$pre.=$txt;
	}
}
$pre.='<ul class="aigaion_publist">'."\n";
header("Content-Type: text/html; charset=UTF-8");
echo $pre;

// Call helpers
$this->load->helper('export');
$this->load->helper('osbib');

$bibformat = new BIBFORMAT(APPPATH."include/OSBib/format/", TRUE);

$t0=microtime(TRUE);
$tformatting=0.0;
$typeold="";
$yearold="";
$pubsact="";
$pubscount=0;


/*=======================================================================================================*/

// For each publication type, make a list of the pub_id's included in that category:
$myPubsIndex = array();
foreach($typenames as $pubtypforcmp=>$pubtype)
	$myPubsIndex[$pubtype]=array();

foreach($typenames as $pubtypforcmp=>$pubtype)
{
	foreach ($nonxrefs as $pub_id=>$publication)
	{
		if (!strcmp($nonxrefs[$pub_id]->pub_type,$pubtypforcmp))
		{
			if ( intval($nonxrefs[$pub_id]->year) >= intval($maxyeartopublish) )
				$myPubsIndex[$pubtype][$pub_id]=$pub_id;  // Is there something like std::vector<> in PHP, or only std::map<>???
		}
	}
}

//Generate publication list By.....
if (strcmp($sort,"year") == 0)
{
	$yearold=0;
	foreach($nonxrefs as $pub_id=>$publication)
	{
		if ( intval($nonxrefs[$pub_id]->year) >= intval($maxyeartopublish) )
		{
			$pubtype = $nonxrefs[$pub_id]->pub_type;
			mapir_export_image_entry($nonxrefs[$pub_id], $pathaigaion, $withlinks, $pubtype, $hide_bullets, $yearold);
		}
	}
}
else
{
	$begindivtype = '<div class="aigaion_divtype">';
	$beginline_no_bullet = '<li class="aigaion_nobulletline">'."\n";
	$enddivtype = "</div>\n";
	$endline = "</li>\n";
	foreach($typenames as $pubtypforcmp=>$pubtype)
	{
		$pubscount = count($myPubsIndex[$pubtype]);
		if ($pubscount==0)
			continue;	// Skip: we don't have pubs of this type.

		// Header of this pub. type:
		echo $beginline_no_bullet.$begindivtype."<h2>";
		echo "$pubtype (".strval($pubscount).")"."</h2>".$enddivtype.$endline;

		$yearold=0;
		foreach($myPubsIndex[$pubtype] as $pub_id)
		{
			mapir_export_image_entry($nonxrefs[$pub_id], $pathaigaion, $withlinks, $pubtype, $hide_bullets, $yearold);
		}
		flush();
	}
}

echo "\n</ul>";
echo "</body>\n</html>";

?>
