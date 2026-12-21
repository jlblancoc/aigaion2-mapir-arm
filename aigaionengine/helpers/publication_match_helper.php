<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Finding publications that are likely the same, for the duplicates page.
| -------------------------------------------------------------------
|  Pairs come from the same DOI, from similar titles (title_match_similar(),
|  in any year, as some sources date a paper by the copy in a repository),
|  or from a preprint and another version that shares authors and most of
|  the rare words of its title, as titles often change on acceptance.
*/
require_once(APPPATH.'helpers/title_match_helper.php');

/** Whether a publication, an array of its fields, is a preprint: of type Unpublished, or posted on a preprint
    server according to its venue or DOI. */
function publication_match_is_preprint($pub)
{
    $field = function ($name) use ($pub) {
        return isset($pub[$name]) ? (string) $pub[$name] : '';
    };
    if ($field('pub_type') == 'Unpublished') {
        return true;
    }
    $venue = $field('journal').' '.$field('booktitle').' '.$field('howpublished');
    if ($field('pub_type') == 'Misc') {
        $venue .= ' '.$field('note');
    }
    return preg_match('/\barxiv\b|rxiv\b|\bpreprints?\b|\bSSRN\b|research square/i', $venue) == 1
        || preg_match('#^(https?://(dx\.)?doi\.org/)?10\.(48550|2139/ssrn|21203/rs|20944/preprints|36227/techrxiv|1101)/#i', trim($field('doi'))) == 1;
}

/** A DOI in lowercase, without the address part. */
function publication_match_doi($doi)
{
    return strtolower(preg_replace('#^(https?://(dx\.)?doi\.org/|doi:\s*)#i', '', trim((string) $doi)));
}

/** The words of a normalized title that tell it apart: without the most common short words. */
function publication_match_words($normalized)
{
    static $stop = null;
    if ($stop === null) {
        $stop = array_flip(explode(' ', 'a an and the of for in on to with by from at as via using based its their into over under '
                                       .'de del la el los las y en para por con un una al e o'));
    }
    $words = array();
    foreach (explode(' ', $normalized) as $word) {
        if (strlen($word) > 1 && !isset($stop[$word])) {
            $words[$word] = true;
        }
    }
    return $words;
}

/** Pairs of publications that are likely the same, most likely first.
    $pubs: pub_id => array of fields (pub_type, title, year, doi, journal, booktitle, howpublished, note...).
    $authors: pub_id => list of the author ids of the publication, editors included.
    $distinct: "<smaller id>-<larger id>" => true for pairs marked as different publications, left out.
    Returns a list of array('keep' => pub_id, 'other' => pub_id, 'reasons' => list of 'doi', 'title' or
    'preprint', 'score' => number), where 'keep' is the version proposed to keep: the published one, else the
    oldest one, as later copies tend to come from imports. */
function publication_match_pairs($pubs, $authors = array(), $distinct = array())
{
    $info = array();
    $frequency = array();
    foreach ($pubs as $id => $pub) {
        $norm = title_match_normalize(isset($pub['title']) ? $pub['title'] : '');
        $year = isset($pub['year']) ? trim((string) $pub['year']) : '';
        $info[$id] = array('norm'     => $norm,
                           'count'    => ($norm == '') ? 0 : substr_count($norm, ' ') + 1,
                           'words'    => publication_match_words($norm),
                           'doi'      => publication_match_doi(isset($pub['doi']) ? $pub['doi'] : ''),
                           'year'     => ctype_digit($year) ? intval($year) : 0,
                           'preprint' => publication_match_is_preprint($pub));
        foreach ($info[$id]['words'] as $word => $yes) {
            $frequency[$word] = isset($frequency[$word]) ? $frequency[$word] + 1 : 1;
        }
    }
    $found = array();
    $add = function ($x, $y, $reason, $score) use (&$found, $distinct) {
        $key = min($x, $y).'-'.max($x, $y);
        if ($x == $y || isset($distinct[$key])) {
            return;
        }
        if (!isset($found[$key])) {
            $found[$key] = array('a' => min($x, $y), 'b' => max($x, $y), 'reasons' => array(), 'score' => 0);
        }
        if (!in_array($reason, $found[$key]['reasons'])) {
            $found[$key]['reasons'][] = $reason;
            $found[$key]['score'] = max($found[$key]['score'], $score) + 0.1 * (count($found[$key]['reasons']) - 1);
        }
    };

    // The same DOI
    $byDoi = array();
    foreach ($info as $id => $i) {
        if ($i['doi'] != '') {
            $byDoi[$i['doi']][] = $id;
        }
    }
    foreach ($byDoi as $ids) {
        foreach ($ids as $n => $x) {
            foreach (array_slice($ids, $n + 1) as $y) {
                $add($x, $y, 'doi', 3);
            }
        }
    }

    // Similar titles of three words or more: they share their first or their last three words
    $blocks = array();
    foreach ($info as $id => $i) {
        if ($i['count'] >= 3) {
            $words = explode(' ', $i['norm']);
            $blocks['first '.implode(' ', array_slice($words, 0, 3))][] = $id;
            $blocks['last '.implode(' ', array_slice($words, -3))][] = $id;
        }
    }
    foreach ($blocks as $ids) {
        foreach ($ids as $n => $x) {
            foreach (array_slice($ids, $n + 1) as $y) {
                if (title_match_similar($pubs[$x]['title'], $pubs[$y]['title'])) {
                    $sameYear = ($info[$x]['year'] == $info[$y]['year']) ? 0.5 : 0;
                    $sameType = ($pubs[$x]['pub_type'] == $pubs[$y]['pub_type']) ? 0.25 : 0;
                    $add($x, $y, 'title', 2 + $sameYear + $sameType);
                }
            }
        }
    }

    // A preprint and another version: an author in common, a year not much older, and most of the rare words
    // of their titles (each word weighs more the fewer titles have it)
    $byAuthor = array();
    foreach ($authors as $id => $list) {
        foreach (array_unique($list) as $author) {
            $byAuthor[$author][] = $id;
        }
    }
    $total = max(1, count($pubs));
    $weight = function ($word) use ($frequency, $total) {
        return log($total / max(1, isset($frequency[$word]) ? $frequency[$word] : 1)) + 0.1;
    };
    foreach ($info as $x => $i) {
        if (!$i['preprint'] || !$i['words'] || !isset($authors[$x])) {
            continue;
        }
        $candidates = array();
        foreach (array_unique($authors[$x]) as $author) {
            foreach ($byAuthor[$author] as $y) {
                $candidates[$y] = true;
            }
        }
        foreach (array_keys($candidates) as $y) {
            $j = isset($info[$y]) ? $info[$y] : null;
            if ($y == $x || $j == null || !$j['words'] || ($i['year'] && $j['year'] && $j['year'] < $i['year'] - 1)) {
                continue;
            }
            $shared = 0;
            $all = 0;
            foreach ($i['words'] + $j['words'] as $word => $yes) {
                $w = $weight($word);
                $all += $w;
                if (isset($i['words'][$word]) && isset($j['words'][$word])) {
                    $shared += $w;
                }
            }
            if ($all > 0 && $shared / $all >= 0.45) {
                $add($x, $y, 'preprint', 1 + $shared / $all);
            }
        }
    }

    $result = array();
    foreach ($found as $pair) {
        list($keep, $other) = ($info[$pair['a']]['preprint'] && !$info[$pair['b']]['preprint'])
                              ? array($pair['b'], $pair['a']) : array($pair['a'], $pair['b']);
        $result[] = array('keep' => $keep, 'other' => $other, 'reasons' => $pair['reasons'], 'score' => $pair['score']);
    }
    usort($result, function ($p, $q) {
        if ($p['score'] != $q['score']) {
            return ($p['score'] < $q['score']) ? 1 : -1;
        }
        return min($p['keep'], $p['other']) - min($q['keep'], $q['other']);
    });
    return $result;
}
