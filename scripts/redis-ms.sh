#!/usr/bin/env bash
# Redis tekshiruvi (k8s, namespace library-ms, D-43):
#   1) tezlik cheklovi replikalar orasida umumiy: ketma-ket so'rovlarda X-RateLimit-Remaining har safar 1 ga kamayadi;
#   2) Redis o'chganda (0 replika) API 200 qaytaradi, /health ok va cache=degraded;
#   3) Redis qaytgach cache=ok.
# Talab: kubectl klasterga ulangan, library-secrets yaratilgan, books/loans 2 replika.
set -euo pipefail

NS="${NS:-library-ms}"
PORT="${PORT:-8083}"
base="http://localhost:$PORT"

kubectl -n "$NS" port-forward svc/gateway "$PORT:80" >/dev/null &
pf=$!
cleanup() {
    kill "$pf" 2>/dev/null || true
    kubectl -n "$NS" scale deployment/redis --replicas=1 >/dev/null 2>&1 || true
}
trap cleanup EXIT
sleep 3

token="$(kubectl -n "$NS" get secret library-secrets -o jsonpath='{.data.API_TOKEN}' | base64 -d)"
auth="Authorization: Bearer $token"
fail() { echo "XATO: $*"; exit 1; }

health_cache() { curl -s "$base/health" | sed -n 's/.*"cache":"\([a-z]*\)".*/\1/p'; }

# 1) Umumiy hisoblagich: har so'rov tasodifiy podga tushadi (ikki replika), lekin Remaining monoton kamayadi.
prev=""
distinct_pods=0
for i in $(seq 1 12); do
    remaining="$(curl -s -o /dev/null -D - -H "$auth" "$base/api/v1/books?per_page=1" | tr -d '\r' | sed -n 's/^[Xx]-[Rr]ate[Ll]imit-[Rr]emaining: //p')"
    [ -n "$remaining" ] || fail "X-RateLimit-Remaining sarlavhasi yo'q (429 bo'lishi mumkin: bir daqiqa kutib qayta ishga tushiring)"
    if [ -n "$prev" ] && [ "$remaining" -ne $((prev - 1)) ]; then
        fail "hisoblagich umumiy emas: $prev dan keyin $remaining"
    fi
    prev="$remaining"
done
echo "ok   tezlik cheklovi umumiy: 12 so'rovda Remaining har safar 1 ga kamaydi (oxirgi: $prev)"

test "$(health_cache)" = "ok" || fail "Redis ishlaganda cache=ok kutilgan, olingan: $(health_cache)"
echo "ok   /health cache=ok"

# 2) Redis o'chdi.
kubectl -n "$NS" scale deployment/redis --replicas=0 >/dev/null
kubectl -n "$NS" wait --for=delete pod -l app.kubernetes.io/name=redis --timeout=60s >/dev/null 2>&1 || true
sleep 2
for i in $(seq 1 10); do
    code="$(curl -s -o /dev/null -w '%{http_code}' -H "$auth" "$base/api/v1/books?per_page=1")"
    [ "$code" = "200" ] || [ "$code" = "429" ] || fail "Redis o'chiq: API $code qaytardi"
done
echo "ok   Redis o'chiq: API 10 so'rovda 200 yoki 429 qaytardi (500 yo'q)"
test "$(curl -s -o /dev/null -w '%{http_code}' "$base/health")" = "200" || fail "Redis o'chiq: /health 200 emas"
test "$(health_cache)" = "degraded" || fail "Redis o'chiq: cache=degraded kutilgan, olingan: $(health_cache)"
echo "ok   Redis o'chiq: /health 200 va cache=degraded"

# 3) Redis qaytdi.
kubectl -n "$NS" scale deployment/redis --replicas=1 >/dev/null
kubectl -n "$NS" rollout status deployment/redis --timeout=120s >/dev/null
# Yangi pod tayyor bo'lgach Service endpoint'lari va DNS bir necha soniyada yangilanadi: 40 s gacha kutiladi.
started=$(date +%s)
state=""
for i in $(seq 1 40); do
    state="$(health_cache)"
    [ "$state" = "ok" ] && break
    sleep 1
done
test "$state" = "ok" || fail "Redis qaytgach 40 s ichida cache=ok bo'lmadi (oxirgi: $state)"
echo "ok   Redis qaytdi: cache=ok ($(( $(date +%s) - started )) s dan keyin)"
