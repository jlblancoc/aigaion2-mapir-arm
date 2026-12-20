<?php
// libraries/parseentries.php: how a BibTeX entry is split into its fields

if (!defined('AIGSTR')) {
    define('AIGSTR', 'A1I2G3A4I5O6N7');  // as in config/config.php
}
require_once APPPATH.'libraries/parseentries.php';

function parse_bibtex_fields($bibtex)
{
    $parser = new Parseentries();
    $parser->loadImportString($bibtex);
    $parser->extractEntries();
    list($preamble, $strings, $entries) = $parser->returnArrays();
    return $entries;
}

$entries = parse_bibtex_fields("@article{ruiz2016wind,
  title = {Soil wind erosion},
  abstract = {Component 1 separated samples high in fine silt, CO3= and available K content. Component 2 was not.},
  year = {2016}
}");
check_same(array('bibtexEntryType', 'bibtexCitation', 'title', 'abstract', 'year'), array_keys($entries[0]),
    'a ", word=" inside a value does not start a new field');
check_same('Component 1 separated samples high in fine silt, CO3= and available K content. Component 2 was not.',
    $entries[0]['abstract'], 'the value keeps that text');

$entries = parse_bibtex_fields("@article{a2026,
  journal = \"Sensors, Basel\",
  month = jan,
  abstract = {Results: (p = 0.013, rmb = -0.71), and also (p < 0.001, rmb = -0.99).}
}");
check_same('Sensors, Basel', $entries[0]['journal'], 'quoted values with a comma');
check_same('Results: (p = 0.013, rmb = -0.71), and also (p < 0.001, rmb = -0.99).', $entries[0]['abstract'],
    'the last field keeps every ", word =" inside it');
check_same(false, isset($entries[0]['rmb']), 'and no field is made of them');
check_same(true, isset($entries[0]['month']), 'values without delimiters still end at the next field');
