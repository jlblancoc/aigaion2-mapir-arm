#!/bin/sh
# Apache "defense in depth" for Aigaion on ingmec.ual.es (docs/server-hardening.md, section 4).
#
#   sudo sh /home/ingmec/aigaion2/docs/apache-hardening.sh
#
# - Adds /etc/apache2/conf-available/aigaion-hardening.conf and enables it: denies .git, tests/, dev/,
#   docs/, the engine folders, the attachments (the app serves them, checking the access rights) and the
#   sample config, and turns off folder listings for the app. The
#   checkout's .htaccess does the same, but only while the site allows "AllowOverride All".
# - In security.conf: ServerTokens Prod and ServerSignature Off (no Apache/OS version in headers and error
#   pages). This affects the whole server.
# Checks the configuration before reloading Apache, checks the site afterwards, and puts everything back if
# either fails. Undo by hand: a2disconf aigaion-hardening, restore security.conf from its .bak copy, reload.
set -eu

NEW=/etc/apache2/conf-available/aigaion-hardening.conf
SEC=/etc/apache2/conf-available/security.conf
SITE=https://ingmec.ual.es/aigaion2
STAMP=$(date +%Y%m%d-%H%M%S)

if [ "$(id -u)" != 0 ]; then
    echo "Run it with sudo."
    exit 1
fi

cp -p "$SEC" "$SEC.bak-$STAMP"
echo "Backup: $SEC.bak-$STAMP"

undo() {
    echo "$1: undoing the changes."
    a2disconf -q aigaion-hardening 2>/dev/null || true
    rm -f "$NEW"
    cp -p "$SEC.bak-$STAMP" "$SEC"
    apache2ctl configtest && systemctl reload apache2
    exit 1
}

cat > "$NEW" <<'EOF'
# Defense in depth for Aigaion (docs/server-hardening.md in its repository): what the checkout's .htaccess
# hides is denied here too, so that it does not depend on AllowOverride. Covers /aigaion2/ and /aigaion/.
<LocationMatch "^/aigaion2?/((aigaionengine|codeigniter|tests|dev|docs|nbproject|attachments)(/|$)|\.git|(sample_index\.php|index\.php\.templ)$)">
    Require all denied
</LocationMatch>
<Directory /var/www/aigaion2>
    Options -Indexes
</Directory>
EOF
a2enconf -q aigaion-hardening

sed -i -e 's/^ServerTokens .*/ServerTokens Prod/' -e 's/^ServerSignature .*/ServerSignature Off/' "$SEC"

apache2ctl configtest || undo "The configuration check failed"
systemctl reload apache2
sleep 2

# The site must keep working; what is not part of it must be refused
JAR=$(mktemp)
status() {
    curl -s -o /dev/null -L -c "$JAR" -b "$JAR" -m 60 -w '%{http_code}' "$SITE/$1" || true
}
failed=""
for path in index.php/topics \
            "index.php/export/byauthor/5/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_image_list/type/none" \
            webcontent/themes/default/css/styling.css export_css/default_pub_icon.png; do
    code=$(status "$path")
    echo "$code $path"
    [ "$code" = 200 ] || failed="$failed $path"
done
for path in .git/HEAD tests/run_unit.php dev/compose.yaml docs/server-hardening.md \
            aigaionengine/config/database.php sample_index.php export_css/ attachments/index.html; do
    code=$(status "$path")
    echo "$code $path"
    case "$code" in
        403|404) ;;
        *) failed="$failed $path" ;;
    esac
done
rm -f "$JAR"
if [ -n "$failed" ]; then
    undo "Unexpected answers for:$failed"
fi
echo "Server header: $(curl -sI "$SITE/" | grep -i '^server:' | tr -d '\r')"
echo "Done."
