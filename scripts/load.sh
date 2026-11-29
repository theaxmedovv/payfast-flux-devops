#!/usr/bin/env bash
# Yuk berish vositasi: DURATION soniya davomida har INTERVAL soniyada GET /api/v1/books yuboradi
# va oxirida jami so'rovlar, 2xx soni, xatolar soni va HTTP kodlar bo'yicha taqsimotni chiqaradi.
#
# Muhit o'zgaruvchilari:
#   API_TOKEN  majburiy (Bearer token)
#   URL        standart http://localhost:8080
#   DURATION   standart 60 (soniya)
#   INTERVAL   standart 0.1 (soniya)
#   LOAD_LOG   berilsa, har so'rov "<epoch> <kod>" qatori bilan shu faylga yoziladi
#
# Eslatma: API_RATE_LIMIT standart 60/daqiqa; sinov uchun uni oshiring, aks holda 429 xato bo'lib sanaladi.
set -u

URL="${URL:-http://localhost:8080}"
DURATION="${DURATION:-60}"
INTERVAL="${INTERVAL:-0.1}"
LOG="${LOAD_LOG:-}"
: "${API_TOKEN:?API_TOKEN kerak}"

declare -A codes=()
total=0
ok=0
bad=0
first_bad=""
last_bad=""
start="${EPOCHREALTIME}"
end=$(( ${start%.*} + DURATION ))

[ -n "$LOG" ] && : > "$LOG"

while [ "${EPOCHREALTIME%.*}" -lt "$end" ]; do
    code="$(curl -s -o /dev/null -m 5 -w '%{http_code}' -H "Authorization: Bearer ${API_TOKEN}" "${URL}/api/v1/books")"
    now="${EPOCHREALTIME}"
    total=$((total + 1))
    codes[$code]=$(( ${codes[$code]:-0} + 1 ))
    if [ "${code:0:1}" = "2" ]; then
        ok=$((ok + 1))
    else
        bad=$((bad + 1))
        [ -z "$first_bad" ] && first_bad="$now"
        last_bad="$now"
    fi
    [ -n "$LOG" ] && printf '%s %s\n' "$now" "$code" >> "$LOG"
    sleep "$INTERVAL"
done

echo "jami=${total} 2xx=${ok} xato=${bad}"
for c in "${!codes[@]}"; do echo "kod ${c}: ${codes[$c]}"; done | sort
if [ "$bad" -gt 0 ]; then
    awk -v s="$start" -v f="$first_bad" -v l="$last_bad" 'BEGIN { printf "birinchi xato: +%.1f s, oxirgi xato: +%.1f s (boshlanishdan)\n", f - s, l - s }'
fi
