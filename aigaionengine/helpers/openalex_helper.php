<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/** Publications of an author from OpenAlex (https://openalex.org), found by the OpenAlex author id or the
    ORCID iD, turned into BibTeX for the import. Without an API key OpenAlex shares a small daily budget per
    address: an optional key goes in AIGAION_OPENALEX_KEY (index.php). In the dev stack,
    AIGAION_OPENALEX_FIXTURES names a file of works that stands for the service. */

define('OPENALEX_FIELDS', 'id,doi,display_name,publication_year,type,authorships,primary_location,biblio,abstract_inverted_index');
define('OPENALEX_MAX_WORKS', 2000);

/** Loads a helper unless its function is already there (as in the unit tests). */
function openalex_need($helper, $function)
{
    if (!function_exists($function)) {
        $CI = &get_instance();
        $CI->load->helper($helper);
    }
}

/** The works that match an OpenAlex filter (such as "author.id:A123"), up to $max, or an error message. */
function openalex_works($filter, $max = OPENALEX_MAX_WORKS)
{
    if (defined('AIGAION_OPENALEX_FIXTURES')) {
        return openalex_fixture_works($filter);
    }
    openalex_need('metadata_lookup', 'metadata_http_get');
    // Numbered pages: without an API key, OpenAlex only gives the first page of a cursor
    $works = array();
    $total = $max;
    for ($page = 1; count($works) < min($max, $total) && ($page - 1) * 200 < $total; $page++) {
        $url = 'https://api.openalex.org/works?filter='.rawurlencode($filter).'&select='.OPENALEX_FIELDS
            .'&per_page=200&page='.$page;
        if (defined('AIGAION_OPENALEX_KEY') && AIGAION_OPENALEX_KEY != '') {
            $url .= '&api_key='.rawurlencode(AIGAION_OPENALEX_KEY);
        }
        list($status, $body) = metadata_http_get($url, 'application/json', 16777216, 60);
        $data = ($status == 200) ? json_decode($body, true) : null;
        if (!is_array($data) || !isset($data['results'])) {
            return sprintf(__('OpenAlex did not answer (%s).'), $status ? 'HTTP '.$status : __('no connection'));
        }
        if (!$data['results']) {
            break;
        }
        foreach ($data['results'] as $work) {
            $works[$work['id']] = $work;
        }
        $total = isset($data['meta']['count']) ? intval($data['meta']['count']) : 0;
    }
    return array_slice(array_values($works), 0, $max);
}

/** The works of the fixture file that match a filter: author.id, author.orcid or ids.openalex, with
    values separated by "|". */
function openalex_fixture_works($filter)
{
    $all = json_decode(file_get_contents(AIGAION_OPENALEX_FIXTURES), true);
    list($key, $values) = explode(':', $filter, 2);
    $values = array_map('strtolower', explode('|', $values));
    $result = array();
    foreach ($all as $work) {
        $keys = array();
        if ($key == 'ids.openalex') {
            $keys[] = openalex_short_id($work['id']);
        } else {
            foreach ($work['authorships'] as $authorship) {
                $keys[] = ($key == 'author.orcid') ? openalex_orcid($authorship['author']['orcid']) : openalex_short_id($authorship['author']['id']);
            }
        }
        if (array_intersect(array_map('strtolower', array_filter($keys)), $values)) {
            $result[] = $work;
        }
    }
    return $result;
}

/** "W123" from "https://openalex.org/W123". */
function openalex_short_id($id)
{
    return preg_replace('#^https://openalex\.org/#', '', (string) $id);
}

/** "0000-0002-1825-0097" from "https://orcid.org/0000-0002-1825-0097". */
function openalex_orcid($orcid)
{
    return preg_replace('#^https?://orcid\.org/#', '', (string) $orcid);
}

/** The text of an OpenAlex value: no markup, no entities, and no braces or backslashes, which would end
    a BibTeX field. */
function openalex_text($value)
{
    $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // The Unicode hyphens of some sources: the usual one, so that searches and names match
    $value = str_replace(array("\u{2010}", "\u{2011}"), '-', $value);
    return trim(preg_replace('/\s+/u', ' ', str_replace(array('{', '}', '\\'), array('', '', ''), $value)));
}

/** The abstract, from the index of word positions that OpenAlex gives. */
function openalex_abstract($inverted)
{
    if (!is_array($inverted)) {
        return '';
    }
    $words = array();
    foreach ($inverted as $word => $positions) {
        foreach ($positions as $position) {
            $words[$position] = $word;
        }
    }
    ksort($words);
    return openalex_text(implode(' ', $words));
}

/** The Aigaion type of a work, or '' for the kinds that are not publications (datasets, errata, peer
    reviews...). */
function openalex_pub_type($work)
{
    $location = isset($work['primary_location']) && is_array($work['primary_location']) ? $work['primary_location'] : array();
    $source = isset($location['source']) && is_array($location['source']) ? $location['source'] : array();
    $sourceType = isset($source['type']) ? $source['type'] : '';
    $rawType = isset($location['raw_type']) ? $location['raw_type'] : '';
    switch ($work['type']) {
        case 'conference-paper':
            return 'Inproceedings';
        case 'article':
        case 'review':
        case 'letter':
            if ($sourceType == 'conference' || $rawType == 'proceedings-article') {
                return 'Inproceedings';
            }
            if ($sourceType == 'repository') {
                return openalex_preprint_server($source) ? 'Unpublished' : 'Misc';
            }
            return 'Article';
        case 'book-chapter':
        case 'reference-entry':
            return 'Incollection';
        case 'book':
            return 'Book';
        case 'dissertation':
            return 'Phdthesis';
        case 'report':
            return 'Techreport';
        case 'preprint':
            return 'Unpublished';  // BibTeX's type for preprints
        case 'standard':
            return 'Misc';
    }
    return '';
}

/** Whether a source is a preprint server (arXiv, TechRxiv, SSRN...), rather than a repository of copies. */
function openalex_preprint_server($source)
{
    $name = isset($source['display_name']) ? (string) $source['display_name'] : '';
    return preg_match('/rxiv|\bSSRN\b|Research Square|Preprints\.org/i', $name) == 1;
}

/** The note of a preprint: "arXiv preprint <id>", as the group writes it, or where it was posted. */
function openalex_preprint_note($work, $venue)
{
    $landing = isset($work['primary_location']['landing_page_url']) ? (string) $work['primary_location']['landing_page_url'] : '';
    $id = '([0-9]{4}\.[0-9]{4,5}|[a-z-]+(?:\.[A-Z]{2})?/[0-9]{7})';
    if (preg_match('#^10\.48550/arxiv\.'.$id.'$#i', openalex_doi($work), $m) || preg_match('#arxiv\.org/abs/'.$id.'#i', $landing, $m)) {
        return 'arXiv preprint '.$m[1];
    }
    return ($venue != '') ? 'Preprint, '.$venue : 'Preprint';
}

/** The DOI of a work, without the address part, in lowercase. */
function openalex_doi($work)
{
    return strtolower(preg_replace('#^https?://(dx\.)?doi\.org/#i', '', trim((string) $work['doi'])));
}

/** The work of OpenAlex with a DOI (only its locations), null when OpenAlex does not know it, or an error
    message. */
function openalex_work_by_doi($doi)
{
    $doi = strtolower(trim($doi));
    if (defined('AIGAION_OPENALEX_FIXTURES')) {
        foreach (json_decode(file_get_contents(AIGAION_OPENALEX_FIXTURES), true) as $work) {
            if ($work['doi'] != '' && openalex_doi($work) == $doi) {
                return $work;
            }
        }
        return null;
    }
    openalex_need('metadata_lookup', 'metadata_http_get');
    $url = 'https://api.openalex.org/works/doi:'.rawurlencode($doi).'?select=id,doi,best_oa_location,primary_location,locations';
    if (defined('AIGAION_OPENALEX_KEY') && AIGAION_OPENALEX_KEY != '') {
        $url .= '&api_key='.rawurlencode(AIGAION_OPENALEX_KEY);
    }
    list($status, $body) = metadata_http_get($url, 'application/json', 4194304, 20);
    if ($status == 404) {
        return null;
    }
    $work = ($status == 200) ? json_decode($body, true) : null;
    return is_array($work) ? $work : sprintf(__('OpenAlex did not answer (%s).'), $status ? 'HTTP '.$status : __('no connection'));
}

/** The addresses of the open access PDFs of a work, the best one first. */
function openalex_pdf_urls($work)
{
    $locations = array();
    foreach (array('best_oa_location', 'primary_location') as $key) {
        if (isset($work[$key]) && is_array($work[$key])) {
            $locations[] = $work[$key];
        }
    }
    if (isset($work['locations']) && is_array($work['locations'])) {
        $locations = array_merge($locations, $work['locations']);
    }
    $urls = array();
    foreach ($locations as $location) {
        $url = (is_array($location) && isset($location['pdf_url'])) ? trim((string) $location['pdf_url']) : '';
        if (preg_match('#^https?://#i', $url) && !in_array($url, $urls)) {
            $urls[] = $url;
        }
    }
    return $urls;
}

/** The name of the venue of a work and its publisher. */
function openalex_venue($work)
{
    $source = (isset($work['primary_location']['source']) && is_array($work['primary_location']['source'])) ? $work['primary_location']['source'] : array();
    return array(openalex_text(isset($source['display_name']) ? $source['display_name'] : ''),
                 openalex_text(isset($source['host_organization_name']) ? $source['host_organization_name'] : ''));
}

/** A work as a BibTeX entry. $known maps OpenAlex author ids and ORCID iDs to the names of stored authors
    ("Surname, First"), so that those are found again; the other names are written as OpenAlex has them. */
function openalex_bibtex($work, $known = array())
{
    openalex_need('metadata_lookup', 'metadata_citation_id');
    $type = openalex_pub_type($work);
    if ($type == '') {
        $type = 'Misc';
    }
    $authors = array();
    $firstSurname = '';
    foreach ($work['authorships'] as $authorship) {
        $id = openalex_short_id($authorship['author']['id']);
        $orcid = openalex_orcid($authorship['author']['orcid']);
        if (isset($known[$id])) {
            $name = $known[$id];
        } else if ($orcid != '' && isset($known[$orcid])) {
            $name = $known[$orcid];
        } else {
            $name = openalex_text($authorship['author']['display_name']);
        }
        if ($name == '') {
            continue;
        }
        $authors[] = $name;
        if ($firstSurname == '') {
            $parts = explode(',', $name);
            $words = preg_split('/\s+/u', trim($parts[0]));
            $firstSurname = (count($parts) > 1) ? $parts[0] : end($words);
        }
    }
    $title = openalex_text($work['display_name']);
    $year = intval($work['publication_year']);
    list($venue, $publisher) = openalex_venue($work);
    $fields = array(
        'title'  => $title,
        'author' => implode(' and ', $authors),
        'year'   => $year ? (string) $year : '',
    );
    switch ($type) {
        case 'Article':
            $fields['journal'] = $venue;
            break;
        case 'Inproceedings':
        case 'Incollection':
            $fields['booktitle'] = $venue;
            $fields['publisher'] = $publisher;
            break;
        case 'Book':
            $fields['publisher'] = ($publisher != '') ? $publisher : $venue;
            break;
        case 'Phdthesis':
            $fields['school'] = $venue;
            break;
        case 'Techreport':
            $fields['institution'] = ($publisher != '') ? $publisher : $venue;
            break;
        case 'Unpublished':
            $fields['note'] = openalex_preprint_note($work, $venue);
            break;
        default:
            $fields['howpublished'] = $venue;
    }
    $biblio = isset($work['biblio']) && is_array($work['biblio']) ? $work['biblio'] : array();
    if (!empty($biblio['volume'])) {
        $fields['volume'] = openalex_text($biblio['volume']);
    }
    if (!empty($biblio['issue'])) {
        $fields['number'] = openalex_text($biblio['issue']);
    }
    if (!empty($biblio['first_page'])) {
        $pages = openalex_text($biblio['first_page']);
        if (!empty($biblio['last_page']) && $biblio['last_page'] != $biblio['first_page']) {
            $pages .= '--'.openalex_text($biblio['last_page']);
        }
        $fields['pages'] = $pages;
    }
    $doi = openalex_doi($work);
    if ($doi != '') {
        $fields['doi'] = $doi;
    }
    $landing = isset($work['primary_location']['landing_page_url']) ? (string) $work['primary_location']['landing_page_url'] : '';
    if ($landing != '' && !preg_match('#^https?://(dx\.)?doi\.org/#i', $landing)) {
        $fields['url'] = str_replace(array('{', '}', '\\', ' '), '', $landing);
    }
    $abstract = openalex_abstract(isset($work['abstract_inverted_index']) ? $work['abstract_inverted_index'] : null);
    if ($abstract != '') {
        $fields['abstract'] = $abstract;
    }
    $entry = '@'.strtolower($type).'{'.metadata_citation_id($firstSurname, $year, $title).",\n";
    foreach ($fields as $name => $value) {
        if ($value != '') {
            $entry .= '  '.$name.' = {'.$value."},\n";
        }
    }
    return $entry."}\n";
}

/** Compares works with the stored publications ($stored: rows with pub_id, title, year, doi) and with each
    other. Returns, for each work in the order given, array('status' => new|stored|similar|repeated|other,
    'pub_id' => the stored publication, if any). A work is stored when a publication has its DOI, or its
    title in the same year; similar when the title matches one year apart; repeated when an earlier work of
    the list (the published version is put before a preprint) has the same title. */
function openalex_classify($works, $stored)
{
    openalex_need('title_match', 'title_match_similar');
    openalex_need('bibtexutf8', 'bibCharsToUtf8FromString');
    $byDoi = array();
    $byYear = array();
    foreach ($stored as $row) {
        $doi = strtolower(trim((string) $row->doi));
        if ($doi != '') {
            $byDoi[$doi] = $row->pub_id;
        }
        $byYear[intval($row->year)][] = array($row->pub_id, bibCharsToUtf8FromString((string) $row->title));
    }
    $result = array();
    $seen = array();
    foreach ($works as $i => $work) {
        $title = openalex_text($work['display_name']);
        $year = intval($work['publication_year']);
        $doi = openalex_doi($work);
        $status = array('status' => 'new', 'pub_id' => 0);
        if (openalex_pub_type($work) == '') {
            $status['status'] = 'other';
        } else if ($doi != '' && isset($byDoi[$doi])) {
            $status = array('status' => 'stored', 'pub_id' => $byDoi[$doi]);
        } else {
            foreach (array($year, $year - 1, $year + 1) as $y) {
                foreach (isset($byYear[$y]) ? $byYear[$y] : array() as $candidate) {
                    if ($title != '' && title_match_similar($title, $candidate[1])) {
                        $status = array('status' => ($y == $year) ? 'stored' : 'similar', 'pub_id' => $candidate[0]);
                        break 2;
                    }
                }
            }
        }
        if ($status['status'] == 'new' || $status['status'] == 'similar') {
            foreach ($seen as $earlier) {
                if (title_match_similar($title, $earlier)) {
                    $status = array('status' => 'repeated', 'pub_id' => 0);
                    break;
                }
            }
        }
        if ($status['status'] != 'other') {
            $seen[] = $title;
        }
        $result[$i] = $status;
    }
    return $result;
}

/** Sorts works newest first, with the published versions before preprints and repository copies, so that
    openalex_classify() keeps those. */
function openalex_sort(&$works)
{
    $rank = function ($work) {
        $type = openalex_pub_type($work);
        return ($type == '') ? 3 : (($type == 'Misc' || $type == 'Unpublished') ? 2 : 1);
    };
    usort($works, function ($a, $b) use ($rank) {
        $c = $rank($a) - $rank($b);
        if ($c == 0) {
            $c = intval($b['publication_year']) - intval($a['publication_year']);
        }
        return ($c != 0) ? $c : strcmp(openalex_text($a['display_name']), openalex_text($b['display_name']));
    });
}
