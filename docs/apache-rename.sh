#!/bin/sh
# Moves Aigaion on ingmec.ual.es from /aigaion2/ to /aigaion/ (docs/server-hardening.md, section 5).
#
#   sudo sh /home/ingmec/aigaion2/docs/apache-rename.sh
#
# The folders stay as they are: /aigaion/ is an alias of /var/www/aigaion2, so the PHP-FPM pool and the
# options set for that folder apply to it as well, and every address under /aigaion2/ (embedded lists,
# links, bookmarks) answers with a permanent redirect (301) to the same address under /aigaion/.
#   - Adds and enables /etc/apache2/conf-available/aigaion-rename.conf.
#   - In index.php, AIGAION_ROOT_URL and AIGAION_WEBCONTENT_URL move to /aigaion/. A copy of the old file
#     is kept in /root (never in the web folder, as it holds the database password).
#   - Reloads PHP-FPM (its opcache keeps index.php) and Apache, without dropping requests.
# Checks the configuration before and the site after, and undoes everything if either fails.
# Users that ticked "remember me" log in once more: that cookie belongs to the old path.
set -eu

DIR=${AIGAION_DIR:-/var/www/aigaion2}
SITE=${AIGAION_SITE:-https://ingmec.ual.es}
CONF=/etc/apache2/conf-available/aigaion-rename.conf
INDEX=$DIR/index.php
BACKUP=/root/aigaion-index.php.$(date +%Y%m%d_%H%M%S)

if [ "$(id -u)" != 0 ]; then
    echo "Run it with sudo."
    exit 1
fi
if [ -e "$CONF" ]; then
    echo "$CONF already exists: nothing to do."
    exit 1
fi
if ! grep -qE "^define\('AIGAION_ROOT_URL', *'[^']*/aigaion2/'\)" "$INDEX"; then
    echo "AIGAION_ROOT_URL in $INDEX does not end in /aigaion2/: nothing changed."
    exit 1
fi

reload() {
    if systemctl is-active -q php8.4-fpm 2>/dev/null; then
        systemctl reload php8.4-fpm
    fi
    systemctl reload apache2
}

undo() {
    echo "$1: undoing the changes."
    cat "$BACKUP" > "$INDEX"
    a2disconf -q aigaion-rename 2>/dev/null || true
    rm -f "$CONF"
    apache2ctl configtest && reload
    exit 1
}

cp -p "$INDEX" "$BACKUP"
chmod 600 "$BACKUP"

cat > "$CONF" <<EOF
# Aigaion answers at /aigaion/ (docs/apache-rename.sh in its repository, which writes this file). The
# folder is still $DIR, so what is set for it applies here too.
RedirectMatch 301 "^/aigaion2(/.*)?\$" "/aigaion\$1"
AliasMatch "^/aigaion(/.*)?\$" "$DIR\$1"
EOF
a2enconf -q aigaion-rename
apache2ctl configtest || undo "The configuration check failed"

# Written over the same file, which keeps its owner and mode
sed -E "/^define\('AIGAION_(ROOT|WEBCONTENT)_URL'/s#/aigaion2/#/aigaion/#" "$BACKUP" > "$INDEX"
reload
sleep 2

JAR=$(mktemp)
failed=""
check() {  # expected answer, path, and for a redirect where it goes
    if [ "$1" = 301 ]; then
        got=$(curl -s -o /dev/null -m 60 -w '%{http_code} %{redirect_url}' "$SITE/$2" || true)
        want="301 $SITE/$3"
    else
        got=$(curl -s -o /dev/null -L -c "$JAR" -b "$JAR" -m 60 -w '%{http_code}' "$SITE/$2" || true)
        want=$1
    fi
    echo "$got $2"
    [ "$got" = "$want" ] || failed="$failed $2"
}
check 200 aigaion/index.php/topics
check 200 "aigaion/index.php/export/summary/author/5/all/none/default"
check 200 aigaion/webcontent/themes/default/css/styling.css
check 403 aigaion/aigaionengine/config/database.php
check 301 "aigaion2/index.php/export/summary/author/5/all/none/default" \
          "aigaion/index.php/export/summary/author/5/all/none/default"
check 301 "aigaion2/mapir_pub_export.php?mode=bygroup&id=1" "aigaion/mapir_pub_export.php?mode=bygroup&id=1"
check 301 aigaion2 aigaion
# The pages must link to the new address
if ! curl -s -L -c "$JAR" -b "$JAR" -m 60 "$SITE/aigaion/index.php/topics" | grep -q "$SITE/aigaion/webcontent/"; then
    failed="$failed (links of the pages)"
fi
rm -f "$JAR"
if [ -n "$failed" ]; then
    undo "Unexpected answers for:$failed"
fi
echo "Done: Aigaion is at $SITE/aigaion/, and $SITE/aigaion2/ redirects there. Old index.php: $BACKUP"
