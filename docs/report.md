# Yakuniy hisobot: Flux Library API v1.0.0

Lokal raqamlar (testlar, E1-E6, image hajmi) 2026-11-29 kuni shu mashinada (Windows 11, Docker Desktop 29.9.3, kind v0.24.0) bajarilgan haqiqiy ishga tushirishlardan olingan. GitHub'dagi natijalar (CI, Release, ruleset, xavfsizlik sozlamalari) 2026-12-06 kuni GitHub'ning o'zidan o'qilgan yoki skrinshotlar bilan tasdiqlangan; skrinshotlar `docs/img/` da. Hali bajarilmagan yoki tasdiqlanmagan narsalar "Kutilmoqda" deb belgilangan.

## 1. Xulosa

Kutubxona REST API'si: kitoblar, a'zolar, kitob berish va qaytarish, kechikish jarimasi. Laravel (PHP 8.3), PostgreSQL 16, Nginx + PHP-FPM, Docker Compose, GitHub Actions konveyeri va Kubernetes (kind) manifestlari.

| Ko'rsatkich | Qiymat | Manba |
|---|---|---|
| Avtomatik testlar | 34 ta, 173 assertion, hammasi o'tdi | `docker compose --profile test run --rm test` |
| Reja bo'yicha testlar | T01-T20 hammasi mavjud | `tests/` (nomlarda `test_tNN_`) |
| Production image hajmi | 191 MB (maqsad 150 MB dan katta) | `docker images`, D-16 |
| Compose servislari | db, migrate, app, nginx, cadvisor (+ test profili) | `docker-compose.yml` |
| Kubernetes | 3 replika app, StatefulSet baza, migratsiya Job, PDB | `k8s/base/`, kind'da deploy qilingan |
| kubeconform | 9/9 resurs valid (local va ci overlay) | PR-11 tekshiruvi |
| Arxitektura qarorlari | D-01..D-38 | `docs/decisions.md` |
| Sinovlar | E1-E6 o'tkazilgan; 2 xato topilgan va tuzatilgan | `docs/experiments.md`, `docs/bugs.md` |
| Pull request'lar | 12 ta reja PR'i (#1, #34-#42, #51, #52) merge qilingan; qo'shimcha Dependabot PR'lari #44-#49 merge, #43 va #50 yopilgan; #53 soxta kalit sinovi (yopilgan, merge qilinmagan) | `gh pr list --state all` |
| CI vaqti | PR'larda o'rtacha 2 daqiqa 55 soniya (14 ta muvaffaqiyatli run, 2 daq 25 s dan 3 daq 57 s gacha), `main` ga push'da o'rtacha 2 daqiqa 56 soniya (6 ta run). Job'lar (run 47635996146): `secret-scan` 9 s, `test` 29 s, `docker-build` 26 s, `k8s-kind` 104 s | GitHub Actions, `CI` workflow |

## 2. Talablar bajarilishi (auditor checklist)

Holat belgilari: **Bajarildi** (dalil repoda, GitHub'da yoki haqiqiy ishga tushirish natijasida), **Qisman** (bir qismi bajarilgan yoki tasdiqlanmagan; sababi qatorda yozilgan), **Kutilmoqda** (hali bajarilmagan).

### 2.1 Dastur

| Band | Holat | Dalil |
|---|---|---|
| Kitob qo'shish va qidirish, a'zolar, berish, qaytarish, jarima | Bajarildi | `routes/api.php`, README'dagi curl misollari, T03, T06, T08, T14, T16 |
| Nusxasi qolmagan kitob berilmaydi | Bajarildi | T09 (`LoanApiTest`), E5: 20 parallel so'rovdan aniq 1 ta `201` (Compose va Kubernetes, 3 martadan) |
| A'zo limitdan ko'p ololmaydi | Bajarildi | T10, T11; E5: 10 kitobdan aniq 3 tasi `201` |
| Kechikkan kunga jarima | Bajarildi | T16, T18, T19, T20 |
| Noto'g'ri ma'lumot rad etiladi | Bajarildi | T04, T05, T07; `ErrorFormatTest` |
| REST API, PostgreSQL, /health | Bajarildi | `routes/api.php`, `routes/web.php`, T01, T02 |
| 10-20 avtomatik test | Qisman | Reja: 20 ta (T01-T20), mavjud 34 ta (14 ta qo'shimcha), bu reja oralig'idan ko'p. CI'da `php artisan test --log-junit junit.xml` ishlaydi va `junit` artifact yuklanadi; artifact'ning ichi bu hujjatda tekshirilmagan |
| Sozlamalar `.env` orqali, kodda parol yo'q | Bajarildi | `.env.example` (`change-me`); `secret-scan` job'i `main` da yashil (run 47635996146); gitleaks butun HEAD tarixida sir topmagan |

### 2.2 Repo va jarayon

| Band | Holat | Dalil |
|---|---|---|
| main himoyasi (faqat PR, 1 approval) | Bajarildi | Ikkita ruleset, ikkalasi Active, bypass ro'yxati bo'sh: `main-protect-history` (o'chirish va force push taqiqi), `main-require-pr` (PR, 1 approval, majburiy check'lar `secret-scan`, `test`, `docker-build`, `k8s-kind`). Skrinshot `docs/img/ruleset.png`, API orqali ham tekshirilgan (2026-12-06) |
| O'qituvchi va a'zolar collaborator | Qisman | `gh api .../collaborators` (2026-12-06): `theaxmedovv` admin, `maxsudalieev`, `Mahmud5588`, `MuhammadjonX` write; skrinshot `docs/img/collaborators.png`. `MuhammadjonX` o'qituvchi ekani hujjatlarda tasdiqlanmagan |
| `.gitignore`, README bitta buyruq bilan | Bajarildi | `.gitignore`, README (`make up`); `make up` ekvivalenti Compose'da ishga tushirilgan, `make` o'zi bu mashinada yo'q (`BLOCKERS.md`) |
| PR shabloni va review checklist | Bajarildi | `.github/pull_request_template.md`, `docs/review-checklist.md`, issue shablonlari |
| Har PR'da kamida bitta aniq izoh | Bajarildi | Tekshirilgan PR'larning (#1, #34-#42, #51, #52) har birida matnli review bor; #41 va #52 da ikkitadan |
| Issue'lar, labellar, Project board | Qisman | 32 ta issue yaratilgan va hammasi yopilgan, 26 ta label, 7 ta milestone. Project board'ni tekshirib bo'lmadi (token `read:project` huquqiga ega emas); board havolasi yo'q |
| Uchrashuv yozuvlari | Qisman | `docs/meetings.md` faqat shablon; haqiqiy uchrashuvlar yozilmagan (to'qilmagan) |
| Dependabot | Bajarildi | `.github/dependabot.yml`; Dependabot 8 ta PR ochdi (#43-#50): 6 tasi (#44-#49) CI'dan o'tib merge qilindi; #43 (PHP 8.6) va #50 (phpunit 13) CI'da yiqilgan edi va yopildi. Alerts va security updates yoqilgan |

### 2.3 Konteynerlash

| Band | Holat | Dalil |
|---|---|---|
| Dockerfile | Bajarildi | `Dockerfile` (vendor, production, test bosqichlari); root'siz, `.env` va testlarsiz |
| Compose: ilova + baza + Nginx | Bajarildi | `docker-compose.yml`; stek ko'tarilib `/health` 200 bergan |
| Baza volume'da | Bajarildi | `db_data`; E4: `down` va `rm -sf db` dan keyin ham 3 ta kitob, nazorat `down -v` da 0 |
| Monitoring | Bajarildi | cAdvisor Compose'da ishlaydi (HTTP 200, `localhost:8081`); mashina darajasidagi CPU va xotira grafiklari `docs/img/cadvisor.png` da |

### 2.4 CI/CD

| Band | Holat | Dalil |
|---|---|---|
| Har PR'da testlar | Bajarildi | `test` job'i har PR'da ishlaydi va majburiy check; run 47635996146 da 29 s |
| Docker image build | Bajarildi | `docker-build` job'i: build, image tekshiruvi (root emas, `.env` va `tests` yo'q), GHCR'ga yuklash `main` push'da muvaffaqiyatli (run 47635996146). GHCR sahifasi skrinshoti olinmagan |
| Kubernetes manifestlari kind'da tekshiriladi | Bajarildi | `k8s-kind` job'i GitHub'da yashil (104 s): kubeconform, kind klaster, migratsiya Job, rollout, 3 ta tayyor replika, smoke test |
| Sir topilsa CI to'xtaydi | Bajarildi | PR #53 (`maxsudalieev`, yopilgan): `secret-scan` 6 s da yiqildi (`gitleaks` qadami), `test`, `docker-build`, `k8s-kind` o'tkazib yuborildi, PR `BLOCKED`. Skrinshotlar `docs/img/ci-red.png`, `docs/img/ci-red-pr.png` |
| README'da CI badge | Bajarildi | README 3-qator |

### 2.5 Kubernetes

| Band | Holat | Dalil |
|---|---|---|
| Deployment, Service, baza uchun alohida resurs, ConfigMap, Secret | Bajarildi | `k8s/base/` (Secret namuna fayli `secret.example.yaml`, haqiqiy Secret `make kind-up` da `openssl rand` bilan) |
| Bir nechta replica | Bajarildi | `replicas: 3`; kind'da 3 pod `2/2 Running` (E1, E2, E6 oxirida) va `k8s-kind` job'i 3 ta tayyor replikani tekshiradi |

### 2.6 Sinovlar

| Band | Holat | Dalil |
|---|---|---|
| Scaling | Bajarildi | E1: 3, 6, 1, 3 replika yuk ostida; tuzatishdan keyin 2 run 0 xato |
| Baza uzilishi va qayta ulanish | Bajarildi | E3: Compose va Kubernetes, 503, restart yo'q, tiklanish |
| Volume saqlanishi | Bajarildi | E4 |
| Bug'lar yozilgan va tuzatilgan | Qisman | `docs/bugs.md`: B-01..B-04, B-06 tuzatilgan, B-05 qisman, B-07 tuzatilgan (#55); GitHub'da yopilgan `type:bug` issue: 1 ta |

### 2.7 Hujjatlar

| Band | Holat | Dalil |
|---|---|---|
| Team charter | Bajarildi | `docs/team-charter.md` |
| `docs/access.md`, `docs/decisions.md` (25+ qaror) | Bajarildi | D-01..D-38 (38 ta); `access.md` dagi collaborator ro'yxati tekshirilmagan |
| SECURITY.md, OPERATIONS.md, docs/devops.md | Bajarildi | `SECURITY.md`, `OPERATIONS.md`, `docs/devops.md` |
| Yakuniy hisobot | Bajarildi | shu fayl |
| v1.0.0 tegi | Bajarildi | Teg `main` ning `cf9caac` commit'ida, Release workflow `success`; Release sahifasi `Latest`. GHCR `:1.0.0` image'i alohida tekshirilmagan |

## 3. Arxitektura va baza

```
mijoz --> nginx (kodsiz) --FastCGI--> php-fpm (Laravel) --> PostgreSQL 16
              |                                              ^
              `-- /health/live ni o'zi javoblaydi             |
migratsiya: Compose'da `migrate` servisi, Kubernetes'da `library-migrate` Job'i
```

Compose'da nginx va php-fpm alohida servis, Kubernetes'da bitta podda ikki konteyner (D-17). Baza: `books`, `members`, `loans`, `fines`; pul butun son (so'm), jarima stavkasi `fines` ga nusxalanadi, `available_copies` hisoblagich (D-03, D-05, D-06). Parallel berishda a'zo qatori `FOR UPDATE` bilan qulflanadi va nusxa atomik `UPDATE ... WHERE available_copies > 0` bilan olinadi (D-08); E5 buni 6 ta runda tasdiqladi. Xatolar bitta shaklda: `{"error":{"code","message","details"}}` (D-09).

## 4. CI/CD

Konveyer: `secret-scan`, keyin `test`, keyin `docker-build`, keyin `k8s-kind` (`docs/devops.md`). `release.yml` `v*.*.*` tegida GHCR'ga `:<versiya>` yuklaydi va Release yaratadi.

| Savol | Javob |
|---|---|
| O'rtacha ishlash vaqti | PR'larda 175 s, `main` push'da 176 s (oxirgi 60 run ichidagi muvaffaqiyatlilar: 14 ta PR run, 6 ta push run; Dependabot PR'lari ham kiradi) |
| To'xtatilgan PR misoli | PR #53: `secret-scan` qizil, qolgan 3 job o'tkazib yuborilgan, PR bloklangan |
| Mahalliy tekshiruv | actionlint xatosiz, gitleaks, Pint, 34 test, kubeconform 9/9 |
| Kuzatilgan muammo | `main` ga tez ketma-ket merge qilinganda CI run'lari `cancel-in-progress` sabab bekor bo'ldi (B-07) |

## 5. Sinov natijalari

| Sinov | Natija | Gipoteza | Topilgan bug |
|---|---|---|---|
| E1 scaling | Oldin: 2 run, har birida 1 ta `502`. Keyin: 484 va 482 so'rovda 0 xato | Tuzatishdan keyin tasdiqlandi | B-04 |
| E2 rolling update va undo | Oldin: 571 dan 10 ta `502`. Keyin: 567 da 0 xato | Tuzatishdan keyin tasdiqlandi | B-04 |
| E3 baza uzilishi | 503 va restart yo'q; Compose `/health` 15,4 dan 4,0 s ga; `/health/live` parallel yuk ostida 11-12 s dan 0,003 s ga | Qisman: qolgan ~4 s sababi ajratilmagan | B-05 |
| E4 volume | Compose va Kubernetes'da ma'lumot saqlandi; `down -v` da yo'qoldi | Tasdiqlandi | yo'q |
| E5 parallel so'rovlar | 6 run: 1 x `201` va 19 x `409`; 3 x `201` va 7 x `409` | Tasdiqlandi | yo'q |
| E6 pod o'chirish | 328 so'rov (keyin 321), 0 xato, yangi pod 2,8 s da tayyor | Tasdiqlandi | yo'q |

Cheklov: har sinov 1-2 marta o'tkazilgan, bitta mashinada; vaqtlar muhitga bog'liq. To'liq jadvallar: `docs/experiments.md`.

## 6. Topilgan bug'lar va tuzatilishi

| ID | Tavsif | Holat |
|---|---|---|
| B-01 | `q=-` qidiruvi hamma ISBN ni qaytardi | Tuzatilgan (8809947), regressiya testi bor |
| B-02 | Docker build `bootstrap/cache` ga yoza olmadi | Tuzatilgan (D-36) |
| B-03 | Seeder to'ldirilgan bazada yiqildi | Tuzatilgan (D-37) |
| B-04 | Pod o'chganda 502 (php-fpm'da `preStop` yo'q) | Tuzatilgan, E1 va E2 da tasdiqlangan; regressiya `scripts/check-config.sh` |
| B-05 | Baza o'chiq bo'lganda sekin javoblar va sekin `/health/live` | Qisman: liveness tuzatilgan, `/health` va API ~4 s da 503 qaytaradi |
| B-06 | Ruleset'dagi "Require review from Code Owners" merge'ni to'xtatdi (`gh pr merge 47`: "Waiting on code owner review") | Tuzatilgan: qoida o'chirildi (D-39) |
| B-07 | `main` push'larida CI bekor bo'ldi (`cancel-in-progress`) | Tuzatilgan (#55, D-40) |

## 7. Qiyinchiliklar va o'rganilgan narsalar

- Windows fayl ruxsatlari (`dr-xr-xr-x`) Docker build'ni yiqitdi; kod root'ga, faqat `storage` va `bootstrap/cache` `www-data` ga berildi.
- Mashinada `make`, `kubectl`, `kind` va `gh` yo'q edi; kind va `kubectl` Docker konteynerida ishlatildi, `make` Alpine'da tekshirildi (`BLOCKERS.md`).
- Yuk sinovlari tizimli xatolarni (B-04, B-05) birinchi marta ko'rsatdi: oddiy `curl` tekshiruvlari ularni ushlamagan edi.
- Image hajmi maqsaddan katta (191 MB, 150 MB o'rniga); asosiy qismi PHP bazasi va taxminan 38 MB vendor (D-16).
- Raqamlar faqat haqiqiy ishga tushirishdan olindi; ishlamagan yoki sinalmagan narsa "Kutilmoqda" deb qoldirildi.
- Squash merge zanjirdagi keyingi branch'larning SHA'sini o'zgartiradi; `git rebase --onto` bilan hal qilindi. Soxta kalit branch'i birinchi marta eski commit'lar bilan yuborildi va konflikt berdi; bitta commit'ga qayta yig'ilgach CI ishladi.
- Ruleset'ni birinchi marta saqlaganda Code Owners tekshiruvi yoqiq qolgan edi; birinchi merge urinishi uni ko'rsatdi.

## 8. Keyingi qadamlar (v1.1 g'oyalari)

| G'oya | Sabab |
|---|---|
| Baza o'chiq bo'lganda ~4 s kutishni topish va qisqartirish | B-05 qoldig'i |
| nginx'ni `nginx-unprivileged` ga o'tkazish | nginx root sifatida ishlaydi (`SECURITY.md`) |
| Umumiy rate limit (Redis) | mikroservislarda bajarildi (D-43); monolitda replika bo'yicha |
| A'zolar alohida servis | bajarildi (D-44), mikroservis variantida |
| `pg_dump` CronJob | backup hozir qo'lda (`OPERATIONS.md`) |
| `check-config.sh` ni YAML'ni tahlil qiladigan tekshiruvga almashtirish | hozir grep/awk |
| Prometheus va Grafana | D-22: bajarilmagan |
| Ko'p node'li klasterda node uzilishi sinovi | bitta node'li kind'da sinalmagan |

### 8.1 Mikroservis varianti (v1.1): bajarilgan bosqichlar

Monolit (v1.0.0) o'zgarmagan. Uning yoniga `services/books`, `services/members`, `services/loans` va `gateway/` qo'shildi (`docs/microservices.md`). Raqamlar 2026-12-13 kuni shu mashinada haqiqiy ishga tushirishdan olingan.

| Bosqich | Nima qilindi | Qaror | Haqiqiy natija |
|---|---|---|---|
| 1. Servislar | books va loans, Nginx gateway, nusxani band qilish/qaytarish HTTP orqali, kompensatsiya | D-41 | books 27, loans 32 test o'tdi (keyingi bosqichlardan oldin); Compose'da gateway orqali berish, qaytarish, 503 holatlari tekshirildi |
| 2. CI va k8s | `k8s/ms/` (Deployment, Service, Job, PDB, kustomize overlay), CI'da har servis alohida testlanadi va quriladi, kind'da deploy va smoke; job nomlari o'zgarmagan | D-42 | kubeconform to'g'ri; kind'da 2/2 tayyor; `scripts/smoke-ms.sh` o'tdi; rolling restart paytida 50 ta GET: 50 tasi 200 |
| 3. Redis | kesh va umumiy tezlik cheklovi Redis'da, Redis o'chsa zaxira kesh (circuit) | D-43 | ikki replikada bitta hisoblagich; Redis o'chiqda 500 yo'q, `/health` 200 va `cache: degraded`; qaytgach `ok` |
| 4. A'zolar servisi | members alohida servis; a'zo qulfi advisory qulfga o'tdi; bloklash va limit servislar orasida; o'chirish ikki bosqichli va kompensatsiyali | D-44 | parallel 6 ta berishda 3 ta 201 va 3 ta 409 `LOAN_LIMIT_REACHED`; members o'chiqda berish 503 va nusxa o'zgarmaydi |

Oxirgi holat: books 33, members 30, loans 45 test (jami 108, hammasi o'tdi), Pint PASS, actionlint xatosiz, `check-config.sh` 24 tekshiruv ok. Yangi (bo'sh) `library-ms` namespace'ida kind'ga deploy: uchala migratsiya Job'i birinchi urinishda baza tayyor bo'lmagani uchun yiqilib, qayta urinishda o'tdi; hammasi 33 s ichida tayyor bo'ldi; `smoke-ms.sh` va `redis-ms.sh` o'tdi.

Tekshirilmagan: GitHub Actions'dagi yangi qadamlar (birinchi PR run'idan keyin vaqtlar `docs/devops.md` ga yoziladi); berish va a'zoni o'chirishning parallel raqobati; bitta umumiy baza va bitta replikali Redis (HA yo'q); Prometheus, Grafana, alohida bazalar, hodisalar va tracing bajarilmagan.

## 9. Havolalar

| Nima | Havola |
|---|---|
| Repo | https://github.com/theaxmedovv/payfast-flux-devops |
| Release v1.0.0 | https://github.com/theaxmedovv/payfast-flux-devops/releases/tag/v1.0.0 (Release workflow `success`, 2026-12-06) |
| Project board | Kutilmoqda (havola yo'q; mavjudligi tekshirilmagan) |
| Image | `ghcr.io/theaxmedovv/payfast-flux-devops` (yuklash qadami `main` run'larida muvaffaqiyatli; paket sahifasi tekshirilmagan) |
