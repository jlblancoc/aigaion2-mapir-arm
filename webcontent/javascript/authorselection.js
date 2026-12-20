<?php
  $count = 0;
  echo "var AUTHORIDS = new Array();\n";
  echo "var AUTHORPRIMARY = new Array();\n"; //link to primary author id, or 0
  echo "var AUTHORS = new Array();\n";
  echo "var CLEANAUTHORS = new Array();\n"; //separate authors and clean authors list. One is for searching, the other for showing
  echo "var AUTHORFIRST = {}, AUTHORLAST = {}, AUTHORPUBS = {}, AUTHORINFO = {}, AUTHORCOAUTHORS = {};\n";
  echo "var QUICKCREATE_URL = ".json_encode(site_url('authors/quickcreate/')).";\n";
  echo "var PICKER_TEXT = ".json_encode(array(
    'similar' => __('Already in the database, maybe the same person:'),
    'use' => __('use this one'),
    'create' => __('create'),
    'create_anyway' => __('create anyway'),
    'failed' => __('Could not add author'),
  ), $js_flags).";\n";
  // Names are written with json_encode, so no author name can break out of the string or the script
  $js_flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE;
  $CI = &get_instance();
  $CI->load->helper('author_match');

  // Publications, years and frequent coauthors of each author, to tell people with similar names apart
  $pubs = array();
  $years = array();
  $pubAuthors = array();
  $Q = $CI->db->query("SELECT l.author_id, l.pub_id, p.actualyear
                         FROM ".AIGAION_DB_PREFIX."publicationauthorlink l, ".AIGAION_DB_PREFIX."publication p
                        WHERE p.pub_id = l.pub_id");
  foreach ($Q->result() as $R) {
    $pubs[$R->author_id][$R->pub_id] = true;
    $pubAuthors[$R->pub_id][$R->author_id] = true;
    if (intval($R->actualyear) > 0) {
      $years[$R->author_id][] = intval($R->actualyear);
    }
  }
  $coauthors = array();
  foreach ($pubAuthors as $list) {
    foreach ($list as $a => $yes) {
      foreach ($list as $b => $yes2) {
        if ($a != $b) {
          $coauthors[$a][$b] = isset($coauthors[$a][$b]) ? $coauthors[$a][$b] + 1 : 1;
        }
      }
    }
  }
  $names = array();
  $synonymHolders = $CI->author_db->getSynonymHolders();  // one query, not one per author

  $CI->db->orderby('cleanname');
  $Q = $CI->db->get("author");
  foreach ($Q->result() as $R)  //for each primary author
  {
    
    $author = $CI->author_db->getFromRow($R);
    
    $cleanname = $author->cleanname."||".$author->getName('fvl');
    $name = $author->getName('vlf');
    
    if ($author->synonym_of=='0')
    {
      if (isset($synonymHolders[$R->author_id]) && $author->institute!='')
      {
        $name .= ' ('.$author->institute.')';
      }
    }
    else
    { //has primary?
      $prim = $CI->author_db->getByID($author->synonym_of);
      if ($prim->getName('vlf')==$name)
      { //same name?
        if ($prim->institute!=$author->institute)
        { //diff institute? add institute
          $name .= ' ('.$author->institute.')';
        }
        else if ($prim->email!=$author->email)
        { //diff email? add email
          $name .= ' ('.$author->email.')';
        }
    //   same email? add nothing
      }
      else
      { //diff name?
        //add primary name in parenth
        $name.=' ('.$prim->getName('vlf').')';
      }
    } //so: for a synonym, we ALWAYS see why it is a synonym
    
    $id = intval($R->author_id);
    echo "AUTHORIDS [{$count}] = {$id};";
    echo "CLEANAUTHORS [{$id}] = ".json_encode($cleanname, $js_flags).";\n";
    echo "AUTHORS [{$id}] = ".json_encode($name, $js_flags).";\n";
    echo "AUTHORPRIMARY [{$id}] = ".json_encode((string)$R->synonym_of, $js_flags).";\n";
    // Folded words, as the duplicate check reads names (particles kept, so that they can be typed)
    echo "AUTHORFIRST [{$id}] = ".json_encode(author_match_first_name_words($R->firstname), $js_flags).";";
    echo "AUTHORLAST [{$id}] = ".json_encode(author_match_words($R->von.' '.$R->surname), $js_flags).";";
    $n = isset($pubs[$id]) ? count($pubs[$id]) : 0;
    $info = ($n == 1) ? __('1 pub') : sprintf(__('%d pubs'), $n);
    if (isset($years[$id])) {
      $info .= ', '.((min($years[$id]) == max($years[$id])) ? min($years[$id]) : min($years[$id]).'-'.max($years[$id]));
    }
    echo "AUTHORPUBS [{$id}] = {$n}; AUTHORINFO [{$id}] = ".json_encode($info, $js_flags).";\n";
    $names[$id] = $author->getName('vlf');
    
    $count++;
   
  }
  foreach ($coauthors as $id => $counts) {
    arsort($counts);
    $top = array();
    foreach (array_slice(array_keys($counts), 0, 3) as $other) {
      if (isset($names[$other])) {
        $top[] = $names[$other];
      }
    }
    echo "AUTHORCOAUTHORS [".intval($id)."] = ".json_encode(__('Frequent coauthors').': '.implode('; ', $top), $js_flags).";\n";
  }
?>
function Init ()
{
	AuthorSearch ();
}

// The words of a text, folded as the server folds names (helpers/author_match_helper.php)
function FoldWords (text)
{
	var special = {'\u00df': 'ss', '\u00e6': 'ae', '\u0153': 'oe', '\u00f8': 'o', '\u0142': 'l', '\u0111': 'd', '\u00f0': 'd', '\u00fe': 'th', '\u0131': 'i'};
	text = String(text).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
	text = text.replace(/[\u00df\u00e6\u0153\u00f8\u0142\u0111\u00f0\u00fe\u0131]/g, function (c) { return special[c]; });
	text = text.replace(/['\u2019]/g, '');
	return text.split(/[^a-z]+/).filter(function (w) { return w != ''; });
}

// How well typed words fit a name: each one must start a word of the name, or be the full form of an
// initial; a typed initial may also be missing from the name. Surnames weigh more than first names, and
// whole words more than their beginnings. 0: no fit.
function MatchScore (typed, first, last)
{
	var total = 0;
	for (var t = 0; t < typed.length; t++) {
		var best = 0;
		for (var i = 0; i < last.length; i++) {
			if (last[i] == typed[t]) {
				best = Math.max(best, 4);
			} else if (last[i].indexOf(typed[t]) == 0) {
				best = Math.max(best, 3);
			}
		}
		for (var i = 0; i < first.length; i++) {
			if (first[i] == typed[t]) {
				best = Math.max(best, 2);
			} else if (first[i].indexOf(typed[t]) == 0 || (first[i].length == 1 && typed[t].charAt(0) == first[i])) {
				best = Math.max(best, 1);
			}
		}
		if (best == 0 && typed[t].length > 1) {
			return 0;
		}
		total += best;
	}
	return total;
}

// Lists the authors that fit the search text, best first, then those with more publications
function AuthorSearch ()
{
	var typed = FoldWords(document.getElementById('authorinputtext').value);
	var select = document.getElementById('authorinputselect');
	select.length = 0;
	var matches = [];
	for (var a = 0; a < AUTHORIDS.length; a++) {
		var id = AUTHORIDS [a];
		var score = (typed.length == 0) ? 1 : MatchScore(typed, AUTHORFIRST [id] || [], AUTHORLAST [id] || []);
		if (score > 0) {
			matches.push({index: a, score: score, pubs: AUTHORPUBS [id] || 0});
		}
	}
	if (typed.length > 0) {
		matches.sort(function (x, y) { return (y.score - x.score) || (y.pubs - x.pubs) || (x.index - y.index); });
	}
	for (var m = 0; m < matches.length; m++) {
		var id = AUTHORIDS [matches[m].index];
		var text = AUTHORS [id] + (AUTHORINFO [id] ? ' [' + AUTHORINFO [id] + ']' : '');
		var option = new Option (text, matches[m].index, false, false);
		option.className = (String(AUTHORPRIMARY [id]) == '0') ? 'primaryauthor' : 'synonymauthor';
		if (AUTHORCOAUTHORS [id]) {
			option.title = AUTHORCOAUTHORS [id];
		}
		select.options [select.length] = option;
	}
}

function AddAuthor()	{  AddWriter (document.getElementById('selectedauthors'));  }
function AddEditor()	{  AddWriter (document.getElementById('selectededitors'));  }
function AddWriter (obj)
{
	if (document.getElementById('authorinputselect').selectedIndex < 0) {
		return;  // Nothing chosen in the search results
	}
	authorID = AUTHORIDS [document.getElementById('authorinputselect').options [document.getElementById('authorinputselect').selectedIndex].value];

	var isNew = true;
	for (var i = 0;  i < obj.length;  i++)  {
		if (obj.options [i].value == authorID)  {
			isNew = false;
			break;
		} else {
			obj.options [i].selected = false;
		}
	}
	if (isNew)  {
		newoption = new Option (AUTHORS [authorID], authorID, false, true);
		obj.options [obj.length] = newoption;
	}
}

function RemoveAuthor()	{  RemoveWriter (document.getElementById('selectedauthors')); }
function RemoveEditor()	{  RemoveWriter (document.getElementById('selectededitors')); }
function RemoveWriter (obj)
{
	i = obj.selectedIndex;
	if (i >= 0)  {
		obj.options [i] = null; // obj.length decreases by 1...
		if (i < (obj.length)) {
			// if there is an element on the old position, mark it
			obj.options [i].selected = true;
		} else if (obj.length > 0)  {
			// otherwise it was the lowest element; mark the el. above (if any is left)
			obj.options [i-1].selected = true;
		}
	}
}

// Moves the selected author one place up or down. Whole options are moved, as new names (not stored yet)
// have no entry in AUTHORS.
function AuthorUp()	{  WriterUp (document.getElementById('selectedauthors')); }
function EditorUp()	{  WriterUp (document.getElementById('selectededitors')); }
function WriterUp (obj)
{
	var i = obj.selectedIndex;
	if (i > 0)  {
		obj.insertBefore(obj.options [i], obj.options [i-1]);
	}
}

function AuthorDown()	{  WriterDown (document.getElementById('selectedauthors')); }
function EditorDown()	{  WriterDown (document.getElementById('selectededitors')); }
function WriterDown (obj)
{
	var i = obj.selectedIndex;
	if (i >= 0 && i < obj.length-1)  {
		obj.insertBefore(obj.options [i+1], obj.options [i]);
	}
}

// The choice of a known author, or of a new name, for a name of a prefilled form (views/publications/writerhints.php)
function ChooseWriter (listId, key, value, text)
{
	var list = document.getElementById(listId);
	for (var i = 0;  i < list.length;  i++)  {
		if (list.options [i].getAttribute('data-key') == key)  {
			list.options [i].value = value;
			list.options [i].text = text;
		}
	}
}

// "Create as new name": asks the server how it reads the typed name, and which known authors it may be
function AddNewAuthor()
{
   var newname = document.getElementById('authorinputtext').value.trim();
   if (newname == '') {
    alert('Cannot add empty author name');
    return;
   }
   PostQuickCreate('check=1&authorname=' + encodeURIComponent(newname), ShowNewAuthorPanel);
}

// Posts to the address that checks and creates authors; ok() gets the answer
function PostQuickCreate(body, ok)
{
    fetch(QUICKCREATE_URL, {method: 'POST', credentials: 'same-origin',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: body})
        .then(function (response) {
            return response.text().then(function (text) {
                if (response.ok) {
                    ok(text);
                } else {
                    alert(PICKER_TEXT.failed + ': ' + text);
                }
            });
        });
}

// Shows the parts of the new name, to correct them, and the authors that may be the same person
function ShowNewAuthorPanel(responseText)
{
    var answer = null;
    try {
        answer = JSON.parse(responseText);
    } catch (e) {
        answer = null;
    }
    if (!answer) {
        alert(PICKER_TEXT.failed);
        return;
    }
    if (answer.exact) {
        SelectAuthor(answer.exact, answer.name, '', answer.name);
        return;
    }
    document.getElementById('newauthorfirst').value = answer.firstname;
    document.getElementById('newauthorlast').value = answer.lastname;
    document.getElementById('newauthorjr').value = answer.jr;
    var list = document.getElementById('newauthorsimilar');
    list.textContent = '';
    if (answer.similar.length > 0) {
        list.appendChild(document.createTextNode(PICKER_TEXT.similar));
        for (var i = 0; i < answer.similar.length; i++) {
            list.appendChild(SimilarAuthorLine(answer.similar[i]));
        }
    }
    document.getElementById('newauthorcreate').textContent = answer.similar.length > 0 ? PICKER_TEXT.create_anyway : PICKER_TEXT.create;
    document.getElementById('newauthorpanel').style.display = '';
    document.getElementById('newauthorlast').focus();
}

// A line of the panel for a known author that may be the same person, with a link to use it
function SimilarAuthorLine(similar)
{
    var line = document.createElement('div');
    line.appendChild(document.createTextNode(similar.name + ' [' + similar.info + '] ['));
    var link = document.createElement('a');
    link.href = '#';
    link.appendChild(document.createTextNode(PICKER_TEXT.use));
    link.onclick = function () {
        document.getElementById('newauthorpanel').style.display = 'none';
        SelectAuthor(similar.id, similar.name, '', similar.name);
        return false;
    };
    line.appendChild(link);
    line.appendChild(document.createTextNode(']'));
    return line;
}

// Creates the author with the name parts of the panel
function CreateNewAuthor()
{
    var first = document.getElementById('newauthorfirst').value.trim();
    var last = document.getElementById('newauthorlast').value.trim();
    var jr = document.getElementById('newauthorjr').value.trim();
    if (last == '') {
        document.getElementById('newauthorlast').focus();
        return;
    }
    var body = 'firstname=' + encodeURIComponent(first) + '&lastname=' + encodeURIComponent(last) + '&jr=' + encodeURIComponent(jr);
    PostQuickCreate(body, function (responseText) {
            var newid = parseInt(responseText, 10);
            if (isNaN(newid)) {
                alert(PICKER_TEXT.failed);
                return;
            }
            document.getElementById('newauthorpanel').style.display = 'none';
            SelectAuthor(newid, last + (jr != '' ? ', ' + jr : '') + (first != '' ? ', ' + first : ''), first, last);
    });
}

// Selects an author in the search results, ready to be added. An author the page does not know yet
// is appended: the options of the search list hold indices into AUTHORIDS, so inserting it at the
// front would shift every index.
function SelectAuthor(newid, name, first, last)
{
    var index = AUTHORIDS.indexOf(newid);
    if (index == -1) {
        index = AUTHORIDS.length;
        AUTHORIDS.push(newid);
        AUTHORS[newid] = name;
        CLEANAUTHORS[newid] = name;
        AUTHORPRIMARY[newid] = '0';
        AUTHORFIRST[newid] = FoldWords(first);
        AUTHORLAST[newid] = FoldWords(last);
    }
    var select = document.getElementById('authorinputselect');
    select.options [select.length] = new Option (AUTHORS[newid], index, false, true);
}
