# DevOps: konveyer, deploy va kuzatuv

Bu hujjat repodagi haqiqiy fayllarni tasvirlaydi. GitHub'dagi sozlamalar (ruleset, secret scanning) va skrinshotlar loyiha push qilingandan keyin qo'lda qo'shiladi; ular hozircha mavjud emas va shu hujjatda mavjud deb ko'rsatilmagan.

## Konveyer

Fayl: `.github/workflows/ci.yml`. Ishga tushadi: `pull_request` va `main` ga `push`. Joblar ketma-ket (`needs`): `secret-scan`, keyin `test`, keyin `docker-build`, keyin `k8s-kind`. Bir xil branch'dagi eski run bekor qilinadi (`concurrency`), ruxsatlar `contents: read`.

| Job | Vazifa | Yiqilsa |
|---|---|---|
| `secret-scan` | gitleaks CLI butun git tarixida (`.gitleaks.toml`) | PR birlashtirilmaydi |
| `test` | PostgreSQL 16 servisi, PHP 8.3, Pint (`--test`), `php artisan test`, JUnit artifact | PR birlashtirilmaydi |
| `docker-build` | `production` target build, imidj tekshiruvi (root emas, `.env` va `tests` yo'q), artifact; faqat `main` ga push'da GHCR'ga yuklanadi | PR birlashtirilmaydi |
| `k8s-kind` | imidjni artifact'dan oladi, kubeconform, kind klaster, tasodifiy Secret, migratsiya Job, rollout, 3 ta tayyor replika, smoke test | PR birlashtirilmaydi |

`release.yml`: `v*.*.*` tegi push qilinganda imidj `ghcr.io/<owner>/<repo>:<versiya>` bilan yuklanadi va `gh release create --generate-notes` bilan Release yaratiladi.

```
PR ochildi
  secret-scan --> test --> docker-build --> k8s-kind
main'ga push --> docker-build --> GHCR :<sha>
tag v*.*.* --> release.yml --> GHCR :<versiya> + GitHub Release
```

Eslatma: bu workflow'lar GitHub'da hali ishlamagan (push taqiqlangan edi). Mahalliy tekshiruvlar: `actionlint` xatosiz; `gitleaks` soxta kalitni topadi (exit 1); `test` job qadamlariga mos testlar Compose'dagi test target'ida o'tgan; `k8s-kind` qadamlariga o'xshash deploy `make kind-up` orqali kind'da bajarilgan. Haqiqiy CI run natijasi hali yo'q.

## Branch himoyasi

Maqsad (PUSH-GUIDE.md dagi qo'lda bajariladigan qadamlar):

| Qoida | Qiymat |
|---|---|
| Himoyalangan branch | `main` |
| Majburiy status tekshiruvlari | `secret-scan`, `test`, `docker-build` (PR-06 dan keyin), `k8s-kind` (PR-07 dan keyin) |
| Review | kamida 1 ta approve; CODEOWNERS bo'yicha |
| To'g'ridan-to'g'ri push | taqiqlangan |
| Birlashtirish usuli | squash |

Skrinshotlar (foydalanuvchi oladi, `docs/img/` ga qo'yadi):

| Fayl | Nima ko'rsatadi |
|---|---|
| `docs/img/ruleset.png` | main ruleset sozlamalari |
| `docs/img/ci-red.png` | soxta kalit bilan qizil CI |
| `docs/img/ci-green.png` | yashil CI |
| `docs/img/cadvisor.png` | cAdvisor oynasi (`http://localhost:8081`) |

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

cAdvisor Compose'da ishlaydi (`docker compose up`), konteyner CPU/xotira ko'rsatkichlari uni brauzerda ko'rsatadi. HTTP 200 qaytishi tekshirilgan; skrinshot olinmagan. Kubernetes'da `metrics-server` o'rnatilmagan, shuning uchun `kubectl top` ishlamaydi.

## Ma'lum cheklovlar

| Cheklov | Izoh |
|---|---|
| Imidj hajmi 191 MB | maqsad 150 MB dan katta, D-16 |
| CI GitHub'da ishlatilmagan | push taqiqlangan edi |
| Tezlik cheklovi replika bo'yicha | har replikaning o'z fayl keshi; umumiy cheklov uchun Redis kerak |
| Bitta node'li kind | node uzilishi sinalmagan |
| Baza o'chiq bo'lganda `/health` va API ~4 s da 503 | B-05 qisman tuzatilgan, qolgan 4 s sababi ajratilmagan; `docs/bugs.md` |
