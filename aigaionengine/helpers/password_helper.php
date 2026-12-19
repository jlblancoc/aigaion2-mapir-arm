<?php  if (!defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
|  Passwords and login cookies.
| -------------------------------------------------------------------
|  Passwords are stored with password_hash(). Accounts from before hold an
|  unsalted MD5 of the password: it is still accepted, and replaced by a
|  password_hash() at the next login.
|
|  The "remember me" cookie holds the user id, an expiry time and a signature
|  made with a server-side key. The signature also covers the stored password
|  hash, so changing the password ends every remembered login.
*/

function aigaion_password_hash($password)
{
    return password_hash($password, PASSWORD_DEFAULT);
}

function aigaion_password_is_legacy($stored)
{
    return strlen((string) $stored) == 32 && ctype_xdigit((string) $stored);
}

function aigaion_password_verify($password, $stored)
{
    $stored = (string) $stored;
    if (aigaion_password_is_legacy($stored)) {
        return hash_equals(strtolower($stored), md5((string) $password));
    }
    return $stored !== '' && password_verify((string) $password, $stored);
}

function aigaion_password_needs_rehash($stored)
{
    return aigaion_password_is_legacy($stored) || password_needs_rehash((string) $stored, PASSWORD_DEFAULT);
}

/** Value of the "remember me" cookie for a user, valid until $expires (a Unix time). */
function aigaion_remember_value($user_id, $expires, $stored, $key)
{
    $data = intval($user_id).'.'.intval($expires);
    return $data.'.'.hash_hmac('sha256', $data.'.'.$stored, $key);
}

/** The user id that a "remember me" cookie claims, before checking it; null if malformed. */
function aigaion_remember_user_id($value)
{
    if (!preg_match('/^(\d+)\.(\d+)\.[0-9a-f]{64}$/', (string) $value, $m)) {
        return null;
    }
    return intval($m[1]);
}

/** Whether a "remember me" cookie is unexpired and was signed for this user and password. */
function aigaion_remember_valid($value, $stored, $key, $now)
{
    if (!preg_match('/^(\d+)\.(\d+)\.[0-9a-f]{64}$/', (string) $value, $m) || intval($m[2]) < $now) {
        return false;
    }
    return hash_equals(aigaion_remember_value($m[1], $m[2], $stored, $key), (string) $value);
}

/** Key that signs login cookies, derived from settings that only the server knows. */
function aigaion_cookie_key()
{
    return hash('sha256', 'aigaion login cookie|'.AIGAION_SITEID.'|'.AIGAION_DB_NAME.'|'.AIGAION_DB_PWD);
}

function aigaion_remember_cookie_name()
{
    return AIGAION_SITEID.'_remember';
}

/** Sets a cookie for this site only, not readable by scripts, and only over HTTPS when the site uses it. */
function aigaion_setcookie($name, $value, $expires)
{
    $path = parse_url(AIGAION_ROOT_URL, PHP_URL_PATH);
    setcookie($name, $value, array('expires' => $expires, 'path' => $path ? $path : '/',
        'secure' => strncasecmp(AIGAION_ROOT_URL, 'https://', 8) == 0, 'httponly' => true, 'samesite' => 'Lax'));
}
?>
