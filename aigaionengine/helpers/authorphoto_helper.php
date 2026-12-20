<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Photos of authors, shown in their profile and in research groups.
| -------------------------------------------------------------------
|  One square JPEG per author, AIGAION_ATTACHMENT_DIR/authorphotos/<author_id>.jpg,
|  served by export/authorphoto. Without a photo, the initials are shown.
|  Logos of research groups, the same way: grouplogos/<group_id>.jpg, served by
|  export/grouplogo, with white bands that make them square.
*/

define('AUTHORPHOTO_SIZE', 256);

function authorphoto_dir()
{
    $dir = AIGAION_ATTACHMENT_DIR.'/authorphotos';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

/** The photos, as author_id => modification time. Read once per request. */
function authorphoto_files($reload = false)
{
    static $files = null;
    if ($files === null || $reload) {
        $files = array();
        $dir = AIGAION_ATTACHMENT_DIR.'/authorphotos';
        foreach (is_dir($dir) ? scandir($dir) : array() as $name) {
            if (preg_match('/^([0-9]+)\.jpg$/', $name, $m)) {
                $files[intval($m[1])] = filemtime($dir.'/'.$name);
            }
        }
    }
    return $files;
}

/** The address of the photo of an author, or ''. */
function authorphoto_src($author_id)
{
    $files = authorphoto_files();
    if (!isset($files[intval($author_id)])) {
        return '';
    }
    return site_url('export/authorphoto/'.intval($author_id).'/'.$files[intval($author_id)]);
}

/** The photo of an author, or a circle with the initials. */
function author_avatar($author, $class = '')
{
    $CI = &get_instance();
    $CI->load->helper('utf8');
    $src = authorphoto_src($author->author_id);
    $class = trim('avatar '.$class);
    if ($src != '') {
        return "<img class='".$class."' src='".e($src)."' alt='' loading='lazy' />";
    }
    $initials = utf8_strtoupper(utf8_substr(trim($author->firstname), 0, 1).utf8_substr(trim($author->surname), 0, 1));
    return "<span class='".$class."' aria-hidden='true'>".e($initials)."</span>";
}

/** Stores an image (its bytes) as the photo of an author: the centered square, a bit above the middle
    where faces usually are. Returns true or a message. */
function authorphoto_save($author_id, $data)
{
    $result = authorphoto_store($data, authorphoto_dir().'/'.intval($author_id).'.jpg', false);
    authorphoto_files(true);
    return $result;
}

/** Writes an image (its bytes) as a square JPEG to $dest: its centered square, or ($pad) all of it with
    white bands. Returns true or a message. */
function authorphoto_store($data, $dest, $pad)
{
    $CI = &get_instance();
    $CI->load->helper('thumbnail');
    if (strlen($data) > THUMBNAIL_MAX_IMAGE) {
        return __('The image is too large.');
    }
    $info = @getimagesizefromstring($data);
    if ($info === false || $info[0] < 16 || $info[1] < 16 || $info[0] * $info[1] > 40000000) {
        return __('This is not an image.');
    }
    $image = @imagecreatefromstring($data);
    if ($image === false) {
        return __('This is not an image.');
    }
    $w = imagesx($image);
    $h = imagesy($image);
    if ($pad) {
        $size = min(AUTHORPHOTO_SIZE, max($w, $h));
        $scale = $size / max($w, $h);
        $dw = max(1, intval(round($w * $scale)));
        $dh = max(1, intval(round($h * $scale)));
        $photo = imagecreatetruecolor($size, $size);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
        imagecopyresampled($photo, $image, intval(($size - $dw) / 2), intval(($size - $dh) / 2), 0, 0, $dw, $dh, $w, $h);
    } else {
        $side = min($w, $h);
        $x = intval(($w - $side) / 2);
        $y = ($h > $w) ? intval(($h - $side) / 4) : 0;
        $size = min(AUTHORPHOTO_SIZE, $side);
        $photo = imagecreatetruecolor($size, $size);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
        imagecopyresampled($photo, $image, 0, 0, $x, $y, $size, $size, $side, $side);
    }
    if (!is_dir(dirname($dest))) {
        @mkdir(dirname($dest), 0775, true);
    }
    $tmp = $dest.'.tmp';
    $ok = imagejpeg($photo, $tmp, 88) && rename($tmp, $dest);
    if (!$ok) {
        @unlink($tmp);
        return __('The photo could not be written.');
    }
    pagecache_data_changed();
    return true;
}

/** Downloads an image and stores it as the photo of an author. Returns true or a message. */
function authorphoto_from_url($author_id, $url)
{
    return authorphoto_fetch($url, function ($data) use ($author_id) {
        return authorphoto_save($author_id, $data);
    });
}

/** Downloads an image and passes its bytes to $store. Returns what that returns, or a message. */
function authorphoto_fetch($url, $store)
{
    $CI = &get_instance();
    $CI->load->helper('thumbnail');
    $download = thumbnail_download(trim($url), THUMBNAIL_MAX_IMAGE, 15);
    if (!is_array($download)) {
        return $download;
    }
    $data = file_get_contents($download['file']);
    @unlink($download['file']);
    if ($download['status'] >= 400) {
        return sprintf(__('It could not be downloaded: %s'), 'HTTP '.$download['status']);
    }
    return $store($data);
}

function grouplogo_file($group_id)
{
    return AIGAION_ATTACHMENT_DIR.'/grouplogos/'.intval($group_id).'.jpg';
}

/** The address of the logo of a research group, or ''. */
function grouplogo_src($group_id)
{
    $file = grouplogo_file($group_id);
    return is_file($file) ? site_url('export/grouplogo/'.intval($group_id).'/'.filemtime($file)) : '';
}

/** Stores an image (its bytes) as the logo of a group. Returns true or a message. */
function grouplogo_save($group_id, $data)
{
    return authorphoto_store($data, grouplogo_file($group_id), true);
}

function grouplogo_from_url($group_id, $url)
{
    return authorphoto_fetch($url, function ($data) use ($group_id) {
        return grouplogo_save($group_id, $data);
    });
}

function grouplogo_remove($group_id)
{
    @unlink(grouplogo_file($group_id));
    pagecache_data_changed();
}

function authorphoto_remove($author_id)
{
    @unlink(authorphoto_dir().'/'.intval($author_id).'.jpg');
    authorphoto_files(true);
    pagecache_data_changed();
}

/** After merging author $from into $to: $to keeps its own photo, or takes the one of $from. */
function authorphoto_merged($from, $to)
{
    $dir = authorphoto_dir();
    if (is_file($dir.'/'.intval($from).'.jpg')) {
        if (!is_file($dir.'/'.intval($to).'.jpg')) {
            @rename($dir.'/'.intval($from).'.jpg', $dir.'/'.intval($to).'.jpg');
        } else {
            @unlink($dir.'/'.intval($from).'.jpg');
        }
    }
    authorphoto_files(true);
}
