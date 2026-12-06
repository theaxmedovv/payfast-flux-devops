# Sinovlar E1-E6

Hamma natija 2026-11-29 kuni haqiqiy ishga tushirishdan olingan. Hech qaysi raqam taxminiy emas. Skriptlar repoda (`scripts/`), shuning uchun har sinovni qayta ishga tushirish mumkin.

## Muhit

| Qism | Qiymat |
|---|---|
| Mashina | bitta shaxsiy kompyuter, Windows 11, Docker Desktop (Docker 29.9.3) |
| Compose | `docker compose`, nginx porti `18080` (`NGINX_PORT`, kind 8080 ni band qilgani uchun) |
| Kubernetes | kind v0.24.0, bitta node (`kindest/node:v1.31.0`), `kubectl v1.31.0`, `make kind-up` bilan ko'tarilgan |
| Replikalar | `library-app` 3 ta; har podda `nginx` va `php-fpm` (PHP-FPM sozlamalari rasmiy `php:8.3-fpm` imidjining standarti, repoda o'zgartirilmagan) |
| Yuk sinovlari uchun | `API_RATE_LIMIT=100000` (aks holda 60/daqiqa limit 429 beradi) |
| Yuk | `scripts/load.sh`: har 0,1 s da `GET /api/v1/books`, 60 s (E2 da 70 s, E6 da 40 s) |

kind va kubectl bu mashinada o'rnatilmagan, ular Docker konteyneri ichida (`kind v0.24.0` golang bilan yig'ilgan) host Docker'iga ulanib ishlatildi. Natijalar bitta mashinadagi bitta node'ga tegishli; boshqa muhitda vaqtlar farq qiladi (ayniqsa DNS bilan bog'liq E3).

## Xulosa jadvali

| Sinov | Natija | Gipoteza | Topilgan bug |
|---|---|---|---|
| E1 scaling | 2 ta run: har birida 1 ta xato (`502`); tuzatishdan keyin 0 xato (2 run) | Qisman, tuzatishdan keyin tasdiqlandi | B-04 |
| E2 rolling update | 571 so'rovdan 10 ta `502`; tuzatishdan keyin 567 da 0 | Rad etildi, tuzatishdan keyin tasdiqlandi | B-04 |
| E3 baza uzilishi | 503 va restart yo'q: tasdiqlandi; lekin javob sekin, `/health/live` kechikdi | Qisman; tuzatishdan keyin `/health/live` tez, `/health` ~4 s | B-05 |
| E4 volume | Ma'lumot saqlandi (Compose va Kubernetes) | Tasdiqlandi | yo'q |
| E5 parallel so'rovlar | Aniq 1 ta `201` va 19 ta `409`; 3 ta `201` va 7 ta `409` (6 ta run) | Tasdiqlandi | yo'q |
| E6 pod o'ldirish | 0 xato, yangi pod 2,8 s da tayyor | Tasdiqlandi | yo'q |

## E1 - Scaling (Kubernetes)

Gipoteza: ko'payishda 0 xato; kamayishda preStop bo'lsa ham 0 xato.
Qadamlar: `scripts/e-kind.sh e1` (yuk 60 s; 10-soniyada 6 replika, 30-soniyada 1, 45-soniyada 3).

| Run | Jami | 2xx | Xato | Xato vaqti |
|---|---|---|---|---|
| 1 | 487 | 486 | 1 (`502`) | +30,2 s (scale 1 dan 0,1 s keyin) |
| 2 | 477 | 476 | 1 (`502`) | +30,2 s |

`restartCount` hamma konteynerda 0; oxirida 3/3 pod `2/2 Running`. Ko'payishda (10-soniya, 3 dan 6 gacha) xato yo'q. Xato ikkala runda ham aynan kamayish paytida, ya'ni pod o'chirila boshlagan vaqtda chiqdi.
Xulosa: gipoteza qisman tasdiqlandi. Sabab tahlili va tuzatish: B-04 (`docs/bugs.md`).

`kubectl top` va cAdvisor skrinshoti hali olinmagan (metrics-server o'rnatilmagan; skrinshot foydalanuvchi tomonidan, `docs/img/` ga).

## E2 - Rolling update (Kubernetes)

Gipoteza: `maxUnavailable: 0`, readiness va preStop tufayli 0 xato; `rollout undo` ham xatosiz.
Qadamlar: `scripts/e-kind.sh e2` (yuk 70 s; 10-soniyada `set image php-fpm=flux-library:v2`, 34,7-soniyada `rollout undo`). `v2` o'sha kodning boshqa tegi, maqsad rollout mexanizmini sinash.

| Voqea | Vaqt |
|---|---|
| `set image` | +10,0 s |
| rollout tugadi | +19,7 s |
| `rollout undo` | +34,7 s |
| undo tugadi | +41,8 s |

Natija: jami 571, 2xx 561, xato 10 (hammasi `502`). Birinchi xato +12,2 s, oxirgisi +42,7 s. `restartCount` 0; oxirida 3 pod `2/2 Running`.
Xulosa: gipoteza rad etildi, 0 xato kutilgan edi. Sabab bir xil: B-04.

## E3 - Baza uzilishi

Gipoteza: baza to'xtasa `/health` 503 qaytaradi, podlar restart bo'lmaydi, baza qaytgach tez tiklanadi.

### Compose (`scripts/e3-compose.sh`)

| Tekshiruv | Natija |
|---|---|
| `docker compose stop db`, keyin `/health` | HTTP 503 `{"status":"degraded","checks":{"database":"down"}}`, lekin taxminan **15,4 s** da (skriptdagi `curl -m 10` birinchi urinishda HTTP 000 berdi, shuning uchun vaqt uzoqroq timeout bilan alohida o'lchandi) |
| `/api/v1/books` (token bilan) | HTTP 503 `DB_UNAVAILABLE`, taxminan 15,3 s |
| `/health/live` | 200 |
| `docker compose ps` | `app` va `nginx` ishlashda davom etadi |
| `docker compose start db` dan `/health` 200 gacha | 0,7 s |
| 8 parallel `/api/v1/books` va 3 s dan keyin `/health/live` | HTTP 200, lekin taxminan **12,2 s** da; 8 ta so'rov taxminan 13-29 s da tugadi |

Sabab (o'lchangan): `db` konteyneri to'xtaganda `db` nomini hal qilish bu muhitda har bir qidiruvga taxminan 7,9 s oladi. PDO ulanish timeout'i (`DB_CONNECT_TIMEOUT=2`, `config/database.php`) DNS bosqichini qamramaydi. Resolver'ga `timeout:1 attempts:1` berilganda xuddi shu qidiruv taxminan 2,0 s oldi.

### Kubernetes (`scripts/e-kind.sh e3`)

| Tekshiruv | Natija |
|---|---|
| `scale statefulset/library-db --replicas=0` | `library-db-0` 0,7 s da o'chdi |
| app podlari | `READY 1/2` (3 ta pod), `restartCount` 0 |
| pod'ga to'g'ridan-to'g'ri `/health` | HTTP 503, `database: down`, **6,6 s** |
| `/health/live` | HTTP 200, 0,005 s |
| `/api/v1/books` | HTTP 503, 4,6 s |
| Service orqali `/health` | HTTP 000 (ulanish xatosi): hamma pod readiness'dan chiqqani uchun endpoint yo'q |
| 8 parallel so'rovdan 3 s keyin `/health/live` | HTTP 200, **11,0 s** (probe `timeoutSeconds: 3`) |
| `--replicas=1` dan Service orqali `/health` 200 gacha | 15,1 s |
| Barcha podlar `2/2` | 18,5 s |
| Oxirida `restartCount` | 0 |

Xulosa: 503, restart yo'qligi va tiklanish tasdiqlandi. Lekin DNS sekin bo'lganda javoblar sekin (4-15 s) va parallel so'rovlar PHP-FPM workerlarini band qilib, `/health/live` ni probe timeout'idan uzoqqa cho'zadi: davomli yuk bo'lsa liveness pod'ni restart qilishi mumkin edi (sinov davomida restart bo'lmadi, chunki yuk qisqa edi). Topilgan bug: B-05.

D-19 ga qo'shimcha savol (hamma pod readiness'dan chiqsa mijoz 503 emas, ulanish xatosini oladi): joriy variantda o'lchandi (Service orqali HTTP 000). Ikkinchi variant (readiness bazaga bog'liq emas) sinalmadi, shuning uchun D-19 o'zgarishsiz qoldi.

## E4 - Volume saqlanishi

Gipoteza: ma'lumot pod/konteyner qayta yaratilganda saqlanadi; `down -v` da yo'qoladi.

Compose (`scripts/e4-compose.sh`):

| Bosqich | Kitoblar soni |
|---|---|
| 3 ta kitob yaratildi | 3 |
| `docker compose down`, so'ng `up` | 3 |
| `docker compose rm -sf db`, so'ng `up` | 3 |
| Nazorat: `docker compose down -v`, so'ng `up` | 0 |

Kubernetes (`scripts/e-kind.sh e4`): 3 ta kitob yaratildi; `kubectl delete pod library-db-0`: pod uid o'zgardi, PVC `data-library-db-0` o'sha uid (`83ba5362-...`) va `Bound`, kitoblar soni 3.
Xulosa: tasdiqlandi. Nazorat `make reset` nega tasdiq so'rashini ko'rsatadi.

## E5 - Bir vaqtdagi so'rovlar

Gipoteza: `total_copies = 1` kitobga 20 parallel so'rovdan aniq 1 tasi `201`; bitta a'zo 10 kitob oladigan bo'lsa (`MAX_ACTIVE_LOANS=3`) aniq 3 tasi `201`.
Qadamlar: `scripts/e5-concurrency.sh`, Compose'da 3 marta va Kubernetes'da (3 replika) 3 marta.

| Muhit | 1-holat | `available_copies` | 2-holat |
|---|---|---|---|
| Compose, 3 run | har safar 1 x `201`, 19 x `409` | 0 | har safar 3 x `201`, 7 x `409` |
| Kubernetes, 3 run | har safar 1 x `201`, 19 x `409` | 0 | har safar 3 x `201`, 7 x `409` |

Xulosa: tasdiqlandi. Atomik `UPDATE` va a'zo qatori qulfi (D-08) ishlaydi, `available_copies` hech qachon manfiy bo'lmadi.

## E6 - Pod o'ldirish

Gipoteza: pod o'chirilsa Deployment yangisini yaratadi va xato kam yoki yo'q.
Qadamlar: `scripts/e-kind.sh e6` (yuk 40 s, 10-soniyada `kubectl delete pod`).

Natija (1 ta run): jami 328, 2xx 328, xato 0. Pod 10,0 s da o'chirildi, Ready podlar soni 3 ga 12,8 s da qaytdi (2,8 s).
Xulosa: tasdiqlandi. Eslatma: sinov faqat bir marta o'tkazildi; E1 da kamayish paytida chiqqan 502 bu yerda uchramadi, lekin bu B-04 yo'qligini isbotlamaydi (bitta run).

## Tuzatishdan keyin qayta o'lchash (PR-11)

B-04 va B-05 tuzatilgach (php-fpm `preStop: sleep 8`, nginx'da `/health/live`, DNS `timeout:1 attempts:1`) E1, E2, E3 va E6 o'sha skriptlar va o'sha yuk bilan qayta ishga tushirildi. Muhit o'zgarmagan (bir mashina, kind v0.24.0, Compose). Xom natijalar shu fayldagi jadvallarda.

| Sinov | Oldin | Keyin |
|---|---|---|
| E1 scaling, run 1 | 487 so'rov, 1 ta `502` (+30,2 s) | 484 so'rov, 0 xato |
| E1 scaling, run 2 | 477 so'rov, 1 ta `502` (+30,2 s) | 482 so'rov, 0 xato |
| E2 rolling update va undo | 571 so'rov, 10 ta `502` | 567 so'rov, 0 xato |
| E6 pod o'chirish | 328 so'rov, 0 xato, tayyor 2,8 s | 321 so'rov, 0 xato, tayyor 2,8 s |
| `restartCount` (hamma sinov) | 0 | 0 |

E3 Kubernetes (statefulset 0 replika), shu pod'ga to'g'ridan-to'g'ri:

| O'lchov | Oldin | Keyin |
|---|---|---|
| `/health` (503) | 6,6 s | 4,0 s |
| `/api/v1/books` (503) | 4,6 s | 4,0 s |
| `/health/live` | 0,005 s | 0,003 s |
| 8 parallel so'rovdan 3 s keyin `/health/live` | 11,0 s | 0,002 s |
| Service orqali `/health` 200 gacha (`--replicas=1` dan) | 15,1 s | 16,1 s |
| Barcha podlar Ready | 18,5 s | 17,3 s |
| `restartCount` | 0 | 0 |

E3 Compose (db to'xtatilgan):

| O'lchov | Oldin | Keyin |
|---|---|---|
| `/health` (503) | taxminan 15,4 s | 4,0 s |
| `/api/v1/books` (503) | taxminan 15,3 s | 4,0 s |
| `/health/live` | 200 | 200, 0,003 s (javob `{"status":"ok"}`, nginx'dan) |
| 8 parallel so'rovdan 3 s keyin `/health/live` | taxminan 12,2 s | 0,004 s |
| 8 parallel API so'rovi | taxminan 13-29 s | 4,0-8,8 s |
| `docker compose start db` dan `/health` 200 gacha | 0,7 s | 0,1 s |

Xulosa:

- B-04 yopildi: E1 (2 run) va E2 da 0 xato. Namuna kichik (har sinov 1-2 run), shuning uchun "0 xato" mazkur o'lchovlardagi natija, matematik kafolat emas.
- B-05 qisman yopildi: `/health/live` parallel yuk ostida ham tez va podlar restart bo'lmaydi (asosiy xavf yo'qoldi). Lekin baza o'chiq bo'lganda `/health` va API baribir ~4 s da 503 qaytaradi. Bu 4 s sababi ajratilmadi (DNS opsiyalari 15 s ni 4 s ga tushirdi, qolganini alohida tekshirish kerak). 8 parallel so'rov 5 ta FPM worker bo'lgani uchun navbatda turadi, shuning uchun oxirgisi 8,8 s.
- Tiklanish vaqtlari (16,1 s va 0,1 s) shu mashinadagi tabiiy tebranish doirasida; ular tuzatishdan yaxshilanmadi va yomonlashmadi deb da'vo qilinmaydi.
