<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Metadata of a publication from its DOI or arXiv id.
| -------------------------------------------------------------------
|  The record is asked from doi.org in CSL-JSON, which forwards the request
|  to the registration agency of the DOI (Crossref, DataCite...). arXiv
|  preprints have DataCite DOIs (10.48550/arXiv.<id>). metadata_fields()
|  turns the record into the fields of a publication.
*/

/** What a pasted text is: array('doi', <doi>), array('arxiv', <id without version>),
    array('bibtex', <text>), or null. */
function metadata_detect($text)
{
    $text = trim((string) $text);
    if ($text == '') {
        return null;
    }
    if (preg_match('/@\s*[a-z]+\s*[{(]/i', $text)) {
        return array('bibtex', $text);
    }
    $one = rawurldecode(preg_replace('/\s+/', '', $text));
    if (preg_match('#^(?:https?://)?(?:www\.|export\.)?arxiv\.org/(?:abs|pdf)/(.+?)(?:\.pdf)?/?$#i', $one, $m)) {
        $one = $m[1];
    }
    $one = preg_replace('/^arxiv:/i', '', $one);
    if (preg_match('#^(?:https?://)?(?:dx\.)?doi\.org/(10\..+)$#i', $one, $m)) {
        $one = $m[1];
    }
    $one = preg_replace('/^doi:/i', '', $one);
    if (preg_match('#^10\.48550/arxiv\.(.+)$#i', $one, $m)) {
        $one = $m[1];
    }
    if (preg_match('#^(\d{4}\.\d{4,5})(?:v\d+)?$#', $one, $m)
        || preg_match('#^([a-z][a-z.-]*(?:\.[A-Z]{2})?/\d{7})(?:v\d+)?$#i', $one, $m)) {
        return array('arxiv', $m[1]);
    }
    if (preg_match('#^10\.\d{4,9}/\S+$#', $one)) {
        return array('doi', rtrim($one, '.,;'));
    }
    return null;
}

/** Plain text from a title or abstract of a record, which may hold HTML, MathML or JATS tags. */
function metadata_text($value)
{
    if (is_array($value)) {
        $value = count($value) > 0 ? reset($value) : '';
    }
    $value = preg_replace('#</?(jats:)?(p|sec|title)\b[^>]*>#i', ' ', (string) $value);
    $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $value));
}

/** BibTeX page range: "45-60" becomes "45--60". */
function metadata_pages($pages)
{
    return preg_replace('/^\s*(\w+)\s*[-\x{2010}-\x{2015}]+\s*(\w+)\s*$/u', '$1--$2', (string) $pages);
}

/** Year and month of a record: the print date when there is one, as bibliographies cite it. */
function metadata_date($csl)
{
    foreach (array('published-print', 'issued', 'published-online', 'created') as $key) {
        if (isset($csl[$key]['date-parts'][0][0]) && intval($csl[$key]['date-parts'][0][0]) > 0) {
            $parts = $csl[$key]['date-parts'][0];
            return array(intval($parts[0]), isset($parts[1]) ? intval($parts[1]) : 0);
        }
    }
    return array(0, 0);
}

/** Name parts of the people of a record: a list of array('given', 'family'), or array('literal') for
    a name that is not split (an organization). */
function metadata_people($list)
{
    $people = array();
    if (!is_array($list)) {
        return $people;
    }
    foreach ($list as $person) {
        $family = isset($person['family']) ? trim($person['family']) : '';
        $given = isset($person['given']) ? trim($person['given']) : '';
        if ($family != '') {
            $people[] = array('given' => $given, 'family' => $family);
        } else if (isset($person['literal']) && trim($person['literal']) != '') {
            $people[] = array('literal' => trim($person['literal']));
        } else if (isset($person['name']) && trim($person['name']) != '') {
            $people[] = array('literal' => trim($person['name']));
        }
    }
    return $people;
}

/** A citation id in the usual form <surname><year><first word of the title>, in ASCII lowercase. */
function metadata_citation_id($surname, $year, $title)
{
    $fold = function ($s) {
        $s = (string) $s;
        if (class_exists('Normalizer')) {
            $s = Normalizer::normalize($s, Normalizer::FORM_D);
        }
        $s = preg_replace('/\p{Mn}+/u', '', $s);
        return strtolower(preg_replace('/[^A-Za-z0-9]+/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s)));
    };
    $words = preg_split('/[^\p{L}\p{N}]+/u', (string) $title, -1, PREG_SPLIT_NO_EMPTY);
    $skip = array('a', 'an', 'the', 'on', 'of', 'in', 'for', 'to', 'and', 'towards', 'toward', 'using', 'with', 'from', 'by');
    $first = '';
    foreach ($words as $w) {
        if (!in_array(strtolower($w), $skip)) {
            $first = $w;
            break;
        }
    }
    $surnameWords = preg_split('/[\s-]+/u', trim((string) $surname));
    return $fold($surnameWords[0]).($year > 0 ? $year : '').$fold($first);
}

/** The fields of a publication from a CSL-JSON record. $arxiv is the arXiv id when the record is that
    of a preprint. Returns array('pub_type' => ..., 'fields' => array(<field> => <value>),
    'authors' => metadata_people(), 'editors' => metadata_people()). */
function metadata_fields($csl, $arxiv = '')
{
    $types = array(
        'journal-article' => 'Article', 'article-journal' => 'Article', 'article-magazine' => 'Article',
        'article-newspaper' => 'Article',
        'proceedings-article' => 'Inproceedings', 'paper-conference' => 'Inproceedings',
        'book-chapter' => 'Incollection', 'chapter' => 'Incollection', 'book-part' => 'Incollection',
        'book-section' => 'Incollection', 'reference-entry' => 'Incollection', 'entry-encyclopedia' => 'Incollection',
        'book' => 'Book', 'monograph' => 'Book', 'edited-book' => 'Book', 'reference-book' => 'Book',
        'proceedings' => 'Proceedings',
        'report' => 'Techreport', 'report-component' => 'Techreport',
        'dissertation' => 'Phdthesis', 'thesis' => 'Phdthesis',
    );
    $type = isset($csl['type']) ? strtolower($csl['type']) : '';
    $pub_type = isset($types[$type]) ? $types[$type] : 'Misc';
    if ($arxiv != '') {
        $pub_type = 'Unpublished';  // BibTeX's type for preprints
    }
    $container = isset($csl['container-title']) ? metadata_text($csl['container-title']) : '';
    $publisher = isset($csl['publisher']) ? metadata_text($csl['publisher']) : '';
    list($year, $month) = metadata_date($csl);
    $months = array('', 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec');

    $f = array(
        'title'    => isset($csl['title']) ? metadata_text($csl['title']) : '',
        'year'     => $year > 0 ? (string) $year : '',
        'month'    => ($month >= 1 && $month <= 12) ? '"'.$months[$month].'"' : '',
        'volume'   => isset($csl['volume']) ? metadata_text($csl['volume']) : '',
        'number'   => isset($csl['issue']) ? metadata_text($csl['issue']) : '',
        'pages'    => isset($csl['page']) ? metadata_pages(metadata_text($csl['page'])) : '',
        'doi'      => isset($csl['DOI']) ? (string) $csl['DOI'] : '',
        'issn'     => isset($csl['ISSN']) ? metadata_text($csl['ISSN']) : '',
        'isbn'     => isset($csl['ISBN']) ? metadata_text($csl['ISBN']) : '',
        'abstract' => isset($csl['abstract']) ? metadata_text($csl['abstract']) : '',
        'address'  => isset($csl['publisher-place']) ? metadata_text($csl['publisher-place']) : '',
    );
    if ($f['pages'] == '' && isset($csl['article-number'])) {
        $f['pages'] = metadata_text($csl['article-number']);
    }
    switch ($pub_type) {
        case 'Article':
            $f['journal'] = $container;
            break;
        case 'Inproceedings':
        case 'Incollection':
            $f['booktitle'] = $container;
            $f['publisher'] = $publisher;
            if (isset($csl['event-place']) && $f['address'] == '') {
                $f['address'] = metadata_text($csl['event-place']);
            }
            break;
        case 'Techreport':
            $f['institution'] = $publisher;
            break;
        case 'Phdthesis':
            $f['school'] = $publisher;
            break;
        case 'Book':
        case 'Proceedings':
            $f['publisher'] = $publisher;
            if ($container != '') {
                $f['series'] = $container;
            }
            break;
        default:
            $f['howpublished'] = $publisher;
    }
    if ($arxiv != '') {
        $category = '';
        if (isset($csl['categories']) && is_array($csl['categories'])) {
            foreach ($csl['categories'] as $c) {
                if (preg_match('/\(([a-z-]+(?:\.[A-Za-z-]+)?)\)\s*$/', (string) $c, $m)) {
                    $category = ' ['.$m[1].']';
                    break;
                }
            }
        }
        unset($f['howpublished']);
        $f['note'] = 'arXiv preprint '.$arxiv.$category;
        $f['url'] = 'https://arxiv.org/abs/'.$arxiv;
        $f['doi'] = '10.48550/arXiv.'.$arxiv;
        $f['month'] = '';
    }
    if ($f['doi'] != '') {
        $f['doi'] = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $f['doi']);
    }
    $authors = metadata_people(isset($csl['author']) ? $csl['author'] : array());
    $first = count($authors) > 0 ? (isset($authors[0]['family']) ? $authors[0]['family'] : $authors[0]['literal']) : '';
    $f['bibtex_id'] = metadata_citation_id($first, $year, $f['title']);
    return array(
        'pub_type' => $pub_type,
        'fields'   => array_filter($f, function ($v) { return $v !== ''; }),
        'authors'  => $authors,
        'editors'  => metadata_people(isset($csl['editor']) ? $csl['editor'] : array()),
    );
}

/** GET an https URL, following redirects only to the hosts of the metadata services. Returns
    array(<status>, <body>), with status 0 when the request failed or the answer was too large. */
function metadata_http_get($url, $accept, $maxBytes = 2097152, $timeout = 15)
{
    $hosts = '/(^|\.)(doi\.org|crossref\.org|crosscite\.org|datacite\.org|medra\.org|jalc\.org|arxiv\.org|openalex\.org)$/i';
    for ($hop = 0; $hop < 6; $hop++) {
        $parts = parse_url($url);
        if (!isset($parts['scheme'], $parts['host']) || strtolower($parts['scheme']) != 'https'
            || !preg_match($hosts, $parts['host'])) {
            return array(0, '');
        }
        $body = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_HTTPHEADER     => array('Accept: '.$accept),
            CURLOPT_USERAGENT      => 'Aigaion/2 (bibliography manager)',
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION  => function ($ch, $data) use (&$body, $maxBytes) {
                $body .= $data;
                return (strlen($body) > $maxBytes) ? 0 : strlen($data);  // 0 aborts the transfer
            },
        ));
        $ok = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $next = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        if ($ok === false) {
            return array(0, '');
        }
        if ($status >= 300 && $status < 400 && $next) {
            $url = $next;
            continue;
        }
        return array($status, $body);
    }
    return array(0, '');
}

/** The CSL-JSON record of a DOI, as an array, or an error message. */
function metadata_fetch_doi($doi)
{
    $path = implode('/', array_map('rawurlencode', explode('/', $doi)));
    list($status, $body) = metadata_http_get('https://doi.org/'.$path, 'application/vnd.citationstyles.csl+json');
    if ($status == 404) {
        return sprintf(__('The DOI %s was not found.'), $doi);
    }
    $csl = ($status == 200) ? json_decode($body, true) : null;
    if (!is_array($csl) || !isset($csl['title'])) {
        return sprintf(__('Could not get the metadata of %s. Please try again later, or paste its BibTeX entry.'), $doi);
    }
    return $csl;
}
?>
