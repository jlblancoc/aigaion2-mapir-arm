<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
|  Helper for accessing icons and stylesheets
| -------------------------------------------------------------------
|
|   Provides access to the themes, icons and stylesheets, dependent on the theme 
|   settings of the current user.
|
|	Usage:
|       //load this helper:
|       $this->load->helper('theme'); 
|       //get available themes by name:
|       $list = getThemes(); 
|       //check whether theme exists:
|       $exists = themeExists($themeName); 
|       //retrieve url for icon:
|       $iconUrl = 
|       
*/

    /* Return a list of available themes. Themes are subdirectories of ROOT/themes/
       other than the CVS directory. */
    function getThemes() {
    	$themepath = AIGAION_WEBCONTENT_DIR."themes/";
    	$themelist = array();
    	if ($handle = opendir($themepath)) {
    		while (false !== ($nextfile = readdir($handle))) {
    			if (   ($nextfile != "." && $nextfile != "..") 
    			    && (strtolower($nextfile)!="cvs") 
    			    && (strtolower($nextfile)!=".svn") 
    			    && (is_dir($themepath."/".$nextfile))
    			    && file_exists($themepath."/".$nextfile."/css/styling.css")
    			    ) {
    				$themelist[] = $nextfile;
    			}
    		}
    		closedir($handle);
    	}
    	return $themelist;
    }
    
    /* this function checks whether a named theme exists. Themes are subdirectories 
       of ROOT/themes/ other than the CVS directory.
       Furthermore, the directory should not be empty :-/  (CVS will keep the dirs 
       even if the theme is gone). So we also check for theme/css/style.css */
    function themeExists($themeName) {
    	#don't accidentally accept CVS directory...
    	if (strtolower($themeName) == "cvs") return false;
    	$path = AIGAION_WEBCONTENT_DIR."themes/".$themeName."/";
    	return (file_exists($path) && file_exists($path."css/styling.css") && is_dir($path));
    }

    /** If a user is logged in, return name of theme, otherwise return name of default theme. */
    function getThemeName() {
      $userlogin = getUserLogin();
        if ($userlogin->isLoggedIn()) {
            return $userlogin->getPreference('theme');
        } else {
            return "default";
        }
    }
    
    /* Return true iff icon exists at all */
    function iconExists($iconName) {
        return file_exists(AIGAION_WEBCONTENT_DIR."themes/".getThemeName()."/icons/".$iconName) || file_exists(AIGAION_WEBCONTENT_DIR."themes/default/icons/".$iconName);
    }
    /* Return true iff icon exists in current theme */
    function iconExistsInTheme($iconName) {
        return file_exists(AIGAION_WEBCONTENT_DIR."themes/".getThemeName()."/icons/".$iconName);
    }
    /** Return the Url of the requested icon (full file name!), taking current theme
        into account. */
    function getIconUrl($iconName) {
        if (iconExistsInTheme($iconName)) {
            return AIGAION_WEBCONTENT_URL."themes/".getThemeName()."/icons/".$iconName;
        } else {
            return AIGAION_WEBCONTENT_URL."themes/default/icons/".$iconName;
        }
    }
    /** Return the Url of the requested css file (full file name!), taking current 
        theme into account. */
    function getCssUrl($cssName) {
        return AIGAION_WEBCONTENT_URL."themes/".getThemeName()."/css/".$cssName;
    }
    /** The address of a file of webcontent/, with its modification time as version, so that browsers
        fetch it again after a change instead of using an old copy. */
    function webcontent_url($path) {
        $mtime = @filemtime(AIGAION_WEBCONTENT_DIR.$path);
        return AIGAION_WEBCONTENT_URL.$path.($mtime ? '?v='.$mtime : '');
    }

    /** A duration in seconds, with three significant digits, in seconds, milliseconds or microseconds ("254 ms"). */
    function format_duration($seconds) {
        $value = $seconds;
        $unit = 's';
        if ($seconds < 0.9995) {
            $value = $seconds * 1000;
            $unit = 'ms';
            if ($value < 0.9995) {
                $value *= 1000;
                $unit = "\u{00B5}s";
            }
        }
        $decimals = ($value >= 99.95) ? 0 : (($value >= 9.995) ? 1 : 2);
        return number_format($value, $decimals).' '.$unit;
    }

    /** Site-specific HTML of this install, kept out of git (analytics, for instance): the file
        custom/<name>.html of the checkout, if any. The pages of the app put 'head' at the end of their
        <head> and 'footer' at the end of their <body>; the export views, embedded by other sites, do not. */
    function custom_html($name) {
        $file = dirname(FCPATH).'/custom/'.$name.'.html';
        return is_readable($file) ? file_get_contents($file) : '';
    }

?>
