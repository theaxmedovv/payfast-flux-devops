import { describe, expect, it, vi } from 'vitest'
import { tokenStore } from '../auth/token-store'
import { describeError, splitFormError } from '../lib/errors'
import { apiError } from '../test/factories'
import { mockFetch } from '../test/fetch-mock'
import { ApiError, NetworkError, buildUrl, parseRetryAfter, request } from './client'
import { fetchHealth } from './endpoints'

describe('buildUrl', () => {
  it("bo'sh va aniqlanmagan parametrlarni tashlab yuboradi", () => {
    expect(buildUrl('/books', { q: '', page: undefined, per_page: 20, status: null })).toBe('/api/v1/books?per_page=20')
  })

  it('parametrlarni kodlaydi', () => {
    expect(buildUrl('/books', { q: "O'tkan kunlar & boshqa" })).toBe('/api/v1/books?q=O%27tkan+kunlar+%26+boshqa')
  })

  it("parametr bo'lmasa so'roq belgisi qo'shilmaydi", () => {
    expect(buildUrl('/members/5')).toBe('/api/v1/members/5')
  })
})

describe('parseRetryAfter', () => {
  it("butun soniyani o'qiydi", () => {
    expect(parseRetryAfter('30')).toBe(30)
  })

  it("HTTP sanani soniyaga o'giradi", () => {
    const now = Date.parse('2026-12-13T10:00:00Z')

    expect(parseRetryAfter('Sun, 13 Dec 2026 10:01:00 GMT', now)).toBe(60)
  })

  it("yo'q yoki noto'g'ri qiymatda null qaytaradi", () => {
    expect(parseRetryAfter(null)).toBeNull()
    expect(parseRetryAfter('tez orada')).toBeNull()
  })
})

describe('request', () => {
  it("Bearer tokenni va Accept sarlavhasini yuboradi, JSON'ni qaytaradi", async () => {
    const api = mockFetch()
    api.on('GET', '/api/v1/books', { json: { data: [] } })
    tokenStore.set('secret-token', false)

    await expect(request('/books', { query: { per_page: 1 } })).resolves.toEqual({ data: [] })

    const call = api.calls[0]
    expect(call?.headers.get('Authorization')).toBe('Bearer secret-token')
    expect(call?.headers.get('Accept')).toBe('application/json')
    expect(call?.query.get('per_page')).toBe('1')
  })

  it("tana bo'lsa JSON sifatida yuboradi", async () => {
    const api = mockFetch()
    api.on('POST', '/api/v1/loans', { status: 201, json: { data: { id: 1 } } })

    await request('/loans', { method: 'POST', body: { book_id: 1, member_id: 2 } })

    expect(api.calls[0]?.headers.get('Content-Type')).toBe('application/json')
    expect(api.calls[0]?.body).toEqual({ book_id: 1, member_id: 2 })
  })

  it("204 javobda undefined qaytaradi", async () => {
    const api = mockFetch()
    api.on('DELETE', '/api/v1/books/1', { status: 204 })

    await expect(request('/books/1', { method: 'DELETE' })).resolves.toBeUndefined()
  })

  it("yagona xato formatini ApiError'ga o'tkazadi va maydon xatolarini ajratadi", async () => {
    const api = mockFetch()
    api.on(
      'POST',
      '/api/v1/books',
      apiError(422, 'VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", { isbn: ['ISBN allaqachon mavjud'], title: ['Nom majburiy'] }),
    )

    const error = await request('/books', { method: 'POST', body: {} }).catch((e: unknown) => e)

    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).status).toBe(422)
    expect((error as ApiError).code).toBe('VALIDATION_ERROR')
    expect((error as ApiError).fieldErrors).toEqual({ isbn: ['ISBN allaqachon mavjud'], title: ['Nom majburiy'] })
  })

  it("401 kelganda tokenni bekor qiladi va 'tugagan' deb belgilaydi", async () => {
    const api = mockFetch()
    api.on('GET', '/api/v1/books', apiError(401, 'UNAUTHORIZED', "Token yo'q yoki noto'g'ri"))
    tokenStore.set('old', true)

    await expect(request('/books')).rejects.toBeInstanceOf(ApiError)

    expect(tokenStore.getSnapshot()).toEqual({ token: null, expired: true })
    expect(window.localStorage.length).toBe(0)
  })

  it('skipUnauthorizedHandler bilan 401 tokenni tegmaydi', async () => {
    const api = mockFetch()
    api.on('GET', '/api/v1/books', apiError(401, 'UNAUTHORIZED', 'x'))
    tokenStore.set('keep', false)

    await expect(request('/books', { skipUnauthorizedHandler: true })).rejects.toBeInstanceOf(ApiError)

    expect(tokenStore.getToken()).toBe('keep')
  })

  it("429 da Retry-After'ni o'qiydi va xabarda ko'rsatadi", async () => {
    const api = mockFetch()
    api.on('GET', '/api/v1/books', { ...apiError(429, 'TOO_MANY_REQUESTS', 'x'), headers: { 'Retry-After': '30' } })

    const error = await request('/books').catch((e: unknown) => e)

    expect((error as ApiError).retryAfter).toBe(30)
    expect(describeError(error)).toContain('30 soniyadan keyin')
  })

  it("gateway HTML bilan 502 qaytarsa o'zbekcha xabar beradi", async () => {
    const api = mockFetch()
    api.on('GET', '/api/v1/books', { status: 502, text: '<html>Bad Gateway</html>', headers: { 'Content-Type': 'text/html' } })

    const error = await request('/books').catch((e: unknown) => e)

    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).code).toBe('HTTP_502')
    expect(describeError(error)).toBe("API hozir javob bermayapti. Birozdan keyin urinib ko'ring.")
  })

  it("200 bo'lsa-yu JSON bo'lmasa (proksi xato sozlangan) INVALID_RESPONSE beradi", async () => {
    const api = mockFetch()
    api.on('GET', '/api/v1/books', { text: '<!doctype html><title>SPA</title>', headers: { 'Content-Type': 'text/html' } })

    const error = await request('/books').catch((e: unknown) => e)

    expect((error as ApiError).code).toBe('INVALID_RESPONSE')
    expect(describeError(error)).toContain('API_UPSTREAM')
  })

  it("fetch rad etilsa NetworkError tashlaydi", async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    const error = await request('/books').catch((e: unknown) => e)

    expect(error).toBeInstanceOf(NetworkError)
    expect(describeError(error)).toContain("Serverga ulanib bo'lmadi")
  })

  it("bekor qilingan so'rovni (AbortError) NetworkError'ga aylantirmaydi", async () => {
    const abort = new DOMException('Aborted', 'AbortError')
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(abort))

    await expect(request('/books')).rejects.toBe(abort)
  })
})

describe('fetchHealth', () => {
  it("503 va degraded tanasini xato emas, ma'lumot sifatida qaytaradi", async () => {
    const api = mockFetch()
    api.on('GET', '/health', { status: 503, json: { status: 'degraded', checks: { database: 'down' }, version: '1.0.0' } })

    await expect(fetchHealth()).resolves.toEqual({ status: 'degraded', checks: { database: 'down' }, version: '1.0.0' })
  })

  it("200 bo'lsa-yu javob health shaklida bo'lmasa INVALID_RESPONSE beradi", async () => {
    const api = mockFetch()
    api.on('GET', '/health', { text: '<html></html>', headers: { 'Content-Type': 'text/html' } })

    await expect(fetchHealth()).rejects.toMatchObject({ code: 'INVALID_RESPONSE' })
  })

  it("proksi 502 sahifasini qaytarsa oddiy HTTP_502 xatosi beradi (INVALID_RESPONSE emas)", async () => {
    const api = mockFetch()
    api.on('GET', '/health', { status: 502, text: '<html>Bad Gateway</html>', headers: { 'Content-Type': 'text/html' } })

    await expect(fetchHealth()).rejects.toMatchObject({ status: 502, code: 'HTTP_502' })
  })
})

describe('splitFormError', () => {
  it("bilinadigan maydonlarni ajratadi, noma'lumlarini umumiy xabarga qo'shadi", () => {
    const error = new ApiError({
      status: 422,
      code: 'VALIDATION_ERROR',
      message: 'x',
      details: { isbn: ['ISBN allaqachon mavjud'], boshqa: ['Noma\'lum maydon xatosi'] },
    })

    expect(splitFormError(error, ['isbn', 'title'])).toEqual({
      fields: { isbn: 'ISBN allaqachon mavjud' },
      general: "Noma'lum maydon xatosi",
    })
  })

  it("biznes xatosini umumiy xabar qiladi (server matni o'zgarishsiz)", () => {
    const error = new ApiError({ status: 409, code: 'MEMBER_BLOCKED', message: "A'zo bloklangan" })

    expect(splitFormError(error, ['book_id'])).toEqual({ fields: {}, general: "A'zo bloklangan" })
  })

  it("xato bo'lmasa bo'sh natija beradi", () => {
    expect(splitFormError(null, ['isbn'])).toEqual({ fields: {}, general: null })
  })
})
