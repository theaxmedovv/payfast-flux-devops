# Xavfsizlik siyosati

## Zaiflik haqida xabar berish

Zaiflikni ochiq issue'da yozmang. Repo sahifasida **Security > Report a vulnerability** (GitHub private advisory) orqali yuboring. Xabarda nima topilgani, takrorlash qadamlari va ta'siri bo'lsin. Jamoa 72 soat ichida javob berishga harakat qiladi, tuzatish `fix/` branch'i va PR orqali, sir oshkor bo'lgan bo'lsa avval almashtirish bilan boradi.

Qo'llab-quvvatlanadigan versiya: eng so'nggi `v1.x`.

## Sirlar siyosati

| Joy | Qoida |
|---|---|
| Repo | Parol, token va kalit commit qilinmaydi. `.env` `.gitignore` da; `.env.example` va `k8s/base/secret.example.yaml` faqat `change-me` kabi placeholder'lardan iborat |
| Lokal | `make env` sirlarni `openssl rand` bilan yaratadi |
| CI | Maxsus sir yo'q; faqat `GITHUB_TOKEN` (`permissions` minimal). Test va deploy sirlari har run uchun tasodifiy yaratiladi |
| Kubernetes | `library-secrets` `kubectl create secret` bilan tasodifiy qiymatlardan yaratiladi; manifestlarda Secret yo'q |
| Image | `.env` image'ga kirmaydi (`.dockerignore`); CI buni tekshiradi |

### Sir oshkor bo'lsa

1. Sirni darhol almashtiring (rotate): baza paroli, `API_TOKEN`, `APP_KEY`.
2. Keyin git tarixidan tozalang. Faqat faylni o'chirish yetarli emas: sir tarixda qoladi.
3. Sababni `docs/decisions.md` yoki hodisa yozuviga qo'shing.

## Avtomatik himoya

- **gitleaks** CI'ning birinchi jobida (`secret-scan`) butun git tarixini tekshiradi; sozlama `.gitleaks.toml`.
- **GitHub secret scanning, push protection, Dependabot alerts va security updates, private vulnerability reporting** repo sozlamalarida (Settings, Code security) yoqilgan; holati API orqali tekshirilgan (2026-12-06).
- **Dependabot** `composer`, `docker` va `github-actions` uchun haftalik yangilanish PR'lari ochadi (`.github/dependabot.yml`).
- `main` ruleset'lari (`main-protect-history`, `main-require-pr`): PR, 1 approval, majburiy status check'lar, force push taqiqlangan; skrinshot `docs/img/ruleset.png`.

## Ilova xavfsizligi

- `APP_DEBUG=false`, `APP_ENV=production`: xatolarda stack trace chiqmaydi; yagona JSON xato formati ichki ma'lumot bermaydi.
- `/api/v1` ga kirish `Authorization: Bearer <API_TOKEN>` bilan, token `hash_equals` bilan solishtiriladi; token sozlanmagan bo'lsa hamma so'rov 401.
- Rate limit: bir IP'dan daqiqada `API_RATE_LIMIT` (standart 60) so'rov, oshsa `429 TOO_MANY_REQUESTS`. Hisob har replikada alohida yuritiladi (D-31).
- Validatsiya har endpointda; massaviy to'ldirishda `available_copies` kabi maydonlar `$fillable` dan tashqarida; SQL faqat binding bilan.

## Konteyner va tarmoq

- Image root'siz ishlaydi (`www-data`, uid 82); ilova kodi faqat o'qiladi, yoziladigan joy faqat `storage` va `bootstrap/cache`.
- Kubernetes'da php-fpm `runAsNonRoot`, `readOnlyRootFilesystem`, `capabilities: drop ALL`, `seccomp: RuntimeDefault`.
- Baza tashqariga ochilmaydi: Compose'da faqat ichki tarmoqda (`backend`), Kubernetes'da headless Service.
- Nginx `server_tokens off`, so'rov tanasi 1 MB bilan cheklangan.

## Ma'lum cheklovlar

- Nginx konteyneri hali root sifatida ishlaydi va `readOnlyRootFilesystem`siz (`k8s/base/app-deployment.yaml`).
- Rate limit hisobi replikalar o'rtasida bo'lishilmaydi.
- Statik API token: foydalanuvchi darajasidagi ruxsatlar yo'q (D-11).
