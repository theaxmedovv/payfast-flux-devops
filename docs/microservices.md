# Mikroservis varianti (v1.1)

Monolit (v1.0.0) joyida qoladi. Uning yoniga ikki servisli variant qo'shildi: `books` va `loans`, ikkalasi bitta gateway orqali bitta manzilda. Qaror va sabablar: D-41.

## Tuzilma

```
services/books/    kitoblar: CRUD, qidiruv, nusxalarni band qilish/qaytarish (ichki)
services/loans/    a'zolar, berilmalar, jarimalar, veb-konsol
gateway/           Nginx: marshrutlash va ichki endpointlarni yopish
docker-compose.microservices.yml
```

Har servis o'z Laravel ilovasi, o'z `composer.json`, o'z Dockerfile'i va o'z testlariga ega. Ular monolit kodining nusxasidan qirqib olingan.

## Marshrutlash

| Manzil | Qayerga | Izoh |
|---|---|---|
| `/api/v1/books...` | books | token kerak |
| `/api/v1/members...`, `/loans...`, `/fines...` | loans | token kerak |
| `/`, `/health` | loans | konsol va holat |
| `/health/books` | books | books holati |
| `/health/live` | gateway | servislarga tegmaydi |
| `/api/v1/internal/...` | yo'q | ommaviy portda 404 |

Servislar bir-birini gateway'ning ichki portida (8081, faqat backend tarmog'ida) chaqiradi:

| Chaqiruvchi | Chaqiriq | Maqsad |
|---|---|---|
| loans | `POST /api/v1/internal/books/{id}/reserve` | nusxani band qilish (atomik, BR-1) |
| loans | `POST /api/v1/internal/books/{id}/release` | nusxani qaytarish |
| loans | `GET /api/v1/internal/books/{id}` | kitob mavjudligini tekshirish |
| books | `GET /api/v1/internal/loans/by-book/{id}` | o'chirishdan oldin berilmalar soni (BR-8) |

Ikkala servis bir xil `API_TOKEN` ishlatadi (ichki chaqiruvlar ham shu token bilan).

## Ma'lumotlar

Bitta PostgreSQL, jadvallar servis bo'yicha bo'lingan: `books` faqat books servisiga, `members`, `loans`, `fines` loans servisiga tegishli. `loans.book_id` dan `books` ga FK olib tashlangan (migratsiya `2026_12_06_000005`), chunki jadval boshqa servisniki. Servislar bir-birining jadvaliga SQL bilan tegmaydi.

## Berish va qaytarish (tranzaksiya chegarasi)

Monolitda bu bitta DB tranzaksiyasi edi. Endi:

- **Berish:** a'zo qulflanadi, tekshiruvlar o'tadi, books'da nusxa band qilinadi, keyin berilma yoziladi. Berilma yozilmasa, band qilingan nusxa qaytariladi (kompensatsiya). `books` javob bermasa: 503 `DEPENDENCY_UNAVAILABLE`, hech narsa yozilmaydi.
- **Qaytarish:** berilma va jarima yoziladi, eng oxirgi qadam sifatida nusxa books'ga qaytariladi, hammasi bitta tranzaksiya ichida. `books` javob bermasa, tranzaksiya bekor bo'ladi va berilma qaytarilmagan holda qoladi (503).

## Ma'lum cheklovlar

- Kompensatsiya o'zi muvaffaqiyatsiz bo'lsa (berilma yozilmadi, keyin `release` ham javob bermadi), nusxa books'da band qolib ketadi. Bu holat `critical` darajasida log'ga yoziladi; avtomatik tiklash yo'q.
- Qaytarishda `release` muvaffaqiyatli bo'lib, DB commit'i yiqilsa, nusxa ortiqcha qaytariladi (juda kam, ikki fazali commit yo'q).
- Demo ma'lumot (`db:seed`) servislarda hali yo'q.
- k8s manifestlari va CI hali monolitni quradi; mikroservis varianti faqat Compose'da.
- Bitta umumiy baza: servislar sxema darajasida mustaqil emas.

## Ishga tushirish

```bash
docker compose -f docker-compose.microservices.yml up -d --build
curl -s http://localhost:18090/health
curl -s http://localhost:18090/health/books
```

Port `MS_PORT` bilan o'zgartiriladi (standart 18090). Token `.env` dagi `API_TOKEN`.

## Testlar

```bash
docker compose -f docker-compose.microservices.yml up -d --wait db
docker compose -f docker-compose.microservices.yml exec -T db psql -U library -d postgres -c "CREATE DATABASE library_test"
docker compose -f docker-compose.microservices.yml --profile test run --rm --build test-books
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

Sinalmagan: parallel so'rovlar ostida yuk (E1 turidagi sinov), kind/k8s, CI, kompensatsiyaning o'zi muvaffaqiyatsiz bo'lgan holat (faqat unit darajasida `release` chaqirilishi tekshirilgan).
