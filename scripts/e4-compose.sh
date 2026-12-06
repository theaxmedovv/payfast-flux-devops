#!/usr/bin/env bash
# E4 (Compose): ma'lumot saqlanishi. 3 ta kitob yaratiladi, so'ng
#   1) docker compose down + up,
#   2) docker compose rm -sf db + up,
#   3) nazorat: docker compose down -v + up (ma'lumot yo'qolishi kerak).
# Har bosqichdan keyin shu sinov kitoblari soni (isbn "E4" bilan boshlanadigan sarlavha) chiqariladi.
#
# Muhit o'zgaruvchilari: API_TOKEN (majburiy), URL (standart http://localhost:8080).
set -u

URL="${URL:-http://localhost:8080}"
: "${API_TOKEN:?API_TOKEN kerak}"
RUN="$(date +%s)"

wait_health() {
    local i=0
    until [ "$(curl -s -m 2 -o /dev/null -w '%{http_code}' "${URL}/health")" = "200" ]; do
        sleep 1; i=$((i + 1))
        if [ "$i" -gt 120 ]; then echo "120 soniyada tiklanmadi"; exit 1; fi
    done
}
count() { # sarlavhasida "E4 sinov" bo'lgan kitoblar soni
    curl -s "${URL}/api/v1/books?q=E4%20sinov&per_page=100" -H "Authorization: Bearer ${API_TOKEN}" \
        | grep -o '"title":"E4 sinov' | wc -l
}

echo "== 3 ta kitob yaratiladi"
for i in 1 2 3; do
    curl -s -o /dev/null -w "kitob ${i}: HTTP %{http_code}\n" -X POST "${URL}/api/v1/books" \
        -H "Authorization: Bearer ${API_TOKEN}" -H 'Content-Type: application/json' \
        -d "{\"isbn\":\"978${RUN: -6}000${i}\",\"title\":\"E4 sinov ${i}\",\"author\":\"E4\",\"published_year\":2020,\"total_copies\":1}"
done
echo "kitoblar soni: $(count)"

echo "== 1) docker compose down, so'ng up"
docker compose down >/dev/null 2>&1
docker compose up -d >/dev/null 2>&1
wait_health
echo "kitoblar soni: $(count)"

echo "== 2) docker compose rm -sf db, so'ng up"
docker compose rm -sf db >/dev/null 2>&1
docker compose up -d >/dev/null 2>&1
wait_health
echo "kitoblar soni: $(count)"

echo "== 3) nazorat: docker compose down -v, so'ng up"
docker compose down -v >/dev/null 2>&1
docker compose up -d >/dev/null 2>&1
wait_health
echo "kitoblar soni: $(count)"
