<?php
// helpers/my_userfields.php: parsing of the userfields column and journal ranking

require_once APPPATH.'helpers/my_userfields.php';

function userfields_parse($userfields)
{
    $pub = new stdClass();
    $pub->userfields = $userfields;
    return my_parse_pub_userfields($pub);
}

function userfields_ranking($pos, $count)
{
    $map = array('rank_pos_in_category' => $pos, 'rank_num_in_category' => $count);
    return pub_get_ranking($map);
}

check_same(array('img_url' => 'https://example.org/a.png'), userfields_parse('https://example.org/a.png'),
    'a bare URL is read as img_url');
check_same(array('img_url' => 'https://example.org/a b.png', 'rank_pos_in_category' => '3', 'rank_num_in_category' => '40'),
    userfields_parse('img_url=https%3A%2F%2Fexample.org%2Fa%20b.png,rank_pos_in_category=3,rank_num_in_category=40'),
    'key=value pairs are URL-decoded');
check_same(array(), userfields_parse(''), 'empty userfields');

$r = userfields_ranking('3', '40');
check_same(array(1, 1, ' (JCR)', ''), array($r['Q'], $r['T'], $r['ranking_name'], $r['rank_cat']), '3/40 is Q1, T1 in JCR');
$map = array('rank_pos_in_category' => '11', 'rank_num_in_category' => '19', 'rank_cat_name' => 'Robotics', 'rank_indexname' => 'SJR');
$r = pub_get_ranking($map);
check_same(array(3, 2, ' (SJR)', ' in Robotics'), array($r['Q'], $r['T'], $r['ranking_name'], $r['rank_cat']), '11/19 is Q3, T2');

// Quartile and tercile limits: position p of n is in quartile ceil(4p/n) and tercile ceil(3p/n)
foreach (array(array(10, 40, 1, 1), array(11, 40, 2, 1), array(20, 40, 2, 2), array(30, 40, 3, 3),
               array(40, 40, 4, 3), array(1, 3, 2, 1), array(2, 3, 3, 2), array(3, 3, 4, 3),
               array(7, 21, 2, 1), array(14, 21, 3, 2), array(1, 1, 4, 3)) as $case) {
    list($pos, $count, $q, $t) = $case;
    $r = userfields_ranking((string)$pos, (string)$count);
    check_same(array($q, $t), array($r['Q'], $r['T']), "quartile and tercile of $pos/$count");
}

check_same(array(), userfields_ranking('3', '0'), 'no ranking when the category size is zero');
check_same(array(), userfields_ranking('', ''), 'no ranking when the fields are empty');
check_same(array(), userfields_ranking('50', '40'), 'no ranking when the position is past the category size');

$pub = new stdClass();
$pub->pub_type = 'Inproceedings';
$pub->userfields = 'rank_pos_in_category=3,rank_num_in_category=40';
ob_start();
my_print_pub_ranking($pub);
check_same('', ob_get_clean(), 'rankings are only printed for articles');
$pub->pub_type = 'Article';
ob_start();
my_print_pub_ranking($pub);
check_contains('(Q1,&nbsp;T1)', ob_get_clean(), 'ranking printed for an article');

$pubs = array();
foreach (array(array('Article', 'rank_pos_in_category=3,rank_num_in_category=40'), array('Article', ''),
               array('Article', 'rank_pos_in_category=30,rank_num_in_category=40'), array('Inproceedings', 'rank_pos_in_category=1,rank_num_in_category=40'))
         as $i => $row) {
  $pub = new stdClass();
  $pub->pub_id = $i + 1;
  $pub->pub_type = $row[0];
  $pub->userfields = $row[1];
  $pubs[] = $pub;
}
$counts = pub_ranking_counts($pubs);
check_same(array(3, array(1, 0, 1, 0), array(1, 0, 1), array(1 => array(1, 1), 3 => array(3, 3))),
  array($counts['count'], $counts['Q'], $counts['T'], $counts['rankOf']), 'rankings of the articles of a list, the others left out');
