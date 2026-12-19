<?php
// libraries/parsecreators.php: how author strings are split into name parts

require_once APPPATH.'libraries/parsecreators.php';

function parse_names($input)
{
    $parser = new Parsecreators();
    $result = array();
    foreach ($parser->parse($input) as $creator) {
        $result[] = array($creator['firstname'], $creator['von'], $creator['surname'], $creator['jr']);
    }
    return $result;
}

check_same(array(array('José Luis', '', 'Blanco Claraco', '')), parse_names('Blanco Claraco, José Luis'),
    '"Last, First" keeps both surnames');
check_same(array(array('J. -L.', '', 'Blanco-Claraco', '')), parse_names('Blanco-Claraco, J.-L.'),
    'hyphenated surname and initials');
check_same(array(array('J. L.', '', 'Blanco', '')), parse_names('J.L. Blanco'),
    'initials are spaced out');
check_same(array(array('Ferdinand', 'von', 'Frankenstein', '')), parse_names('von Frankenstein, Ferdinand'),
    'von part');
check_same(array(array('P.', '', 'Fernández del Olmo', '')), parse_names('Fernández del Olmo, P.'),
    'surname with a particle in "Last, First" form');
check_same(array(array('A.', '', 'García', ''), array('B.', '', 'López-Martínez', '')),
    parse_names('A. García and B. López-Martínez'), 'two authors joined by "and"');

check_same(4, count(parse_names('Gómez Pérez, José María and Núñez Ibáñez, Íñigo and Sánchez Martín, María José and Peña, A.')),
    'UTF-8 accents do not hide the last "and" of a long list');

// In "First Last" form the parser takes only the last word as the surname, as
// BibTeX does. author_db->getOrSetByParsedName() then looks for a better split.
check_same(array(array('José Luis Blanco', '', 'Claraco', '')), parse_names('José Luis Blanco Claraco'),
    '"First Last" form takes only the last word as the surname');
$parser = new Parsecreators();
check_same(array(false, true, true), array_map(function ($c) { return $c['comma']; }, $parser->parse('Ana Ruiz and Ruiz, Ana and Smith, Jr., John')),
    'the result tells which names were written with a comma');
