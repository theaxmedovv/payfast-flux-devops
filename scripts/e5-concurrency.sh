#!/usr/bin/env bash
# E5: bir vaqtdagi so'rovlar.
#   1) total_copies=1 bo'lgan kitob va 20 ta a'zo: 20 parallel so'rovdan aniq 1 tasi 201 bo'lishi kerak.
#   2) bitta a'zo va 10 ta kitob: MAX_ACTIVE_LOANS=3 bo'lsa aniq 3 tasi 201 bo'lishi kerak.
#
# Muhit o'zgaruvchilari: API_TOKEN (majburiy), URL (standart http://localhost:8080).
# Eslatma: API_RATE_LIMIT yetarlicha katta bo'lsin (kamida 100), aks holda 429 chiqadi.
set -eu

URL="${URL:-http://localhost:8080}"
: "${API_TOKEN:?API_TOKEN kerak}"
RUN="$(date +%s)"
export URL API_TOKEN

post() { # post <yo'l> <json> -> "<kod>"
    curl -s -o /dev/null -w '%{http_code}\n' -X POST "${URL}$1" \
        -H "Authorization: Bearer ${API_TOKEN}" -H 'Content-Type: application/json' -d "$2"
}
create() { # create <yo'l> <json> -> id
    curl -s -X POST "${URL}$1" -H "Authorization: Bearer ${API_TOKEN}" -H 'Content-Type: application/json' -d "$2" \
        | sed -E 's/.*"data":\{"id":([0-9]+).*/\1/'
}
export -f post

echo "== 1) oxirgi nusxa, 20 parallel so'rov"
book="$(create /api/v1/books "{\"isbn\":\"978${RUN: -6}0001\",\"title\":\"E5 oxirgi nusxa\",\"author\":\"E5\",\"published_year\":2020,\"total_copies\":1}")"
members=()
for i in $(seq 1 20); do
    members+=("$(create /api/v1/members "{\"full_name\":\"E5 a'zo ${i}\",\"email\":\"e5-${RUN}-${i}@example.com\",\"phone\":\"+99890${RUN: -5}$(printf '%02d' "$i")\"}")")
done
printf '%s\n' "${members[@]}" | xargs -P 20 -I{} bash -c 'post /api/v1/loans "{\"book_id\":'"$book"',\"member_id\":{}}"' | sort | uniq -c
echo "available_copies:"
curl -s "${URL}/api/v1/books/${book}" -H "Authorization: Bearer ${API_TOKEN}" | sed -E 's/.*"available_copies":(-?[0-9]+).*/\1/'
echo

echo "== 2) bitta a'zo, 10 ta kitob, parallel"
member="$(create /api/v1/members "{\"full_name\":\"E5 yagona a'zo\",\"email\":\"e5-one-${RUN}@example.com\",\"phone\":\"+99891${RUN: -5}00\"}")"
books=()
for i in $(seq 1 10); do
    books+=("$(create /api/v1/books "{\"isbn\":\"979${RUN: -6}00$(printf '%02d' "$i")\",\"title\":\"E5 kitob ${i}\",\"author\":\"E5\",\"published_year\":2020,\"total_copies\":1}")")
done
printf '%s\n' "${books[@]}" | xargs -P 10 -I{} bash -c 'post /api/v1/loans "{\"book_id\":{},\"member_id\":'"$member"'}"' | sort | uniq -c
