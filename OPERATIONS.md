# OPERATIONS: ishlatish bo'yicha qo'llanma (runbook)

Bu hujjat Compose va Kubernetes (kind) uchun kundalik amallar va hodisalardagi qadamlarni beradi. Har bo'limda "Tekshirildi" ustuni bor:

| Belgi | Ma'nosi |
|---|---|
| Ha | buyruq 2026-11-29 kuni shu loyihada haqiqatan bajarilgan va natijasi kuzatilgan |
| Qisman | buyruq bajarilgan, lekin hodisaning o'zi qayta yaratilmagan |
| Yo'q | buyruq faqat hujjatlashtirilgan, bajarilmagan |

Buyruqlar PowerShell yoki bash'da bir xil ishlaydi (Kubernetes uchun `kubectl` kerak). Namespace: `library`, klaster: `flux`. Compose buyruqlari repo ildizidan bajariladi.

## 1. Ishga tushirish va to'xtatish

| Amal | Compose | Kubernetes (kind) | Tekshirildi |
|---|---|---|---|
| Ishga tushirish | `make up` | `make kind-up` | Ha |
| Holatni ko'rish | `docker compose ps` | `kubectl -n library get pods` | Ha |
| Sog'liq | `curl http://localhost:8080/health` | `curl http://localhost:8080/health` | Ha |
| To'xtatish (ma'lumot qoladi) | `make down` | `kubectl -n library scale deployment/library-app --replicas=0` | Ha |
| Ma'lumotni o'chirib tozalash | `make reset` (tasdiq so'raydi) | `make kind-down` (klasterni butunlay o'chiradi) | Ha (Compose: `down -v` E4 da) |

`make up` mavjud `.env` ga tegmaydi; yo'q bo'lsa `openssl rand` bilan sirlar yaratadi. Port band bo'lsa `.env` ga `NGINX_PORT=18080` yozing (kind 8080 ni band qiladi; Compose va kind bir vaqtda ishlashi uchun shunday qilingan).

## 2. Loglar

| Nima | Buyruq | Tekshirildi |
|---|---|---|
| Compose, hamma servis | `make logs` yoki `docker compose logs -f --tail=100` | Ha |
| Compose, bitta servis | `docker compose logs -f app` | Ha |
| Kubernetes, nginx (so'rovlar) | `kubectl -n library logs deploy/library-app -c nginx --tail=50` | Ha |
| Kubernetes, ilova | `kubectl -n library logs deploy/library-app -c php-fpm --tail=50` | Ha |
| Qayta ishga tushgan konteynerning oldingi logi | `kubectl -n library logs <pod> -c <konteyner> --previous` | Yo'q |
| Migratsiya | `kubectl -n library logs job/library-migrate` | Ha |

Loglar stderr'ga yoziladi (D-23). `deploy/library-app` bitta podni tanlaydi; hamma podni ko'rish uchun `-l app.kubernetes.io/name=library-app --prefix`.

## 3. Scaling

```powershell
kubectl -n library scale deployment/library-app --replicas=6
kubectl -n library get pods -l app.kubernetes.io/name=library-app
```

E1 sinovida 3 dan 6 gacha va 1 gacha kamaytirish yuk ostida o'lchangan (`docs/experiments.md`); tuzatishdan keyin 2 run 0 xato berdi. Kamaytirishda PDB `minAvailable: 2` faqat ixtiyoriy chiqarishlarga (drain) ta'sir qiladi, `scale` buni hisobga olmaydi. Tekshirildi: Ha.

Compose'da replika yo'q (`app` bitta, nginx oldida): masshtablash Kubernetes uchun mo'ljallangan.

## 4. Deploy, rollout va rollout undo

Yangi versiya (mahalliy kind):

```powershell
docker build --target production -t flux-library:local .
kind load docker-image flux-library:local --name flux
kubectl -n library rollout restart deployment/library-app
kubectl -n library rollout status deployment/library-app --timeout=180s
```

Orqaga qaytarish:

```powershell
kubectl -n library rollout history deployment/library-app
kubectl -n library rollout undo deployment/library-app
kubectl -n library rollout status deployment/library-app --timeout=180s
```

Tekshirildi: Ha (E2: `set image` va `rollout undo` yuk ostida, tuzatishdan keyin 567 so'rovda 0 xato). Eslatma: nginx sozlamasi (`library-nginx` ConfigMap) o'zgarganda podlar o'zi qayta yaratilmaydi; `rollout restart` qiling. Compose'da nginx shabloni o'zgarsa `docker compose up -d --force-recreate nginx` kerak (shu PR-11 da amalda ko'rilgan).

Rolling update `maxUnavailable: 0`, `maxSurge: 1`; `preStop` nginx'da 5 s, php-fpm'da 8 s (D-25, D-38).

## 5. Migratsiya Job'ini qayta ishga tushirish

Job o'zgarmas (immutable), shuning uchun o'chirib qayta yaratiladi:

```powershell
kubectl -n library delete job library-migrate
kubectl apply -k k8s/overlays/local
kubectl -n library wait --for=condition=complete job/library-migrate --timeout=180s
kubectl -n library logs job/library-migrate
```

Natija (kuzatilgan): `Nothing to migrate.`, Job `condition met`. Tekshirildi: Ha. Eslatma: `kubectl apply -k` `library-config` ni qayta yozadi; klasterda qo'lda o'zgartirilgan qiymat (masalan `API_RATE_LIMIT`) asl holatga qaytadi.

Compose'da migratsiya `migrate` servisida: `docker compose run --rm migrate php artisan migrate --force`. Tekshirildi: Qisman (servis `make up` da ishlaydi; alohida buyruq qayta ishga tushirilmagan).

## 6. Backup va restore (`pg_dump`)

Compose:

```powershell
# backup
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner' > backup.sql

# restore (alohida bazaga, tekshirish uchun)
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d postgres -c "CREATE DATABASE restore_check"'
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d restore_check -v ON_ERROR_STOP=1 -q' < backup.sql
```

Kubernetes:

```powershell
kubectl -n library exec library-db-0 -- sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner' > backup.sql
kubectl -n library exec -i library-db-0 -- sh -c 'psql -U "$POSTGRES_USER" -d restore_check -v ON_ERROR_STOP=1 -q' < backup.sql
```

Tekshirilgan natija: Compose'da 3 kitob va 1 a'zo bilan dump (10 815 bayt) `restore_check` ga tiklandi va jadvallardagi qatorlar soni asl bazadagiga teng chiqdi (3 va 1). Kubernetes'da 37 kitobli dump (21 590 bayt) tiklandi, qatorlar soni teng (37). Tekshirilgan joyi: shu mashinadagi Compose va kind. `restore_check` bazasi tekshiruvdan keyin o'chirilgan.

Haqiqiy tiklashda (ishlab turgan bazani almashtirish) ilovani to'xtating, bazani `DROP DATABASE` va `CREATE DATABASE` bilan qayta yarating, so'ng dump'ni yuklang. Bu to'liq ketma-ketlik bajarilmagan (Yo'q); faqat alohida bazaga tiklash tekshirilgan. Dump fayli ma'lumot saqlaydi: `*.sql` `.gitignore` ga qo'shilgan, shunda zaxira nusxa tasodifan commit qilinmaydi.

Avtomatik jadvalli backup (CronJob) bu versiyada yo'q.

## 7. Sirni almashtirish

| Sir | Qayerda | Almashtirish |
|---|---|---|
| `API_TOKEN` | Compose: `.env`; Kubernetes: Secret `library-secrets` | quyida |
| `APP_KEY` | xuddi shunday | quyida; sessiya va shifrlangan qiymatlar bekor bo'ladi (bu API'da ishlatilmaydi) |
| `DB_PASSWORD` | `.env` yoki Secret; Postgres ichida ham | alohida qadam kerak, quyida |

`API_TOKEN` (Kubernetes):

```powershell
$new = (openssl rand -hex 24)
kubectl -n library patch secret library-secrets --type merge -p "{\"stringData\":{\"API_TOKEN\":\"$new\"}}"
kubectl -n library rollout restart deployment/library-app
kubectl -n library rollout status deployment/library-app --timeout=180s
```

Tekshirildi: Ha. Kuzatuv: rollout tugagach uchala yangi podda ham `API_TOKEN` Secret'dagi bilan bir xil chiqdi, yangi token bilan so'rovlar 200, noto'g'ri token bilan 401 berdi. Rollout tugagan zahoti eski token bilan olingan bitta so'rov hali 200 qaytardi (eski podlar `preStop` oynasida trafik qabul qilishda davom etgan bo'lishi mumkin; bu sabab alohida isbotlanmagan). Shuning uchun eski tokenni bekor qilingan deb hisoblashdan oldin kamida 10-15 soniya kuting va qayta tekshiring. Compose'da: `.env` ni tahrirlang, so'ng `docker compose up -d app` (`env_file` o'zgarsa servis qayta yaratiladi; Qisman, bu buyruq token almashtirish bilan sinalmagan).

`DB_PASSWORD`: Secret'ni o'zgartirish mavjud Postgres foydalanuvchisining parolini o'zgartirmaydi (PGDATA allaqachon yaratilgan). Avval bazada `ALTER USER`, keyin Secret va `rollout restart`. Tekshirildi: Yo'q.

## 8. Hodisalar

### 8.1 Baza tushdi

Alomat: `/health` 503 `{"checks":{"database":"down"}}`, API `503 DB_UNAVAILABLE`, podlar `READY 1/2`. `/health/live` 200 va podlar qayta ishga tushmaydi (D-19, E3; tuzatishdan keyin `/health/live` baza o'chiq bo'lganda ham 0,003 s da javob beradi).

1. Bazani tekshiring: `docker compose ps db` yoki `kubectl -n library get pod library-db-0`.
2. Tushgan bo'lsa: `docker compose start db` yoki `kubectl -n library scale statefulset/library-db --replicas=1`.
3. Ilovaga tegmang: u o'zi tiklanadi. Kuzatilgan tiklanish: Compose 0,1-0,7 s, Kubernetes taxminan 16-17 s (podlar Ready).
4. Ma'lumot saqlanganini tekshiring (PVC o'chirilmagan bo'lsa saqlanadi, E4).

Eslatma: baza o'chiq bo'lganda ham `/health` va API 503 ni ~4 s da qaytaradi (B-05, qolgan cheklov). Tekshirildi: Ha (E3).

### 8.2 Pod CrashLoopBackOff

```powershell
kubectl -n library get pods
kubectl -n library describe pod <pod>
kubectl -n library logs <pod> -c php-fpm --previous
kubectl -n library logs <pod> -c nginx --previous
```

Odatiy sabablar: Secret yo'q (`library-secrets`), noto'g'ri `APP_KEY`, image yuklanmagan (`ErrImagePull`), `readOnlyRootFilesystem` tufayli yoziladigan yo'l `emptyDir` da yo'q. Migratsiya Job'i baza hali tayyor bo'lmaganda ishlasa qayta urinadi (`backoffLimit: 6`); kind'da u ikki marta yiqilib, uchinchisida o'tgani kuzatilgan. Tekshirildi: Qisman (migratsiya Job'ining qayta urinishi ko'rilgan; CrashLoopBackOff'ning o'zi qayta yaratilmagan).

### 8.3 Disk to'ldi

Compose: `docker system df`, `docker compose exec db df -h /var/lib/postgresql/data`. Kubernetes: `kubectl -n library exec library-db-0 -- df -h /var/lib/postgresql/data`; PVC hajmi 1 Gi (`k8s/base/db-statefulset.yaml`). Joy bo'shatish: eski imidjlar (`docker image prune`), keraksiz bazadagi yozuvlar (`DELETE` o'rniga avval backup oling). PVC'ni kattalashtirish storage class'ga bog'liq va kind'da sinalmagan. Tekshirildi: Yo'q (hodisa qayta yaratilmagan, faqat `df` buyruqlari ma'lum).

### 8.4 Hamma podlar Ready emas, Service javob bermaydi

Hamma pod readiness'dan chiqsa (masalan baza uzilishi) Service'da endpoint qolmaydi va mijoz 503 emas, ulanish xatosini oladi (E3: HTTP 000). Bu joriy dizaynning kamchiligi (D-19 ga qarang); bazani tiklash 8.1 dagi bilan bir xil.

## 9. Ma'lum cheklovlar

| Cheklov | Izoh |
|---|---|
| Backup avtomatik emas | `pg_dump` qo'lda, CronJob yo'q |
| Haqiqiy tiklash ketma-ketligi to'liq sinalmagan | faqat alohida bazaga tiklash tekshirilgan |
| Rate limit replika bo'yicha | har replikada alohida fayl keshi |
| Bitta node'li kind | node uzilishi sinalmagan |
| CI GitHub'da ishlamagan | `docs/devops.md` ga qarang |
