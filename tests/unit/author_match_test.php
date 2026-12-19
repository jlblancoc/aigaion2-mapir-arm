<?php
// helpers/author_match_helper.php: scoring author names as possible duplicates.
// The pairs follow the patterns of the duplicates found in the real data, with made-up names.

require_once APPPATH.'helpers/author_match_helper.php';

function name($firstname, $surname, $von = '')
{
    return array('firstname' => $firstname, 'von' => $von, 'surname' => $surname);
}

function check_score($expected, $a, $b, $what)
{
    check_same($expected, author_match_score($a, $b), $what);
    check_same($expected, author_match_score($b, $a), $what.' (either order)');
}

check_score(100, name('Ana María', 'Ruiz Moreno'), name('Ana Maria', 'ruiz moreno'), 'accents and case do not matter');
check_score(100, name('J.-L.', 'Blanco'), name('J. L.', 'Blanco'), 'nor the punctuation of initials');
check_score(100, name('Ana', 'Ruiz-Moreno'), name('Ana', 'Ruiz Moreno'), 'a hyphen is a space');
check_score(100, name('Pilar', 'Núñez del Campo'), name('Pilar', 'Nunez Campo'), 'particles are left out');
check_score(100, name('Lotte', 'Berg', 'van der'), name('Lotte', 'van der Berg'), 'wherever they are stored');
check_score(100, name('Tomás', 'Mu{\~n}oz'), name('Tomas', 'Muñoz'), 'BibTeX accents are read');

check_score(90, name('Ana María Ruiz', 'Moreno'), name('Ana María', 'Ruiz Moreno'),
    'the same words split differently ("First Last" input)');

check_score(80, name('J.', 'Herrera'), name('Javier', 'Herrera'), 'an initial against the full first name');
check_score(80, name('J. L.', 'Blanco Claraco'), name('José Luis', 'Blanco Claraco'), 'initials against two first names');
check_score(80, name('Ana', 'Ruiz Moreno'), name('Ana María', 'Ruiz Moreno'), 'one first name against two');
check_score(80, name('P.', 'Nunez-del Campo'), name('Pilar', 'Núñez del Campo'), 'with hyphen, particle and accents');

check_score(80, name('JA', 'Gil'), name('José Antonio', 'Gil'), 'capitals without dots are initials');
check_score(80, name('J. Domigo', 'Ortega'), name('José Domingo', 'Ortega'), 'a typo in a long first name');
check_score(0, name('Francisco', 'Ortega'), name('Francisca', 'Ortega'), 'but not a different last letter');
check_score(0, name('Antonio', 'Ortega'), name('Antonia', 'Ortega'), 'as in men and women names');
check_score(0, name('Mario', 'Ortega'), name('María', 'Ortega'), 'also in short names');
check_score(0, name('Daniel', 'Ortega'), name('Daniela', 'Ortega'), 'nor an added last letter');
check_score(0, name('Jose', 'Ortega'), name('Rose', 'Ortega'), 'and short words need to be equal');

check_score(60, name('Ana', 'Ruiz'), name('Ana María', 'Ruiz Moreno'), 'one surname against two');
check_score(60, name('J. L.', 'Blanco'), name('José Luis', 'Blanco Claraco'), 'also with initials');

check_score(50, name('Navarro', 'A.J.'), name('Antonio José', 'Navarro'), 'a name stored backwards');
check_score(50, name('', 'Herrera'), name('Javier', 'Herrera'), 'a surname without first name');

check_score(0, name('Javier', 'Herrera'), name('Juan', 'Herrera'), 'different first names are different people');
check_score(0, name('J.', 'Herrera'), name('L.', 'Herrera'), 'so are different initials');
check_score(0, name('Ana', 'Ruiz'), name('Ana', 'Ortega'), 'and different surnames');
check_score(0, name('Ana', 'Moreno'), name('Ana', 'Ruiz Moreno'), 'only the second surname does not count');
check_score(0, name('María', 'Ruiz Moreno'), name('Ana María', 'Ruiz Moreno'), 'nor a later first name alone');
check_score(0, name('', 'Ruiz'), name('Ana', 'Ruiz Moreno'), 'nor one surname without first name');
check_score(0, name('Ana', ''), name('Ana', 'Ruiz'), 'a name without surname matches nothing');

check_same(array('nunez', 'del', 'campo'), author_match_words('Núñez-del  Campo'), 'words of a name');
check_same(array('obrien'), author_match_words("O'Brien"), 'an apostrophe joins');
check_same(array('de', 'la'), author_match_surname_words('', 'de la'), 'a surname that is only particles stays');

// Splitting names typed as "First Last"
$split = function ($text, $firstCount = array(), $lastCount = array()) {
    return author_match_split_point(preg_split('/\s+/u', $text), $firstCount, $lastCount);
};
check_same(1, $split('Laura Gómez Sánchez'), 'unknown words: one first name and two surnames');
check_same(2, $split('José L. Blanco'), 'initials belong to the first name');
check_same(2, $split('J. L. Blanco Claraco'), 'also when all of it is initials');
check_same(2, $split('Ana María Ruiz Moreno', array('ana' => 3, 'maria' => 2), array('ruiz' => 3, 'moreno' => 2)),
    'known first names and surnames decide');
check_same(2, $split('John Fitzgerald Kennedy', array('john' => 2, 'fitzgerald' => 1)), 'also for one surname');
check_same(1, $split('Pilar Núñez del Campo', array('pilar' => 1), array('nunez' => 1, 'campo' => 1)),
    'particles stay in the surname');
check_same(1, $split('Martín García', array('martin' => 1), array('martin' => 3)), 'two words split in the middle');
