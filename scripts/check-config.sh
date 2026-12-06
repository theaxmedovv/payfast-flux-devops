#!/usr/bin/env bash
# Regressiya tekshiruvi (B-04, B-05): konfiguratsiyadagi ikki tuzatish yo'qolib qolmasin.
#   1) nginx /health/live ni PHP-FPM siz o'zi javoblaydi (Compose shabloni va Kubernetes ConfigMap'da).
#   2) php-fpm konteynerida preStop bor, va u nginx'nikidan uzoqroq.
#   3) app podida va Compose app servisida DNS timeout/attempts qisqartirilgan.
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

exit "$fail"
