# Bug jurnali

Faqat haqiqatan topilgan xatolar yozilgan. Har yozuv: qanday topildi, sabab, tuzatish va holat. GitHub Issues'dagi yozuvlar loyiha push qilinmaguncha yaratilmagan; shuning uchun "Issue" ustunida hozircha faqat reja raqami bor.

| ID | Qisqa tavsif | Topilgan joyi | Jiddiylik | Holat |
|---|---|---|---|---|
| B-01 | `q=-` qidiruvi hamma ISBN ni qaytaradi | PR-02 ishlab chiqish paytida | O'rta | Tuzatilgan (8809947), regressiya testi PR-10 da |
| B-02 | Docker build `package:discover` da yiqildi | PR-05 ishlab chiqish paytida | O'rta | Tuzatilgan (PR-05) |
| B-03 | Seeder bo'sh bo'lmagan bazada yiqildi | PR-05 ishlab chiqish paytida | Past | Tuzatilgan (a8843bc) |
| B-04 | Pod o'chirilganda (scale down, rolling update) 502 | E1, E2 | O'rta | Tuzatilgan (PR-11) |
| B-05 | Baza o'chiq bo'lganda DNS sekinligi sabab javoblar 4-15 s va `/health/live` kechikadi | E3 | Yuqori | Qisman tuzatilgan (PR-11) |
| B-06 | Ruleset "Require review from Code Owners" merge'ni to'xtatdi | Dependabot PR #47 ni merge qilishda | O'rta | Tuzatilgan (2026-12-06, D-39) |
| B-07 | `main` push'larida CI run'lari `cancel-in-progress` sabab bekor bo'ldi | Dependabot PR'larini ketma-ket merge qilishda | Past | Tuzatilgan (#55, D-40) |

## B-01 - Qidiruv `-` belgisi bilan hamma ISBN ni topadi

- Qadamlar: `GET /api/v1/books?q=-`.
- Kutilgan: sarlavha, muallif yoki ISBN da `-` belgisi bo'lgan kitoblar. Haqiqatda: ISBN normallashtirilganda (chiziqchalar olib tashlanganda) bo'sh satr hosil bo'lib, `LIKE '%%'` hamma yozuvga mos kelgan.
- Sabab: bo'sh normallashtirilgan ISBN ni qidiruv shartiga qo'shish.
- Tuzatish: bo'sh normallashtirilgan qiymat qidiruv shartiga qo'shilmaydi (commit 8809947).
- Regressiya testi: `tests/Feature/BusinessRulesTest.php` (qidiruvda `-` va wildcard belgilari).

## B-02 - Docker build `bootstrap/cache` ga yoza olmadi

- Alomat: `composer install` dan keyin `php artisan package:discover` "bootstrap/cache is not writable" bilan to'xtadi.
- Sabab: Windows'dagi fayl ruxsatlari (`dr-xr-xr-x`) imidjga o'sha holda ko'chdi.
- Tuzatish: `Dockerfile` da papkalar `755`, fayllar `644` qilinadi; faqat `storage` va `bootstrap/cache` `www-data` ga beriladi, kod root egaligida qoladi (D-36).

## B-03 - Seeder takroriy email bilan yiqildi

- Alomat: `make seed` ikkinchi marta ishga tushirilganda unique cheklov xatosi.
- Tuzatish: seeder baza bo'sh bo'lmasa ogohlantirib, hech narsa qilmaydi (D-37).

## B-04 - Pod o'chirilganda 502

- Topilgan: E1 (2 ta run, har birida 1 ta 502, aynan kamayish paytida +30,2 s) va E2 (571 so'rovdan 10 ta 502, +12,2 s dan +42,7 s gacha).
- Sabab: `library-app` podida `nginx` konteynerida `preStop` (`sleep 5`) bor, `php-fpm` konteynerida yo'q. Pod o'chirilganda ikkala konteynerga bir vaqtda SIGTERM yuboriladi: `php-fpm` darhol to'xtaydi, `nginx` esa Service endpoint'lardan chiqarilishini kutib, yana 5 s trafik qabul qiladi. Shu oynada nginx `php-fpm` ga ulana olmaydi va 502 qaytaradi.
- Tuzatish (PR-11): `php-fpm` konteyneriga ham `preStop: sleep 8` (nginx'nikidan uzoq, D-25 va D-38). Regressiya: `scripts/check-config.sh` (CI `test` job'i).
- Tasdiq: E1 (2 run) 484 va 482 so'rov, 0 xato; E2 567 so'rov, 0 xato (`docs/experiments.md`, oxirgi bo'lim).
- Holat: yopilgan (issue #27).

## B-05 - Baza o'chiq bo'lganda sekin javoblar

- Topilgan: E3 (Compose va Kubernetes).
- Alomat: Compose'da `/health` va API 503 ni taxminan 15 s dan keyin qaytardi; Kubernetes'da 4,6-6,6 s. 8 parallel so'rovdan keyin `/health/live` taxminan 11-12 s da javob berdi (liveness probe `timeoutSeconds: 3`).
- Sabab: o'chgan baza nomini DNS orqali hal qilish bu muhitda har safar taxminan 7,9 s ketadi (Compose); PDO `ATTR_TIMEOUT` DNS bosqichini qamramaydi. Sekin so'rovlar PHP-FPM workerlarini band qiladi va `/health/live` ham worker kutadi. Shunda D-19 ("baza uzilishi podni restart qilmaydi") faqat yuk kam bo'lgandagina to'g'ri.
- Tuzatish (PR-11, D-38): `/health/live` ni nginx o'zi javoblaydi (PHP-FPM ishtirokisiz), Compose'da `dns_opt` (`timeout:1`, `attempts:1`), Kubernetes'da `dnsConfig.options`. Regressiya: `scripts/check-config.sh`.
- Tasdiq: `/health/live` 8 parallel so'rovdan keyin ham 0,002-0,004 s; podlar restart bo'lmadi. Compose'da `/health` 15,4 dan 4,0 s ga, Kubernetes'da 6,6 dan 4,0 s ga tushdi.
- Qolgan: baza o'chiq bo'lganda `/health` va API hamon ~4 s da 503 qaytaradi; bu 4 s sababi ajratilmagan (ochiq qoldirilgan cheklov).
- Holat: qisman tuzatilgan (issue #27).

## B-06 - Code Owners review merge'ni to'xtatdi

- Topilgan: `gh pr merge 47 --squash` xabari: "Repository rule violations found. Waiting on code owner review from theaxmedovv."
- Sabab: `main-require-pr` rulesetida "Require review from Code Owners" yoqilgan, `CODEOWNERS` da hamma fayl `theaxmedovv` ga berilgan. Boshqa a'zoning approve'i hisobga olinmadi, va `theaxmedovv` o'z PR'ini approve qila olmaydi.
- Tuzatish: qoida o'chirildi (D-39); API tekshiruvi: `require_code_owner_review: false`.
- Holat: yopilgan.

## B-07 - `main` dagi CI run'lari bekor bo'ldi

- Topilgan: Dependabot PR'larini ketma-ket merge qilganda #47, #44, #45, #46, #48 uchun `main` run'lari `cancelled`.
- Sabab: `ci.yml` da `cancel-in-progress: true`; yangi push eskisini to'xtatadi. Natijada oraliq holatlar `main` da alohida tekshirilmaydi va GHCR'ga o'sha SHA'lar uchun image chiqmaydi.
- Tuzatish: `cancel-in-progress: ${{ github.event_name == 'pull_request' }}` (D-40), #55 (22899b5).
- Tekshiruv: tuzatishdan keyingi ikki `main` run'i (#55, #54) yashil tugadi; ular vaqt bo'yicha to'g'ri kelmagani uchun bekor qilinmaslik holati alohida sinalmagan.
- Holat: yopilgan.

## Eslatma

Bu jurnal faqat o'lchangan yoki testda ushlangan xatolarni o'z ichiga oladi. Xavfsizlik bo'yicha alohida audit o'tkazilmagan.
