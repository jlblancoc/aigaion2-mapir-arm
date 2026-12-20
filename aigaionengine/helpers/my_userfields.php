<?php

// Recognized data fields:
$USERFIELDS_DEFINITIONS = [ 
    [ 'name' => 'img_url', 'desc' => 'URL a imagen en miniatura' ],
    [ 'name' => 'rank_indexname',  'desc' => 'Nombre del índice (Vacío, defecto=`JCR`)' ],
    [ 'name' => 'rank_pos_in_category',  'desc' => 'Posición de la revista en la categoría' ],
    [ 'name' => 'rank_num_in_category',  'desc' => 'Número de revistas en la categoría' ],
    [ 'name' => 'rank_cat_name' , 'desc' => 'Nombre de la categoría' ],
    [ 'name' => 'impact_factor' , 'desc' => 'Impact factor de la revista' ]
 ];

/** Given a publication object, returns a map key=>value for the keys in $USERFIELDS_DEFINITIONS */
function my_parse_pub_userfields(&$pub)
{
    $userfields = $pub->userfields;
    // backwards compatibility: if userfields is an URI, assume it's an image link:
    if (substr($userfields,0,4)=="http") {
        $userfields = "img_url=".$userfields;
    }

    preg_match_all("/([^,= ]+)=([^,= ]+)/",$userfields , $r); // See: http://stackoverflow.com/a/4924004/1631514
    
    // URI decode
    foreach ($r[2] as $i => $v) {
        $v = urldecode($v);
        $r[2][$i] = $v;
    }
    
    $userfields_map = array_combine($r[1], $r[2]);
    
    return $userfields_map;
}

/** The journal rankings of the articles of a list: 'count' (articles), 'Q' (4 counts), 'T' (3 counts) and
 * 'rankOf' (pub_id => array(quartile, tercile), for the ranked ones). */
function pub_ranking_counts($publications)
{
    $result = array('count' => 0, 'Q' => array(0, 0, 0, 0), 'T' => array(0, 0, 0), 'rankOf' => array());
    foreach ($publications as $pub) {
        if ($pub == null || $pub->pub_type != 'Article') {
            continue;
        }
        $result['count']++;
        $userfields = my_parse_pub_userfields($pub);
        $ranking = pub_get_ranking($userfields);
        if (empty($ranking)) {
            continue;
        }
        $result['Q'][$ranking['Q'] - 1]++;
        $result['T'][$ranking['T'] - 1]++;
        $result['rankOf'][$pub->pub_id] = array($ranking['Q'], $ranking['T']);
    }
    return $result;
}

/** Returns a map with quartile & tercile as: 'Q'-> int , 'T'-> int , or an 
 * empty array if not applicable or no DB data. 
 */
function pub_get_ranking(&$userfields_map)
{
    if (isset($userfields_map['rank_pos_in_category']) && isset($userfields_map['rank_num_in_category']))
    {
        // We can compute journal ranking:
        $rank_pos = $userfields_map['rank_pos_in_category'];
        $rank_count = $userfields_map['rank_num_in_category'];
        $pos = intval($rank_pos);
        $count = intval($rank_count);
        if ($pos < 1 || $count < 1 || $pos > $count) {
            return array();  // Incomplete or inconsistent ranking data
        }

        // Position p of n is in quartile ceil(4p/n) and tercile ceil(3p/n), computed exactly with integers
        $quartil = intdiv(4 * $pos + $count - 1, $count);
        $tercil  = intdiv(3 * $pos + $count - 1, $count);

        $rank_cat = isset($userfields_map['rank_cat_name']) ? ' in '.$userfields_map['rank_cat_name'] : '';
        $ranking_name = isset($userfields_map['rank_indexname']) ? ' ('.$userfields_map['rank_indexname'].')' : ' (JCR)';
        
        return array(
            'Q' => intval($quartil),
            'T' => intval($tercil),
            'rank_pos'=>$rank_pos,
            'rank_count'=>$rank_count,
            'rank_cat' => $rank_cat,
            'ranking_name' => $ranking_name
        );
    }
    else {
        return array();
    }    
}

/** Given a publication object, echo its ranking as HTML, if it is an article, 
/** Given a publication object, echo its ranking as HTML, if it is an article, 
 * and the DB is populated via `userfields` fields. */
function my_print_pub_ranking(&$pub)
{
    if ($pub->pub_type != "Article") {
        return;
    }

    $userfields_map = my_parse_pub_userfields($pub);
    $ranking_data = pub_get_ranking($userfields_map);
    
    if (empty($ranking_data)) {
        return;
    }

    $mouse_over_text = 'Ranking '.$ranking_data['rank_pos'].'/'.$ranking_data['rank_count'].$ranking_data['rank_cat'].$ranking_data['ranking_name'];

    echo ', <span style="border-bottom: 1px dotted #000;" title="'.$mouse_over_text.'">'.
            '(Q'.$ranking_data['Q'].
            ',&nbsp;T'.$ranking_data['T'].
            ')</span>';
}

?>
