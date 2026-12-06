# Jamoa nizomi (team charter)

## Jamoa

| Maqom | Qiymat |
|---|---|
| Jamoa nomi | Flux |
| Guruh | 310 (PDP University, Unit 4 DevOps) |
| Repo | `theaxmedovv/payfast-flux-devops` |
| Loyiha | Flux Library API: kutubxona REST API'si |

## A'zolar va rollar

| A'zo | GitHub | Rol | Asosiy mas'uliyat |
|---|---|---|---|
| Muhammadjon Axmedov | `theaxmedovv` | Tech Lead (repo egasi), dasturchi, Kubernetes | Laravel API, baza, `k8s/`, release |
| Mirzohid Maxsudaliyev | `maxsudalieev` | QA va Code Review Lead, DevOps | Testlar, Docker/Compose, CI, sinovlar E1-E6, bug jurnali, `docs/devops.md` |
| Maxmudjon Axmedov | `Mahmud5588` | Product Owner / Scrum Master, hujjat va xavfsizlik | Issue va board, charter, access, decisions, `SECURITY.md`, `OPERATIONS.md`, hisobot |

Jamoa 3 faol a'zodan iborat; asl rejadagi 4 ta rol shu uchta odamga birlashtirilgan (D-26). O'qituvchi `MuhammadjonX` repoga collaborator sifatida kiritilgan.

## Maqsad

Kutubxona ishini (kitob, a'zo, berish, qaytarish, jarima) bajaradigan ishonchli API qurish va uni Docker, CI/CD va Kubernetes bilan ishlab chiqarishga yaqin holatda yetkazish. Muvaffaqiyat mezoni: `docs/report.md` dagi auditor checklist'ining har bandi repoda dalilga ega.

## Muloqot

| Kanal | Nima uchun |
|---|---|
| Jamoa chati (Telegram guruhi) | Kundalik masalalar, PR havolasini yuborish |
| GitHub issue va PR | Texnik muhokama, qarorlar izi |
| `docs/meetings.md` | Uchrashuv yozuvlari |

## Uchrashuvlar

Haftasiga 2 marta, har biri 15 daqiqa. Har uchrashuvdan keyin yozuv `docs/meetings.md` ga shablon bo'yicha qo'shiladi (yangisi yuqorida). Faqat haqiqatan o'tgan uchrashuvlar yoziladi.

## Ish tartibi

- GitHub Flow: `main` doim ishlaydigan holatda; har o'zgarish qisqa umrli branch, PR, yashil CI, 1 ta approval, squash merge (D-14).
- `main` ga to'g'ridan-to'g'ri push yo'q, adminga ham.
- Branch nomi `<tur>/<raqam>-<nom>`, commit Conventional Commits formatida (`feat(loans): ... (#12)`).
- Har PR bitta odamniki; sir hech qachon commit qilinmaydi.

## Review

- Review muddati: 24 soat. Kechiksa muallif jamoa chatida eslatadi.
- Reviewer har PR'da kamida bitta aniq izoh qoldiradi (fayl va qator, nima kuzatildi, nima tavsiya etiladi). "LGTM" yetarli emas. Tekshiruv `docs/review-checklist.md` bo'yicha.
- Muallif o'z PR'ini approve qilmaydi. Kim kimni review qilishi:

| PR muallifi | Reviewer |
|---|---|
| Muhammadjon | Mirzohid |
| Mirzohid | Muhammadjon (PR-08 uchun Maxmudjon) |
| Maxmudjon | Muhammadjon (PR-12 uchun Mirzohid) |

## Qaror qabul qilish

Texnik va jarayon qarorlari avval issue yoki PR'da muhokama qilinadi. Kelishilgan qaror `docs/decisions.md` ga ADR sifatida yoziladi (kontekst, qaror, muqobillar, oqibatlar). Kelishuv bo'lmasa har a'zo bitta ovozga ega; teng bo'lsa Tech Lead hal qiladi va sababini ADR'ga yozadi.

## Definition of Done

Vazifa tugagan hisoblanadi, agar:

- [ ] Kod yoki hujjat `main` ga squash merge qilingan va CI yashil.
- [ ] Tegishli talab (FR, BR, NFR) uchun test bor yoki tekshiruv natijasi PR'da yozilgan.
- [ ] README yoki hujjat o'zgargan bo'lsa yangilangan.
- [ ] Arxitektura qarori bo'lsa `docs/decisions.md` ga yozilgan.
- [ ] Sir, parol yoki token repoga tushmagan.
- [ ] Issue PR orqali (`Closes #N`) yopilgan.

## Kelishmovchilikni hal qilish

1. Muammoni issue yoki PR izohida aniq yozish (fakt va misol bilan).
2. Jamoa chatida yoki uchrashuvda muhokama qilish, natijani `docs/meetings.md` ga yozish.
3. Kelisha olmasa: ovoz berish; teng bo'lsa Tech Lead hal qiladi.
4. Hal qilinmasa o'qituvchiga murojaat qilinadi.

## Kirish huquqlari

Kim qaysi resursga kira olishi `docs/access.md` da. Jamoadan chiqqan odamning kirishi shu hujjatdagi tartib bo'yicha olinadi.
