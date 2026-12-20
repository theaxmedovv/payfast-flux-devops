import { tokenStore } from '../auth/token-store'

/** Yagona xato formati: {"error": {"code", "message", "details"}} (D-09). */
export class ApiError extends Error {
  readonly status: number
  readonly code: string
  readonly details: Record<string, unknown>
  /** 429 va 503 javoblaridagi Retry-After (soniya). */
  readonly retryAfter: number | null

  constructor(init: {
    status: number
    code: string
    message: string
    details?: Record<string, unknown>
    retryAfter?: number | null
  }) {
    super(init.message)
    this.name = 'ApiError'
    this.status = init.status
    this.code = init.code
    this.details = init.details ?? {}
    this.retryAfter = init.retryAfter ?? null
  }

  /** VALIDATION_ERROR (422): maydon nomi -> xabarlar ro'yxati. */
  get fieldErrors(): Record<string, string[]> {
    const result: Record<string, string[]> = {}

    if (this.code !== 'VALIDATION_ERROR') {
      return result
    }

    for (const [field, value] of Object.entries(this.details)) {
      if (Array.isArray(value)) {
        result[field] = value.map(String)
      }
    }

    return result
  }
}

/** fetch o'zi rad etildi: tarmoq yo'q, server o'chiq yoki so'rov bloklangan. */
export class NetworkError extends Error {
  constructor() {
    super("Serverga ulanib bo'lmadi")
    this.name = 'NetworkError'
  }
}

export type QueryParams = Record<string, string | number | null | undefined>

export interface RequestOptions {
  method?: 'GET' | 'POST' | 'PATCH' | 'DELETE'
  query?: QueryParams
  body?: unknown
  signal?: AbortSignal
  /** Saqlangan token o'rniga aniq token (login paytida tekshirish uchun). */
  token?: string
  /** 401 kelganda tokenni bekor qilmaslik (login formasi o'zi xabar ko'rsatadi). */
  skipUnauthorizedHandler?: boolean
}

export const API_PREFIX = '/api/v1'

export function buildUrl(path: string, query?: QueryParams): string {
  const search = new URLSearchParams()

  for (const [key, value] of Object.entries(query ?? {})) {
    if (value !== undefined && value !== null && value !== '') {
      search.set(key, String(value))
    }
  }

  const qs = search.toString()

  return `${API_PREFIX}${path}${qs ? `?${qs}` : ''}`
}

/** Retry-After: butun soniya yoki HTTP sana. */
export function parseRetryAfter(value: string | null, now: number = Date.now()): number | null {
  if (!value) {
    return null
  }

  const seconds = Number(value)

  if (Number.isFinite(seconds) && seconds >= 0) {
    return Math.ceil(seconds)
  }

  const date = Date.parse(value)

  if (Number.isNaN(date)) {
    return null
  }

  return Math.max(0, Math.ceil((date - now) / 1000))
}

export function isAbortError(error: unknown): boolean {
  return error instanceof DOMException && error.name === 'AbortError'
}

async function readJson(response: Response): Promise<unknown> {
  const text = await response.text()

  if (text === '') {
    return undefined
  }

  try {
    return JSON.parse(text) as unknown
  } catch {
    return undefined
  }
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

export function toApiError(response: Response, body: unknown): ApiError {
  const retryAfter = parseRetryAfter(response.headers.get('Retry-After'))
  const error = isRecord(body) && isRecord(body.error) ? body.error : null

  if (error && typeof error.code === 'string') {
    return new ApiError({
      status: response.status,
      code: error.code,
      message: typeof error.message === 'string' ? error.message : response.statusText,
      details: isRecord(error.details) ? error.details : {},
      retryAfter,
    })
  }

  // Gateway yoki nginx yagona formatda emas, HTML bilan javob berdi (masalan 502).
  return new ApiError({
    status: response.status,
    code: `HTTP_${response.status}`,
    message: response.statusText || `HTTP ${response.status}`,
    retryAfter,
  })
}

/** Umumiy fetch: token, JSON, xatolarni ApiError/NetworkError'ga o'tkazish. */
export async function rawFetch(url: string, init: RequestInit): Promise<Response> {
  try {
    return await fetch(url, init)
  } catch (error) {
    if (isAbortError(error)) {
      throw error
    }

    throw new NetworkError()
  }
}

export async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { method = 'GET', query, body, signal, token, skipUnauthorizedHandler } = options
  const bearer = token ?? tokenStore.getToken()

  const headers: Record<string, string> = { Accept: 'application/json' }

  if (bearer) {
    headers.Authorization = `Bearer ${bearer}`
  }

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
  }

  const response = await rawFetch(buildUrl(path, query), {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
    signal,
  })

  if (response.status === 204) {
    return undefined as T
  }

  const payload = await readJson(response)

  if (!response.ok) {
    if (response.status === 401 && !skipUnauthorizedHandler) {
      tokenStore.expire()
    }

    throw toApiError(response, payload)
  }

  if (payload === undefined) {
    // 200, lekin JSON emas: proksi noto'g'ri sozlangan (masalan index.html qaytyapti).
    throw new ApiError({
      status: response.status,
      code: 'INVALID_RESPONSE',
      message: 'Server kutilmagan javob qaytardi',
    })
  }

  return payload as T
}
