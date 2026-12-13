# Veb-interfeys (React)

`frontend/` papkasida kutubxona API'si uchun React ilovasi bor: kitoblar, a'zolar, kitob berish va qaytarish, jarimalar. Backend o'zgarmagan; ilova mavjud REST API'ni (D-09 xato formati, sahifalash, Bearer token) shunday ishlatadi. Monolit ham, mikroservis varianti ham (gateway) bir xil kontrakt beradi, shuning uchun interfeys ikkalasi bilan ishlaydi. Qaror va sabablar: D-45.

## Ishga tushirish

Talab: Docker. Node o'rnatish shart emas.

```powershell
docker compose -f docker-compose.frontend.yml up -d --build
```

Oyna: http://localhost:3000 . Kirish uchun backend'ning `API_TOKEN` qiymati kerak (`.env` faylida). Token faqat brauzerda saqlanadi va API so'rovlarining `Authorization` sarlavhasida yuboriladi; boshqa joyga uzatilmaydi.

Backend manzili `API_UPSTREAM` bilan beriladi (nginx `/api` va `/health` so'rovlarini shu yerga o'tkazadi):

| Backend | `API_UPSTREAM` |
|---|---|
| Monolit (`docker compose up`) | berilmasa `http://host.docker.internal:${NGINX_PORT:-8080}`; `.env` da `NGINX_PORT=18080` bo'lsa, 18080 o'zi olinadi |
| Mikroservislar (`docker-compose.microservices.yml`) | `http://host.docker.internal:18090` |

Qiymat `sxema://host:port` ko'rinishida, oxirida `/` va yo'l qismisiz yoziladi: nginx regex lokatsiyada `proxy_pass` ga URI qismini qabul qilmaydi, shuning uchun `http://host.docker.internal:18090/` bilan konteyner `"proxy_pass" cannot have URI part` xatosi bilan to'xtaydi (real ishga tushirishda ko'rilgan). Host topilmasa ham (`host not found in upstream`) konteyner ishga tushmaydi; sabab `docker logs flux-ui-web-1` da.

```powershell
$env:API_UPSTREAM = "http://host.docker.internal:18090"
docker compose -f docker-compose.frontend.yml up -d --build
```

`FRONTEND_PORT` (standart 3000) tashqi portni o'zgartiradi. `make frontend-up`, `make frontend-down` va `make frontend-test` xuddi shu buyruqlar. To'xtatish: `docker compose -f docker-compose.frontend.yml down`.

Linux'da `host.docker.internal` Docker Desktop'dagidek avtomatik emas, shuning uchun Compose fayli `extra_hosts: host.docker.internal:host-gateway` qo'shadi (Linux'da sinalmagan; tekshiruvlar Docker Desktop'da o'tdi).

### Dev rejimi (tezkor qayta yuklash)

```powershell
docker run --rm -it -p 5173:5173 -v "${PWD}/frontend:/app" -v flux-fe-node-modules:/app/node_modules -w /app -e VITE_API_TARGET=http://host.docker.internal:8080 -e VITE_USE_POLLING=true node:22-alpine sh -c "npm ci && npm run dev"
```

http://localhost:5173 . `node_modules` nomlangan Docker volume'da turadi (OneDrive papkasiga yozilmaydi). `VITE_API_TARGET` faqat dev va preview uchun; production'da nginx `API_UPSTREAM` ni ishlatadi. `VITE_USE_POLLING` Windows'da bind mount ichida fayl o'zgarishlarini ko'rish uchun.

## Sahifalar

| Yo'l | Nima qiladi |
|---|---|
| `/login` | Token kiritiladi; `GET /books?per_page=1` bilan tekshiriladi. "Shu qurilmada eslab qolish" belgilansa token `localStorage` da, aks holda faqat shu tab (`sessionStorage`) |
| `/` | Kitoblar, a'zolar, aktiv va kechikkan berilmalar soni (har biri `meta.total` dan), kechikkan 5 ta berilma ("Qaytarish" tugmasi bilan), tizim holati (API, baza, kesh, versiya) |
| `/books` | Qidiruv (`?q=`, nom, muallif yoki ISBN), sahifalash, qo'shish, tahrirlash, o'chirish |
| `/members` | Ro'yxat, qo'shish, tahrirlash, bloklash va faollashtirish, o'chirish |
| `/members/:id` | A'zo kartochkasi, uning berilmalari va jarimalari, kitob berish, qaytarish, jarimani to'lash |
| `/loans` | Berilmalar, holat filtri (hammasi, aktiv, kechikkan, qaytarilgan; `?status=`), kitob berish, qaytarish |
| `/fines` | A'zo tanlanadi (`?member=`), uning jarimalari, to'lanmagan summa, to'lash |

Qaytarishda avval tasdiq so'raladi, keyin natija dialogi ochiladi: kechikish bo'lsa jarima (kun, kuniga, jami) ko'rsatiladi va shu yerning o'zida "to'langan deb belgilash" mumkin. Server xatolari (409 va 422) serverning o'zbekcha matni bilan, tegishli maydon yoki dialog ichida chiqadi: masalan ISBN takrori ISBN maydoni ostida, "Aktiv berilmasi bor kitobni o'chirib bo'lmaydi" o'chirish dialogida.

Sana va vaqt `Asia/Tashkent` bo'yicha ko'rsatiladi. "Kechikkan" holati serverdagi qoidaga mos: `due_date` Toshkent bo'yicha bugundan oldin bo'lsa.

## Tuzilma

```
frontend/
  Dockerfile              build, test va production (nginx, root'siz) bosqichlari
  nginx/default.conf.template   statik fayllar, /api va /health proksisi, xavfsizlik sarlavhalari
  src/api/                fetch klienti (ApiError, NetworkError), endpointlar, turlar
  src/auth/               token ombori, kirish sahifasi, himoyalangan marshrut
  src/features/           books, members, loans, fines, dashboard, pickers
  src/components/         Modal (native dialog), maydonlar, holat va xato bloklari, xabarnomalar
  src/lib/                formatlar, xato matnlari, sahifalash, hook'lar
  src/test/               fetch mock, factory'lar, render yordamchisi
```

Texnologiyalar: React 19, React Router 7 (deklarativ rejim), TanStack Query 5, TypeScript (qat'iy rejim), Vite 8, Vitest 5 va Testing Library. UI kutubxonasi yo'q: CSS qo'lda yozilgan (`src/styles.css`, tokenlar, yorug' va qorong'u mavzu `prefers-color-scheme` bo'yicha, tor ekranga moslashuvchan). Versiyalar `package-lock.json` bilan qotirilgan, Docker'da `npm ci` ishlatiladi.

### Muhim qarorlar

- **Bitta origin, CORS yo'q.** Brauzer faqat frontend'ning o'ziga murojaat qiladi; nginx (dev'da Vite) `/api` va `/health` ni backend'ga uzatadi. Backend'ga CORS sozlamasi qo'shilmagan.
- **Token.** Tashqi ombor (`useSyncExternalStore`), 401 kelsa o'chiriladi va kirish sahifasiga "Sessiya tugadi" xabari bilan qaytariladi. Kirish tekshiruvi paytidagi 401 sessiyani tugatmaydi, maydon ostida "Token noto'g'ri" chiqadi.
- **So'rovlar soni.** API daqiqasiga 60 so'rov bilan cheklangan (`API_RATE_LIMIT`), shuning uchun TanStack Query: kesh 30 s yangi, oyna fokusida qayta so'ramaydi, faqat tarmoq xatosi va 502/504 qayta uriniladi (2 martagacha); 429 va 4xx qayta urinilmaydi. Har o'zgartirishdan keyin ro'yxatlar yangilanadi.
- **Nomlar.** Berilma javobida kitob va a'zo nomi yo'q (faqat `book_id`, `member_id`). Ro'yxatdagi identifikatorlar uchun bitta `per_page=100` so'rovi, topilmaganlar uchun ko'pi bilan 10 ta `GET /{id}`; topilmasa "Kitob #12" ko'rsatiladi.
- **Dialoglar** native `<dialog>` + `showModal()`: fokus tuzog'i, Esc va orqa fonni inert qilishni brauzerning o'zi beradi. So'rov ketayotganda Esc va tashqariga bosish dialogni yopmaydi.
- **Tanlagichlar.** Kitob serverda qidiriladi (`?q=`, 250 ms kechikish bilan, 8 tagacha natija); nusxasi yo'q kitob tanlanmaydi. A'zolar ro'yxatida qidiruv yo'q, shuning uchun birinchi 100 tasi mijozda ism, email, telefon yoki ID bo'yicha filtrlanadi; ro'yxatda yo'q a'zoni ID raqamini yozib topish mumkin (`GET /members/{id}`). Kitob berish dialogida bloklangan a'zo "Bloklangan" belgisi bilan ko'rinadi, ammo tanlanmaydi.

## Xatolarni ko'rsatish

| Holat | Foydalanuvchi ko'radi |
|---|---|
| Tarmoq yo'q, API o'chiq | "Serverga ulanib bo'lmadi. Tarmoqni va API ishlayotganini tekshiring." |
| 401 | Kirish sahifasiga qaytariladi, "Sessiya tugadi" |
| 422 | Server xabari tegishli maydon ostida; noma'lum maydon xabari forma tepasida |
| 409, 404 | Serverning o'zbekcha matni (masalan `HAS_LOAN_HISTORY`: "Berilma tarixi bor a'zoni o'chirib bo'lmaydi; uni bloklang") |
| 429 | "So'rovlar soni chegaradan oshdi. N soniyadan keyin urinib ko'ring." (`Retry-After` bo'lsa) |
| 502, 504 (gateway yoki proksi) | "API hozir javob bermayapti. Birozdan keyin urinib ko'ring." |
| 200, lekin JSON emas | "Server kutilmagan javob qaytardi. Proksi sozlamasini (API_UPSTREAM) tekshiring." |

Sarlavhadagi belgi `/health` ni har 30 s so'raydi: "API ishlayapti", "API qisman ishlayapti" (503, `degraded`; bu xato emas, javob tanasi o'qiladi) yoki "API javob bermayapti". Tizim holati kartasida baza va kesh alohida; Redis o'chganda kesh "Zaxira rejimi" deb chiqadi (D-43).

## Xavfsizlik

- nginx: `Content-Security-Policy` (`default-src 'self'`, ichki skript va stil yo'q, tashqi manba yo'q), `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `server_tokens off`. Konteyner root'siz (`nginx-unprivileged`, 8080), `cap_drop: ALL`, `no-new-privileges`.
- Token `sessionStorage` da (yoki foydalanuvchi tanlasa `localStorage` da). `localStorage` XSS bo'lsa o'qiladi; shu sababli belgi standart holatda o'chiq, CSP esa tashqi skriptni to'sadi. React matnni o'zi escape qiladi, `dangerouslySetInnerHTML` ishlatilmagan.
- API tokeni bitta umumiy (rolsiz) token: interfeysda foydalanuvchi yoki huquq tushunchasi yo'q. Bu backend'ning D-11 qaroridan keladi.
- nginx faqat HTTP beradi. Internetga chiqarishda oldida TLS tugatuvchi (ingress yoki reverse proxy) bo'lishi kerak; aks holda token ochiq yuboriladi.
- `API_UPSTREAM` qiymatini Compose beradi; nginx konteyner ishga tushganda uni bir marta aniqlaydi. Manzil topilmasa yoki oxirida `/` bo'lsa konteyner ishga tushmaydi.

## Testlar

```powershell
docker build --target test --tag flux-frontend:test frontend
```

Bu buyruq Docker ichida tur tekshiruvi va build (`tsc --noEmit`, `vite build`), ESLint va Vitest'ni ketma-ket ishga tushiradi; CI'dagi `test` job'i ham aynan shuni bajaradi (Node o'rnatilmaydi). Testlar `fetch` ni almashtirib, butun ilovani `MemoryRouter` ichida chizadi: marshrutlar, tokenli kirish va 401, formalar (mijoz va server tekshiruvi), tasdiq dialoglari, qaytarish va jarima oqimi, sahifalash, qidiruv, xato holatlari, `/health` ning 503 va 502 javoblari. Alohida modullar (API klienti, formatlar, tekshiruvlar) birlik testlari bilan qoplangan.

## Haqiqiy natijalar (2026-12-13, shu mashinada)

Hammasi `node:22-alpine` va Docker ichida bajarildi.

| Tekshiruv | Natija |
|---|---|
| `npm audit` | 0 ta zaiflik |
| `tsc --noEmit`, `eslint .` | xatosiz |
| `vitest run` | 11 fayl, 106 test o'tdi (6,7 s) |
| `vite build` | 112 modul; CSS 11,81 kB (gzip 3,17 kB), JS 354,00 kB (gzip 108,30 kB) |
| `docker build --target test frontend` | o'tdi (20-30 s) |
| Production image | `flux-frontend:local`, 90,6 MB, uid 101 (root emas), HEALTHCHECK `healthy` |
| nginx | `/healthz` 200; `/members/5` va noma'lum yo'l `index.html` (200); `/assets/*` bir yil keshlanadi; yo'q asset 404; `/api/...` backend'ga proksilanadi (token yo'q: 401, noma'lum yo'l: JSON 404); backend o'chiq bo'lsa 502 |
| `scripts/check-config.sh` | 29 ta tekshiruv o'tdi (frontend uchun 5 ta qo'shildi) |
| `actionlint` (1.7.7) | `ci.yml` xatosiz |

Brauzerda (Claude desktop ilovasidagi ichki brauzer, Chromium) mikroservis stekiga (gateway `:18090`) qarshi qo'lda tekshirildi. Haqiqiy tokenni brauzerga yozmaslik uchun vaqtinchalik sinov konteyneri nginx'da `Authorization` sarlavhasini o'zi qo'shdi (bu sozlama repoda yo'q); kirish formasiga ixtiyoriy qiymat kiritildi.

- Kirish: noto'g'ri token ("Token noto'g'ri..."), eskirgan token ("Sessiya tugadi", ombor tozalandi), himoyalangan sahifaga to'g'ridan-to'g'ri kirish kirish sahifasiga yo'naltiradi.
- Bosh sahifa: sonlar API bilan mos (27 kitob, 7 a'zo, aktiv va kechikkan berilmalar), kechikkan jadval, tizim holati.
- Kitoblar: qo'shish (bo'sh forma tekshiruvi, takroriy ISBN uchun serverning 422 xabari), qidiruv (`?q=` URL'da), tahrirlash, o'chirish; aktiv berilmali kitobni o'chirish 409 xabari bilan rad etildi.
- A'zolar: qo'shish (telefon formati, takroriy email 422), bloklash va faollashtirish, o'chirish; berilma tarixi bor a'zo o'chirilmadi (409). Bloklangan a'zoga "Kitob berish" tugmasi o'chiq.
- Berilmalar: berish (tanlagichlar), bir xil kitobni qayta berish 409 ("A'zo bu kitobni hali qaytarmagan"), kechikkan berilmani qaytarish (5 kun, 1 000 so'm/kun, 5 000 so'm jarima) va to'lash; API'dan to'g'ridan-to'g'ri tekshirildi: jarima `paid_at` bilan to'langan, kitob nusxasi qaytgan. Boshqa joyda to'langan jarimani qayta to'lash 409 xabarini berdi va ro'yxat yangilandi.
- Salomatlik: Redis to'xtatilganda kesh "Zaxira rejimi"; gateway to'xtatilganda sarlavhada "API javob bermayapti", bosh sahifada xato va "Qayta urinish" (gateway qaytgach tugma holatni tikladi).
- Maket: 1024, ~850 va 375 piksel kenglikda, yorug' va qorong'u mavzuda. Monolit (`docker compose up`) bilan ham bosh sahifa ochildi (kesh qatori yo'q, chunki monolit `checks.cache` bermaydi).

Brauzerdagi tekshiruv sakkizta kamchilikni ochdi; hammasi tuzatildi:

| Kamchilik | Tuzatish va tekshiruv |
|---|---|
| Qidiruv maydonidagi ikonka matn ustiga tushgan (umumiy `input` qoidasi `padding-left` ni bosib ketgan) | CSS o'ziga xosligi oshirildi; brauzerda qayta ko'rildi |
| Jadvaldagi yashirin (`.sr-only`) matnlar jadval konteyneriga bog'lanmagan, 850 pikselda butun sahifaga gorizontal aylantirish qo'shgan (`scrollWidth` 862, oyna 849) | `.table-wrap` ga `position: relative`; qayta o'lchandi: sahifada aylantirish yo'q, jadvalning o'zida bor |
| Kitob berish dialogida tanlagich ro'yxati cheksiz cho'zilgan, tugmalar pastga tushib ketgan | ro'yxat balandligi cheklandi (o'zi aylantiriladi); brauzerda qayta ko'rildi |
| Bosh sahifada API javob bermaganda "Kechikkan berilma yo'q" deb noto'g'ri aytilgan | xato holatida "Ro'yxat yuklanmadi."; birlik testi qo'shildi (brauzerda qayta tekshirilmadi) |
| `/health` ning 502 javobi "kutilmagan javob. Proksi sozlamasini tekshiring" deb tushuntirilgan | 2xx bo'lmagan javob oddiy HTTP xatosi (`HTTP_502`) bo'ldi; birlik testi qo'shildi (brauzerda qayta tekshirilmadi) |
| Bosh sahifadagi kechikkan berilmalar jadvalida hech qachon to'lmaydigan "Qaytarilgan" ustuni joy olgan, "Qaytarish" tugmasini ko'rish uchun jadvalni yonga aylantirish kerak bo'lgan | ustun yashirildi; brauzerda qayta ko'rildi |
| Telefon kengligida (375 px) holat filtri o'ng tomondan kesilgan | filtr to'liq kenglikda va siqiladi; o'lchandi: 343 px, sig'adi |
| Telefon kengligida faol menyu bandi ko'rinmay qolgan | menyu faol bandga aylantiriladi; o'lchandi: to'liq ko'rinadi |

## Ma'lum cheklovlar

Quyidagilar API shakli bilan bog'liq (backend o'zgartirilmagan):

- A'zolar ro'yxatida qidiruv yo'q (faqat `page`). Tanlagich birinchi 100 a'zoni mijozda filtrlaydi; undan ko'p a'zo bo'lsa, qolganini ID bilan topish mumkin.
- Barcha jarimalar ro'yxati yo'q, faqat a'zo bo'yicha (`/members/{id}/fines`); shu sababli "Jarimalar" sahifasi a'zo tanlashni so'raydi. "To'lanmagan jami" faqat jarimalar bitta sahifaga sig'sa ko'rsatiladi.
- `GET /loans/{id}` yo'q, shuning uchun qaytarilgan berilmaning jarimasi faqat qaytarish paytida yoki a'zo orqali ko'rinadi.
- Berilma ro'yxati kitob va a'zo nomini qo'shib bermaydi (yuqoridagi "Nomlar").

Sinalmaganlar va cheklovlar:

- GitHub Actions'dagi yangi qadamlar (frontend `test` qadami, production image tekshiruvi, GHCR'ga yuklash) hali ishga tushmagan; ularning mahalliy nusxasi Docker'da bajarilgan.
- Faqat bitta brauzer dvigatelida (Chromium) tekshirilgan; Firefox va Safari sinalmagan. Ekran o'qigich bilan sinalmagan: foydalanuvchi bilan bog'liq belgilar (label, rol, `aria-*`) Testing Library so'rovlari orqali tekshirilgan, xolos.
- Brauzer e2e testlari (Playwright va shunga o'xshash) yo'q; ularning o'rniga yuqoridagi qo'lda tekshiruv o'tkazildi va komponent testlari yozildi.
- Yuk ostida va 60 so'rov/daqiqa chegarasiga yaqin rejimda sinalmagan. Bosh sahifa ochilganda 4 ta statistika so'rovi, nomlar uchun 2 ta ro'yxat so'rovi (100 tadan) va 1 ta `/health` ketadi; ro'yxatda topilmagan identifikatorlar uchun ko'pi bilan 10 tadan qo'shimcha `GET /{id}` qo'shiladi.
- Kubernetes manifestlari frontend uchun yozilmagan; u faqat Compose orqali ishga tushadi.
