<?php
// libraries/authorprofile_db.php: reading author identifiers from addresses or bare ids.

require_once APPPATH.'libraries/authorprofile_db.php';

check_same('0000-0002-1825-0097', Authorprofile_db::parseOrcid('https://orcid.org/0000-0002-1825-0097'), 'an ORCID address');
check_same('0000-0002-1694-233X', Authorprofile_db::parseOrcid('0000-0002-1694-233x'), 'an iD ending in X');
check_same('0000-0002-1825-0097', Authorprofile_db::parseOrcid('0000000218250097'), 'an iD without hyphens');
check_same('', Authorprofile_db::parseOrcid('0000-0002-1825-0098'), 'a wrong check digit');
check_same('', Authorprofile_db::parseOrcid('someone'), 'no iD');
check_same('AbCdEfGhIjKl', Authorprofile_db::parseScholar('https://scholar.google.es/citations?hl=es&user=AbCdEfGhIjKl&view_op=list_works'), 'a Scholar address');
check_same('Ab-dEf_hIjKl', Authorprofile_db::parseScholar('Ab-dEf_hIjKl'), 'a bare Scholar id');
check_same('', Authorprofile_db::parseScholar('https://scholar.google.com/'), 'no Scholar id');
check_same('A5023888391', Authorprofile_db::parseOpenalex('https://openalex.org/authors/a5023888391'), 'an OpenAlex address');
check_same('A5023888391', Authorprofile_db::parseOpenalex('A5023888391'), 'a bare OpenAlex id');
check_same('', Authorprofile_db::parseOpenalex('W2741809807'), 'a work is not an author');
check_same('A5023888391 A5000000002', Authorprofile_db::parseOpenalex("https://openalex.org/A5023888391, a5000000002\nA5023888391"),
  'several OpenAlex ids, each once');
check_same('', Authorprofile_db::parseOpenalex('A5023888391 W2741809807'), 'all of them must be authors');
check_same(array('A1234', 'A5678'), Authorprofile_db::openalexIds((object) array('openalex' => ' A1234  A5678 ')), 'the ids as a list');
check_same(array(), Authorprofile_db::openalexIds((object) array('openalex' => '')), 'no ids');
