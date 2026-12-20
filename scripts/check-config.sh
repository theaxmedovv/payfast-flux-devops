#!/usr/bin/env bash
# Regressiya tekshiruvi (B-04, B-05): konfiguratsiyadagi ikki tuzatish yo'qolib qolmasin.
#   1) nginx /health/live ni PHP-FPM siz o'zi javoblaydi (Compose shabloni va Kubernetes ConfigMap'da).
#   2) php-fpm konteynerida preStop bor, va u nginx'nikidan uzoqroq.
#   3) app podida va Compose app servisida DNS timeout/attempts qisqartirilgan.
#   4) mikroservislar (books, members, loans, gateway) uchun xuddi shunday, gateway ConfigMap shablon bilan mos.
set -eu
cd "$(dirname "$0")/.."
fail=0
check() { # check <tavsif> <shart bajarilsa 0>
    if "${@:2}"; then echo "ok   $1"; else echo "XATO $1"; fail=1; fi
}

has() { grep -q -- "$2" "$1"; }

check "Compose nginx shabloni: location = /health/live" has docker/nginx/default.conf.template 'location = /health/live'
check "Kubernetes nginx ConfigMap: location = /health/live" has k8s/base/nginx-configmap.yaml 'location = /health/live'
check "Compose app: dns_opt timeout:1" has docker-compose.yml 'dns_opt: \["timeout:1", "attempts:1"\]'
check "Kubernetes pod: dnsConfig timeout" has k8s/base/app-deployment.yaml 'name: timeout, value: "1"'
check "Kubernetes pod: dnsConfig attempts" has k8s/base/app-deployment.yaml 'name: attempts, value: "1"'

# Har ikkala konteynerda ham preStop sleep bo'lishi va php-fpm'niki kattaroq bo'lishi kerak.
sleeps="$(awk '
    /^        - name: / { name = $3 }
    /command: \["sleep", "[0-9]+"\]/ { gsub(/[^0-9]/, "", $0); print name "=" $0 }
' k8s/base/app-deployment.yaml)"
nginx_s="$(printf '%s\n' "$sleeps" | sed -n 's/^nginx=//p')"
fpm_s="$(printf '%s\n' "$sleeps" | sed -n 's/^php-fpm=//p')"
check "preStop: nginx va php-fpm ikkalasida bor (nginx=${nginx_s:-yoq}, php-fpm=${fpm_s:-yoq})" test -n "$nginx_s" -a -n "$fpm_s"
if [ -n "$nginx_s" ] && [ -n "$fpm_s" ]; then
    check "preStop: php-fpm (${fpm_s} s) nginx'dan (${nginx_s} s) uzoq" test "$fpm_s" -gt "$nginx_s"
fi


# Mikroservislar (D-41, D-42): gateway shabloni, DNS va preStop.
check "Gateway: location = /health/live" has gateway/default.conf.template 'location = /health/live'
check "Gateway: /api/v1/internal ommaviy portda yopiq" has gateway/default.conf.template 'location ^~ /api/v1/internal/'
check "Compose ms: dns_opt timeout:1" has docker-compose.microservices.yml 'dns_opt: \["timeout:1", "attempts:1"\]'

# Kubernetes gateway ConfigMap gateway/default.conf.template bilan bir xil bo'lishi kerak (4 bo'sh joy chekinish olib tashlanadi).
cm_body="$(sed -n '/^  default.conf.template: |$/,$p' k8s/ms/base/gateway-configmap.yaml | sed '1d; s/^    //')"
check "Kubernetes gateway ConfigMap shablon bilan bir xil" test "$cm_body" = "$(cat gateway/default.conf.template)"

for svc in books members loans; do
    f="k8s/ms/base/$svc-deployment.yaml"
    check "Kubernetes $svc: dnsConfig timeout" has "$f" 'name: timeout, value: "1"'
    check "Kubernetes $svc: dnsConfig attempts" has "$f" 'name: attempts, value: "1"'
    check "Kubernetes $svc: php-fpm preStop sleep" has "$f" 'command: \["sleep", "[0-9]*"\]'
done
check "Kubernetes gateway: preStop sleep" has k8s/ms/base/gateway-deployment.yaml 'command: \["sleep", "[0-9]*"\]'

# Redis (D-43): parol bilan, sir ConfigMap'da emas.
check "Compose ms: Redis parol bilan" has docker-compose.microservices.yml '"--requirepass"'
check "Kubernetes redis: parol Secret'dan" has k8s/ms/base/redis-deployment.yaml 'secretKeyRef: { name: library-secrets, key: REDIS_PASSWORD }'
check "Kubernetes: ConfigMap'da REDIS_PASSWORD yo'q" test -z "$(grep -n 'REDIS_PASSWORD' k8s/ms/base/configmap.yaml || true)"

# Frontend (D-45): nginx shabloni va Compose.
check "Frontend nginx: /api va /health API_UPSTREAM'ga proksilanadi" has frontend/nginx/default.conf.template 'proxy_pass ${API_UPSTREAM}'
check "Frontend nginx: noma'lum yo'l index.html ga tushadi (React Router)" has frontend/nginx/default.conf.template 'try_files $uri $uri/ /index.html'
check "Frontend nginx: Content-Security-Policy sarlavhasi bor" has frontend/nginx/default.conf.template 'add_header Content-Security-Policy'
check "Frontend Compose: konteyner imtiyozlarsiz (cap_drop ALL)" has docker-compose.frontend.yml 'cap_drop: \[ALL\]'
check "Frontend Dockerfile: production oxirgi bosqich" test "$(grep '^FROM ' frontend/Dockerfile | tail -1 | sed 's/.* AS //')" = "production"

exit "$fail"
