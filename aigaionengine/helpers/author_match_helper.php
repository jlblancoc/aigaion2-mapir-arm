<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Matching author names, to find duplicates.
| -------------------------------------------------------------------
|  Names are compared as words: accents and case folded, hyphens and dots
|  read as spaces, and particles (de, del, van...) left out of surnames.
|  author_match_score() rates how likely two names are the same person:
|
|   100  the same name
|    90  the same words, split differently between first name and surname
|    80  the same surnames, compatible first names ("J. L." / "José Luis" / "José Lius")
|    60  one surname against two, compatible first names ("Ruiz" / "Ruiz Moreno")
|    50  the same name stored backwards ("A.J., Navarro")
|     0  different people, as far as the names tell
*/
require_once(APPPATH.'include/utf8_to_ascii/utf8_to_ascii.php');

define('AUTHOR_MATCH_SIMILAR', 50);  // Lowest score that is offered as a possible duplicate

/** The words of a name part, folded to lowercase ASCII. */
function author_match_words($text)
{
    $text = preg_replace('/\\\\[a-zA-Z]+\s*\{([^}]*)\}/', '$1', (string) $text);  // BibTeX accents like \v{s}
    $text = preg_replace('/\\\\[^a-zA-Z]/', '', $text);                          // and like \'a
    $text = strtolower(utf8_to_ascii(str_replace(array('{', '}', "'", '’'), '', $text)));
    return preg_split('/[^a-z]+/', $text, -1, PREG_SPLIT_NO_EMPTY);
}

/** The words of a first name. Two or three capitals together ("JA") are initials. */
function author_match_first_name_words($text)
{
    $text = preg_replace_callback('/\b\p{Lu}{2,3}\b/u', function ($m) {
        return implode(' ', preg_split('//u', $m[0], -1, PREG_SPLIT_NO_EMPTY));
    }, (string) $text);
    return author_match_words($text);
}

/** Whether two words of six letters or more differ by one typo. A difference only in the last letter
    does not count: that is how many first names change between men and women (Mario, María). */
function author_match_typo($x, $y)
{
    if (min(strlen($x), strlen($y)) < 6 || levenshtein($x, $y) != 1) {
        return false;
    }
    return substr($x, 0, -1) !== substr($y, 0, -1) && $x !== substr($y, 0, -1) && $y !== substr($x, 0, -1);
}

/** Surname particles, left out when surnames are compared. */
function author_match_particles()
{
    return array('de', 'del', 'della', 'la', 'las', 'los', 'y', 'van', 'von', 'der', 'den', 'da', 'das',
                 'do', 'dos', 'di', 'du', 'le', 'ten', 'ter', 'zu');
}

/** The words of a surname (with its von part), without particles. */
function author_match_surname_words($von, $surname)
{
    $words = author_match_words($von.' '.$surname);
    $kept = array_values(array_diff($words, author_match_particles()));
    return $kept ? $kept : $words;  // A surname that is only a particle stays
}

/** How many of the words of a name typed as "First Last" belong to the first name. Initials go to the
    first name and particles to the surname. Other words go where they are more frequent among the known
    authors: $firstCount and $lastCount count each folded word as first name and as surname. When that
    does not decide, the first name is one word, as two surnames are common. */
function author_match_split_point($words, $firstCount, $lastCount)
{
    $lean = array();  // > 0: the word looks like part of a first name; < 0: of a surname
    foreach ($words as $word) {
        $l = 0;
        foreach (author_match_first_name_words($word) as $w) {
            if (strlen($w) == 1) {
                $l += 100;
            } elseif (in_array($w, author_match_particles())) {
                $l -= 1;
            } else {
                $l += (isset($firstCount[$w]) ? $firstCount[$w] : 0) - (isset($lastCount[$w]) ? $lastCount[$w] : 0);
            }
        }
        $lean[] = $l;
    }
    $best = 1;
    $bestScore = null;
    for ($k = 1; $k < count($words); $k++) {
        $score = array_sum(array_slice($lean, 0, $k)) - array_sum(array_slice($lean, $k));
        if ($bestScore === null || $score > $bestScore) {
            $best = $k;
            $bestScore = $score;
        }
    }
    return $best;
}

/** Whether two lists of first-name words can belong to the same person: word by word equal, an
    initial against a name that starts with it, or one typo apart. A missing first name fits anything. */
function author_match_first_names_fit($a, $b)
{
    $n = min(count($a), count($b));
    for ($i = 0; $i < $n; $i++) {
        $x = $a[$i];
        $y = $b[$i];
        if ($x !== $y && !(strlen($x) == 1 && $y[0] === $x) && !(strlen($y) == 1 && $x[0] === $y)
            && !author_match_typo($x, $y)) {
            return false;
        }
    }
    return true;
}

function author_match_is_prefix($short, $long)
{
    return count($short) < count($long) && array_slice($long, 0, count($short)) === $short;
}

/** Score from 0 to 100 of two names being the same person (see above). Each name is an object or
    array with firstname, von and surname. */
function author_match_score($a, $b)
{
    return author_match_prepared_score(author_match_prepare($a), author_match_prepare($b));
}

/** The folded words of a name, to score it against many others with author_match_prepared_score(). */
function author_match_prepare($name)
{
    $name = (array) $name;
    return array(author_match_first_name_words(isset($name['firstname']) ? $name['firstname'] : ''),
                 author_match_surname_words(isset($name['von']) ? $name['von'] : '',
                                            isset($name['surname']) ? $name['surname'] : ''));
}

function author_match_prepared_score($a, $b)
{
    list($af, $al) = $a;
    list($bf, $bl) = $b;
    if (!$al || !$bl) {
        return 0;
    }
    if ($al === $bl && $af === $bf) {
        return 100;
    }
    if (array_merge($af, $al) === array_merge($bf, $bl)) {
        return 90;
    }
    $fit = author_match_first_names_fit($af, $bf);
    $bothFirst = $af && $bf;
    if ($al === $bl && $fit) {
        return $bothFirst ? 80 : 50;
    }
    if ((author_match_is_prefix($al, $bl) || author_match_is_prefix($bl, $al)) && $fit && $bothFirst) {
        return 60;
    }
    if (($af && $af === $bl && author_match_first_names_fit($al, $bf))
        || ($bf && $bf === $al && author_match_first_names_fit($bl, $af))) {
        return 50;
    }
    return 0;
}
?>
