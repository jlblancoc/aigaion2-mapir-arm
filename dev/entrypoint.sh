#!/bin/sh
# The repository is mounted read-only at /src. It is served from /srv/aigaion
# through symlinks, so the container can have its own index.php (generated
# from index.php.templ) without touching the checkout. OpenAlex is replaced by
# a fixture file, so that tests do not depend on the network.
set -e

rm -rf /srv/aigaion
mkdir -p /srv/aigaion /var/lib/aigaion/attachments
for f in /src/*; do
    name=$(basename "$f")
    if [ "$name" != index.php ]; then
        ln -s "$f" "/srv/aigaion/$name"
    fi
done
# The rules of the checkout, as production reads them
ln -s /src/.htaccess /srv/aigaion/.htaccess
# What production also reads from the checkout, even when created after the start: git (its last pull
# renews the cached pages) and the HTML of the install (custom/)
ln -s /src/.git /srv/aigaion/.git
[ -L /srv/aigaion/custom ] || ln -s /src/custom /srv/aigaion/custom

sed -E \
    -e "s#define\('AIGAION_ROOT_URL', *'[^']*'\)#define('AIGAION_ROOT_URL', '${AIGAION_ROOT_URL}')#" \
    -e "s#define\('AIGAION_DB_HOST', *'[^']*'\)#define('AIGAION_DB_HOST', '${AIGAION_DB_HOST}')#" \
    -e "s#define\('AIGAION_DB_USER', *'[^']*'\)#define('AIGAION_DB_USER', '${AIGAION_DB_USER}')#" \
    -e "s#define\('AIGAION_DB_PWD', *'[^']*'\)#define('AIGAION_DB_PWD', '${AIGAION_DB_PWD}')#" \
    -e "s#define\('AIGAION_DB_NAME', *'[^']*'\)#define('AIGAION_DB_NAME', '${AIGAION_DB_NAME}')#" \
    -e "s#define\('AIGAION_WEBCONTENT_URL', *'[^']*'\)#define('AIGAION_WEBCONTENT_URL', '${AIGAION_ROOT_URL}webcontent/')#" \
    -e "s#define\('AIGAION_WEBCONTENT_DIR', *'[^']*'\)#define('AIGAION_WEBCONTENT_DIR', '/srv/aigaion/webcontent/')#" \
    -e "s#^//define\('AIGAION_ATTACHMENT_DIR', *'[^']*'\)#define('AIGAION_ATTACHMENT_DIR', '/var/lib/aigaion/attachments')#" \
    -e "/define\('AIGAION_ROOT_URL'/a define('AIGAION_OPENALEX_FIXTURES', '/src/tests/fixtures/openalex_works.json');" \
    /src/index.php.templ > /srv/aigaion/index.php

# Fail early if the template changed and a value was not replaced
if grep -qE "XXXX|ingmec|^//define\('AIGAION_ATTACHMENT_DIR'" /srv/aigaion/index.php; then
    echo "aigaion-entrypoint: index.php.templ no longer matches the expected defines" >&2
    exit 1
fi

chown -R www-data:www-data /var/lib/aigaion
exec docker-php-entrypoint "$@"
