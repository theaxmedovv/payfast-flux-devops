# Arxitektura qarorlari (ADR)

Har qaror: kontekst, qaror, muqobillar, oqibatlar. Yangi qaror oxiriga keyingi raqam bilan qo'shiladi; shablon: quyida. Sana qaror repoga yozilgan kunni bildiradi.

```
## D-XX — Qaror nomi
Sana: YYYY-MM-DD · Holat: Qabul qilingan · Muallif: <ism>

Kontekst: ...
Qaror: ...
Muqobillar: ...
Oqibatlar: ...
```

| ID | Qaror | Holat |
|---|---|---|
| D-01 | PHP + Laravel | Qabul qilingan |
| D-02 | PostgreSQL | Qabul qilingan |
| D-03 | `available_copies` hisoblagich | Qabul qilingan |
| D-04 | Muallif alohida jadval emas | Qabul qilingan |
| D-05 | Pul butun son | Qabul qilingan |
| D-06 | Jarima stavkasi nusxalanadi | Qabul qilingan |
| D-07 | Jarima Toshkent kalendar kuni bo'yicha | Qabul qilingan |
| D-08 | Atomik UPDATE + a'zo qulfi | Qabul qilingan |
| D-09 | Yagona JSON xato formati | Qabul qilingan |
| D-10 | 409 biznes qoida, 422 validatsiya | Qabul qilingan |
| D-11 | Statik API token | Qabul qilingan |
| D-12 | URL'da versiya | Qabul qilingan |
| D-13 | Testlar haqiqiy PostgreSQL'da | Qabul qilingan |
| D-14 | GitHub Flow, squash, Conventional Commits | Qabul qilingan |
| D-15 | Organization repo | O'zgartirilgan (D-27) |
| D-16 | Multi-stage Dockerfile, Alpine, root'siz | Qabul qilingan |
| D-17 | Nginx + PHP-FPM tuzilishi | Qabul qilingan |
| D-18 | Migratsiya alohida | Qabul qilingan |
| D-19 | Liveness bazaga bog'liq emas | Qabul qilingan |
| D-20 | Baza StatefulSet + PVC | Qabul qilingan |
| D-21 | Secret repoga kirmaydi | Qabul qilingan |
| D-22 | Monitoring: cAdvisor | Qisman (bonus bajarilmagan) |
| D-23 | Loglar stderr'ga | Qabul qilingan |
| D-24 | Image tegi git SHA | Qabul qilingan |
| D-25 | preStop va graceful shutdown | Qabul qilingan |
| D-26 | Jamoa 3 faol a'zo | Qabul qilingan |
| D-27 | Shaxsiy repo | Qabul qilingan |
| D-28 | Ish tartibi | Qabul qilingan |
| D-29 | Nginx qat'iy `SCRIPT_FILENAME` | Qabul qilingan |
| D-30 | Veb-konsol `GET /` | Qabul qilingan |
| D-31 | Rate limit sozlanadigan, replika bo'yicha | Qabul qilingan |
| D-32 | Tokensiz marshrutlar va fallback | Qabul qilingan |
| D-33 | `composer.lock` dan emoji olib tashlanadi | Qabul qilingan |
| D-34 | Berilma tarixi bor kitob/a'zo o'chirilmaydi | Qabul qilingan |
| D-35 | CI bazasi parolsiz (trust) | Qabul qilingan |
| D-36 | Image'da kod faqat o'qiladi | Qabul qilingan |
| D-37 | Seed faqat bo'sh bazaga | Qabul qilingan |
| D-38 | Liveness nginx'da va DNS timeout'i qisqa | Qabul qilingan |
| D-39 | Ruleset: Code Owners review talab qilinmaydi, bypass yo'q | Qabul qilingan |
| D-40 | CI bekor qilish faqat PR'larda | Qabul qilingan |
| D-41 | Ikki servisga bo'lish: books va loans | Qabul qilingan |
| D-42 | Mikroservislar uchun k8s va CI: alohida namespace, job nomlari o'zgarmaydi | Qabul qilingan |
| D-43 | Redis: kesh va umumiy tezlik cheklovi, o'chganda zaxira kesh (circuit) | Qabul qilingan |
| D-44 | A'zolar alohida servis: advisory qulf, ikki bosqichli o'chirish | Qabul qilingan |
| D-45 | React veb-interfeysi: alohida ilova, bitta origin (nginx proksi), Compose'da | Qabul qilingan |

---

## D-01 — PHP + Laravel
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: API, validatsiya, migratsiya, test va konteyner ekotizimi tez kerak; jamoa PHP biladi.
Qaror: PHP 8.3 va Laravel (loyiha boshlangan paytdagi joriy barqaror versiya; aniq versiya `composer.lock` da).
Muqobillar: Node.js (Express/Nest), Python (FastAPI).
Oqibatlar: Eloquent, FormRequest, `artisan test` tayyor; PHP-FPM bilan ishlatish uchun Nginx kerak (D-17).

## D-02 — PostgreSQL, MySQL emas
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: "bir a'zo bir kitobning ikkita aktiv nusxasini ola olmaydi" qoidasi (BR-6) va nusxa hisobi baza darajasida himoyalanishi kerak.
Qaror: PostgreSQL 16: partial unique index (`WHERE returned_at IS NULL`), CHECK cheklovlari, tranzaksiyali DDL.
Muqobillar: MySQL (partial index yo'q), SQLite (alohida xulq, `FOR UPDATE` yo'q).
Oqibatlar: testlar ham PostgreSQL'da (D-13); migratsiyalarda xom SQL CHECK va indekslar bor.

## D-03 — `available_copies` hisoblagich
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: BR-1 uchun bo'sh nusxani tez va atomik aniqlash kerak.
Qaror: `books.total_copies` va `books.available_copies` ustunlari, `CHECK 0 <= available <= total`.
Muqobillar: har nusxa uchun `book_copies` jadvali.
Oqibatlar: oddiy so'rovlar; hisobning to'g'riligi tranzaksiya va CHECK bilan ta'minlanadi; nusxani alohida kuzatib bo'lmaydi (v1 uchun kerak emas).

## D-04 — Muallif v1 da alohida jadval emas
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: v1 doirasi kitob, a'zo, berish va jarimadan iborat.
Qaror: `books.author` oddiy matn ustuni.
Muqobillar: `authors` jadvali va ko'p-ko'pga bog'lanish.
Oqibatlar: muallif bo'yicha qidiruv matn bilan; keyingi versiyada ajratish mumkin.

## D-05 — Pul butun son
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: jarima so'mda, tiyin yo'q; float yaxlitlash xatosi beradi.
Qaror: `INTEGER` ustunlar (`fines.amount`, `rate_per_day`), `CHECK amount = days_overdue * rate_per_day`.
Muqobillar: `DECIMAL`, float.
Oqibatlar: hisob aniq; boshqa valyuta kerak bo'lsa ustun turi qayta ko'riladi.

## D-06 — Jarima stavkasi `fines` ga nusxalanadi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: `FINE_PER_DAY` keyin o'zgarsa eski jarimalar o'zgarmasligi kerak.
Qaror: har jarima yozuvida hisoblangan paytdagi `rate_per_day` saqlanadi.
Muqobillar: har safar joriy stavkadan qayta hisoblash.
Oqibatlar: tarix barqaror; T16 testi stavka nusxasini tekshiradi.

## D-07 — Jarima Toshkent kalendar kuni bo'yicha
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: baza vaqti UTC, kutubxona Toshkentda; soat farqi (UTC+5) bir kunlik xato berishi mumkin.
Qaror: `kechikish = max(0, qaytarilgan_sana - muddat_sanasi)`, sanalar `Asia/Tashkent` kalendar kuni sifatida; soat hisobga olinmaydi. Hisob faqat `FineCalculator` da (sof sinf).
Muqobillar: UTC sanasi; soat bo'yicha hisob.
Oqibatlar: T18-T20 turli sanalarni tekshiradi; T20 UTC tuzog'ini ushlaydi.

## D-08 — Oxirgi nusxani atomik UPDATE bilan berish
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: ikki kutubxonachi bir vaqtda oxirgi nusxani berishi mumkin.
Qaror: tranzaksiyada a'zo qatorini `FOR UPDATE` bilan qulflash, so'ng `UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0`; CHECK va partial unique index oxirgi himoya.
Muqobillar: `book_copies` jadvali; SERIALIZABLE tranzaksiya; Redis qulfi.
Oqibatlar: qo'shimcha infratuzilma kerak emas; poyga E5 sinovi bilan tekshiriladi.

## D-09 — Yagona JSON xato formati
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: mijoz xatoni mashina o'qiydigan kod bilan ajratishi kerak.
Qaror: `{"error": {"code", "message", "details"}}`; `details` bo'sh bo'lsa `{}`. Hamma istisno `ApiError` orqali shu shaklga o'tadi.
Muqobillar: Laravel standart xato javoblari; RFC 7807.
Oqibatlar: kodlar README'da jadvalda; 404, 401, 429, 503 ham shu shaklda.

## D-10 — 409 biznes qoida, 422 validatsiya
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: "so'rov to'g'ri, lekin holat ruxsat bermaydi" va "so'rov noto'g'ri" farqlanishi kerak.
Qaror: biznes qoida buzilsa 409 (`NO_COPIES_AVAILABLE`, `LOAN_LIMIT_REACHED` va boshqalar), validatsiya xatosi 422; URL'dagi ID topilmasa 404, tanadagi mavjud bo'lmagan ID 422.
Muqobillar: hammasi 400 yoki 422.
Oqibatlar: testlar HTTP kod va `code` ni birga tekshiradi.

## D-11 — Statik API token
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: v1 da foydalanuvchi hisoblari yo'q, faqat kutubxonachi tizimi API'ga kiradi.
Qaror: `API_TOKEN` env'dan, `Authorization: Bearer` va `hash_equals`; token sozlanmagan bo'lsa hamma so'rov 401.
Muqobillar: Sanctum, JWT.
Oqibatlar: ruxsatlar foydalanuvchi darajasida emas; token almashtirish env o'zgartirish bilan (OPERATIONS.md).

## D-12 — URL'da versiya
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: API keyin o'zgarishi mumkin.
Qaror: barcha endpointlar `/api/v1` ostida (`/health` va `/` dan tashqari).
Muqobillar: sarlavha bilan versiya.
Oqibatlar: v2 alohida prefiks bilan qo'shiladi.

## D-13 — Testlar haqiqiy PostgreSQL'da
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: partial index, CHECK va `FOR UPDATE` SQLite'da boshqacha ishlaydi.
Qaror: testlar alohida `library_test` bazasida PostgreSQL 16 bilan (lokal Compose'da va CI service'da).
Muqobillar: SQLite in-memory.
Oqibatlar: testlar sekinroq, lekin haqiqiy cheklovlarni tekshiradi.

## D-14 — GitHub Flow, squash, Conventional Commits
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Maxmudjon

Kontekst: 3 kishilik jamoa; auditor tarixdan jarayonni ko'radi.
Qaror: `main` doim ishlaydigan; qisqa branch, PR, yashil CI, 1 approval, squash merge; commit va PR sarlavhasi Conventional Commits.
Muqobillar: Git Flow; to'g'ridan-to'g'ri `main` ga push.
Oqibatlar: CHANGELOG sarlavhalardan yig'iladi; har PR bitta odamniki.

## D-15 — Organization repo
Sana: 2026-11-29 · Holat: O'zgartirilgan (D-27) · Muallif: Maxmudjon

Kontekst: asl rejada rollarni ajratish uchun GitHub Organization ko'zda tutilgan edi.
Qaror: bekor qilindi, D-27 ga qarang.
Muqobillar: shaxsiy repo.
Oqibatlar: `docs/access.md` da cheklov yozilgan.

## D-16 — Multi-stage Dockerfile, Alpine, root'siz
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: image kichik va xavfsiz bo'lishi, test va production alohida bo'lishi kerak.
Qaror: `vendor` (composer), `production` (php:8.3-fpm-alpine, `www-data`) va `test` bosqichlari; production'da dev paketlar, `tests/` va `.env` yo'q.
Muqobillar: bitta bosqich; Debian asosli image.
Oqibatlar: o'lchangan hajm 191 MB (`docker images`, Docker 29), 150 MB maqsadidan katta; asosiy qism PHP bazasi va ~38 MB vendor.

## D-17 — Nginx + PHP-FPM tuzilishi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: PHP-FPM HTTP gapirmaydi, old tomonda Nginx kerak.
Qaror: Compose'da alohida servislar (`nginx`, `app`); Kubernetes'da bitta podda ikki konteyner (`PHP_FPM_HOST=127.0.0.1`). Nginx konfiguratsiyasi shablon, bitta manba.
Muqobillar: Apache + mod_php; FrankenPHP; Nginx image'ida kod nusxasi.
Oqibatlar: Nginx'da ilova kodi yo'q (D-29).

## D-18 — Migratsiya alohida
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: har replika ishga tushganda migratsiya yurgizilsa poyga va keraksiz yuk bo'ladi.
Qaror: migratsiya Compose'da `migrate` servisi, Kubernetes'da `library-migrate` Job'i (`backoffLimit: 6`); `entrypoint.sh` migratsiya qilmaydi.
Muqobillar: entrypoint ichida; init container.
Oqibatlar: Job o'zgarmas resurs, yangi versiyada qayta yaratiladi. Haqiqiy run'da baza hali tayyor bo'lmaganda Job ikki marta qayta urindi va uchinchisida tugadi.

## D-19 — Liveness bazaga bog'liq emas
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: baza tushganda podlar bekorga qayta ishga tushmasligi kerak.
Qaror: readiness `/health` (bazani tekshiradi), liveness `/health/live` (faqat jarayon).
Muqobillar: ikkalasi ham `/health`.
Oqibatlar: kind'da `library-db-0` o'chirilganda `/health` 503, `/health/live` 200 qaytdi va app podlari restart bo'lmadi (PR-07 tekshiruvi). E3 sinovi shuni rasmiy takrorlaydi. Yangilanish (PR-11): liveness endi nginx'ning o'zida javoblanadi, qarang D-38.

## D-20 — Baza StatefulSet + PVC
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: baza ma'lumoti pod o'chganda yo'qolmasligi kerak.
Qaror: `library-db` StatefulSet, 1Gi `volumeClaimTemplates`, headless Service; `PGDATA` PVC ichidagi papkada.
Muqobillar: Deployment + PVC; tashqi boshqariladigan baza.
Oqibatlar: pod qayta yaratilganda ma'lumot saqlandi (kind'da tekshirilgan); bitta replika, HA yo'q.

## D-21 — Secret repoga kirmaydi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: sirlar repoga tushsa tarixda qoladi.
Qaror: repoda faqat `.env.example` va `secret.example.yaml` (`change-me`); haqiqiy sirlar `openssl rand` bilan lokal va CI'da yaratiladi; gitleaks CLI butun tarixni tekshiradi. GitHub Action o'rniga rasmiy Docker image ishlatiladi (organization'da litsenziya kaliti kerak bo'lmasligi uchun).
Muqobillar: sealed-secrets, SOPS, Vault.
Oqibatlar: `secret.example.yaml` `kustomization.yaml` ga kiritilmaydi.

## D-22 — Monitoring: cAdvisor
Sana: 2026-11-29 · Holat: Qisman · Muallif: Mirzohid

Kontekst: konteyner CPU/RAM'ini ko'rish kerak.
Qaror: Compose'da `cadvisor` (8081). Prometheus va Grafana (bonus) bajarilmadi.
Muqobillar: Prometheus + Grafana; `docker stats`.
Oqibatlar: Docker Desktop (Windows) da cAdvisor metrikalari to'liq bo'lmasligi mumkin; servis 200 beradi.

## D-23 — Loglar stderr'ga
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: konteynerda log fayli yo'qoladi va yozish huquqini talab qiladi.
Qaror: `LOG_CHANNEL=stderr`; `docker logs` va `kubectl logs` ishlaydi.
Muqobillar: kunlik fayl, syslog.
Oqibatlar: `readOnlyRootFilesystem` bilan mos (D-36).

## D-24 — Image tegi git SHA
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: `latest` qaysi kod ekanini aytmaydi.
Qaror: CI image'ni `ghcr.io/<repo>:<sha>` deb teglaydi va `main` ga push bo'lgandagina GHCR'ga yuklaydi; joblar o'rtasida `.tar` artifact; release `:<versiya>`. Lokal tag `local`.
Muqobillar: `latest`; branch nomi.
Oqibatlar: har image commit'ga bog'lanadi.

## D-25 — preStop va graceful shutdown
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: pod o'chayotganda Service endpoint'lardan chiqib ulgurmasa so'rovlar uziladi.
Qaror: Nginx konteynerida `preStop: sleep 5`, `terminationGracePeriodSeconds: 30`, `maxUnavailable: 0`.
Muqobillar: preStop'siz.
Oqibatlar: E1 sinovi rolling update paytida xatolarni o'lchaydi (`docs/experiments.md`).
Yangilanish (PR-11): E1/E2 da php-fpm'da preStop yo'qligi 502 berdi (B-04); php-fpm konteynerida ham `preStop: sleep 8` qo'shildi, qarang D-38.

## D-26 — Jamoa 3 faol a'zo
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Maxmudjon

Kontekst: asl reja 4 kishi uchun yozilgan, jamoada 3 faol a'zo.
Qaror: rollar birlashtirildi: Tech Lead + dasturchi; QA + DevOps; PO + hujjat + xavfsizlik.
Muqobillar: 4-a'zo o'rniga tashqi odam.
Oqibatlar: `docs/team-charter.md` shu taqsimotni yozadi.

## D-27 — Shaxsiy repo
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: mavjud repo `theaxmedovv/payfast-flux-devops`; topshiriq nomlash qoidasi `payfast-<nom>-devops`.
Qaror: shaxsiy repo ishlatiladi, Organization emas (D-15 o'zgardi).
Muqobillar: yangi Organization.
Oqibatlar: rollarni ajratib bo'lmaydi, bu `docs/access.md` da ochiq yozilgan; ruleset va CODEOWNERS bilan kamaytiriladi.

## D-28 — Ish tartibi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Maxmudjon

Kontekst: loyiha ishlamasdan turib jarayon hujjatlari yozilsa foydasiz.
Qaror: avval ishlaydigan dastur va Docker (PR-01..05), keyin CI va Kubernetes (PR-06, 07), keyin jarayon hujjatlari (PR-08, 09), sinovlar (PR-10, 11), yakuniy hujjatlar va `v1.0.0` (PR-12).
Muqobillar: hujjatdan boshlash.
Oqibatlar: har PR mantiqiy bir butun, lekin bitta odamniki.

## D-29 — Nginx qat'iy `SCRIPT_FILENAME`
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: Nginx konteynerida ilova kodi yo'q, `try_files` fayl mavjudligini tekshira olmaydi.
Qaror: `fastcgi_param SCRIPT_FILENAME /var/www/html/public/index.php;`, hamma so'rov `index.php` ga ketadi. `kubeconform` kustomize chiqishida ishlaydi: `kubectl kustomize k8s/overlays/ci | kubeconform -strict -summary -ignore-missing-schemas -`.
Muqobillar: Nginx'ga `public/` nusxasi; umumiy volume.
Oqibatlar: statik fayl yo'q (API uchun kerak emas).

## D-30 — Veb-konsol `GET /`
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: brauzerda API holati va endpointlarni ko'rsatadigan sahifa foydali.
Qaror: Blade sahifa, CSS va JS bitta faylda, tashqi resursiz (oflayn), tokensiz; API doirasini o'zgartirmaydi, biznes funksiyalari faqat REST API'da.
Muqobillar: sahifasiz; alohida frontend.
Oqibatlar: sahifa uchun test (HTML qaytadi, emoji yo'q) PR-10 da qo'shiladi.

## D-31 — Rate limit sozlanadigan, replika bo'yicha
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: suiiste'molni cheklash kerak, Redis esa v1 doirasida yo'q.
Qaror: `API_RATE_LIMIT` (standart 60/daqiqa, IP bo'yicha), kesh `file`; har replikada alohida hisoblanadi.
Muqobillar: Redis; Nginx limit.
Oqibatlar: 3 replikada samarali limit taxminan 3 baravar katta; `SECURITY.md` da ma'lum cheklov.

## D-32 — Tokensiz marshrutlar va fallback
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: `/health` va `/` tokensiz, `/api/v1` tokenli; mavjud bo'lmagan manzil ichki tuzilmani oshkor qilmasligi kerak.
Qaror: tokensiz marshrutlar sessiyasiz yuklanadi; `/api/v1/{any}` fallback tokenni avval tekshiradi, shuning uchun mavjud bo'lmagan manzil ham tokensiz 401 beradi.
Muqobillar: hamma uchun 404.
Oqibatlar: 404 faqat autentifikatsiyadan o'tganlarga.

## D-33 — `composer.lock` dan emoji olib tashlanadi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: ba'zi paket tavsiflarida emoji bor, loyiha qoidasi emoji'ni taqiqlaydi.
Qaror: belgilar `composer.lock` dan olib tashlanadi; `content-hash` o'zgarmaydi (tavsif unga kirmaydi).
Muqobillar: tekshiruvdan lockfile'ni chiqarish.
Oqibatlar: `composer update` keyin belgilarni qaytarishi mumkin; emoji tekshiruvi buni ushlaydi.

## D-34 — Berilma tarixi bor kitob/a'zo o'chirilmaydi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: BR-8 faqat aktiv berilmani to'sadi; qaytarilgan berilmalar FK `RESTRICT` bilan 500 berishi mumkin edi.
Qaror: tarixi bor kitob yoki a'zo o'chirilmaydi: `409 HAS_LOAN_HISTORY`.
Muqobillar: `ON DELETE CASCADE`; soft delete.
Oqibatlar: tarix saqlanadi; arxivlash keyingi versiyada.

## D-35 — CI bazasi parolsiz (trust)
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: workflow ichida parol literali yozilsa gitleaks va audit uchun xavfli ko'rinish beradi.
Qaror: `test` job'idagi PostgreSQL service `POSTGRES_HOST_AUTH_METHOD: trust` bilan ko'tariladi; baza vaqtinchalik va faqat runner ichida (`127.0.0.1`).
Muqobillar: repo secret; workflow'da literal parol.
Oqibatlar: parolsiz ulanish lokal takrorlandi (20 test o'tdi); bu usul faqat CI uchun.

## D-36 — Image'da kod faqat o'qiladi
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: Windows'dan kelgan fayl ruxsatlari (`dr-xr-xr-x`) `package:discover` ni yiqitdi; kod `www-data` ga tegishli bo'lsa ilova o'z kodini o'zgartira oladi.
Qaror: kod root'ga tegishli (katalog 755, fayl 644), faqat `storage` va `bootstrap/cache` `www-data` ga yoziladi; Kubernetes'da `readOnlyRootFilesystem` va `emptyDir`.
Muqobillar: butun papka `www-data` ga.
Oqibatlar: test bosqichida papka `www-data` ga o'tkaziladi (composer install uchun); production'ga ta'sir qilmaydi.

## D-37 — Seed faqat bo'sh bazaga
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: `make seed` to'ldirilgan bazada email takrorlanib butun tranzaksiya orqaga qaytdi.
Qaror: baza bo'sh bo'lmasa seeder ogohlantirish chiqarib o'tkazib yuboradi (`make reset` tavsiya qilinadi).
Muqobillar: har yozuvni `updateOrCreate` qilish.
Oqibatlar: mavjud ma'lumotga tegilmaydi; demo ma'lumot faqat toza bazada.

## D-38 — Liveness nginx'da va DNS timeout'i qisqa
Sana: 2026-11-29 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: E3 sinovida baza o'chiq bo'lganda nomni hal qilish ~8 s olib, PHP-FPM workerlarini band qildi va PHP orqali javob beradigan `/health/live` 11-12 s ga cho'zildi (probe `timeoutSeconds: 3`). E1/E2 da esa pod o'chirilganda php-fpm nginx'dan oldin to'xtab, 502 chiqdi (`docs/bugs.md`, B-04 va B-05).
Qaror: nginx `/health/live` ni o'zi javoblaydi (`location = /health/live`, PHP-FPM ga bormaydi); Compose `app` servisida `dns_opt: [timeout:1, attempts:1]`, Kubernetes pod'ida `dnsConfig.options` (timeout 1, attempts 1); php-fpm konteynerida ham `preStop: sleep 8` (nginx'nikidan uzoq). PHP'dagi `/health/live` marshruti qoladi (ilova alohida ishga tushirilganda ham javob beradi).
Muqobillar: faqat DNS opsiyalari; FPM workerlar sonini oshirish (muammoni yashiradi, tuzatmaydi); `/health` ni ham nginx'da keshlash.
Oqibatlar: baza o'chiq bo'lganda `/health/live` 0,003 s da javob beradi. Kamchilik: nginx liveness php-fpm holatini ko'rsatmaydi, shuning uchun php-fpm uchun alohida TCP 9000 liveness bor (o'zgarmagan). Baza o'chiq bo'lganda `/health` va API 503 ni baribir ~4 s da qaytaradi; qolgan 4 s sababi ajratilmagan. Regressiya: `scripts/check-config.sh` CI `test` job'ida.

## D-39 — Ruleset: Code Owners review talab qilinmaydi, bypass yo'q
Sana: 2026-12-06 · Holat: Qabul qilingan · Muallif: Maxmudjon

Kontekst: `main-require-pr` rulesetida Code Owners review yoqilgan edi; `CODEOWNERS` da hamma fayl bitta odamga berilgani uchun merge to'xtadi (B-06).
Qaror: Code Owners review talab qilinmaydi; PR, 1 approval va 4 ta majburiy check qoladi; bypass ro'yxati bo'sh (adminga ham amal qiladi).
Muqobillar: `CODEOWNERS` ni jamoaga bo'lish; Code Owners review qoldirish.
Oqibatlar: `CODEOWNERS` faqat review so'rash uchun ishlatiladi, majburlamaydi. Shaxsiy repoda rollarni ajratib bo'lmaydi (D-27), shuning uchun approve'ni jamoa a'zolari beradi.

## D-40 — CI bekor qilish faqat PR'larda
Sana: 2026-12-06 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: `cancel-in-progress: true` tez ketma-ket `main` push'larida oldingi run'ni to'xtatdi (B-07).
Qaror: `cancel-in-progress` faqat `pull_request` hodisasida; `main` ga push run'lari oxirigacha ishlaydi.
Muqobillar: concurrency'ni butunlay olib tashlash.
Oqibatlar: PR'dagi eski run'lar baribir bekor bo'ladi (resurs tejaladi); `main` da har commit uchun to'liq CI va GHCR image chiqadi.

## D-41 — Ikki servisga bo'lish: books va loans
Sana: 2026-12-13 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: loyihani mikroservis ko'rinishida ko'rsatish kerak. Monolitda `LoanService` a'zo, berilma, kitob va jarimaga bitta tranzaksiyada tegadi.
Qaror: servislar `books` (kitoblar va nusxalar) va `loans` (a'zolar, berilmalar, jarimalar). Chegara a'zo va berilma tomonda, chunki a'zo qulfi, limit va jarima bir bazada qoladi va faqat nusxani band qilish HTTP chaqiruviga aylanadi. Kod monolitdan nusxalab qirqildi (`services/`). Bitta PostgreSQL, jadval egaligi bo'yicha bo'lingan, `loans.book_id` FK'siz. Servislar gateway'ning ichki portida (8081) bir-birini chaqiradi; ommaviy portda `/api/v1/internal` yopiq. Monolit va uning k8s/CI qismi o'zgarishsiz qoladi.
Muqobillar: har servisga alohida baza (hozir kerak emas, ma'lumot ko'chirish murakkab); 3 servis (members alohida): a'zo qulfi va limit tekshiruvi servislar orasiga chiqib, tranzaksiya murakkablashardi; bitta kod bazasi va rol o'zgaruvchisi (haqiqiy ajratish emas).
Oqibatlar: berish/qaytarish tranzaksiyasi servislar orasida bo'linadi (kompensatsiya va 503, cheklovlar `docs/microservices.md` da). Kod takrorlanadi (har servisda Laravel). Servislar bir `API_TOKEN` ishlatadi.

## D-42 — Mikroservislar uchun k8s va CI
Sana: 2026-12-13 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: D-41 dan keyin books va loans uchun manifest va CI kerak. Ruleset `secret-scan`, `test`, `docker-build`, `k8s-kind` nomlarini majburiy qiladi.
Qaror: manifestlar `k8s/ms/` ostida, namespace `library-ms`; monolit `library` da o'zgarishsiz. Servis pod'larida faqat php-fpm, kirish alohida gateway Deployment'ida (Nginx). Ichki 8081 porti alohida `gateway-internal` Service'ida, ommaviy Service NodePort bo'lganda ham tashqariga chiqmaydi. CI job nomlari o'zgarmaydi; matritsa o'rniga har job ichida ketma-ket qadamlar (monolit, books, loans), k8s-kind bitta klasterda ikkala namespace'ni deploy qiladi.
Muqobillar: har servisga alohida CI job (ruleset'ni yangilash kerak bo'ladi); matritsa (job nomi `test (books)` ko'rinishida o'zgaradi va majburiy check yo'qoladi); monolitni olib tashlash (v1.0.0 yo'li tekshirilmay qoladi).
Oqibatlar: CI uzoqroq ishlaydi (monolit va ikki servis ketma-ket); gateway ConfigMap shablonning nusxasi, drift `scripts/check-config.sh` bilan ushlanadi; db StatefulSet ikki namespace'da takrorlanadi.

## D-43 — Redis: kesh va umumiy tezlik cheklovi
Sana: 2026-12-13 · Holat: Qabul qilingan · Muallif: Mirzohid

Kontekst: D-31 da tezlik cheklovi har replikaning o'z fayl keshida edi, shuning uchun ikki replikada haqiqiy chegara ikki baravar bo'lardi. Mikroservislarda (D-41) har servis 2 replikada ishlaydi.
Qaror: faqat mikroservis variantida kesh va tezlik cheklovi Redis'da (`redis:7-alpine`, parol, saqlash o'chirilgan, 64 MB, `allkeys-lru`). Klient `predis` (PHP kengaytmasi kerak emas, image o'zgarmaydi). Redis o'chsa ilova yiqilmasligi uchun `resilient` kesh drayveri: `redis` yoki `file`. Laravel'ning `failover` drayveri har amalda Redis'ni qayta urinadi; tezlik cheklovi bir so'rovda bir necha amal qiladi, Compose'da Redis o'chiq bo'lganda har so'rov ~5 s ketdi. Shuning uchun `App\Support\ResilientCacheStore`: Redis xato bergach 10 s (`REDIS_CIRCUIT_SECONDS`) chetlab o'tiladi, holat konteyner/pod ichidagi faylda. `/health` ga `checks.cache` qo'shildi (`ok`, `degraded`, `local`), u tayyorlikka ta'sir qilmaydi: readiness faqat bazaga bog'liq (D-19). Monolit o'zgarmadi.
Muqobillar: Laravel `failover` drayveri o'zi (har so'rovda sekinlashadi, o'lchandi); Redis o'chganda 503 qaytarish (kitob va a'zo o'qish ishlamay qolardi); Redis Sentinel/Cluster (bitta kutubxona uchun ortiqcha).
Oqibatlar: Redis o'chiq bo'lganda cheklov vaqtincha replika bo'yicha bo'ladi (D-31 dagidek), bir so'rov ~1 s sekinroq (timeout 1 s), circuit ochilgach sekinlashmaydi; Redis qayta ishga tushganda hisoblagichlar yo'qoladi (saqlash yo'q); `REDIS_PASSWORD` Secret'da (`openssl rand`), `.env.example` da `change-me`; Redis bitta replika (HA yo'q).

## D-44 — A'zolar alohida servis (members)
Sana: 2026-12-13 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: D-41 da a'zolar loans servisida qoldi, chunki berish a'zo qatorini qulflab (`FOR UPDATE`), bloklanganligini, limitni va takrorni bitta tranzaksiyada tekshirardi. Brifda a'zolarni alohida servisga ajratish kerak edi; imkonsiz bo'lsa, sababini yozish.
Qaror: ajratish mumkin va bajarildi: `services/members` a'zolar jadvali, CRUD, bloklash va o'chirishga egalik qiladi. Qoidalar bunday saqlanadi:
- Qulf: a'zo qatori boshqa servisda, shuning uchun loans berilmalar bazasida a'zo uchun PostgreSQL advisory qulfini oladi (tranzaksiya oxirigacha). Limit, takror, nusxa band qilish va yozish shu qulf ostida: bir a'zoning so'rovlari navbat bilan, boshqalarniki parallel.
- Bloklash: a'zo holati har berishda qulf olingandan keyin members'dan o'qiladi (kesh yo'q). A'zo holatini loans o'zgartirmaydi, shuning uchun berishda a'zo tomonida kompensatsiya yo'q; nusxa band qilishdan oldin to'xtaydi.
- O'chirish: berilmalar loans'da, shuning uchun ikki bosqich: a'zo `deleting` holatiga o'tadi (commit), so'ng loans'dan berish bilan bir xil qulf ostida hisob olinadi. Rad etilsa yoki xato bo'lsa, holat avvalgisiga qaytadi (kompensatsiya). Bu berish va o'chirish raqobatida yetim berilma qolishining oldini oladi.
- FK `loans.member_id -> members` olib tashlandi (D-41 dagi `book_id` kabi); a'zo mavjudligi HTTP bilan tekshiriladi.
- Gateway: `/api/v1/members/{id}/loans` va `/fines` loans'ga, qolgan `/api/v1/members...` members'ga boradi.
Muqobillar: a'zo ma'lumotini loans'da nusxalash (sinxronlash va bloklash kechikishi bilan eskirgan holat xavfi); a'zoni loans bilan qoldirish (brifga zid); ikki fazali commit yoki saga/outbox (bitta kutubxona uchun ortiqcha).
Oqibatlar: har berish uchun bitta qo'shimcha ichki HTTP chaqiruv (a'zo holati) va qulf ostida HTTP; members o'chiq bo'lsa berish 503 (a'zo kartochkasi esa loans'siz ishlaydi, `active_loans_count` null); o'chirish jarayoni uzilsa a'zo `deleting` holatida qolishi mumkin (qo'lda tuzatiladi); barcha servislar hamon bitta bazada; Compose'da migratsiyalar ketma-ket (books, members, loans).

## D-45 — React veb-interfeysi
Sana: 2026-12-13 · Holat: Qabul qilingan · Muallif: Muhammadjon

Kontekst: API tayyor edi, unga faqat D-30 dagi bitta HTML sahifali konsol (Blade) bor edi. Qidiruv, sahifalash, formalar, a'zo kartochkasi va jarimalar uchun to'liq veb-interfeys kerak bo'ldi. Backend (monolit ham, mikroservislar ham) bir xil REST kontraktini beradi.
Qaror: `frontend/` ichida alohida React ilovasi (React 19, TypeScript, Vite, React Router, TanStack Query), backend o'zgarmaydi. Brauzer faqat frontend originiga murojaat qiladi; production'da nginx `/api` va `/health` ni `API_UPSTREAM` ga proksilaydi (dev'da Vite shuni qiladi), shuning uchun backend'ga CORS qo'shilmadi. Alohida `docker-compose.frontend.yml`: backend'ning qaysi variantiga ulanishi `API_UPSTREAM` bilan tanlanadi, ikkala Compose loyihasiga tegmaydi. Image ko'p bosqichli: `build`, `test` (tur tekshiruvi, ESLint, Vitest) va root'siz nginx `production`. CI'da Node o'rnatilmaydi: `test` job'i `docker build --target test frontend` ni, `docker-build` job'i production image'ni tekshiradi; job nomlari o'zgarmadi (D-42). Token tashqi omborda (`sessionStorage`, "eslab qolish" belgilansa `localStorage`); 401 kelsa tozalanadi. API chegarasi daqiqasiga 60 so'rov bo'lgani uchun kesh 30 s, fokusda qayta so'rash yo'q, faqat tarmoq xatosi va 502/504 qayta uriniladi. CSS qo'lda yozilgan, UI kutubxonasi yo'q.
Muqobillar: konsolni kengaytirish (Blade va bitta fayldagi JS, forma va holat boshqaruvi uchun qulay emas); Next.js yoki boshqa SSR (server va Node ish vaqti qo'shiladi, API allaqachon bor); backend'ga CORS qo'shib frontend'ni boshqa originda ishlatish (token va sozlama yuzasi kengayadi, nginx proksisi bunga hojat qoldirmaydi); frontend'ni Laravel image'iga qo'shish (ikki texnologiya bitta image'da, CI va build ajratilmaydi); UI kutubxonasi (bog'liqlik va CSP muammolari, ilova kichik).
Oqibatlar: yangi texnologiya (Node/npm) qo'shildi, Dependabot `/frontend` ni ham kuzatadi (npm va docker); API tokeni umumiy bo'lgani uchun interfeysda foydalanuvchi va huquq tushunchasi yo'q (D-11); token brauzerda saqlanadi, `localStorage` XSS'ga ochiq, CSP bunga qarshi himoya; nginx faqat HTTP beradi, internetda TLS tugatuvchi kerak; a'zolar ro'yxatida qidiruv va umumiy jarimalar ro'yxati API'da yo'q, interfeys buni mijozda aylanib o'tadi (`docs/frontend.md`); Kubernetes uchun frontend manifesti yozilmadi; GitHub Actions'dagi yangi qadamlar mahalliy Docker'da tekshirildi, ammo Actions'da hali ishlamagan.
