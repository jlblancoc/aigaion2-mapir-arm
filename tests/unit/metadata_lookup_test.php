<?php
// helpers/metadata_lookup_helper.php: reading what was pasted in "Start from...", and turning CSL-JSON
// records (saved from doi.org, trimmed) into publication fields.

require_once APPPATH.'helpers/metadata_lookup_helper.php';

check_same(array('doi', '10.1109/LRA.2018.2852785'), metadata_detect(' 10.1109/LRA.2018.2852785 '), 'a bare DOI');
check_same(array('doi', '10.1016/j.robot.2008.11.002'), metadata_detect('https://doi.org/10.1016/j.robot.2008.11.002'), 'a DOI link');
check_same(array('doi', '10.1007/978-3-319-67361-5_23'), metadata_detect('http://dx.doi.org/10.1007/978-3-319-67361-5_23'), 'an old DOI link');
check_same(array('doi', '10.1002/(SICI)1097-4571(199806)49:8<693::AID-ASI4>3.0.CO;2-0'),
    metadata_detect('doi:10.1002/(SICI)1097-4571(199806)49:8%3C693::AID-ASI4%3E3.0.CO;2-0'), 'a "doi:" prefix and an encoded DOI');
check_same(array('doi', '10.3390/s21010001'), metadata_detect('10.3390/s21010001.'), 'without a trailing dot');
check_same(array('arxiv', '1706.03762'), metadata_detect('1706.03762'), 'an arXiv id');
check_same(array('arxiv', '2301.01234'), metadata_detect('arXiv:2301.01234v3'), 'with prefix and version');
check_same(array('arxiv', '1706.03762'), metadata_detect('https://arxiv.org/abs/1706.03762v7'), 'an arXiv link');
check_same(array('arxiv', '1706.03762'), metadata_detect('https://arxiv.org/pdf/1706.03762.pdf'), 'a link to the PDF');
check_same(array('arxiv', '1706.03762'), metadata_detect('https://doi.org/10.48550/arXiv.1706.03762'), 'the DOI of a preprint');
check_same(array('arxiv', 'cs/0601001'), metadata_detect('arXiv:cs/0601001v1'), 'an old arXiv id');
check_same(array('arxiv', 'math.GT/0309136'), metadata_detect('math.GT/0309136'), 'an old arXiv id with subject class');
check_same('bibtex', metadata_detect("@article{x2020,\n title={A}}")[0], 'a BibTeX entry');
check_same(null, metadata_detect('robot localization'), 'anything else');
check_same(null, metadata_detect(''), 'nothing');

check_same('Learning <in> 3D a&b', metadata_text('<jats:p>Learning &lt;in&gt; <i>3D</i> a&amp;b</jats:p>'), 'tags and entities are removed');
check_same('One. Two.', metadata_text('<jats:p>One.</jats:p><jats:p>Two.</jats:p>'), 'paragraphs keep a space between them');
check_same('First', metadata_text(array('First', 'Second')), 'the first of a list');
check_same('45--60', metadata_pages('45-60'), 'BibTeX page range');
check_same('e1234', metadata_pages('e1234'), 'an article number');
check_same('12--19', metadata_pages("12\u{2013}19"), 'an en dash');

check_same('carius2018trajectory', metadata_citation_id('Carius', 2018, 'Trajectory Optimization With Implicit Hard Contacts'), 'citation id');
check_same('nunez2021robust', metadata_citation_id('Núñez del Campo', 2021, 'A robust method'), 'first word of the surname, without accents, and no articles');
check_same('ruiz2020slam', metadata_citation_id('Ruiz-Moreno', 2020, 'SLAM for everyone'), 'first word of a hyphenated surname');

function fixture($name)
{
    return json_decode(file_get_contents(__DIR__.'/fixtures/'.$name), true);
}

$r = metadata_fields(fixture('csl_journal.json'));
check_same('Article', $r['pub_type'], 'journal article');
check_same(array('title' => 'Trajectory Optimization With Implicit Hard Contacts', 'year' => '2018', 'month' => '"oct"',
    'volume' => '3', 'number' => '4', 'pages' => '3316--3323', 'doi' => '10.1109/lra.2018.2852785', 'issn' => '2377-3766',
    'journal' => 'IEEE Robotics and Automation Letters', 'bibtex_id' => 'carius2018trajectory'), $r['fields'], 'its fields');
check_same(array('given' => 'Jan', 'family' => 'Carius'), $r['authors'][0], 'its first author');
check_same(4, count($r['authors']), 'all its authors');

$r = metadata_fields(fixture('csl_proceedings.json'));
check_same('Inproceedings', $r['pub_type'], 'conference paper');
check_same('2018 IEEE/RSJ International Conference on Intelligent Robots and Systems (IROS)', $r['fields']['booktitle'], 'its proceedings');
check_same('IEEE', $r['fields']['publisher'], 'its publisher');

$r = metadata_fields(fixture('csl_chapter.json'));
check_same('Incollection', $r['pub_type'], 'book chapter');
check_same('2018', $r['fields']['year'], 'the print year wins over the online one');
check_same('9783319673608', $r['fields']['isbn'], 'the first ISBN');
check_same('Jörg', $r['authors'][1]['given'], 'names keep their accents');

$r = metadata_fields(fixture('csl_arxiv.json'), '1706.03762');
check_same('Unpublished', $r['pub_type'], 'arXiv preprint');
check_same('arXiv preprint 1706.03762 [cs.CL]', $r['fields']['note'], 'as the group writes it');
check_same(false, isset($r['fields']['howpublished']) || isset($r['fields']['journal']), 'no venue fields');
check_same('https://arxiv.org/abs/1706.03762', $r['fields']['url'], 'its link');
check_same('10.48550/arXiv.1706.03762', $r['fields']['doi'], 'its DOI');
check_same(false, isset($r['fields']['month']), 'no month');
check_same(array('given' => 'Aidan N.', 'family' => 'Gomez'), $r['authors'][5], 'split names');

$r = metadata_fields(array('type' => 'report', 'title' => 'X', 'publisher' => 'Univ', 'author' => array(array('literal' => 'The Team'))));
check_same('Techreport', $r['pub_type'], 'report');
check_same('Univ', $r['fields']['institution'], 'its institution');
check_same(array(array('literal' => 'The Team')), $r['authors'], 'an organization as author');
check_same('Misc', metadata_fields(array('type' => 'dataset', 'title' => 'D'))['pub_type'], 'other types');
