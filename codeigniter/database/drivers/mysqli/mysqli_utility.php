<?php  if ( ! defined('BASEPATH')) exit('No direct script access allowed');
/**
 * CodeIgniter
 *
 * An open source application development framework for PHP 4.3.2 or newer
 *
 * @package		CodeIgniter
 * @author		ExpressionEngine Dev Team
 * @copyright	Copyright (c) 2008 - 2010, EllisLab, Inc.
 * @license		http://codeigniter.com/user_guide/license.html
 * @link		http://codeigniter.com
 * @since		Version 1.0
 * @filesource
 */

// ------------------------------------------------------------------------

/**
 * MySQLi Utility Class
 *
 * @category	Database
 * @author		ExpressionEngine Dev Team
 * @link		http://codeigniter.com/user_guide/database/
 */
class CI_DB_mysqli_utility extends CI_DB_utility {
	
	/**
	 * List databases
	 *
	 * @access	private
	 * @return	bool
	 */
	function _list_databases()
	{
		return "SHOW DATABASES";
	}
	
	// --------------------------------------------------------------------

	/**
	 * Optimize table query
	 *
	 * Generates a platform-specific query so that a table can be optimized
	 *
	 * @access	private
	 * @param	string	the table name
	 * @return	object
	 */
	function _optimize_table($table)
	{
		return "OPTIMIZE TABLE ".$this->db->_escape_identifiers($table);
	}

	// --------------------------------------------------------------------

	/**
	 * Repair table query
	 *
	 * Generates a platform-specific query so that a table can be repaired
	 *
	 * @access	private
	 * @param	string	the table name
	 * @return	object
	 */
	function _repair_table($table)
	{
		return "REPAIR TABLE ".$this->db->_escape_identifiers($table);
	}

	// --------------------------------------------------------------------

	/**
	 * MySQLi Export
	 *
	 * @access	private
	 * @param	array	Preferences
	 * @return	mixed
	 */
	function _backup($params = array())
	{
		if (count($params) == 0)
		{
			return FALSE;
		}

		// Extract the prefs for simplicity
		extract($params);

		// Integer columns are written without quotes
		$int_types = array(MYSQLI_TYPE_TINY, MYSQLI_TYPE_SHORT, MYSQLI_TYPE_INT24, MYSQLI_TYPE_LONG, MYSQLI_TYPE_LONGLONG);

		$output = '';
		foreach ((array)$tables as $table)
		{
			if (in_array($table, (array)$ignore, TRUE))
			{
				continue;
			}

			$query = $this->db->query("SHOW CREATE TABLE ".$this->db->_escape_identifiers($table));

			// No result means the table name was invalid
			if ($query === FALSE || $query->num_rows() == 0)
			{
				continue;
			}

			$output .= '#'.$newline.'# TABLE STRUCTURE FOR: '.$table.$newline.'#'.$newline.$newline;

			if ($add_drop == TRUE)
			{
				$output .= 'DROP TABLE IF EXISTS `'.$table.'`;'.$newline.$newline;
			}

			$row = $query->row_array();
			$output .= end($row).';'.$newline.$newline;

			if ($add_insert == FALSE)
			{
				continue;
			}

			$query = $this->db->query("SELECT * FROM ".$this->db->_escape_identifiers($table));
			if ($query->num_rows() == 0)
			{
				continue;
			}

			$is_int = array();
			$names = array();
			foreach (mysqli_fetch_fields($query->result_id) as $field)
			{
				$is_int[] = in_array($field->type, $int_types, TRUE);
				$names[] = '`'.$field->name.'`';
			}
			$field_str = implode(', ', $names);

			foreach ($query->result_array() as $row)
			{
				$values = array();
				$i = 0;
				foreach ($row as $v)
				{
					if ($v === NULL)
					{
						$values[] = 'NULL';
					}
					else if ($is_int[$i] && preg_match('/^-?[0-9]+$/', $v))
					{
						$values[] = $v;
					}
					else
					{
						$values[] = "'".mysqli_real_escape_string($this->db->conn_id, $v)."'";
					}
					$i++;
				}
				$output .= 'INSERT INTO `'.$table.'` ('.$field_str.') VALUES ('.implode(', ', $values).');'.$newline;
			}

			$output .= $newline.$newline;
		}

		return $output;
	}


	/**
	 *
	 * The functions below have been deprecated as of 1.6, and are only here for backwards
	 * compatibility.  They now reside in dbforge().  The use of dbutils for database manipulation
	 * is STRONGLY discouraged in favour if using dbforge.
	 *
	 */

	/**
	 * Create database
	 *
	 * @access	private
	 * @param	string	the database name
	 * @return	bool
	 */
	function _create_database($name)
	{
		return "CREATE DATABASE ".$name;
	}

	// --------------------------------------------------------------------

	/**
	 * Drop database
	 *
	 * @access	private
	 * @param	string	the database name
	 * @return	bool
	 */
	function _drop_database($name)
	{
		return "DROP DATABASE ".$name;
	}

}

/* End of file mysqli_utility.php */
/* Location: ./system/database/drivers/mysqli/mysqli_utility.php */