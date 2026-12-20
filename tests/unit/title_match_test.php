<?php
// helpers/title_match_helper.php: telling whether two titles are those of the same publication.

require_once APPPATH.'helpers/title_match_helper.php';

function check_titles($expected, $a, $b, $what)
{
    check_same($expected, title_match_similar($a, $b), $what);
    check_same($expected, title_match_similar($b, $a), $what.' (either order)');
}

check_same('a factor graph back end for slam', title_match_normalize('A {Factor-Graph} Back-End for {SLAM}'),
    'braces, case and punctuation are dropped');
check_same('control of greenhouses in almeria', title_match_normalize('Control of Greenhouses in Almer{\\\'\\i}a'),
    'BibTeX accents are read');
check_same('localizacion en invernaderos', title_match_normalize('Localización en invernaderos'), 'and UTF-8 ones');

check_titles(true, 'Large-Scale Mapping & Localization with Sparse Landmarks',
    'Large-scale mapping and localization with sparse landmarks.', 'the same title written differently');
check_titles(true, 'Robust Odometry for Greenhouse Robots', 'Robust Odometry for Greenhouse Robtos', 'a typo');
check_titles(true, 'A flexible framework for accurate LiDAR odometry and localization',
    'A flexible framework for accurate LiDAR odometry and localization: the MOLA approach', 'a subtitle more');
check_titles(false, 'Visual SLAM', 'Visual SLAM in dynamic scenes', 'short titles must be equal');
check_titles(false, 'Robust Odometry for Greenhouse Robots', 'Robust Odometry for Warehouse Robots', 'another word');
check_titles(false, 'Control of solar plants, part I', 'Control of solar plants, part II', 'another part');
check_titles(false, 'Functional Test functest2025a', 'Functional Test functest2025b', 'short titles must be equal, too');
check_titles(false, '', '', 'no title');
