<?php
// helpers/openalex_helper.php: works of OpenAlex (from tests/fixtures/openalex_works.json, made up) as
// BibTeX, and compared with stored publications.

require_once APPPATH.'helpers/metadata_lookup_helper.php';
require_once APPPATH.'helpers/title_match_helper.php';
require_once APPPATH.'helpers/bibtexutf8_helper.php';
require_once APPPATH.'helpers/openalex_helper.php';

$works = array();
foreach (json_decode(file_get_contents('tests/fixtures/openalex_works.json'), true) as $work) {
    $works[openalex_short_id($work['id'])] = $work;
}

check_same('Article', openalex_pub_type($works['W1001']), 'a journal article');
check_same('Inproceedings', openalex_pub_type($works['W1005']), 'a conference paper');
check_same('Phdthesis', openalex_pub_type($works['W1003']), 'a thesis');
check_same('Unpublished', openalex_pub_type($works['W1004']), 'a preprint');
$copy = $works['W1001'];
$copy['primary_location']['source'] = array('display_name' => 'Zenodo', 'type' => 'repository');
check_same('Misc', openalex_pub_type($copy), 'a copy in a repository');
$copy['primary_location']['source'] = array('display_name' => 'TechRxiv', 'type' => 'repository');
check_same('Unpublished', openalex_pub_type($copy), 'an article in a preprint server');
check_same('Preprint, TechRxiv', openalex_preprint_note($copy, 'TechRxiv'), 'the note of a preprint without arXiv id');
check_same('Incollection', openalex_pub_type($works['W1007']), 'a book chapter');
check_same('', openalex_pub_type($works['W1006']), 'a peer review is not a publication');
check_same('10.9999/oa.2025.1', openalex_doi($works['W1001']), 'the DOI without its address, in lowercase');
check_same('Robots pick fruit.', openalex_abstract($works['W1001']['abstract_inverted_index']), 'the abstract from its word index');
check_same('a b', openalex_text("<i>a</i>\n {b}\\"), 'markup and braces are removed');
check_same('Alonso-García', openalex_text("Alonso\u{2010}García"), 'Unicode hyphens become the usual one');

check_same("@article{ruiz2025robots,\n  title = {Robots for orchard harvesting},\n"
    ."  author = {Ruiz Moreno, Ana María and Zoe Newperson},\n  year = {2025},\n"
    ."  journal = {Computers and Electronics in Agriculture},\n  volume = {230},\n  number = {2},\n  pages = {109876},\n"
    ."  doi = {10.9999/oa.2025.1},\n  abstract = {Robots pick fruit.},\n}\n",
    openalex_bibtex($works['W1001'], array('A5000000001' => 'Ruiz Moreno, Ana María')), 'an article, with a known author by OpenAlex id');
check_contains('author = {Tomás Ortega Vidal and Ruiz Moreno, Ana María}',
    openalex_bibtex($works['W1005'], array('0000-0002-1825-0097' => 'Ruiz Moreno, Ana María')), 'or by ORCID iD');
check_contains("booktitle = {IEEE International Conference on Robotics and Automation (ICRA)},\n  publisher = {IEEE},\n  pages = {100--106},\n  url = {https://example.org/icra/100},",
    openalex_bibtex($works['W1005']), 'a conference paper, with its pages and address');
check_contains("@unpublished{", openalex_bibtex($works['W1004']), 'a preprint');
check_contains("note = {arXiv preprint 2401.00001},", openalex_bibtex($works['W1004']), 'with its arXiv id');

$stored = array(
    (object) array('pub_id' => 1, 'title' => 'Large-Scale Mapping \& Localization with Sparse Landmarks', 'year' => '2024', 'doi' => '10.1000/test.2024.001'),
    (object) array('pub_id' => 10, 'title' => 'Solar Energy in Agriculture', 'year' => '2020', 'doi' => ''),
    (object) array('pub_id' => 11, 'title' => 'Contributions to Localization in Agricultural Environments', 'year' => '2016', 'doi' => ''),
);
$list = array_values($works);
openalex_sort($list);
check_same(array('W1001', 'W1005', 'W1002', 'W1007', 'W1003', 'W1004', 'W1006'),
    array_map(function ($w) { return openalex_short_id($w['id']); }, $list), 'published versions first, newest first');
$statuses = array();
foreach (openalex_classify($list, $stored) as $i => $s) {
    $statuses[openalex_short_id($list[$i]['id'])] = $s['status'].($s['pub_id'] ? ' '.$s['pub_id'] : '');
}
ksort($statuses);
check_same(array('W1001' => 'new', 'W1002' => 'stored 1', 'W1003' => 'stored 11', 'W1004' => 'repeated', 'W1005' => 'new',
                 'W1006' => 'other', 'W1007' => 'similar 10'), $statuses, 'compared with the stored ones and with each other');

check_same(array('http://localhost/aigaion2/tests/fixtures/missing.pdf', 'http://localhost/aigaion2/tests/fixtures/thumbnail.pdf'),
           openalex_pdf_urls($works['W1002']), 'the open access PDFs of a work, the best one first and each once');
check_same(array(), openalex_pdf_urls($works['W1001']), 'none when it has none');
