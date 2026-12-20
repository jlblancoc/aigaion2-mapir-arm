#!/bin/sh
# Golden tests: fetches each URL of tests/golden/urls.txt from the local stack
# (as the anonymous guest, like the embedded pages), normalizes what changes
# between runs, and compares with the stored copy in tests/golden/expected/.
# Also fails on PHP errors in the pages or in the web container's log.
#
# Needs the stack started from dev/db (see AGENTS.md):
#   docker compose -f dev/compose.yaml up -d --build --wait --force-recreate
# Usage:
#   tests/golden.sh            compare
#   tests/golden.sh --update   store the current output as the expected one
cd "$(dirname "$0")/.." || exit 1

root="http://localhost:${AIGAION_DEV_PORT:-8088}/aigaion2/"
dir=tests/golden
update=0
if [ "$1" = "--update" ]; then
    update=1
fi
mkdir -p "$dir/expected"
jar=$(mktemp)
out=$(mktemp)
trap 'rm -f "$jar" "$out"' EXIT
since=$(date -u +%Y-%m-%dT%H:%M:%SZ)

# Anonymous login, and the one-time welcome messages, before the pages under test
curl -s -o /dev/null -L -c "$jar" -b "$jar" "${root}index.php"

normalize() {
    sed -E \
        -e "s#${root}#{ROOT}/#g" \
        -e 's/^%[A-Z][a-z]+day [0-9]+ [A-Z][a-z]+ [0-9]{4} [0-9:]+ [AP]M\r?$/%{EXPORT DATE}/' \
        -e 's/processing time: [0-9.]+ seconds/processing time: {T} seconds/' \
        -e 's/\?v=[0-9]+/?v={MTIME}/g'
}

failed=0
count=0
while read -r name path; do
    case "$name" in
        ''|'#'*) continue ;;
    esac
    count=$((count + 1))
    status=$(curl -s -L -c "$jar" -b "$jar" -o "$out.raw" -w '%{http_code}' "$root$path")
    { normalize < "$out.raw"; printf '\n[HTTP %s]\n' "$status"; } > "$out"
    rm -f "$out.raw"
    if grep -q 'A PHP Error was encountered' "$out"; then
        echo "FAIL  $name: PHP error in the page"
        failed=$((failed + 1))
    fi
    if [ $update = 1 ]; then
        cp "$out" "$dir/expected/$name.html"
    elif ! diff -u "$dir/expected/$name.html" "$out" > "$out.diff" 2>&1; then
        echo "FAIL  $name: differs from $dir/expected/$name.html"
        head -40 "$out.diff" | sed 's/^/      /'
        failed=$((failed + 1))
    fi
    rm -f "$out.diff"
done < "$dir/urls.txt"

errors=$(docker compose -f dev/compose.yaml logs --since "$since" web 2>&1 | grep -E 'PHP (Warning|Notice|Fatal error|Parse error)')
if [ -n "$errors" ]; then
    echo "FAIL  PHP errors in the web container log:"
    echo "$errors" | head -20 | sed 's/^/      /'
    failed=$((failed + 1))
fi

if [ $update = 1 ]; then
    echo "golden: stored $count pages in $dir/expected/"
fi
echo "golden: $count pages, $failed failures"
[ $failed = 0 ]
