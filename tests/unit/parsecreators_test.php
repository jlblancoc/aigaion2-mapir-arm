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

// Current behavior, and the main source of duplicated authors: in "First Last"
// form only the last word is taken as the surname. Author matching is meant to
// change this; update this expectation when it does.
check_same(array(array('José Luis Blanco', '', 'Claraco', '')), parse_names('José Luis Blanco Claraco'),
    '"First Last" form takes only the last word as the surname');
