import { ApiError, NetworkError } from '../api/client'

/**
 * Foydalanuvchiga ko'rsatiladigan o'zbekcha xabar. Server o'zi o'zbekcha xabar qaytaradigan
 * biznes xatolari (409, 422, 404) uning matnini o'zgarishsiz ishlatadi.
 */
export function describeError(error: unknown): string {
  if (error instanceof NetworkError) {
    return "Serverga ulanib bo'lmadi. Tarmoqni va API ishlayotganini tekshiring."
  }

  if (error instanceof ApiError) {
    if (error.status === 429) {
      return error.retryAfter
        ? `So'rovlar soni chegaradan oshdi. ${error.retryAfter} soniyadan keyin urinib ko'ring.`
        : "So'rovlar soni chegaradan oshdi. Birozdan keyin urinib ko'ring."
    }

    if (error.status === 401) {
      return "Token yo'q yoki noto'g'ri."
    }

    if (error.code === 'INVALID_RESPONSE') {
      return "Server kutilmagan javob qaytardi. Proksi sozlamasini (API_UPSTREAM) tekshiring."
    }

    if (error.status === 502 || error.status === 504 || error.code.startsWith('HTTP_5')) {
      return "API hozir javob bermayapti. Birozdan keyin urinib ko'ring."
    }

    if (error.status >= 500 && error.status !== 503) {
      return 'Serverda ichki xatolik yuz berdi.'
    }

    return error.message
  }

  return 'Kutilmagan xatolik yuz berdi.'
}

export interface FormError<F extends string> {
  /** Maydon -> birinchi xabar (faqat forma biladigan maydonlar). */
  fields: Partial<Record<F, string>>
  /** Maydonga bog'lanmagan xato (409, 5xx, tarmoq) yoki forma bilmagan maydonlarning xabari. */
  general: string | null
}

/** Server xatosini forma uchun maydon xatolari va umumiy xabarga ajratadi. */
export function splitFormError<F extends string>(error: unknown, knownFields: readonly F[]): FormError<F> {
  if (!error) {
    return { fields: {}, general: null }
  }

  if (error instanceof ApiError && error.code === 'VALIDATION_ERROR') {
    const fields: Partial<Record<F, string>> = {}
    const leftovers: string[] = []

    for (const [field, messages] of Object.entries(error.fieldErrors)) {
      const first = messages[0]

      if (first === undefined) {
        continue
      }

      if ((knownFields as readonly string[]).includes(field)) {
        fields[field as F] = first
      } else {
        leftovers.push(first)
      }
    }

    return { fields, general: leftovers.length > 0 ? leftovers.join(' ') : null }
  }

  return { fields: {}, general: describeError(error) }
}
