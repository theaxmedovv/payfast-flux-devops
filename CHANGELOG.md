# Changelog

Format: Conventional Commits sarlavhalaridan olingan (`git log`). Raqamlar issue rejasiga mos (#N).

## [Unreleased]

### Qo'shilgan

- **microservices**: `books` va `loans` servislari (`services/`), gateway (`gateway/`) va `docker-compose.microservices.yml`; qaror D-41, tavsif `docs/microservices.md`. Monolit o'zgarishsiz.
- **k8s**: mikroservislar manifestlari (`k8s/ms/`, namespace `library-ms`), `make ms-kind-up`, `scripts/smoke-ms.sh`; qaror D-42.
- **redis**: mikroservislarda kesh va umumiy tezlik cheklovi Redis'da (Compose va k8s), Redis o'chganda zaxira fayl keshi (`ResilientCacheStore`), `/health` da `checks.cache`, `scripts/redis-ms.sh`; qaror D-43.
- **members**: a'zolar alohida servis (`services/members`): berish a'zo qulfi advisory qulfga o'tdi, a'zo holati members'dan o'qiladi, o'chirish ikki bosqichli (`deleting`) va kompensatsiyali; gateway, Compose, k8s, CI va smoke yangilandi; qaror D-44.
- **ci**: `test` books, members va loans testlarini, `docker-build` ularning image'larini, `k8s-kind` hamma deploy'ni ham tekshiradi; job nomlari o'zgarmagan; Dependabot servislarni ham kuzatadi.
- **frontend**: React veb-interfeysi (`frontend/`): kitoblar, a'zolar, kitob berish va qaytarish, jarimalar, bosh sahifa va tizim holati; nginx `/api` va `/health` ni backend'ga proksilaydi (CORS kerak emas), `docker-compose.frontend.yml`, `make frontend-up|down|test`; monolit va mikroservislar bilan ishlaydi; qaror D-45, tavsif `docs/frontend.md`.
- **ci**: `test` frontend'ni (tur tekshiruvi, build, ESLint, Vitest) Docker ichida tekshiradi, `docker-build` frontend image'ini tekshiradi va `main` da GHCR'ga yuklaydi; job nomlari o'zgarmagan; Dependabot `/frontend` (npm, docker) ni kuzatadi.

### Tuzatilgan

- **ci**: "Image artifact (members)" qadami `image-members.tar` o'rniga `image-loans.tar` ni yuklab yuborardi, shuning uchun `k8s-kind` dagi `docker load` yiqilardi (#65).

### Hujjatlar

- **docs**: haqiqiy CI natijalari, ruleset, xavfsizlik sozlamalari va skrinshotlar (`docs/img/`) hisobotga qo'shildi; B-06, B-07 va D-39, D-40 yozildi; cAdvisor skrinshoti qo'shildi.

### CI/CD

- **ci**: `cancel-in-progress` faqat pull request'lar uchun (B-07, #55).

### Bog'liqliklar

- **deps**: laravel/framework 13.45.0, actions/cache 6, actions/upload-artifact 7, docker/login-action 4, actions/checkout 7, docker/setup-buildx-action 4 (Dependabot, #44-#49).

## [1.0.0] - 2026-11-29

Birinchi barqaror versiya: kutubxona REST API, Docker Compose, GitHub Actions konveyeri, Kubernetes (kind) manifestlari, sinovlar va hujjatlar.

### Qo'shilgan

- **core**: Laravel skeleti, config/library.php va .env.example (#1) (746df9a)
- **db**: migratsiyalar, modellar, factory va seeder (#2) (177586b)
- **api**: ApiTokenAuth, yagona xato formati va exception handler (#3) (09bea7b)
- **health**: /health va /health/live (#4) (a5e51f4)
- **books**: kitoblar CRUD, qidiruv va BR-9 (#5) (853747f)
- **members**: a'zolar CRUD, bloklash va BR-8 (#6) (8d98dc3)
- **loans**: kitob berish va qaytarish, BR-1, 2, 5, 6, 7 (#7) (88f25a3)
- **fines**: FineCalculator, jarimalar va to'lov (#9) (caf8618)
- **api**: berilmalar va jarimalar marshrutlari (#8) (4180f4f)
- **web**: status va API konsol sahifasi (#9) (c6d2cd4)
- **docker**: production Dockerfile, root'siz va config:cache faqat ishga tushganda (#11) (eb97025)
- **compose**: db, migrate, app, nginx va cadvisor servislari (#12) (1eb48ea)
- **k8s**: base manifestlar: app, db, migrate Job, PDB (#16) (4e8a361)
- **k8s**: local va ci overlay'lar, make kind-up va kind-down (#17) (6774384)

### Tuzatilgan

- **books**: bo'sh ISBN qidiruvi hamma kitobga mos kelmasin (#5) (8809947)
- **seed**: bo'sh bo'lmagan bazaga demo ma'lumot yuklamaslik (#13) (a8843bc)
- **deploy**: 502 pod o'chganda va sekin baza uzilishi javoblari (#27) (ab185e6)

### Testlar

- **config**: phpunit.xml va PostgreSQL test bazasi (#10) (de84139)
- **api**: T01-T20 avtomatik testlar (#10) (b92bfc1)
- **experiments**: E1-E6 sinovlari, skriptlar va qo'shimcha testlar (#24, #25, #26, #28, #32) (d5adb10)

### CI/CD

- **actions**: secret-scan, test va docker-build joblari (#14) (3eb8759)
- **k8s**: k8s-kind job va release.yml (#18) (24b3376)

### Hujjatlar

- **readme**: make buyruqlari, ishga tushirish va API jadvali (#13) (b9e4db2)
- **readme**: CI badge va CI bo'limi (#15) (b1ce411)
- **readme**: Kubernetes va k8s-kind bo'limlari (#17) (3edc676)
- **github**: PR shabloni va issue shablonlari (#19) (3a56cdc)
- **review**: review checklist (#19) (e1a5e10)
- **team**: team-charter, access va meetings shabloni (#21) (0557b09)
- **decisions**: D-01..D-37 arxitektura qarorlari (#22) (00b56fd)
- **security**: SECURITY.md (#23) (4b44f4e)
- **ops**: OPERATIONS.md, docs/report.md, CHANGELOG.md va yakuniy README (#29, #30)

### Boshqa

- **github**: CODEOWNERS va Dependabot sozlamasi (#20) (390b9a4)

### Ma'lum cheklovlar

- Image hajmi 191 MB (maqsad 150 MB).
- Baza o'chiq bo'lganda `/health` va API ~4 s da 503 qaytaradi (B-05 qoldig'i).
