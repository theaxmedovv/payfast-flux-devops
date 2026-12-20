#!/usr/bin/env bash
# Mikroservislar smoke testi (k8s, namespace library-ms): gateway orqali to'liq berish/qaytarish oqimi.
# CI'da va lokal kind'da ishlatiladi. Talab: kubectl klasterga ulangan, library-secrets yaratilgan.
set -euo pipefail

NS="${NS:-library-ms}"
PORT="${PORT:-8082}"
base="http://localhost:$PORT"

kubectl -n "$NS" port-forward svc/gateway "$PORT:80" >/dev/null &
pf=$!
trap 'kill $pf 2>/dev/null || true' EXIT
sleep 3

token="$(kubectl -n "$NS" get secret library-secrets -o jsonpath='{.data.API_TOKEN}' | base64 -d)"
auth="Authorization: Bearer $token"
json='Content-Type: application/json'

status() { # status <kutilgan kod> <curl argumentlari...>
    local expected="$1"; shift
    local code
    code="$(curl -s -o /tmp/smoke.json -w '%{http_code}' "$@")"
    if [ "$code" != "$expected" ]; then
        echo "XATO: kutilgan $expected, olingan $code: $*"; cat /tmp/smoke.json; echo; exit 1
    fi
}
field() { sed -n "s/.*\"$1\":\([0-9]*\).*/\1/p" /tmp/smoke.json | head -1; }

status 200 "$base/health"
status 200 "$base/health/books"
status 200 "$base/health/members"
status 401 "$base/api/v1/books"
status 404 -H "$auth" "$base/api/v1/internal/books/1"
status 404 -H "$auth" "$base/api/v1/internal/members/1"
status 401 "$base/api/v1/members"
echo "ok   health, token va ichki endpoint yopiq"

isbn="97800$(date +%s | tail -c 9)"
status 201 -H "$auth" -H "$json" -d "{\"isbn\":\"$isbn\",\"title\":\"Smoke\",\"author\":\"CI\",\"total_copies\":1}" "$base/api/v1/books"
book="$(field id)"
status 201 -H "$auth" -H "$json" -d "{\"full_name\":\"Smoke\",\"email\":\"smoke$(date +%s)@example.com\"}" "$base/api/v1/members"
member="$(field id)"
status 201 -H "$auth" -H "$json" -d "{\"book_id\":$book,\"member_id\":$member}" "$base/api/v1/loans"
loan="$(field id)"
status 200 -H "$auth" "$base/api/v1/books/$book"
test "$(field available_copies)" = "0"
# a'zo servisi aktiv berilmalar sonini loans servisidan oladi; a'zoning berilmalari gateway orqali loans'ga boradi.
status 200 -H "$auth" "$base/api/v1/members/$member"
test "$(field active_loans_count)" = "1"
status 200 -H "$auth" "$base/api/v1/members/$member/loans"
status 409 -X DELETE -H "$auth" "$base/api/v1/members/$member"
status 200 -X PATCH -H "$auth" -H "$json" -d '{"status":"blocked"}' "$base/api/v1/members/$member"
status 409 -H "$auth" -H "$json" -d "{\"book_id\":$book,\"member_id\":$member}" "$base/api/v1/loans"
status 200 -X PATCH -H "$auth" -H "$json" -d '{"status":"active"}' "$base/api/v1/members/$member"
status 409 -X DELETE -H "$auth" "$base/api/v1/books/$book"
status 200 -X POST -H "$auth" "$base/api/v1/loans/$loan/return"
status 200 -H "$auth" "$base/api/v1/books/$book"
test "$(field available_copies)" = "1"
status 409 -X DELETE -H "$auth" "$base/api/v1/members/$member"
echo "ok   berish (uch servis orasida), a'zo bloklash va o'chirish qoidalari, nusxa 1 dan 0 ga, qaytarish, nusxa 0 dan 1 ga"
