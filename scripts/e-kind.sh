#!/usr/bin/env bash
# Kubernetes (kind) sinovlari: E1 scaling, E2 rolling update, E3 baza uzilishi, E4 volume, E6 pod o'ldirish.
#
#   scripts/e-kind.sh e1|e2|e3|e4|e6
#
# Talab: kubectl klasterga ulangan (make kind-up), `library` namespace'ida Secret mavjud.
# Muhit o'zgaruvchilari:
#   URL       ilova manzili (standart http://localhost:8080; kind NodePort 30080 ni 8080 ga ochadi)
#   NS        namespace (standart library)
#   V2_IMAGE  E2 uchun ikkinchi image (standart flux-library:v2; oldindan klasterga yuklangan bo'lishi kerak:
#             docker tag flux-library:local flux-library:v2 && kind load docker-image flux-library:v2 --name flux)
# Eslatma: yuk sinovlari uchun API_RATE_LIMIT ni oshiring (library-config ConfigMap), aks holda 429 chiqadi.
set -u

exp="${1:?foydalanish: e-kind.sh e1|e2|e3|e4|e6}"
URL="${URL:-http://localhost:8080}"
NS="${NS:-library}"
V2_IMAGE="${V2_IMAGE:-flux-library:v2}"
K="kubectl -n ${NS}"
API_TOKEN="$($K get secret library-secrets -o jsonpath='{.data.API_TOKEN}' | base64 -d)"
export API_TOKEN URL
here="$(cd "$(dirname "$0")" && pwd)"
out="$(mktemp -d)"

t0=""
ev() { # ev <matn>: sinov boshlanishidan o'tgan vaqt bilan voqea yozadi
    awk -v s="$t0" -v n="${EPOCHREALTIME}" -v m="$1" 'BEGIN { printf "+%5.1f s  %s\n", n - s, m }'
}
pods() { $K get pods -l app.kubernetes.io/name=library-app --no-headers 2>/dev/null; }
# Ready=True bo'lgan va o'chirilmayotgan (deletionTimestamp yo'q) app podlari soni.
ready_count() {
    $K get pods -l app.kubernetes.io/name=library-app \
        -o jsonpath='{range .items[*]}{.metadata.deletionTimestamp}{"|"}{range .status.conditions[?(@.type=="Ready")]}{.status}{end}{"\n"}{end}' 2>/dev/null \
        | grep -c '^|True$'
}
restarts() {
    $K get pods -l app.kubernetes.io/name=library-app \
        -o jsonpath='{range .items[*]}{.metadata.name}{" "}{range .status.containerStatuses[*]}{.name}={.restartCount}{" "}{end}{"\n"}{end}'
}
start_load() { # start_load [soniya]
    DURATION="${1:-60}" LOAD_LOG="${out}/load.log" "${here}/load.sh" > "${out}/load.out" 2>&1 &
    load_pid=$!
    t0="${EPOCHREALTIME}"
}
finish_load() { wait "$load_pid"; echo "-- load.sh natijasi"; cat "${out}/load.out"; }
wait_ready() { # wait_ready <son> [urinishlar]
    local i=0
    until [ "$(ready_count)" = "$1" ]; do
        sleep 0.5; i=$((i + 1))
        [ "$i" -gt "${2:-240}" ] && return 1
    done
    return 0
}
count_books() {
    curl -s "${URL}/api/v1/books?q=E4%20sinov&per_page=100" -H "Authorization: Bearer ${API_TOKEN}" | grep -o '"title":"E4 sinov' | wc -l
}

case "$exp" in
e1)
    echo "== E1: scaling (yuk ostida 3 -> 6 -> 1 -> 3)"
    start_load 60
    sleep 10; ev "scale 6"; $K scale deployment/library-app --replicas=6 >/dev/null
    sleep 20; ev "scale 1"; $K scale deployment/library-app --replicas=1 >/dev/null
    sleep 15; ev "scale 3"; $K scale deployment/library-app --replicas=3 >/dev/null
    finish_load
    wait_ready 3 && echo "-- oxirida Ready podlar: 3"
    pods
    echo "-- restartCount"; restarts
    ;;
e2)
    echo "== E2: rolling update ${V2_IMAGE} va rollout undo (yuk ostida)"
    start_load 70
    sleep 10; ev "set image php-fpm=${V2_IMAGE}"; $K set image deployment/library-app php-fpm="${V2_IMAGE}" >/dev/null
    $K rollout status deployment/library-app --timeout=180s >/dev/null; ev "rollout tugadi"
    sleep 15; ev "rollout undo"; $K rollout undo deployment/library-app >/dev/null
    $K rollout status deployment/library-app --timeout=180s >/dev/null; ev "undo tugadi"
    finish_load
    pods
    echo "-- restartCount"; restarts
    ;;
e3)
    echo "== E3: baza uzilishi (Kubernetes)"
    echo "-- boshida"; pods
    t0="${EPOCHREALTIME}"
    ev "scale statefulset/library-db --replicas=0"
    $K scale statefulset/library-db --replicas=0 >/dev/null
    $K wait --for=delete pod/library-db-0 --timeout=120s >/dev/null 2>&1; ev "library-db-0 o'chdi"
    sleep 20
    echo "-- app podlari (READY 1/2 kutiladi)"; pods
    echo "-- restartCount"; restarts
    pod="$($K get pods -l app.kubernetes.io/name=library-app -o jsonpath='{.items[0].metadata.name}')"
    $K port-forward "pod/${pod}" 18081:80 >/dev/null 2>&1 &
    pf=$!; sleep 3
    echo "-- ${pod} /health (to'g'ridan-to'g'ri)"
    curl -s -m 60 -w '\n[HTTP %{http_code}, %{time_total} s]\n' http://localhost:18081/health
    echo "-- ${pod} /health/live (to'g'ridan-to'g'ri)"
    curl -s -m 60 -w '\n[HTTP %{http_code}, %{time_total} s]\n' http://localhost:18081/health/live
    echo "-- ${pod} /api/v1/books (to'g'ridan-to'g'ri)"
    curl -s -m 60 -o /dev/null -w '[HTTP %{http_code}, %{time_total} s]\n' -H "Authorization: Bearer ${API_TOKEN}" http://localhost:18081/api/v1/books
    echo "-- Service orqali (endpoint yo'q bo'lishi kutiladi)"
    curl -s -m 10 -o /dev/null -w '[HTTP %{http_code}, %{time_total} s]\n' "${URL}/health"
    echo "-- 8 parallel so'rovdan keyin /health/live"
    pids=()
    for i in $(seq 1 8); do
        curl -s -m 90 -o /dev/null -H "Authorization: Bearer ${API_TOKEN}" http://localhost:18081/api/v1/books &
        pids+=($!)
    done
    sleep 3
    curl -s -m 60 -o /dev/null -w '[HTTP %{http_code}, %{time_total} s]\n' http://localhost:18081/health/live
    wait "${pids[@]}" 2>/dev/null
    kill "$pf" 2>/dev/null
    echo "-- restartCount (yuk sinovidan keyin)"; restarts
    ev "scale statefulset/library-db --replicas=1"
    $K scale statefulset/library-db --replicas=1 >/dev/null
    until [ "$(curl -s -m 3 -o /dev/null -w '%{http_code}' "${URL}/health")" = "200" ]; do sleep 1; done
    ev "Service orqali /health 200 ga qaytdi"
    wait_ready 3 && ev "Ready podlar: 3"
    pods
    echo "-- restartCount (oxirida)"; restarts
    ;;
e4)
    echo "== E4: volume saqlanishi (Kubernetes)"
    RUN="$(date +%s)"
    for i in 1 2 3; do
        curl -s -o /dev/null -w "kitob ${i}: HTTP %{http_code}\n" -X POST "${URL}/api/v1/books" \
            -H "Authorization: Bearer ${API_TOKEN}" -H 'Content-Type: application/json' \
            -d "{\"isbn\":\"978${RUN: -6}000${i}\",\"title\":\"E4 sinov ${i}\",\"author\":\"E4\",\"published_year\":2020,\"total_copies\":1}"
    done
    echo "kitoblar soni: $(count_books)"
    echo "-- PVC (oldin)"; $K get pvc data-library-db-0 -o jsonpath='{.metadata.uid} {.status.phase} {.spec.volumeName}{"\n"}'
    old_uid="$($K get pod library-db-0 -o jsonpath='{.metadata.uid}')"
    $K delete pod library-db-0 >/dev/null
    $K wait --for=condition=ready pod/library-db-0 --timeout=180s >/dev/null
    new_uid="$($K get pod library-db-0 -o jsonpath='{.metadata.uid}')"
    echo "pod uid o'zgardi: $([ "$old_uid" != "$new_uid" ] && echo ha || echo yoq)"
    echo "-- PVC (keyin)"; $K get pvc data-library-db-0 -o jsonpath='{.metadata.uid} {.status.phase} {.spec.volumeName}{"\n"}'
    until [ "$(curl -s -m 3 -o /dev/null -w '%{http_code}' "${URL}/health")" = "200" ]; do sleep 1; done
    echo "kitoblar soni: $(count_books)"
    ;;
e6)
    echo "== E6: pod o'ldirish (yuk ostida)"
    start_load 40
    sleep 10
    victim="$($K get pods -l app.kubernetes.io/name=library-app -o jsonpath='{.items[0].metadata.name}')"
    ev "delete pod ${victim}"; $K delete pod "${victim}" --wait=false >/dev/null
    sleep 1
    wait_ready 3 && ev "Ready podlar: 3 (yangi pod tayyor)"
    finish_load
    pods
    ;;
*)
    echo "noma'lum sinov: ${exp}"; exit 2
    ;;
esac
