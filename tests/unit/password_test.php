<?php
// helpers/password_helper.php: password hashes and "remember me" cookie values

require_once APPPATH.'helpers/password_helper.php';

$legacy = md5('secret');
check_same(true, aigaion_password_verify('secret', $legacy), 'an old MD5 hash is still accepted');
check_same(true, aigaion_password_verify('secret', strtoupper($legacy)), 'in either case');
check_same(false, aigaion_password_verify('Secret', $legacy), 'but only with the right password');
check_same(true, aigaion_password_needs_rehash($legacy), 'and it is replaced at the next login');

$modern = aigaion_password_hash('secret');
check_same(true, aigaion_password_verify('secret', $modern), 'a new hash is accepted');
check_same(false, aigaion_password_verify('secret ', $modern), 'only with the right password');
check_same(false, aigaion_password_needs_rehash($modern), 'and is kept');
check_same(false, $modern === aigaion_password_hash('secret'), 'hashes are salted');
check_same(false, aigaion_password_verify('', ''), 'an empty stored password accepts nothing');
check_same(false, aigaion_password_verify('', 'not a hash'), 'nor does a value that is no hash');

$key = 'test key';
$now = 1800000000;
$cookie = aigaion_remember_value(7, $now + 3600, $modern, $key);
check_same(7, aigaion_remember_user_id($cookie), 'a remember cookie names its user');
check_same(true, aigaion_remember_valid($cookie, $modern, $key, $now), 'and is valid until it expires');
check_same(false, aigaion_remember_valid($cookie, $modern, $key, $now + 3601), 'but not after');
check_same(false, aigaion_remember_valid($cookie, aigaion_password_hash('other'), $key, $now),
    'a new password ends remembered logins');
check_same(false, aigaion_remember_valid($cookie, $modern, 'other key', $now), 'it is signed with the server key');
check_same(false, aigaion_remember_valid('8'.substr($cookie, 1), $modern, $key, $now), 'the user id cannot be changed');
$forged = substr($cookie, 0, -1).(substr($cookie, -1) === '0' ? '1' : '0');
check_same(false, aigaion_remember_valid($forged, $modern, $key, $now), 'nor the signature');
check_same(null, aigaion_remember_user_id('admin'), 'a malformed value names nobody');
