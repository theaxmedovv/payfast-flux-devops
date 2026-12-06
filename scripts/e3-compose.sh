#!/usr/bin/env bash
# E3 (Compose): baza uzilishi. db to'xtatiladi, /health va API javoblari, konteynerlar holati,
# so'ng db qaytariladi va /health 200 ga qaytgan vaqt o'lchanadi.
#
# Muhit o'zgaruvchilari: API_TOKEN (majburiy), URL (standart http://localhost:8080).
set -u

URL="${URL:-http://localhost:8080}"
: "${API_TOKEN:?API_TOKEN kerak}"

show() { # show <yo'l> [token]
    if [ "${2:-}" = "token" ]; then
        curl -s -m 10 -w '\n[HTTP %{http_code}]\n' -H "Authorization: Bearer ${API_TOKEN}" "${URL}$1"
    else
        curl -s -m 10 -w '\n[HTTP %{http_code}]\n' "${URL}$1"
    fi
}

echo "== db to'xtatiladi"
docker compose stop db
sleep 2
echo "-- /health";               show /health
echo "-- /health/live";          show /health/live
echo "-- /api/v1/books";         show /api/v1/books token
echo "-- docker compose ps";     docker compose ps --format '{{.Service}} {{.Status}}'

echo "== db qaytariladi"
start="${EPOCHREALTIME}"
docker compose start db >/dev/null
until [ "$(curl -s -m 2 -o /dev/null -w '%{http_code}' "${URL}/health")" = "200" ]; do
    sleep 1
    if [ $(( ${EPOCHREALTIME%.*} - ${start%.*} )) -gt 120 ]; then echo "120 soniyada tiklanmadi"; exit 1; fi
done
awk -v s="$start" -v e="${EPOCHREALTIME}" 'BEGIN { printf "tiklanish: %.1f soniya (docker compose start db dan /health 200 gacha)\n", e - s }'
echo "-- /api/v1/books (tiklangach)"; show /api/v1/books token | tail -1
