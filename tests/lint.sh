#!/bin/sh
# Lints every PHP file of the repository with the php on PATH. Any output
# from `php -l` other than "No syntax errors" fails, deprecations included.
# Without a local PHP: docker run --rm -v "$PWD":/app -w /app php:8.4-cli sh tests/lint.sh
cd "$(dirname "$0")/.." || exit 1

out=$(find . -path ./.git -prune -o -name '*.php' -print0 \
    | xargs -0 -n 50 -P 4 sh -c 'for f; do php -l "$f" 2>&1 | grep -v "^No syntax errors"; done' _)

if [ -n "$(printf '%s' "$out" | tr -d '[:space:]')" ]; then
    printf '%s\n' "$out"
    exit 1
fi
echo "lint: no problems with PHP $(php -r 'echo PHP_VERSION;')"
