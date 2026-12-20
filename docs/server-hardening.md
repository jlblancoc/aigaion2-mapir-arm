# Server hardening (needs root)

Measures against overload and abuse that live in the server's configuration,
not in this repository. The app side (search limits, `.htaccess`, RSS and
form limits) is already in the code. Found on 2026-12-20: Apache 2.4 with
`mod_reqtimeout` and `mod_qos` already active (50 connections per IP,
minimum data rate), a PHP-FPM pool of 12 workers for the app, no per-IP
request limits and no `robots.txt`. The heaviest pages take 2-3 s, so about
four requests per second to them fill the pool.

Apply one at a time, reload, and check `error.log` (lines `mod_qos(0xx)`)
and the embedded lists of the group's web pages. Applied on ingmec on
2026-12-20: sections 1 to 5, with `robots.txt` for both paths.

## 1. Per-IP limits (mod_qos, already installed)

```sh
sudo sh /home/ingmec/aigaion2/docs/apache-qos.sh
```

It adds and enables `/etc/apache2/conf-available/aigaion-qos.conf` and
restarts Apache (mod_qos needs a full restart for new client rules: a
second or two without service for every site of the server). It counts
only the pages the app builds, not the images it serves nor static files,
and leaves out the university's network (150.214.x.x). For any other
address: at most 6 such requests at once (one address cannot take all 12
PHP workers, and a browser never opens more than 6 connections to a host),
and more than 240 within a minute block the address for the rest of that
minute, for the whole server. Refused requests get 429. The numbers are at
the top of the script.

Tested with mod_qos in the dev stack: the concurrency limit, the block and
the exemption work. `QS_ClientEventPerSecLimit` (slowing down instead of
refusing) had no effect there, so the script does not use it.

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
Disallow: /aigaion/index.php/export/all
Disallow: /aigaion/index.php/export/author/
Disallow: /aigaion/index.php/export/topic/
Disallow: /aigaion/index.php/export/publication/
Disallow: /aigaion/index.php/export/selected/
Disallow: /aigaion/index.php/search/
Disallow: /aigaion/index.php/login/
```

Bots that ignore it are what the limits of section 1 are for.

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

## 5. Moving to /aigaion/

`docs/apache-rename.sh` makes the site answer at `/aigaion/`, and every
address under `/aigaion2/` (embedded lists, links) redirect there with a 301:

```sh
sudo sh /home/ingmec/aigaion2/docs/apache-rename.sh
```

The folders stay as they are: `/aigaion/` is an alias of `/var/www/aigaion2`,
so the PHP-FPM pool and the rules of sections 2 and 4 keep applying. It adds
and enables `/etc/apache2/conf-available/aigaion-rename.conf`, moves
`AIGAION_ROOT_URL` and `AIGAION_WEBCONTENT_URL` in `index.php` to `/aigaion/`
(the old file is kept in `/root`), reloads PHP-FPM and Apache, checks the
site and the redirects, and undoes everything if something fails. To undo it
later: `a2disconf aigaion-rename`, copy the old `index.php` back over the
current one, and reload both.

## 6. Optional

- MySQL: `max_execution_time = 30000` (milliseconds, SELECT only) in
  `mysqld.cnf`, so that no query of a visitor runs for minutes.
- fail2ban for `sshd`, and for addresses with many 429 answers in a row.
- Not worth it here: mod_security, mod_evasive or a CDN.
