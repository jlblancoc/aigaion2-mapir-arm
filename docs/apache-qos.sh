#!/bin/sh
# Per-address limits with mod_qos for Aigaion on ingmec.ual.es (docs/server-hardening.md, section 1).
#
#   sudo sh /home/ingmec/aigaion2/docs/apache-qos.sh
#
# Counts only the pages the app builds (/aigaion2/index.php/..., and /aigaion/ after the rename): not the
# images it serves (thumbnails, photos, logos), not static files, and not the university's network
# (150.214.x.x: shared addresses, and this server itself). For any other address:
#   - at most CONCURRENT of them at once: one address cannot take all of the app's PHP workers (12), and
#     a browser, which opens up to 6 connections per host with HTTP/1.1, never reaches the limit;
#   - more than PER_MINUTE of them within a minute block the address for the rest of that minute, for the
#     whole server (mod_qos blocks addresses, not paths).
# Refused requests get 429 (Too Many Requests) instead of 500, also those of the limits that
# mods-enabled/qos.conf already sets.
# Adds and enables /etc/apache2/conf-available/aigaion-qos.conf, then restarts Apache (mod_qos needs a full
# restart for new client rules: a second or two without service, for every site of the server). Checks the
# configuration before and the site after, and undoes everything if either fails. Running it again replaces
# the file (to change the numbers below). Undo by hand: a2disconf aigaion-qos, and restart Apache.
set -eu

CONCURRENT=6
PER_MINUTE=240

CONF=/etc/apache2/conf-available/aigaion-qos.conf
SITE=https://ingmec.ual.es/aigaion2

if [ "$(id -u)" != 0 ]; then
    echo "Run it with sudo."
    exit 1
fi
if ! apache2ctl -M 2>/dev/null | grep -q qos_module; then
    echo "mod_qos is not loaded (a2enmod qos)."
    exit 1
fi

undo() {
    echo "$1: undoing the changes."
    a2disconf -q aigaion-qos 2>/dev/null || true
    rm -f "$CONF"
    apache2ctl configtest && systemctl restart apache2
    exit 1
}

cat > "$CONF" <<'EOF'
# Per-address limits for Aigaion (docs/apache-qos.sh in its repository, which writes this file)
<IfModule qos_module>
    QS_ErrorResponseCode 429
    # The pages the app builds, but not the images it serves
    SetEnvIf Request_URI "^/aigaion2?/(index\.php/(?!export/(thumbnail|authorphoto|grouplogo)/)|mapir_pub_export\.php|jafmaexport\.php)" QS_EventRequest=1 QS_Limit=1
    # The university's network shares addresses (NAT), and includes this server
    SetEnvIf Remote_Addr "^150\.214\." !QS_EventRequest !QS_Limit
    QS_ClientEventRequestLimit @CONCURRENT@
    QS_ClientEventLimitCount @PER_MINUTE@ 60
</IfModule>
EOF
sed -i -e "s/@CONCURRENT@/$CONCURRENT/" -e "s/@PER_MINUTE@/$PER_MINUTE/" "$CONF"
a2enconf -q aigaion-qos

apache2ctl configtest || undo "The configuration check failed"
systemctl restart apache2
sleep 3

# The site must keep working (this server is not limited, so this checks that nothing broke)
JAR=$(mktemp)
failed=""
for path in index.php/topics \
            "index.php/export/byauthor/5/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_image_list/type/none" \
            "index.php/export/summary/group/1/all/none/default" webcontent/themes/default/css/styling.css; do
    code=$(curl -s -o /dev/null -L -c "$JAR" -b "$JAR" -m 60 -w '%{http_code}' "$SITE/$path" || true)
    echo "$code $path"
    [ "$code" = 200 ] || failed="$failed $path"
done
rm -f "$JAR"
if [ -n "$failed" ]; then
    undo "Unexpected answers for:$failed"
fi
echo "Done: $CONCURRENT at once and $PER_MINUTE per minute per address."
