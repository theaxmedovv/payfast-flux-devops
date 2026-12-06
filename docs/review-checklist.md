# Review checklist

Reviewer har PR'da **kamida bitta aniq izoh** qoldiradi: qaysi fayl va qator, nima muammo yoki kuzatuv, qanday tuzatish. «LGTM» yetarli emas.

- **To'g'rilik:** o'zgarish tegishli BR/FR'ni bajaradimi? Chekka holatlar (0, limit, takror) ko'rilganmi?
- **Testlar:** qoida test bilan yopilganmi? Test xato kod bilan haqiqatan yiqiladimi?
- **Xavfsizlik:** validatsiya bormi? `$fillable` cheklanganmi? SQL faqat binding bilanmi? Sir yo'qmi?
- **Baza:** tranzaksiya va qulf kerakli joydami? N+1 so'rov yo'qmi? Indeks kerakmi?
- **Xatolar:** to'g'ri HTTP kod va yagona xato formati qaytadimi?
- **O'qilishi:** nomlar tushunarli, controller yupqa, logika Service'da.
- **DevOps:** Dockerfile, Compose va K8s o'zgarishlari bir-biriga mosmi?
