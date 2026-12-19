<?php
// helpers/export_helper.php: section titles and author names of the embedded publication lists

if (!function_exists('__')) {
    function __($text)
    {
        return $text;
    }
}
require_once APPPATH.'helpers/export_helper.php';
require_once APPPATH.'helpers/publication_helper.php';

$titles = mapir_export_typenames();
check_same(array(), array_values(array_diff(array_keys(getPublicationTypes()), array_keys($titles))),
    'every publication type has a section, so none is left out of the lists');
check_same(count($titles), count(array_unique($titles)), 'section titles are unique');
check_same(array('Journals', 'Books', 'Book Chapters', 'Conferences', 'Patents', 'PhD Theses', 'Manuals',
                 'Master Theses', 'Technical Reports'),
    array_values(array_intersect_key($titles, array_flip(array('Article', 'Book', 'Inbook', 'Inproceedings', 'Misc',
        'Phdthesis', 'Manual', 'Mastersthesis', 'Techreport')))),
    'the sections used so far keep their titles and order');

function short_name($firstname, $von, $surname, $jr = '')
{
    $author = new stdClass();
    $author->firstname = $firstname;
    $author->von = $von;
    $author->surname = $surname;
    $author->jr = $jr;
    return mapir_export_short_name($author);
}

check_same('A.M. Ruiz Moreno', short_name('Ana María', '', 'Ruiz Moreno'), 'initials of each first name');
check_same('L. González', short_name('Lucía', '', 'González'), 'accents are kept');
check_same('Á. Núñez del Campo', short_name('Álvaro', '', 'Núñez del Campo'), 'accented initials are kept');
check_same('J.L. Blanco', short_name('J.-L.', '', 'Blanco'), 'initials with a hyphen');
check_same('L. van der Berg', short_name('Lotte', 'van der', 'Berg'), 'the von part goes before the surname');
check_same('J. Smith Jr.', short_name('John', '', 'Smith', 'Jr.'), 'jr goes after the surname');
check_same('Navarro', short_name('', '', 'Navarro'), 'a surname alone');
check_same('S. O&#039;Brien &amp; Co', short_name('Sean', '', "O'Brien & Co"), 'the name is HTML-escaped');
check_same('E. Berg', short_name('Erik', '', '{Berg}'), 'BibTeX braces are dropped');
