<?php
// helpers/publication_match_helper.php: pairs of publications that are likely the same.

require_once APPPATH.'helpers/publication_match_helper.php';

$pub = function ($type, $title, $year, $extra = array()) {
    return array_merge(array('pub_type' => $type, 'title' => $title, 'year' => $year, 'doi' => '', 'journal' => '',
                             'booktitle' => '', 'howpublished' => '', 'note' => ''), $extra);
};

check_same(true, publication_match_is_preprint($pub('Unpublished', 'X', '2024')), 'Unpublished is a preprint');
check_same(true, publication_match_is_preprint($pub('Article', 'X', '2024', array('journal' => 'arXiv preprint arXiv:2401.01234'))),
    'an article in "arXiv preprint" is a preprint');
check_same(true, publication_match_is_preprint($pub('Misc', 'X', '2024', array('doi' => 'https://doi.org/10.48550/arXiv.2401.01234'))),
    'an arXiv DOI is a preprint');
check_same(true, publication_match_is_preprint($pub('Article', 'X', '2024', array('journal' => 'TechRxiv'))), 'TechRxiv too');
check_same(false, publication_match_is_preprint($pub('Article', 'X', '2024', array('journal' => 'IEEE Robotics and Automation Letters',
    'note' => 'Preprint at arXiv'))), 'the note of an article does not make it a preprint');
check_same(false, publication_match_is_preprint($pub('Inproceedings', 'X', '2024', array('doi' => '10.1109/icra.2024.1'))),
    'a published paper is not');

check_same('10.1016/j.robot.2020.1', publication_match_doi(' https://doi.org/10.1016/J.Robot.2020.1 '), 'DOIs compared without their address');

$pubs = array(
    // The same DOI, written differently
    1 => $pub('Article', 'Fast odometry for robots', '2020', array('doi' => '10.1016/j.robot.2020.1', 'journal' => 'Robotics')),
    2 => $pub('Article', 'Fast odometry of robots, revisited', '2020', array('doi' => 'https://doi.org/10.1016/J.ROBOT.2020.1')),
    // Similar titles six years apart, as when a repository dates an old paper
    3 => $pub('Inproceedings', 'Un enfoque optimo para la distribucion de energia en invernaderos', '2016', array('booktitle' => 'Jornadas')),
    4 => $pub('Inproceedings', 'Un enfoque {\\\'o}ptimo para la distribuci{\\\'o}n de energ{\\\'\\i}a en invernaderos', '2022'),
    // A preprint whose title changed on acceptance, with an author in common
    5 => $pub('Unpublished', 'Tomato localization in greenhouses with hierarchical visual SLAM and active view planning', '2024',
              array('note' => 'arXiv preprint 2401.01234')),
    6 => $pub('Article', 'Hierarchical visual SLAM for tomato localization in greenhouses', '2025', array('journal' => 'Computers')),
    // Related work of the same authors: not the same
    7 => $pub('Article', 'Path planning for greenhouse robots with obstacle maps', '2023'),
    // Short titles that are equal do not count
    8 => $pub('Incollection', 'Introduction', '2014'),
    9 => $pub('Incollection', 'Introduction', '2023'),
    // Marked as different publications
    10 => $pub('Mastersthesis', 'Modelado y control multivariable de temperatura en invernaderos', '2014'),
    11 => $pub('Inproceedings', 'Modelado y control multivariable de temperatura en invernaderos', '2015'),
    // The title of 5 with a typo, of other authors
    12 => $pub('Article', 'Tomato localisation in greenhouses with hierarchical visual SLAM and active view planning', '2025'),
    // An older paper than the preprint: not its later version
    13 => $pub('Article', 'Hierarchical visual SLAM for tomato localization in greenhouses', '2019'),
);
$authors = array(5 => array(100, 101), 6 => array(101, 102), 7 => array(100, 101), 12 => array(200), 13 => array(101));
$pairs = publication_match_pairs($pubs, $authors, array('10-11' => true));
$found = array();
foreach ($pairs as $pair) {
    $found[min($pair['keep'], $pair['other']).'-'.max($pair['keep'], $pair['other'])] = $pair;
}

check_same(true, isset($found['1-2']) && $found['1-2']['reasons'] == array('doi'), 'the same DOI');
check_same(true, isset($found['3-4']) && $found['3-4']['reasons'] == array('title'), 'similar titles in different years');
check_same(3, $found['3-4']['keep'], 'the oldest one is kept');
check_same(true, isset($found['5-6']) && $found['5-6']['reasons'] == array('preprint'), 'a preprint and its published version');
check_same(6, $found['5-6']['keep'], 'the published version is kept');
check_same(false, isset($found['5-7']), 'related work of the same authors is not paired');
check_same(false, isset($found['8-9']), 'titles of less than three words are not compared');
check_same(false, isset($found['10-11']), 'pairs marked as different are left out');
check_same(true, isset($found['5-12']), 'similar titles pair even without authors in common');
check_same(false, isset($found['5-13']), 'a version older than the preprint is not its later version');
check_same(true, isset($found['6-13']) && $found['6-13']['reasons'] == array('title'), 'equal titles in any year');
check_same('1-2', min($pairs[0]['keep'], $pairs[0]['other']).'-'.max($pairs[0]['keep'], $pairs[0]['other']), 'the same DOI comes first');
check_same(5, count($pairs), 'no other pairs');
