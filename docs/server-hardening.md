# Server hardening (needs root)

Measures against overload and abuse that live in the server's configuration,
not in this repository. The app side (search limits, `.htaccess`, RSS and
form limits) is already in the code. Found on 2026-12-20: Apache 2.4 with
`mod_reqtimeout` and `mod_qos` already active (50 connections per IP,
minimum data rate), a PHP-FPM pool of 12 workers for the app, no per-IP
request limits and no `robots.txt`. The heaviest pages take 2-3 s, so about
four requests per second to them fill the pool.

Apply one at a time, reload, and check `error.log` (lines `mod_qos(0xx)`)
and the embedded lists of the group's web pages.

## 1. Per-IP limits on the expensive routes (mod_qos, already installed)

Global configuration (for instance `/etc/apache2/conf-available/qos-aigaion.conf`,
then `a2enconf qos-aigaion`). The pattern covers `/aigaion2/` and `/aigaion/`.

```apache
QS_ErrorResponseCode 429
SetEnvIf Request_URI "^/aigaion2?/index\.php/(export/(?!thumbnail|authorphoto|grouplogo)|search/|rss/|researchgroups/show|authors/show|topics/single|publications/showlist|login/)" QS_EventRequest=1 QS_Limit=1
# The university network shares a few addresses (NAT): leave it out
SetEnvIf Remote_Addr "^150\.214\." !QS_Limit !QS_EventRequest
# At most 4 such requests at once and 120 per minute per address
QS_ClientEventRequestLimit 4
QS_ClientEventLimitCount 120 60
# Exports and searches never take more than 8 of the 12 PHP workers
QS_LocRequestLimitMatch "^/aigaion2?/index\.php/(export|search|rss)/" 8
```

## 2. PHP-FPM pool of the app

```ini
; The OpenAlex import may take up to 300 s: keep this above it
request_terminate_timeout = 330s
request_slowlog_timeout = 10s
slowlog = /var/log/php8.4-fpm-aigaion-slow.log
```

## 3. robots.txt at the site root

The root is shared with other applications of the server: merge with
theirs if any.

```
User-agent: *
Crawl-delay: 10
Disallow: /aigaion2/index.php/export/all
Disallow: /aigaion2/index.php/export/author/
Disallow: /aigaion2/index.php/export/topic/
Disallow: /aigaion2/index.php/export/publication/
Disallow: /aigaion2/index.php/export/selected/
Disallow: /aigaion2/index.php/search/
Disallow: /aigaion2/index.php/login/
```

Repeat the lines with `/aigaion/` after the rename. Bots that ignore it are
what the limits of section 1 are for.

## 4. Apache, defense in depth

The checkout's `.htaccess` hides `.git`, `tests/`, `dev/` and `docs/` and
turns off folder listings, but only while the site allows `AllowOverride
All`. `docs/apache-hardening.sh` does the same in Apache's configuration,
which does not depend on that:

```sh
sudo sh /home/ingmec/aigaion2/docs/apache-hardening.sh
```

It adds and enables `/etc/apache2/conf-available/aigaion-hardening.conf`
(a `LocationMatch` that denies those paths, for `/aigaion2/` and `/aigaion/`,
and `Options -Indexes` for `/var/www/aigaion2`), and sets `ServerTokens Prod`
and `ServerSignature Off` in `security.conf`, after a backup. It checks the
configuration before reloading Apache and the site afterwards, and undoes
everything if either fails. To undo it later: `a2disconf aigaion-hardening`,
restore `security.conf` from its `.bak-*` copy, and reload Apache.

## 5. Optional

- MySQL: `max_execution_time = 30000` (milliseconds, SELECT only) in
  `mysqld.cnf`, so that no query of a visitor runs for minutes.
- fail2ban for `sshd`, and for addresses with many 429 answers in a row.
- Not worth it here: mod_security, mod_evasive or a CDN.
