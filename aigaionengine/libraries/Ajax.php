<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/* Links and buttons that run JavaScript, for the views ($this->ajax). It used to write calls to Prototype and
   script.aculo.us; what the pages still use now writes plain JavaScript, with updateFrom() from
   webcontent/javascript/updater.js, which every page of the app loads. */

class Ajax {

	function button_to_function($name, $function = null)
	{
		return '<input type="button" value="'.$name.'" onclick="'.$function.'" />';
	}

	function link_to_function($name, $function, $html_options = null)
	{
		return '<a href="'.((isset($html_options['href'])) ? $html_options['href'] : '#').'" onclick="'
			.((isset($html_options['onclick'])) ? $html_options['onclick'].';' : '').$function.'; return false;" >'.$name.'</a>';
	}

	/** A link that posts to $options['url'] and puts the answer in the element $options['update']. */
	function link_to_remote($name, $options = null, $html_options = null)
	{
		return $this->link_to_function($name, "updateFrom('".$options['update']."', '".$options['url']."')", $html_options);
	}

	function show($id)
	{
		return "document.getElementById('".$id."').style.display = ''";
	}

	function hide($id)
	{
		return "document.getElementById('".$id."').style.display = 'none'";
	}
}

?>