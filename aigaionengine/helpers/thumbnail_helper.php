<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Thumbnails of publications, for the image lists.
| -------------------------------------------------------------------
|  Stored as JPEG files in AIGAION_ATTACHMENT_DIR/thumbnails/, one or more
|  per publication, named by where they come from:
|
|   <pub_id>-upload.jpg        an image uploaded by an editor
|   <pub_id>-url-<hash>.jpg    a local copy of the img_url userfield
|   <pub_id>-url-<hash>.dead   that img_url gave "not found"; holds the URL
|   <pub_id>-pdf.jpg           the first page of the first attachment, of the url of the
|                              publication when it is a PDF, or of an open access PDF of its DOI
|   <pub_id>-pdf.from          the address of that PDF, when it was not an attachment
|   <pub_id>-pdf.fail          no thumbnail could be made from them; holds why
|
|  An uploaded image wins, then img_url (its local copy when there is one),
|  then the page of the PDF. They are served by export/thumbnail, so that
|  the attachment directory does not need to be public.
*/

define('THUMBNAIL_WIDTH', 240);
define('THUMBNAIL_MAX_IMAGE', 8 * 1024 * 1024);
define('THUMBNAIL_MAX_PDF', 40 * 1024 * 1024);

function thumbnail_dir()
{
    $dir = AIGAION_ATTACHMENT_DIR.'/thumbnails';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

/** The thumbnail files, as pub_id => (file name => modification time). Read once per request. */
function thumbnail_files($reload = false)
{
    static $files = null;
    if ($files === null || $reload) {
        $files = array();
        $dir = AIGAION_ATTACHMENT_DIR.'/thumbnails';
        foreach (is_dir($dir) ? scandir($dir) : array() as $name) {
            if (preg_match('/^([0-9]+)-/', $name, $m)) {
                $files[intval($m[1])][$name] = filemtime($dir.'/'.$name);
            }
        }
    }
    return $files;
}

function thumbnail_url_hash($url)
{
    return substr(sha1(trim($url)), 0, 12);
}

/** Which image a publication shows: array('file' => name, 'kind' => upload|url|pdf, 'mtime' => time) for a
    local file, array('url' => ..., 'kind' => 'external') for an img_url not copied yet, or null. */
function thumbnail_choose($pub_id, $img_url, $files = null)
{
    if ($files === null) {
        $files = thumbnail_files();
    }
    $own = isset($files[intval($pub_id)]) ? $files[intval($pub_id)] : array();
    $local = function ($name, $kind) use ($own) {
        return array('file' => $name, 'kind' => $kind, 'mtime' => $own[$name]);
    };
    $pub_id = intval($pub_id);
    if (isset($own[$pub_id.'-upload.jpg'])) {
        return $local($pub_id.'-upload.jpg', 'upload');
    }
    $img_url = trim((string) $img_url);
    if ($img_url != '') {
        $hash = thumbnail_url_hash($img_url);
        if (isset($own[$pub_id.'-url-'.$hash.'.jpg'])) {
            return $local($pub_id.'-url-'.$hash.'.jpg', 'url');
        }
        if (!isset($own[$pub_id.'-url-'.$hash.'.dead'])) {
            return array('url' => $img_url, 'kind' => 'external');
        }
    }
    if (isset($own[$pub_id.'-pdf.jpg'])) {
        return $local($pub_id.'-pdf.jpg', 'pdf');
    }
    return null;
}

/** The address of the image of a publication for a page, or '' for the default icon. */
function thumbnail_src($pub_id, $img_url)
{
    $chosen = thumbnail_choose($pub_id, $img_url);
    if ($chosen === null) {
        return '';
    }
    if ($chosen['kind'] == 'external') {
        return $chosen['url'];
    }
    // The time in the address renews the copies that browsers keep
    return site_url('export/thumbnail/'.intval($pub_id).'/'.$chosen['mtime']);
}

/** Writes $image (a GD image) as a thumbnail; with $page, only the top of it (title and authors). */
function thumbnail_save_image($image, $dest, $page = false)
{
    $w = imagesx($image);
    $h = imagesy($image);
    $top = 0;
    if ($page) {
        $top = intval(0.04 * $h);
        $h = min($h - $top, intval(0.75 * $w));
    }
    $width = min(THUMBNAIL_WIDTH, $w);
    $height = max(1, intval(round($h * $width / $w)));
    $thumb = imagecreatetruecolor($width, $height);
    imagefill($thumb, 0, 0, imagecolorallocate($thumb, 255, 255, 255));  // transparent images on white
    imagecopyresampled($thumb, $image, 0, 0, 0, $top, $width, $height, $w, $h);
    $tmp = $dest.'.tmp';
    $ok = imagejpeg($thumb, $tmp, 85) && rename($tmp, $dest);
    if (!$ok) {
        @unlink($tmp);
    }
    pagecache_data_changed();
    return $ok;
}

/** Makes a thumbnail from an image file (JPEG, PNG, GIF, WebP...). Returns true or a message. */
function thumbnail_from_image($file, $dest)
{
    $data = @file_get_contents($file, false, null, 0, THUMBNAIL_MAX_IMAGE + 1);
    if ($data === false || strlen($data) > THUMBNAIL_MAX_IMAGE) {
        return __('The image is too large.');
    }
    $info = @getimagesizefromstring($data);
    if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) {
        return __('This is not an image.');
    }
    $image = @imagecreatefromstring($data);
    if ($image === false) {
        return __('This is not an image.');
    }
    return thumbnail_save_image($image, $dest) ? true : __('The thumbnail could not be written.');
}

/** The pdftoppm program, or '' when it is not installed. */
function thumbnail_pdftoppm()
{
    foreach (array('/usr/bin/pdftoppm', '/usr/local/bin/pdftoppm', '/opt/homebrew/bin/pdftoppm') as $path) {
        if (is_executable($path)) {
            return $path;
        }
    }
    return '';
}

/** Makes a thumbnail from the first page of a PDF file. Returns true or a message. */
function thumbnail_from_pdf($file, $dest)
{
    $head = @file_get_contents($file, false, null, 0, 1024);
    if ($head === false || strpos($head, '%PDF') === false) {
        return __('It is not a PDF file.');
    }
    $pdftoppm = thumbnail_pdftoppm();
    if ($pdftoppm == '') {
        return __('pdftoppm is not installed in the server.');
    }
    $out = tempnam(sys_get_temp_dir(), 'aigaion-page');
    $command = array($pdftoppm, '-f', '1', '-l', '1', '-scale-to-x', strval(2 * THUMBNAIL_WIDTH), '-scale-to-y', '-1',
                     '-png', '-singlefile', $file, $out);
    if (is_executable('/usr/bin/timeout')) {
        $command = array_merge(array('/usr/bin/timeout', '20'), $command);
    }
    $process = proc_open($command, array(1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w')), $pipes);
    $status = is_resource($process) ? proc_close($process) : -1;
    $result = __('The first page of the PDF could not be read.');
    if ($status == 0 && is_file($out.'.png')) {
        $image = @imagecreatefrompng($out.'.png');
        if ($image !== false) {
            $result = thumbnail_save_image($image, $dest, true) ? true : __('The thumbnail could not be written.');
        }
    }
    @unlink($out);
    @unlink($out.'.png');
    return $result;
}

/** Downloads a file into a temporary one. Returns array('file' => path, 'status' => HTTP status) or a message.
    Only http(s), at most $maxBytes and $seconds. */
function thumbnail_download($url, $maxBytes, $seconds = 20)
{
    if (!preg_match('#^https?://#i', trim($url))) {
        return __('Only http and https addresses can be read.');
    }
    $file = tempnam(sys_get_temp_dir(), 'aigaion-dl');
    $out = fopen($file, 'wb');
    $curl = curl_init(trim($url));
    curl_setopt_array($curl, array(
        CURLOPT_FILE => $out,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => $seconds,
        CURLOPT_USERAGENT => 'Aigaion thumbnails (bibliography manager)',
        CURLOPT_NOPROGRESS => false,
        CURLOPT_XFERINFOFUNCTION => function ($c, $total, $now) use ($maxBytes) {
            return ($total > $maxBytes || $now > $maxBytes) ? 1 : 0;
        },
    ));
    $ok = curl_exec($curl);
    $status = intval(curl_getinfo($curl, CURLINFO_RESPONSE_CODE));
    $error = curl_error($curl);
    fclose($out);
    if ($ok === false && $status < 400) {
        @unlink($file);
        return sprintf(__('It could not be downloaded: %s'), $error);
    }
    return array('file' => $file, 'status' => $status);
}

/** Whether the url of a publication is a PDF. */
function thumbnail_is_pdf_url($url)
{
    return (bool) preg_match('#^https?://\S+\.pdf$#i', trim((string) $url));
}

/** Whether a publication has anything to make the page of the PDF from. */
function thumbnail_has_pdf_source($publication)
{
    return count($publication->getAttachments()) > 0 || trim((string) $publication->doi) != ''
        || thumbnail_is_pdf_url($publication->url);
}

/** Where the page of the PDF of a publication can come from, in order: its first attachment, its url when it
    is a PDF, and the open access PDFs of its DOI, which OpenAlex is only asked for when the others gave
    nothing. Yields array('file' => path) or array('url' => address, 'attachment' => bool), or
    array('error' => message) for a DOI without them. */
function thumbnail_pdf_sources($publication)
{
    // The first remote attachment (its type is not known until downloaded) or uploaded PDF
    foreach ($publication->getAttachments() as $attachment) {
        if ($attachment->isremote) {
            yield array('url' => trim($attachment->location), 'attachment' => true);
            break;
        }
        if (strtolower($attachment->mime) == 'application/pdf' || strtolower(substr($attachment->location, -4)) == '.pdf') {
            yield array('file' => AIGAION_ATTACHMENT_DIR.'/'.$attachment->location);
            break;
        }
    }
    if (thumbnail_is_pdf_url($publication->url)) {
        yield array('url' => trim($publication->url), 'attachment' => false);
    }
    $doi = trim((string) $publication->doi);
    if ($doi != '') {
        if (!function_exists('openalex_work_by_doi')) {
            $CI = &get_instance();
            $CI->load->helper('openalex');
        }
        $work = openalex_work_by_doi($doi);
        $urls = is_array($work) ? array_slice(openalex_pdf_urls($work), 0, 3) : array();
        if (count($urls) == 0) {
            yield array('error' => is_string($work) ? $work : __('No open access PDF was found for the DOI.'));
        }
        foreach ($urls as $url) {
            yield array('url' => $url, 'attachment' => false);
        }
    }
}

function thumbnail_write_marker($name, $text)
{
    @file_put_contents(thumbnail_dir().'/'.$name, $text);
}

/** Makes a thumbnail from the first page of the PDF at an address, downloaded in at most $seconds. Returns true
    or a message. */
function thumbnail_from_url($url, $dest, $attachment, $seconds = 20)
{
    $download = thumbnail_download($url, THUMBNAIL_MAX_PDF, $seconds);
    if (!is_array($download)) {
        return $download;
    }
    if ($download['status'] >= 400) {
        $result = sprintf($attachment ? __('The attachment gave HTTP status %d.') : __('It gave HTTP status %d.'), $download['status']);
    } else {
        $result = thumbnail_from_pdf($download['file'], $dest);
    }
    @unlink($download['file']);
    return $result;
}

/** The JSON at an address, as an array, or null. */
function thumbnail_fetch_json($url)
{
    $download = thumbnail_download($url, 1048576, 15);
    if (!is_array($download)) {
        return null;
    }
    $data = ($download['status'] == 200) ? json_decode((string) @file_get_contents($download['file']), true) : null;
    @unlink($download['file']);
    return is_array($data) ? $data : null;
}

/** For a file of a DSpace 7 repository at its old address (.../bitstream/<handle>/<sequence>/<name>), which now
    answers with the web application of the repository, the address of the file itself, asked to its API; or ''.
    The web application says where its API is in assets/config.json. */
function thumbnail_dspace_file($url)
{
    if (!preg_match('#^((https?://[^/?\#]+)(?:/[^?\#]*?)?)/bitstream/([0-9]+/[^/]+)/([0-9]+)/([^/?\#]+)#i', trim($url), $m)) {
        return '';
    }
    $api = $m[1].'/server';
    foreach (array_unique(array($m[2], $m[1])) as $site) {
        $config = thumbnail_fetch_json($site.'/assets/config.json');
        if (isset($config['rest']['baseUrl']) && preg_match('#^https?://#i', $config['rest']['baseUrl'])) {
            $api = rtrim($config['rest']['baseUrl'], '/');
            break;
        }
    }
    $data = thumbnail_fetch_json($api.'/api/core/bitstreams/search/byItemHandle?handle='.rawurlencode($m[3])
                                 .'&sequence='.$m[4].'&filename='.rawurlencode(rawurldecode($m[5])));
    $file = isset($data['_links']['content']['href']) ? trim((string) $data['_links']['content']['href']) : '';
    return preg_match('#^https?://#i', $file) ? $file : '';
}

/** Makes the thumbnail of a publication from the first of its PDFs that gives a page (see
    thumbnail_pdf_sources()), each downloaded in at most $seconds. Returns true or a message, which is also kept
    (<pub_id>-pdf.fail) so that the maintenance does not try again. */
function thumbnail_generate($publication, $seconds = 20)
{
    $pub_id = intval($publication->pub_id);
    $dest = thumbnail_dir().'/'.$pub_id.'-pdf.jpg';
    $errors = array();
    $result = null;
    foreach (thumbnail_pdf_sources($publication) as $source) {
        if (isset($source['error'])) {
            $errors[] = $source['error'];
            continue;
        }
        if (isset($source['file'])) {
            $result = is_file($source['file']) ? thumbnail_from_pdf($source['file'], $dest) : __('The attachment file is missing.');
        } else {
            $result = thumbnail_from_url($source['url'], $dest, $source['attachment'], $seconds);
            $file = ($result !== true) ? thumbnail_dspace_file($source['url']) : '';
            if ($file != '') {
                $result = thumbnail_from_url($file, $dest, $source['attachment'], $seconds);
            }
        }
        if ($result === true) {
            @unlink(thumbnail_dir().'/'.$pub_id.'-pdf.fail');
            if (isset($source['url']) && !$source['attachment']) {
                thumbnail_write_marker($pub_id.'-pdf.from', $source['url']);
            } else {
                @unlink(thumbnail_dir().'/'.$pub_id.'-pdf.from');
            }
            thumbnail_files(true);
            return true;
        }
        $errors[] = isset($source['url']) && !$source['attachment'] ? parse_url($source['url'], PHP_URL_HOST).': '.$result : $result;
    }
    if (count($errors) == 0) {
        return __('The publication has no PDF attachment.');
    }
    $result = implode(' ', $errors);
    thumbnail_write_marker($pub_id.'-pdf.fail', $result);
    thumbnail_files(true);
    return $result;
}

/** Keeps a local copy of the img_url of a publication. Returns true or a message; an address that is not
    found (HTTP 404, 403 or 410) is marked dead, so that the lists show the page of the PDF instead. */
function thumbnail_copy_url($pub_id, $url)
{
    $pub_id = intval($pub_id);
    $hash = thumbnail_url_hash($url);
    $download = thumbnail_download($url, THUMBNAIL_MAX_IMAGE, 10);
    if (!is_array($download)) {
        return $download;
    }
    if (in_array($download['status'], array(403, 404, 410))) {
        thumbnail_write_marker($pub_id.'-url-'.$hash.'.dead', trim($url));
        $result = sprintf(__('The image gave HTTP status %d.'), $download['status']);
    } else if ($download['status'] >= 400) {
        $result = sprintf(__('The image gave HTTP status %d.'), $download['status']);
    } else {
        $result = thumbnail_from_image($download['file'], thumbnail_dir().'/'.$pub_id.'-url-'.$hash.'.jpg');
        if ($result === true) {
            @unlink(thumbnail_dir().'/'.$pub_id.'-url-'.$hash.'.dead');
        }
    }
    @unlink($download['file']);
    thumbnail_files(true);
    return $result;
}

/** Removes the files of a publication: all of them, or those of one kind (upload, url, pdf). */
function thumbnail_remove($pub_id, $kind = '')
{
    $pub_id = intval($pub_id);
    $files = thumbnail_files();
    foreach (isset($files[$pub_id]) ? array_keys($files[$pub_id]) : array() as $name) {
        if ($kind == '' || strncmp($name, $pub_id.'-'.$kind, strlen($pub_id.'-'.$kind)) == 0) {
            @unlink(thumbnail_dir().'/'.$name);
        }
    }
    thumbnail_files(true);
    pagecache_data_changed();
}

/** After img_url changes: removes the copies of other addresses, and copies the new one if needed.
    Returns true, or a message when it could not be copied. */
function thumbnail_follow_url($pub_id, $url)
{
    $pub_id = intval($pub_id);
    $url = trim((string) $url);
    $current = ($url != '') ? $pub_id.'-url-'.thumbnail_url_hash($url).'.' : '';
    $files = thumbnail_files();
    $own = isset($files[$pub_id]) ? array_keys($files[$pub_id]) : array();
    $known = false;
    foreach ($own as $name) {
        if (strncmp($name, $pub_id.'-url-', strlen($pub_id.'-url-')) != 0) {
            continue;
        }
        if ($current != '' && strncmp($name, $current, strlen($current)) == 0) {
            $known = true;
        } else {
            @unlink(thumbnail_dir().'/'.$name);
        }
    }
    thumbnail_files(true);
    return ($url == '' || $known) ? true : thumbnail_copy_url($pub_id, $url);
}

/** Maintenance: copies the img_url images not copied yet and makes the missing thumbnails from the PDFs, for
    at most $seconds (newest publications first), and reports the img_url addresses not found any more.
    With $retry, the PDFs that failed before are tried again. Returns rows for the maintenance table. */
function thumbnail_maintenance($seconds, $retry = false, $auto = false)
{
    $CI = &get_instance();
    include_once(APPPATH.'helpers/my_userfields.php');
    $start = microtime(true);
    @set_time_limit(120);
    thumbnail_dir();
    if ($retry) {
        foreach (glob(thumbnail_dir().'/*-pdf.fail') as $file) {
            @unlink($file);
        }
    }
    $files = thumbnail_files(true);
    $withPdf = array();
    foreach ($CI->db->query("SELECT DISTINCT pub_id FROM ".AIGAION_DB_PREFIX."attachments")->result() as $row) {
        $withPdf[intval($row->pub_id)] = true;
    }
    $copy = array();
    $make = array();
    $rows = $CI->db->query("SELECT pub_id, title, userfields, doi, url FROM ".AIGAION_DB_PREFIX."publication ORDER BY pub_id DESC")->result();
    $titles = array();
    foreach ($rows as $row) {
        $id = intval($row->pub_id);
        $titles[$id] = $row->title;
        $map = my_parse_pub_userfields($row);
        $url = isset($map['img_url']) ? trim($map['img_url']) : '';
        $own = isset($files[$id]) ? $files[$id] : array();
        if (trim((string) $row->doi) != '' || thumbnail_is_pdf_url($row->url)) {
            $withPdf[$id] = true;  // also a source of the page of the PDF
        }
        $chosen = thumbnail_choose($id, $url, $files);
        if ($chosen !== null && $chosen['kind'] == 'external') {
            $copy[] = array($id, $url);
        } else if ($chosen === null && isset($withPdf[$id]) && !isset($own[$id.'-pdf.fail'])) {
            $make[] = $id;
        }
    }
    $copied = 0;
    $made = 0;
    $failed = array();
    while ((count($copy) > 0 || count($make) > 0) && microtime(true) - $start < $seconds) {
        if (count($copy) > 0) {
            list($id, $url) = array_shift($copy);
            $result = thumbnail_copy_url($id, $url);
            if ($result === true) {
                $copied++;
                continue;
            }
            // Not found any more: the page of the PDF takes its place
            if (thumbnail_choose($id, $url) === null && isset($withPdf[$id])) {
                $make[] = $id;
            }
        } else {
            $id = array_shift($make);
            $publication = $CI->publication_db->getByID($id);
            $result = ($publication != null) ? thumbnail_generate($publication) : __('The publication could not be read.');
            if ($result === true) {
                $made++;
                continue;
            }
        }
        $failed[] = array($id, $result);
    }
    $link = function ($id) use ($titles) {
        return anchor('publications/show/'.$id, e(isset($titles[$id]) ? $titles[$id] : '#'.$id));
    };
    $html = "<tr><td colspan=2><p class='header1'>".__('Thumbnails of the image lists')."</p></td></tr>\n";
    $html .= "<tr><td>".sprintf(__('Images of img_url copied: %d. Thumbnails made from PDFs: %d.'), $copied, $made);
    foreach ($failed as $f) {
        $html .= "<br/>".$link($f[0]).': '.e($f[1]);
    }
    $remaining = count($copy) + count($make);
    if ($remaining > 0) {
        $html .= "<br/><b>".sprintf(__('%d publications are still to do.'), $remaining)."</b> "
               .anchor('site/maintenance/thumbnails', __('Continue')).' &middot; '
               .($auto ? anchor('site/maintenance', __('Stop'))
                       : anchor('site/maintenance/thumbnailsauto', __('Continue until done')));
        if ($auto) {
            // The next part, after a moment to read this one
            $html .= "<script>setTimeout(function () { location.href = ".json_encode(site_url('site/maintenance/thumbnailsauto'))."; }, 1500);</script>";
        }
    }
    $html .= "</td><td><b>".($remaining > 0 ? __('Partial') : __('OK'))."</b></td></tr>\n";

    $dead = array();
    $files = thumbnail_files(true);
    foreach ($files as $id => $names) {
        foreach (array_keys($names) as $name) {
            if (substr($name, -5) == '.dead') {
                $dead[] = $link($id).': '.e(trim(@file_get_contents(thumbnail_dir().'/'.$name)));
            }
        }
    }
    $html .= "<tr><td>".__('img_url addresses not found any more (the lists show the page of the PDF, or the default icon):');
    $html .= (count($dead) > 0) ? "<br/>".implode("<br/>\n", $dead) : ' '.__('none');
    $html .= "</td><td><b>".(count($dead) > 0 ? __('Check') : __('OK'))."</b></td></tr>\n";
    $fails = 0;
    foreach ($files as $id => $names) {
        $fails += isset($names[$id.'-pdf.fail']) ? 1 : 0;
    }
    if ($fails > 0) {
        $html .= "<tr><td>".sprintf(__('%d publications have an attachment that gave no thumbnail.'), $fails).' '
               .anchor('site/maintenance/thumbnailsretry', __('Try them again'))."</td><td></td></tr>\n";
    }
    return $html;
}
