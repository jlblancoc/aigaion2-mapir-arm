<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Comparing publication titles, to find duplicates.
| -------------------------------------------------------------------
|  Titles are compared as words: BibTeX markup, accents, case and
|  punctuation do not matter. title_match_similar() tells whether two
|  titles are likely the same: equal, a few typos apart, or one of them
|  the other one without its subtitle.
*/
require_once(APPPATH.'include/utf8_to_ascii/utf8_to_ascii.php');

/** A title as lowercase ASCII words separated by single spaces. */
function title_match_normalize($title)
{
    $title = preg_replace('/\\\\([ij])(?![a-zA-Z])/', '$1', (string) $title);         // dotless \i and \j
    $title = preg_replace('/\\\\[a-zA-Z]+\s*\{([^}]*)\}/', '$1', $title);           // \v{s}, \emph{x}
    $title = preg_replace('/\\\\[^a-zA-Z]/', '', $title);                          // \'a
    $title = preg_replace('/\\\\[a-zA-Z]+/', '', $title);                          // \LaTeX
    $title = strtolower(utf8_to_ascii(str_replace(array('{', '}', '&'), array('', '', ' and '), $title)));
    return implode(' ', preg_split('/[^a-z0-9]+/', $title, -1, PREG_SPLIT_NO_EMPTY));
}

/** The numbers of a normalized title, Roman ones included. */
function title_match_numbers($title)
{
    preg_match_all('/\\b([0-9]+|i|ii|iii|iv|v|vi|vii|viii|ix|x)\\b/', $title, $m);
    return $m[1];
}

/** Whether two titles are likely those of the same publication. */
function title_match_similar($a, $b)
{
    $a = title_match_normalize($a);
    $b = title_match_normalize($b);
    if ($a == '' || $b == '') {
        return false;
    }
    if ($a === $b) {
        return true;
    }
    // Numbers tell parts and editions apart
    if (title_match_numbers($a) != title_match_numbers($b)) {
        return false;
    }
    // A few typos (one every 15 characters), for titles long enough to tell
    $long = max(strlen($a), strlen($b));
    if ($long >= 30 && levenshtein($a, $b) <= intdiv($long, 15)) {
        return true;
    }
    // One title is the other one without its subtitle
    $short = (strlen($a) < strlen($b)) ? $a : $b;
    $other = (strlen($a) < strlen($b)) ? $b : $a;
    return substr_count($short, ' ') >= 4 && strncmp($other, $short.' ', strlen($short) + 1) == 0;
}
