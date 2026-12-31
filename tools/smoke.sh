#!/usr/bin/env bash
# Checks what only Apache can show: .htaccess, headers and hidden files. Expects the container from docker/compose.yml.
set -u
base=http://127.0.0.1:8113
failed=0

# expect <name> <pattern> <curl arguments>: the pattern must match the status line or a header.
expect() {
  local name=$1 pattern=$2 headers
  shift 2
  headers=$(curl -s --path-as-is -i "$@" | tr -d '\r' | sed '/^$/q')
  if grep -qiE "$pattern" <<<"$headers"; then
    echo "ok   $name"
  else
    echo "FAIL $name"
    echo "$headers"
    failed=1
  fi
}

# An earlier run may have used up the limit of this minute.
wait=$(curl -s -i "$base/" | tr -d '\r' | sed -n 's/^retry-after: //Ip')
[ -z "$wait" ] || sleep "$wait"

expect 'answers with JSON' '^content-type: application/json' "$base/?symbols=USD"
expect 'index.php still works' '^HTTP/1.1 200' "$base/index.php"
expect 'invalid date' '^HTTP/1.1 400' "$base/?date=x"
expect 'only reads' '^HTTP/1.1 405' -X POST "$base/"
expect 'content security policy' "^content-security-policy: default-src 'none'" "$base/"
expect 'redirects to HTTPS' '^location: https://rates.example.org/\?symbols=USD' -H 'Host: rates.example.org' "$base/?symbols=USD"
expect 'HSTS with HTTPS' '^strict-transport-security: max-age=31536000' -H 'X-Forwarded-Proto: https' "$base/"
expect 'hides .user.ini' '^HTTP/1.1 404' "$base/.user.ini"
expect 'hides data' '^HTTP/1.1 (400|404)' "$base/../data/"
expect 'hides source' '^HTTP/1.1 (400|404)' "$base/../src/autoload.php"
expect 'has no update by URL' '^HTTP/1.1 404' "$base/rates.php"

headers=$(curl -s -i "$base/" | tr -d '\r' | sed '/^$/q')
etag=$(sed -n 's/^etag: //Ip' <<<"$headers")
expect 'unchanged answer' '^HTTP/1.1 304' -H "If-None-Match: $etag" "$base/"
if grep -qiE '^(x-powered-by|server: .*[0-9])' <<<"$headers"; then
  echo 'FAIL hides the PHP version'
  failed=1
else
  echo 'ok   hides the PHP version'
fi
# Two minutes' worth of requests, because the minute may change in between.
seq 121 | xargs -P 8 -I{} curl -s -o /dev/null "$base/?symbols=USD"
expect 'limits requests' '^retry-after: [0-9]+' "$base/"
exit $failed
