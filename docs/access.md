# Kirish huquqlari

Hujjat "eng kam huquq" tamoyiliga tayanadi: har kimga ishi uchun kerakli minimal huquq beriladi.

## GitHub repo

Repo: `theaxmedovv/payfast-flux-devops` (shaxsiy repo, public).

| Odam | GitHub | Rol | Izoh |
|---|---|---|---|
| Muhammadjon Axmedov | `theaxmedovv` | Egasi (admin) | Repo egasi, ruleset va sozlamalarni o'zgartira oladi |
| Mirzohid Maxsudaliyev | `maxsudalieev` | Collaborator (write) | Branch'ga push, PR ochish |
| Maxmudjon Axmedov | `Mahmud5588` | Collaborator (write) | Branch'ga push, PR ochish |
| Qo'shimcha collaborator | `MuhammadjonX` | Collaborator (write) | O'qituvchi ekani hujjatda tasdiqlanmagan; o'qituvchi bo'lsa shu qatorni yangilang |

Tekshirilgan (2026-12-06): jadval API natijasiga mos. Buyruq:

```bash
gh api repos/theaxmedovv/payfast-flux-devops/collaborators --jq '.[] | {login, role_name}'
```

Natija: `theaxmedovv` admin; `maxsudalieev`, `Mahmud5588`, `MuhammadjonX` write. Skrinshot: `docs/img/collaborators.png`.

### Shaxsiy repo cheklovi (D-27)

Shaxsiy repoda rollarni ajratib bo'lmaydi: barcha collaborator bir xil yozish huquqiga ega bo'ladi (Organization'da esa Triage, Maintain kabi rollar bor). Bu xavfni quyidagilar kamaytirishi kerak:

- `main` ruleset'lari (`main-protect-history`, `main-require-pr`, ikkalasi Active): PR majburiy, 1 approval, majburiy status check'lar (`secret-scan`, `test`, `docker-build`, `k8s-kind`), force push va o'chirish taqiqlangan, bypass ro'yxati bo'sh (adminga ham amal qiladi). Code Owners review talab qilinmaydi (D-39).
- `.github/CODEOWNERS`: muhim yo'llar uchun review avtomatik so'raladi.
- Secret scanning, push protection, Dependabot alerts va security updates, private vulnerability reporting yoqilgan (API bilan tekshirilgan, 2026-12-06).

## Sirlar va omborlar

| Resurs | Kim kira oladi | Qanday |
|---|---|---|
| GitHub Actions secrets | Repo admin (`theaxmedovv`) | Maxsus sir ishlatilmaydi: CI faqat avtomatik `GITHUB_TOKEN` dan foydalanadi |
| GHCR (`ghcr.io/theaxmedovv/payfast-flux-devops`) | CI (`GITHUB_TOKEN`, `packages: write`) | `main` ga push va `v*.*.*` tegida; odamlar uchun repo huquqi |
| Kubernetes klaster | Har dasturchi o'z kompyuterida | Umumiy klaster yo'q: kind lokal va CI runner ichida |
| Lokal `.env` | Har dasturchi o'zida | `make env` tasodifiy sir yaratadi; `.env` git'ga kirmaydi |
| K8s `library-secrets` | Klaster foydalanuvchisi | `kubectl create secret` bilan tasodifiy qiymatlardan; repoda faqat `secret.example.yaml` namuna |

## Ko'rib chiqish

- Birinchi yozilgan sana: 2026-11-29.
- Keyingi ko'rib chiqish: `v1.0.0` release'dan oldin va jamoa tarkibi o'zgarganda. Natija shu hujjatga sana bilan yoziladi.

## Jamoadan chiqqanda

1. Collaborator ro'yxatidan chiqarish (Settings, Collaborators).
2. Agar odam sirga kirgan bo'lsa: sirni almashtirish (rotate), keyin tarixni tozalash. Faqat faylni o'chirish yetarli emas.
3. Odam ochgan ochiq PR va branch'larni boshqa a'zoga topshirish yoki yopish.
4. `.github/CODEOWNERS` dan uning nomini olib tashlash.
