# Flux Library API

![CI](https://github.com/theaxmedovv/payfast-flux-devops/actions/workflows/ci.yml/badge.svg?branch=main)

Kutubxona REST API'si: kitoblar, a'zolar, kitob berish va qaytarish, kechikish jarimasi. Laravel (PHP 8.3), PostgreSQL 16, Nginx + PHP-FPM, Docker Compose. Jamoa: Flux (PDP University, Unit 4 DevOps).

## Tezkor ishga tushirish

Talab: Docker (Compose v2), `make`, `curl`, `openssl`.

```bash
git clone https://github.com/theaxmedovv/payfast-flux-devops.git
cd payfast-flux-devops
make up
curl http://localhost:8080/health
```

`make up` `.env` yo'q bo'lsa uni `.env.example` dan yasaydi (`APP_KEY`, `DB_PASSWORD`, `API_TOKEN` tasodifiy qiymatlar bilan to'ldiriladi), image'ni build qiladi, bazani va migratsiyani ko'taradi va `/health` javob berguncha kutadi. Sahifa va status: http://localhost:8080/ , konteyner metrikalari (cAdvisor): http://localhost:8081 .

### `make` bo'lmagan muhit (Windows PowerShell)

```powershell
Copy-Item .env.example .env
# .env ichidagi APP_KEY, DB_PASSWORD va API_TOKEN dagi change-me qiymatlarini o'zingizning sirlaringiz bilan almashtiring
docker compose up -d --build
curl.exe http://localhost:8080/health
```

### Buyruqlar

| Buyruq | Nima qiladi |
|---|---|
| `make up` | `.env` yaratadi, image'ni build qiladi, servislarni ko'taradi, `/health` ni tekshiradi |
| `make env` | `.env.example` dan `.env` yasaydi; mavjud `.env` ga tegmaydi |
| `make test` | Test image'ida `php artisan test` (alohida `library_test` bazasida) |
| `make seed` | Demo ma'lumot yuklaydi (20 kitob, 10 a'zo, bir nechta berilma) |
| `make logs` | Barcha servis loglari |
| `make down` | To'xtatadi; ma'lumot saqlanadi (`db_data` volume) |
| `make reset` | `down -v`: bazani o'chiradi, oldin tasdiq so'raydi |

## Servislar

| Servis | Vazifa | Port |
|---|---|---|
| `db` | PostgreSQL 16, `db_data` volume, faqat ichki tarmoqda | yo'q |
| `migrate` | `php artisan migrate --force`, bir marta ishlaydi | yo'q |
| `app` | PHP-FPM (Laravel), root'siz | 9000 (ichki) |
| `nginx` | HTTP kirish nuqtasi | 8080 |
| `cadvisor` | Konteyner CPU/RAM metrikalari | 8081 |

## Mikroservis varianti

Monolit bilan bir qatorda uch servisli variant bor: `books`, `members` va `loans`, bitta gateway orqali (D-41, D-44, [docs/microservices.md](docs/microservices.md)). Alohida Compose loyihasi, porti (18090) va bazasi bor, monolit steki bilan to'qnashmaydi:

```bash
docker compose -f docker-compose.microservices.yml up -d --build
curl -s http://localhost:18090/health
```

## Veb-interfeys (React)

`frontend/` da API uchun React ilovasi bor: kitoblar, a'zolar, kitob berish va qaytarish, jarimalar (D-45, [docs/frontend.md](docs/frontend.md)). Backend'ning ikkala varianti bilan ishlaydi. Alohida Compose loyihasi, port 3000; backend manzili `API_UPSTREAM` bilan beriladi (berilmasa monolit, `.env` dagi `NGINX_PORT` bo'yicha):

```bash
docker compose -f docker-compose.frontend.yml up -d --build
# mikroservislar bilan:
API_UPSTREAM=http://host.docker.internal:18090 docker compose -f docker-compose.frontend.yml up -d --build
```

Oyna: http://localhost:3000 , kirish uchun `.env` dagi `API_TOKEN`. Shuningdek: `make frontend-up`, `make frontend-down`, `make frontend-test` (tur tekshiruvi, ESLint va testlar Docker ichida; Node o'rnatish shart emas).

## API

Hamma `/api/v1` endpointlari `Authorization: Bearer <API_TOKEN>` talab qiladi. `/health`, `/health/live` va `/` tokensiz ochiq. Barcha xatolar bitta shaklda: `{"error": {"code": "...", "message": "...", "details": {...}}}`.

| Metod | Yo'l | Vazifa | Muvaffaqiyat | Xatolar |
|---|---|---|---|---|
| GET | `/health` | Ilova va bazani tekshirish | 200 | 503 |
| GET | `/health/live` | Faqat jarayon tirikligi | 200 | |
| GET | `/api/v1/books?q=&page=&per_page=` | Kitoblar va qidiruv | 200 | 401, 422 |
| POST | `/api/v1/books` | Kitob qo'shish | 201 | 401, 422 |
| GET | `/api/v1/books/{id}` | Bitta kitob | 200 | 401, 404 |
| PATCH | `/api/v1/books/{id}` | Kitobni tahrirlash | 200 | 401, 404, 422 |
| DELETE | `/api/v1/books/{id}` | Kitobni o'chirish | 204 | 401, 404, 409 |
| GET | `/api/v1/members` | A'zolar ro'yxati | 200 | 401 |
| POST | `/api/v1/members` | A'zo qo'shish | 201 | 401, 422 |
| GET | `/api/v1/members/{id}` | Bitta a'zo, aktiv berilmalar soni | 200 | 401, 404 |
| PATCH | `/api/v1/members/{id}` | Tahrirlash, bloklash | 200 | 401, 404, 422 |
| DELETE | `/api/v1/members/{id}` | A'zoni o'chirish | 204 | 401, 404, 409 |
| GET | `/api/v1/members/{id}/loans` | A'zoning berilmalari | 200 | 401, 404 |
| GET | `/api/v1/members/{id}/fines` | A'zoning jarimalari | 200 | 401, 404 |
| POST | `/api/v1/loans` | Kitob berish | 201 | 401, 409, 422 |
| GET | `/api/v1/loans?status=active\|returned\|overdue` | Berilmalar ro'yxati | 200 | 401, 422 |
| POST | `/api/v1/loans/{id}/return` | Kitobni qaytarish | 200 | 401, 404, 409 |
| POST | `/api/v1/fines/{id}/pay` | Jarimani to'langan deb belgilash | 200 | 401, 404, 409 |

Ro'yxatlar sahifalanadi (`per_page` standart 20, maksimal 100; javobda `data`, `links`, `meta`).

### Biznes qoidalar

| ID | Qoida | HTTP | Xato kodi |
|---|---|---|---|
| BR-1 | Bo'sh nusxasi yo'q kitob berilmaydi | 409 | `NO_COPIES_AVAILABLE` |
| BR-2 | A'zoda bir vaqtda `MAX_ACTIVE_LOANS` (3) dan ortiq kitob bo'lmaydi | 409 | `LOAN_LIMIT_REACHED` |
| BR-3 | Kechikish = `max(0, qaytarilgan_sana - muddat_sanasi)`, jarima = kechikish x `FINE_PER_DAY` (Toshkent sanasi) | 200 | |
| BR-4 | Noto'g'ri ma'lumot rad etiladi | 422 | `VALIDATION_ERROR` |
| BR-5 | Bloklangan a'zoga kitob berilmaydi | 409 | `MEMBER_BLOCKED` |
| BR-6 | Bir kitobning ikkinchi nusxasini qaytarmasdan olib bo'lmaydi | 409 | `ALREADY_BORROWED` |
| BR-7 | Qaytarilgan kitob qayta qaytarilmaydi | 409 | `ALREADY_RETURNED` |
| BR-8 | Aktiv berilmasi bor kitob/a'zo o'chirilmaydi | 409 | `HAS_ACTIVE_LOANS` |
| BR-9 | `total_copies` qo'ldagi nusxadan kam bo'lmaydi | 422 | `VALIDATION_ERROR` |

Qo'shimcha kodlar: `HAS_LOAN_HISTORY` (409, berilma tarixi bor kitob/a'zoni o'chirish), `ALREADY_PAID` (409, jarima allaqachon to'langan), `UNAUTHORIZED` (401), `NOT_FOUND` (404), `TOO_MANY_REQUESTS` (429), `DB_UNAVAILABLE` (503).

### curl misollari

```bash
export API_TOKEN=$(grep '^API_TOKEN=' .env | cut -d= -f2)
H="Authorization: Bearer $API_TOKEN"
URL=http://localhost:8080

# Kitob qo'shish va qidirish
curl -s -X POST $URL/api/v1/books -H "$H" -H 'Content-Type: application/json' \
  -d '{"isbn":"978-0-13-235088-4","title":"Clean Code","author":"Robert C. Martin","published_year":2008,"total_copies":2}'
curl -s "$URL/api/v1/books?q=clean" -H "$H"

# A'zo qo'shish, bloklash
curl -s -X POST $URL/api/v1/members -H "$H" -H 'Content-Type: application/json' \
  -d '{"full_name":"Karimova Dilnoza","email":"dilnoza@example.com","phone":"+998901234567"}'
curl -s -X PATCH $URL/api/v1/members/1 -H "$H" -H 'Content-Type: application/json' -d '{"status":"blocked"}'

# Kitob berish, qaytarish (kechikkan bo'lsa jarima qaytadi), jarimani to'lash
curl -s -X POST $URL/api/v1/loans -H "$H" -H 'Content-Type: application/json' -d '{"book_id":1,"member_id":2}'
curl -s -X POST $URL/api/v1/loans/1/return -H "$H"
curl -s $URL/api/v1/members/2/fines -H "$H"
curl -s -X POST $URL/api/v1/fines/1/pay -H "$H"

# Berilmalar ro'yxati
curl -s "$URL/api/v1/loans?status=overdue" -H "$H"
```

## Sozlamalar

Hamma sozlama va sirlar env orqali keladi (`.env.example`). Kodda va repoda parol yoki token yo'q.

| O'zgaruvchi | Standart | Ma'nosi |
|---|---|---|
| `LOAN_DAYS` | 14 | Kitob necha kunga beriladi |
| `MAX_ACTIVE_LOANS` | 3 | A'zoda bir vaqtda nechta kitob bo'lishi mumkin |
| `FINE_PER_DAY` | 1000 | Kechikkan har kun uchun jarima, so'mda |
| `LIBRARY_TIMEZONE` | Asia/Tashkent | Sana hisoblanadigan mintaqa (bazada vaqt UTC) |
| `API_RATE_LIMIT` | 60 | Bir daqiqada bitta IP'dan ruxsat etilgan so'rovlar |
| `APP_VERSION` | 1.0.0 | `/health` va sahifada ko'rinadigan versiya |

## Testlar

```bash
make test
```

`make test` PostgreSQL'dagi alohida `library_test` bazasida 20 ta testni ishga tushiradi (T01-T20). Lokal (Docker'siz) ishga tushirish uchun PHP 8.3 + `pdo_pgsql` va PostgreSQL kerak: `composer install && php artisan test`, `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` env orqali beriladi.

## Kubernetes (kind)

Talab: Docker, `kind`, `kubectl`, `make`, `openssl`.

```bash
make kind-up      # klaster, image, tasodifiy sirli Secret, deploy, /health tekshiruvi
curl http://localhost:8080/health
make kind-down    # klasterni o'chirish
```

Manifestlar `k8s/base` da (namespace `library`), overlay'lar `k8s/overlays/local` (NodePort 30080, kind orqali `localhost:8080`) va `k8s/overlays/ci`.

| Resurs | Vazifa |
|---|---|
| `Deployment library-app` | 3 replika, har podda `nginx` va `php-fpm`; rolling update (`maxUnavailable: 0`), readiness `/health`, liveness `/health/live` (nginx o'zi javoblaydi), `preStop` nginx 5 s va php-fpm 8 s |
| `StatefulSet library-db` | PostgreSQL 16, 1Gi PVC, headless Service `library-db` |
| `Job library-migrate` | `php artisan migrate --force`, baza tayyor bo'lmasa qayta urinadi (`backoffLimit: 6`) |
| `PodDisruptionBudget` | kamida 2 ta pod |

`k8s/base/secret.example.yaml` faqat namuna: u `kustomization.yaml` ga kirmaydi. Haqiqiy Secret `make kind-up` ichida `openssl rand` bilan yaratiladi. Manifestlarni tekshirish:

```bash
kubectl kustomize k8s/overlays/ci | kubeconform -strict -summary -ignore-missing-schemas -
```

## CI

`.github/workflows/ci.yml` har PR'da va `main` ga push'da ishlaydi. Joblar ketma-ket:

| Job | Nima qiladi |
|---|---|
| `secret-scan` | `gitleaks` (rasmiy Docker image) butun git tarixini tekshiradi; sozlama `.gitleaks.toml` |
| `test` | PostgreSQL 16 service, `composer validate`, `pint --test`, `php artisan test`, `junit.xml` artifact; frontend: tur tekshiruvi, build, ESLint va Vitest (`docker build --target test frontend`) |
| `docker-build` | Production image build, root emasligi va `.env` yo'qligi tekshiriladi (frontend image'i uchun root emasligi, SPA yo'llari va API proksisi); `main` ga push bo'lsa `ghcr.io/<repo>:<sha>` ga yuklanadi |
| `k8s-kind` | `kubeconform` bilan manifest sxemasi, kind klasterida deploy, 3 replika Ready, `/health` va kitob yaratish smoke testi |

`release.yml` `v*.*.*` tegi push qilinganda image'ni `ghcr.io/<repo>:<versiya>` ga yuklaydi va GitHub Release yaratadi.

Mahalliy tekshiruv: `docker run --rm -v "$PWD:/repo" ghcr.io/gitleaks/gitleaks:v8.24.3 detect --source /repo --config /repo/.gitleaks.toml --redact`.

## Hujjatlar

| Fayl | Mazmuni |
|---|---|
| [OPERATIONS.md](OPERATIONS.md) | Ishlatish qo'llanmasi: ishga tushirish, loglar, scaling, rollout undo, backup va restore, sirni almashtirish, hodisalar |
| [SECURITY.md](SECURITY.md) | Zaiflik haqida xabar berish, sirlar siyosati, ma'lum cheklovlar |
| [CHANGELOG.md](CHANGELOG.md) | Versiyalar bo'yicha o'zgarishlar |
| [docs/report.md](docs/report.md) | Yakuniy hisobot va auditor checklist |
| [docs/decisions.md](docs/decisions.md) | Arxitektura qarorlari (D-01..D-45) |
| [docs/experiments.md](docs/experiments.md) | E1-E6 sinov natijalari |
| [docs/bugs.md](docs/bugs.md) | Bug jurnali |
| [docs/devops.md](docs/devops.md) | Konveyer, deploy, kuzatuv |
| [docs/microservices.md](docs/microservices.md) | Mikroservis varianti (books, members, loans), Redis, natijalar va cheklovlar |
| [docs/frontend.md](docs/frontend.md) | React veb-interfeysi: ishga tushirish, sahifalar, xavfsizlik, testlar, haqiqiy natijalar va cheklovlar |
| [docs/team-charter.md](docs/team-charter.md), [docs/access.md](docs/access.md), [docs/meetings.md](docs/meetings.md) | Jamoa, kirish huquqlari, uchrashuvlar |
| [docs/review-checklist.md](docs/review-checklist.md) | Review checklist |

Compose va kind bir mashinada ishlashi uchun `.env` ga `NGINX_PORT=18080` yozing (kind 8080 ni band qiladi). nginx sozlama shabloni o'zgarganda: `docker compose up -d --force-recreate nginx`.
