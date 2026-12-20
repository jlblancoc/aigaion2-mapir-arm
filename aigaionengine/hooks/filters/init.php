<?php if (!defined('BASEPATH')) exit('No direct script access allowed'); ?><?php
/**
 * Hooks for filters system
 */

require(APPPATH.'hooks/filters/Filter'.EXT);
require(APPPATH.'hooks/filters/Pipe'.EXT);

/**
 * Pipe singleton
 */
function &get_pipe()
{
	global $class, $method;
	static $PIPE;
	
	if (!is_object($PIPE)) {
		// Load the filters list file
		@include(APPPATH.'config/filters'.EXT);
		if ( ! isset($filter) OR ! is_array($filter))
		{
			log_message('debug', 'Your filters configuration file doesn\'t appear to be formatted correctly.');
		}
		$PIPE = new Pipe($filter, $class, $method);
	}

	return $PIPE;
}

/**
 * Before the controller is built: a visitor without a session, on a route of the guest filter, gets a session
 * of this request only (libraries/latesession.php), before anything can start a real one.
 */
function guest_session()
{
	if (isset($_COOKIE[AIGAION_SITEID])) {
		return;
	}
	@include(APPPATH.'config/filters'.EXT);
	$PIPE = get_pipe();
	foreach ((isset($filter['guest']) ? $filter['guest'] : array()) as $conf) {
		if ($PIPE->_applies($conf)) {
			$GLOBALS['AIGAION_NO_SESSION'] = true;
			return;
		}
	}
}

/**
 * Before controller processing
 */
function pre_filter()
{
	$PIPE = get_pipe();
	$PIPE->process_before();
}

/**
 * After controller processing
 */
function post_filter()
{
	$PIPE = get_pipe();
	$PIPE->process_after();
}
?>