# Mikroservis varianti (v1.1)

Monolit (v1.0.0) joyida qoladi. Uning yoniga uch servisli variant qo'shildi: `books`, `members` va `loans`, hammasi bitta gateway orqali bitta manzilda. Qaror va sabablar: D-41 (books/loans), D-44 (members alohida servis).

## Tuzilma

```
services/books/    kitoblar: CRUD, qidiruv, nusxalarni band qilish/qaytarish (ichki)
services/members/  a'zolar: CRUD, bloklash, o'chirish qoidalari (ichki: holatni o'qish)
services/loans/    berilmalar, jarimalar, veb-konsol, berish/qaytarish oqimi
gateway/           Nginx: marshrutlash va ichki endpointlarni yopish
docker-compose.microservices.yml
```

Har servis o'z Laravel ilovasi, o'z `composer.json`, o'z Dockerfile'i va o'z testlariga ega. Ular monolit kodining nusxasidan qirqib olingan.

## Marshrutlash

| Manzil | Qayerga | Izoh |
|---|---|---|
| `/api/v1/books...` | books | token kerak |
| `/api/v1/members...` | members | token kerak |
| `/api/v1/members/{id}/loans`, `/members/{id}/fines` | loans | berilmalar loans bazasida |
| `/api/v1/loans...`, `/fines...` | loans | token kerak |
| `/`, `/health` | loans | konsol va holat |
| `/health/books`, `/health/members` | books, members | servis holati |
| `/health/live` | gateway | servislarga tegmaydi |
| `/api/v1/internal/...` | yo'q | ommaviy portda 404 |

Servislar bir-birini gateway'ning ichki portida (8081, faqat backend tarmog'ida) chaqiradi:

| Chaqiruvchi | Chaqiriq | Maqsad |
|---|---|---|
| loans | `POST /api/v1/internal/books/{id}/reserve` | nusxani band qilish (atomik, BR-1) |
| loans | `POST /api/v1/internal/books/{id}/release` | nusxani qaytarish |
| loans | `GET /api/v1/internal/books/{id}` | kitob mavjudligini tekshirish |
| books | `GET /api/v1/internal/loans/by-book/{id}` | o'chirishdan oldin berilmalar soni (BR-8) |
| loans | `GET /api/v1/internal/members/{id}` | a'zo mavjudligi va holati: `active`, `blocked`, `deleting` (BR-5) |
| members | `GET /api/v1/internal/loans/by-member/{id}` | a'zo kartochkasida aktiv berilmalar soni |
| members | `GET /api/v1/internal/loans/by-member/{id}/for-deletion` | o'chirishdan oldingi hisob, berish bilan bir xil qulf bilan (BR-8) |

Uchala servis bir xil `API_TOKEN` ishlatadi (ichki chaqiruvlar ham shu token bilan).

## Ma'lumotlar

Bitta PostgreSQL, jadvallar servis bo'yicha bo'lingan: `books` faqat books servisiga, `members` members servisiga, `loans` va `fines` loans servisiga tegishli. `loans.book_id` dan `books` ga (migratsiya `2026_12_06_000005`) va `loans.member_id` dan `members` ga (migratsiya `2026_12_13_000006`) FK olib tashlangan, chunki jadvallar boshqa servisniki. Servislar bir-birining jadvaliga SQL bilan tegmaydi.

## Berish va qaytarish (tranzaksiya chegarasi)

Monolitda bu bitta DB tranzaksiyasi edi. Endi:

- **Berish:** a'zo uchun navbat qulfi olinadi, members'dan a'zo holati o'qiladi, limit va takror tekshiriladi, books'da nusxa band qilinadi, keyin berilma yoziladi. Berilma yozilmasa, band qilingan nusxa qaytariladi (kompensatsiya). `books` yoki `members` javob bermasa: 503 `DEPENDENCY_UNAVAILABLE`, hech narsa yozilmaydi (members'da nusxa band qilishdan oldin to'xtaydi).
- **Qaytarish:** berilma va jarima yoziladi, eng oxirgi qadam sifatida nusxa books'ga qaytariladi, hammasi bitta tranzaksiya ichida. `books` javob bermasa, tranzaksiya bekor bo'ladi va berilma qaytarilmagan holda qoladi (503).

## A'zolar servisi: qulf, bloklash, limit, o'chirish (D-44)

A'zo qatori endi boshqa bazaviy jadvalda, shuning uchun monolitdagi `SELECT ... FOR UPDATE` (a'zo qatorini qulflash) ishlamaydi. Uning o'rniga:

- **A'zo qulfi.** Berishda loans PostgreSQL advisory qulfini oladi (`pg_advisory_xact_lock`, kalit `member-loans:<id>`, tranzaksiya oxirigacha). Limit (BR-2), takror (BR-6), nusxa band qilish va berilmani yozish shu qulf ostida. Bitta a'zoning parallel so'rovlari navbat bilan bajariladi, boshqa a'zolar kutmaydi.
- **Bloklash (BR-5).** A'zo holati har berishda qulf olingandan keyin members servisidan o'qiladi (keshlanmaydi). `blocked` bo'lsa 409 `MEMBER_BLOCKED`, nusxa band qilinmaydi.
- **Limit.** Aktiv berilmalar loans bazasida, hisob qulf ostida, shuning uchun parallel so'rovlarda ham `MAX_ACTIVE_LOANS` dan oshmaydi.
- **O'chirish (BR-8).** Berilmalar loans bazasida, shuning uchun members ikki bosqichda ishlaydi: 1) a'zo qatori qulflanib `deleting` holatiga o'tkaziladi va bu alohida tranzaksiyada commit qilinadi (loans shundan keyin yangi berilma bermaydi: 422); 2) members loans'dan `for-deletion` hisobini so'raydi. U berish bilan bir xil qulfni oladi: yo'ldagi berish tugaguncha kutadi va uning berilmasini ham hisoblaydi. Aktiv bo'lsa 409 `HAS_ACTIVE_LOANS`, tarix bo'lsa 409 `HAS_LOAN_HISTORY`, aks holda a'zo o'chiriladi.
- **Kompensatsiya.** O'chirish rad etilsa yoki loans javob bermasa (503), members a'zo holatini avvalgisiga (`active` yoki `blocked`) qaytaradi. Berishda a'zo tomonida kompensatsiya kerak emas, chunki loans a'zo holatini o'zgartirmaydi.
- **A'zo kartochkasi.** `GET /members/{id}` aktiv berilmalar sonini loans'dan oladi; loans javob bermasa a'zo ma'lumoti qaytadi, `active_loans_count` esa `null`.

## Ma'lum cheklovlar

- members o'chirish paytida jarayon uzilsa (ikki bosqich orasida), a'zo `deleting` holatida qolib ketadi: u yangi berilma ololmaydi va tahrirlanmaydi. Qo'lda tuzatish: `UPDATE members SET status = 'active' WHERE status = 'deleting'` (SQL) yoki o'chirishni qayta urinish (DELETE rad etilsa holat tiklanadi). Avtomatik tiklash yo'q.
- Berish va o'chirishning raqobati (bir a'zoga berish va uni o'chirish bir vaqtda) mantiqan qulf bilan yopilgan, lekin parallel yuk ostida sinalmagan: faqat qulf kaliti (alohida ulanishdan) va ketma-ket oqim testlari bor.
- Berish tranzaksiyasi qulfni ushlab turib books va members'ga HTTP chaqiruvlarini qiladi (har biri ko'pi bilan 3 s). Qulf faqat shu a'zo uchun.
- Kompensatsiya o'zi muvaffaqiyatsiz bo'lsa (berilma yozilmadi, keyin `release` ham javob bermadi), nusxa books'da band qolib ketadi. Bu holat `critical` darajasida log'ga yoziladi; avtomatik tiklash yo'q.
- Qaytarishda `release` muvaffaqiyatli bo'lib, DB commit'i yiqilsa, nusxa ortiqcha qaytariladi (juda kam, ikki fazali commit yo'q).
- Demo ma'lumot (`db:seed`) servislarda hali yo'q.
- Redis bitta replika va saqlashsiz: qayta ishga tushganda tezlik cheklovi hisoblagichlari nolga qaytadi (D-43).
- Bitta umumiy baza: servislar sxema darajasida mustaqil emas.

## Redis (D-43)

Kesh va tezlik cheklovi `redis` servisida (Compose va `k8s/ms/base/redis-*.yaml`), `CACHE_STORE=resilient`. Ikkala servisning barcha replikalari bitta hisoblagichni ishlatadi: daqiqasiga `API_RATE_LIMIT` ta so'rov umumiy. Redis o'chsa:

- API 200 qaytaradi (500 emas): kesh va cheklov pod ichidagi fayl keshiga o'tadi (replika bo'yicha);
- birinchi xatodan keyin Redis 10 s chetlab o'tiladi, shuning uchun so'rovlar sekinlashmaydi;
- `/health` 200 qaytaradi, `checks.cache` = `degraded`; Redis qaytgach `ok`;
- log'ga bitta ogohlantirish yoziladi (stack trace yo'q).

Parol `REDIS_PASSWORD`: Compose'da `.env` (`make env`), k8s'da `library-secrets` (`openssl rand`).

## Kubernetes (kind)

Manifestlar `k8s/ms/` ostida, namespace `library-ms` (monolit `library` da qoladi, ikkalasi bir klasterda ishlaydi, D-42):

| Resurs | Izoh |
|---|---|
| `books`, `members`, `loans` Deployment (2 replika) | har pod'da faqat php-fpm; Service `books:9000`, `members:9000`, `loans:9000` |
| `gateway` Deployment (2 replika) | Nginx; ConfigMap `library-gateway` `gateway/default.conf.template` bilan bir xil (`scripts/check-config.sh` solishtiradi) |
| `gateway` Service (80) | ommaviy; local overlay'da NodePort 30081 (yangi kind klasterida http://localhost:8082) |
| `gateway-internal` Service (8081) | faqat servislar orasidagi ichki chaqiruvlar; NodePort bo'lmaydi |
| `books-migrate`, `members-migrate`, `loans-migrate` Job | migratsiya servisdan alohida (D-18) |
| `library-db` StatefulSet | bitta PostgreSQL (monolitnikidan nusxa, alohida namespace) |
| PDB | har biriga `minAvailable: 1` |

Sirlar repoda yo'q: `library-secrets` `kubectl create secret` bilan tasodifiy qiymatlar bilan yaratiladi (`make ms-kind-up`, CI).

```bash
make ms-kind-up      # image'larni quradi, deploy qiladi, scripts/smoke-ms.sh ni ishga tushiradi
make ms-kind-down    # library-ms namespace'ini olib tashlaydi
```

## CI

`.github/workflows/ci.yml` job nomlari o'zgarmagan (`secret-scan`, `test`, `docker-build`, `k8s-kind`), shuning uchun ruleset talab qiladigan 4 ta check shu holicha qoladi. Matritsa ishlatilmagan: matritsa job nomini o'zgartirib, ruleset'ni buzardi.

| Job | Nima qo'shildi |
|---|---|
| `secret-scan` | o'zgarmagan (butun repo, `services/` ham) |
| `test` | monolit testlaridan keyin books, members va loans: `composer validate`, install, Pint, testlar; `junit-books`, `junit-members`, `junit-loans` artifact'lari |
| `docker-build` | books, members va loans image'lari (production), root emas / `.env` va `tests` yo'qligi tekshiruvi; main'da GHCR'ga `<repo>-books`, `<repo>-members` va `<repo>-loans` :`<sha>` |
| `k8s-kind` | ikkala overlay kubeconform'dan o'tadi; monolit va mikroservislar bitta kind klasterida deploy qilinadi; mikroservislar uchun `scripts/smoke-ms.sh` |

Dependabot books, members va loans uchun composer va docker yangilanishlarini ham kuzatadi.

## Ishga tushirish

```bash
docker compose -f docker-compose.microservices.yml up -d --build
curl -s http://localhost:18090/health
curl -s http://localhost:18090/health/books
curl -s http://localhost:18090/health/members
```

Port `MS_PORT` bilan o'zgartiriladi (standart 18090). Token `.env` dagi `API_TOKEN`.

## Testlar

```bash
docker compose -f docker-compose.microservices.yml up -d --wait db
docker compose -f docker-compose.microservices.yml exec -T db psql -U library -d postgres -c "CREATE DATABASE library_test"
docker compose -f docker-compose.microservices.yml --profile test run --rm --build test-books
docker compose -f docker-compose.microservices.yml --profile test run --rm --build test-members
docker compose -f docker-compose.microservices.yml --profile test run --rm --build test-loans
```

Ikkalasini ketma-ket ishga tushiring: ular bitta `library_test` bazasidan foydalanadi.

## Haqiqiy natijalar (2026-12-13, shu mashinada)

| Tekshiruv | Natija |
|---|---|
| `test-books` | 27 test, 124 assertion, hammasi o'tdi |
| `test-loans` | 32 test, 154 assertion, hammasi o'tdi |
| Pint (ikkala servis) | PASS (43 va 63 fayl) |
| Kompozit sinov (gateway orqali, curl) | berish 201, `available_copies` 1 dan 0 ga; qaytarish 200, 0 dan 1 ga; `ALREADY_BORROWED` 409; `NO_COPIES_AVAILABLE` 409; noma'lum kitob 422; kitob o'chirish `HAS_ACTIVE_LOANS` va `HAS_LOAN_HISTORY` 409 |
| `/api/v1/internal/...` ommaviy portda | 404 |
| `books` to'xtatilganda berish | 503 `DEPENDENCY_UNAVAILABLE`; `/health` (loans) 200; `books` qaytgach berish 201 |

### Kubernetes (kind), 2026-12-13

| Tekshiruv | Natija |
|---|---|
| `kubectl kustomize` + kubeconform (ci overlay) | 17 resurs, 17 to'g'ri, 0 xato |
| Deploy | books, loans, gateway 2/2 tayyor, ikkala migratsiya Job'i bajarildi (baza tayyor bo'lmagani uchun birinchi urinish yiqilib, qayta urinishda o'tdi) |
| `scripts/smoke-ms.sh` (gateway orqali) | o'tdi: health, 401, ichki endpoint 404, kitob va a'zo yaratish, berish, `available_copies` 1 -> 0, o'chirish 409, qaytarish, 0 -> 1 |
| `books` rolling restart paytida 50 ta GET (0,7 s oralig'i) | 50 tasi 200, xato 0 |
| `scripts/check-config.sh` | 18 tekshiruv, hammasi ok |
| actionlint 1.7.7 | xatosiz |

Birinchi urinishda 150 ta so'rov 0,2 s oralig'ida yuborilganda 14 tasi 429 (tezlik cheklovi, daqiqasiga 60) bo'ldi; bu rollout xatosi emas, shuning uchun sinov sekinroq takrorlandi.

Sinalmagan: GitHub Actions'dagi yangi CI (birinchi PR run'idan keyin vaqtlar `docs/devops.md` ga yoziladi), parallel yuk ostidagi xatti-harakat, kompensatsiyaning o'zi muvaffaqiyatsiz bo'lgan holat (faqat unit darajasida `release` chaqirilishi tekshirilgan), local overlay'ning NodePort 30081 orqali kirishi (mavjud klaster port xaritasiz yaratilgan, tekshiruv `port-forward` bilan qilindi).

### Redis, 2026-12-13

| Tekshiruv | Natija |
|---|---|
| `test-books` | 33 test, 141 assertion, hammasi o'tdi (shundan 6 tasi `RedisFailoverTest`) |
| `test-loans` | 38 test, 171 assertion, hammasi o'tdi (shundan 6 tasi `RedisFailoverTest`) |
| Pint | PASS (45 va 65 fayl) |
| Compose, Redis ishlayapti | `/health`: `cache: ok`; `X-RateLimit-Remaining` loans va books bo'yicha ketma-ket 99999, 99998, ..., 99994 (bitta umumiy hisoblagich) |
| Compose, Redis to'xtatilgan | 6 so'rov: hammasi 200; birinchisi 1,24 s (timeout va circuit ochilishi), qolganlari 0,02 s; `/health` 200, `cache: degraded` |
| Compose, Redis qaytarilgan | API 200 (0,03 s), `cache: ok` |
| `kubectl kustomize` + kubeconform (ci overlay) | 19 resurs, 19 to'g'ri |
| kind, `scripts/redis-ms.sh` | o'tdi: 12 so'rovda `Remaining` har safar 1 ga kamaydi (ikki replika, bitta hisoblagich); Redis 0 replikada: 10 so'rov 200 yoki 429, 500 yo'q; `/health` 200 va `degraded`; Redis qaytgach `ok` (1 s dan keyin) |
| actionlint 1.7.7, `check-config.sh` | xatosiz |

Tuzatilgan topilma: `failover` drayveri bilan Redis o'chiq bo'lganda har API so'rovi ~5 s ketdi (har kesh amalida qayta urinish), shuning uchun `resilient` drayveri yozildi. `scripts/redis-ms.sh` ning birinchi ikki ishga tushirishi "Redis qaytgach `cache=ok` bo'lmadi" bilan yiqildi (so'rov `/health` ni qaytishdan 2 s keyin tekshirgan); skript endi 40 s gacha kutadi, uchinchi ishga tushirishda 1 s da o'tdi.

Sinalmagan: GitHub Actions'dagi Redis qadami (birinchi run'dan keyin); Redis'ning pod qayta ishga tushishi paytida parallel yuk; `REDIS_CIRCUIT_SECONDS` ning boshqa qiymatlari.

### A'zolar servisi (D-44), 2026-12-13

| Tekshiruv | Natija |
|---|---|
| `test-members` | 30 test, 124 assertion, hammasi o'tdi |
| `test-loans` | 45 test, 200 assertion, hammasi o'tdi (shundan 10 tasi `MembersServiceIntegrationTest`) |
| `test-books` | 33 test, 141 assertion, hammasi o'tdi |
| Pint | PASS (members 46, loans 62 fayl; books o'zgarmagan, 45) |
| Mavjud bazada migratsiya | eski `members` jadvali va ma'lumotlari saqlandi; members'da `allow_deleting_member_status`, loans'da `drop_loans_member_foreign_key` bajarildi (DONE) |
| Compose, gateway orqali: sog'liq | `/health`, `/health/books`, `/health/members` hammasi 200; tokensiz `/members` 401; ommaviy portda `/internal/members/1` 404 |
| Parallel limit | bitta a'zoga 6 ta turli kitob bir vaqtda berilganda: 3 ta 201 va 3 ta 409 `LOAN_LIMIT_REACHED`; `active_loans_count` = 3 |
| A'zo qoidalari | aktiv berilmali a'zoni o'chirish 409 `HAS_ACTIVE_LOANS`, rad etilgach holat `active`; bloklangan a'zoga berish 409 `MEMBER_BLOCKED`; qaytarilgach o'chirish 409 `HAS_LOAN_HISTORY`; tarixsiz a'zoni o'chirish 204, keyin 404 |
| members to'xtatilganda | berish 503 `DEPENDENCY_UNAVAILABLE`, kitob nusxasi o'zgarmadi (1), loans `/health` 200, `/members/{id}/loans` 503; qaytgach berish yana ishladi (409 limit) |
| Nusxalar | barcha sinov kitoblarida qaytarishdan keyin nusxalar to'liq (2 2 2 2 2 2 1) |
| `kubectl kustomize` + kubeconform (ci overlay) | 23 resurs, 23 to'g'ri |
| kind: deploy | books, members, loans, gateway 2/2 tayyor, uchala migratsiya Job'i bajarildi; `scripts/smoke-ms.sh` (a'zo qoidalari bilan kengaytirilgan) o'tdi; `scripts/redis-ms.sh` o'tdi |
| actionlint 1.7.7, `check-config.sh` | xatosiz; 24 tekshiruv, hammasi ok |

Tuzatilgan xatolar: (1) `Fine` modelida factory yo'q edi, test jarimani to'g'ridan-to'g'ri yaratadigan qilib o'zgartirildi; (2) kind'ga `docker build` ni `--target production`siz yuklaganimda test bosqichi image'i chiqdi va pod'lar `CrashLoopBackOff` bo'ldi; `make ms-kind-up` va CI `production` ni aniq ko'rsatadi, image to'g'ri yig'ilgach rollout o'tdi; (3) e2e skriptidagi ISBN uzunligi noto'g'ri edi (10 yoki 13 raqam kerak), skript to'g'rilandi va qayta ishga tushirildi.

Sinalmagan: GitHub Actions'dagi members qadamlari (birinchi run'da); berish va o'chirishning parallel raqobati (faqat qulf kaliti testi bor); `deleting` holatida jarayon uzilganda tiklanish (qo'lda); parallel yuk ostida qulf kutish vaqtlari.
