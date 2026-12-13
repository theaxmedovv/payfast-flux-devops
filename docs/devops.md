# DevOps: konveyer, deploy va kuzatuv

Bu hujjat repodagi haqiqiy fayllarni tasvirlaydi. GitHub'dagi sozlamalar (ruleset, secret scanning) va skrinshotlar loyiha push qilingandan keyin qo'lda qo'shiladi; ular hozircha mavjud emas va shu hujjatda mavjud deb ko'rsatilmagan.

## Konveyer

Fayl: `.github/workflows/ci.yml`. Ishga tushadi: `pull_request` va `main` ga `push`. Joblar ketma-ket (`needs`): `secret-scan`, keyin `test`, keyin `docker-build`, keyin `k8s-kind`. Bir xil branch'dagi eski run bekor qilinadi (`concurrency`), ruxsatlar `contents: read`.

| Job | Vazifa | Yiqilsa |
|---|---|---|
| `secret-scan` | gitleaks CLI butun git tarixida (`.gitleaks.toml`) | PR birlashtirilmaydi |
| `test` | PostgreSQL 16 servisi, PHP 8.3, Pint (`--test`), `php artisan test`, JUnit artifact; frontend: `docker build --target test frontend` (tur tekshiruvi, build, ESLint, Vitest; Node o'rnatilmaydi) | PR birlashtirilmaydi |
| `docker-build` | `production` target build, imidj tekshiruvi (root emas, `.env` va `tests` yo'q), artifact; frontend imidji: root emas, SPA yo'llari, API proksisi (upstream yo'q bo'lsa 502); faqat `main` ga push'da GHCR'ga yuklanadi | PR birlashtirilmaydi |
| `k8s-kind` | imidjni artifact'dan oladi, kubeconform, kind klaster, tasodifiy Secret, migratsiya Job, rollout, 3 ta tayyor replika, smoke test | PR birlashtirilmaydi |

`release.yml`: `v*.*.*` tegi push qilinganda imidj `ghcr.io/<owner>/<repo>:<versiya>` bilan yuklanadi va `gh release create --generate-notes` bilan Release yaratiladi.

```
PR ochildi
  secret-scan --> test --> docker-build --> k8s-kind
main'ga push --> docker-build --> GHCR :<sha>
tag v*.*.* --> release.yml --> GHCR :<versiya> + GitHub Release
```

## Haqiqiy CI natijalari (GitHub Actions, 2026-12-06)

| Job | `main` push, run 47635996146 |
|---|---|
| `secret-scan` | 9 s |
| `test` | 29 s |
| `docker-build` (GHCR'ga yuklash bilan) | 26 s |
| `k8s-kind` | 104 s |
| Butun run | 3 daqiqa 5 soniya |

Oxirgi 60 run ichida muvaffaqiyatli CI run'lari: PR'larda 14 ta, o'rtacha 175 s (145 dan 237 s gacha); `main` push'da 6 ta, o'rtacha 176 s (151 dan 200 s gacha). Dependabot PR'lari ham shu hisobga kiradi.

Yashil run skrinshoti: `docs/img/ci-green.png`.

### Sir topilganda CI to'xtashi

PR #53 (`test/fake-secret`, `maxsudalieev`, yopilgan va merge qilinmagan) soxta kalitli `scripts/fake-secret.env` faylini qo'shdi. Natija: `secret-scan` job'ining `gitleaks` qadami 6 s da yiqildi, `test`, `docker-build`, `k8s-kind` o'tkazib yuborildi, PR `BLOCKED`. Skrinshotlar: `docs/img/ci-red.png` (job'lar), `docs/img/ci-red-pr.png` (yopilgan PR). Kalit tasodifiy, hech qaerda haqiqiy emas.

### Ma'lum muammo: bekor bo'lgan `main` run'lari

`ci.yml` dagi `cancel-in-progress: true` tez ketma-ket `main` push'larida oldingi run'ni to'xtatadi. Dependabot PR'larini ketma-ket merge qilganda #44, #45, #46, #47, #48 uchun `main` run'lari bekor bo'ldi (B-07). Tuzatish: `cancel-in-progress` faqat `pull_request` uchun (D-40), #55 bilan `main`ga kirgan (22899b5). Ketma-ket merge'da bekor qilinmasligi alohida sinalmagan: #55 va #54 uchun `main` run'lari bir-biriga to'g'ri kelmadi, ikkalasi ham yashil tugadi.

## Branch himoyasi

Haqiqiy sozlama (API orqali tekshirilgan, 2026-12-06). Ikkita ruleset, ikkalasi `Active`, bypass ro'yxati ikkalasida ham bo'sh (adminga ham amal qiladi):

| Ruleset | Qoidalar |
|---|---|
| `main-protect-history` | `main` ni o'chirish taqiqi, force push (non-fast-forward) taqiqi |
| `main-require-pr` | PR majburiy, 1 approval, majburiy status check'lar `secret-scan`, `test`, `docker-build`, `k8s-kind`; "up to date" talab qilinmaydi |

"Require review from Code Owners" yoqilmagan (D-39): `CODEOWNERS` da hamma fayl `theaxmedovv` ga berilgan, yoqiq bo'lsa uning o'z PR'larini boshqa a'zo approve qila olmas va merge to'xtardi (B-06). Birlashtirish usuli: squash.

Skrinshotlar (`docs/img/`):

| Fayl | Nima ko'rsatadi | Holat |
|---|---|---|
| `docs/img/ruleset.png` | `main-require-pr` ruleset sozlamalari | bor |
| `docs/img/ci-red.png` | soxta kalit bilan qizil `secret-scan` | bor |
| `docs/img/ci-red-pr.png` | yopilgan PR #53 | bor |
| `docs/img/ci-green.png` | `main` dagi yashil CI | bor |
| `docs/img/collaborators.png` | collaborator ro'yxati | bor |
| `docs/img/cadvisor.png` | cAdvisor, mashina darajasidagi CPU va xotira (`http://localhost:8081/containers/`) | bor |

![ruleset](img/ruleset.png)

![qizil CI](img/ci-red.png)

![yashil CI](img/ci-green.png)

![cAdvisor](img/cadvisor.png)

## Imidj teglari

| Teg | Qachon |
|---|---|
| `ghcr.io/theaxmedovv/payfast-flux-devops:<sha>` | har `main` ga push'da |
| `ghcr.io/theaxmedovv/payfast-flux-devops:<versiya>` | `v*.*.*` tegida |
| `flux-library:local` | `make kind-up` (mahalliy, registrysiz) |
| `flux-library:ci-<sha>` | `k8s-kind` job ichida |

`latest` tegi ishlatilmaydi.

## Kubernetes (kind)

```powershell
make kind-up      # klaster, imidj, Secret (openssl rand), apply, migratsiya, rollout, health tekshiruvi
make kind-down
```

Tuzilma: `k8s/base` (Deployment 3 replika, StatefulSet + PVC, migratsiya Job, PDB `minAvailable: 2`), `k8s/overlays/local` (NodePort 30080, kind 8080 ga ochadi), `k8s/overlays/ci`. Secret repoda yo'q: `k8s/base/secret.example.yaml` faqat namuna va kustomization'ga kiritilmagan.

Probelar: nginx `readiness` `/health` (bazani tekshiradi), `liveness` `/health/live` (bazaga bog'liq emas, nginx o'zi javoblaydi, D-38); php-fpm uchun TCP 9000 liveness. Konteynerlar root emas, ildiz fayl tizimi faqat o'qiladi, yoziladigan joylar `emptyDir`.

## Kuzatuv

cAdvisor Compose'da ishlaydi (`docker compose up`), konteyner CPU/xotira ko'rsatkichlari uni brauzerda ko'rsatadi. HTTP 200 qaytishi tekshirilgan. Skrinshotda `/containers/` sahifasi: butun mashina bo'yicha CPU va xotira grafiklari (alohida konteyner sahifasi olinmagan). Kubernetes'da `metrics-server` o'rnatilmagan, shuning uchun `kubectl top` ishlamaydi.

## Ma'lum cheklovlar

| Cheklov | Izoh |
|---|---|
| Imidj hajmi 191 MB | maqsad 150 MB dan katta, D-16 |
| Tezlik cheklovi (monolit) replika bo'yicha | har replikaning o'z fayl keshi; mikroservislarda Redis bilan umumiy (D-43) |
| Bitta node'li kind | node uzilishi sinalmagan |
| Baza o'chiq bo'lganda `/health` va API ~4 s da 503 | B-05 qisman tuzatilgan, qolgan 4 s sababi ajratilmagan; `docs/bugs.md` |
