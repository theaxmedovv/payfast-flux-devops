import { ApiError, rawFetch, request, toApiError } from './client'
import type {
  Book,
  BookInput,
  Fine,
  Health,
  Loan,
  LoanStatusFilter,
  Member,
  MemberInput,
  PageQuery,
  Paginated,
  ReturnResult,
} from './types'

interface One<T> {
  data: T
}

const unwrap = <T>(response: One<T>): T => response.data

export const booksApi = {
  list: (query: PageQuery & { q?: string }, signal?: AbortSignal) =>
    request<Paginated<Book>>('/books', { query, signal }),

  get: (id: number, signal?: AbortSignal) => request<One<Book>>(`/books/${id}`, { signal }).then(unwrap),

  create: (input: BookInput) => request<One<Book>>('/books', { method: 'POST', body: input }).then(unwrap),

  update: (id: number, patch: Partial<BookInput>) =>
    request<One<Book>>(`/books/${id}`, { method: 'PATCH', body: patch }).then(unwrap),

  remove: (id: number) => request<void>(`/books/${id}`, { method: 'DELETE' }),
}

export const membersApi = {
  list: (query: PageQuery, signal?: AbortSignal) => request<Paginated<Member>>('/members', { query, signal }),

  get: (id: number, signal?: AbortSignal) =>
    request<One<Member>>(`/members/${id}`, { signal }).then(unwrap),

  create: (input: Partial<MemberInput> & Pick<MemberInput, 'full_name' | 'email'>) =>
    request<One<Member>>('/members', { method: 'POST', body: input }).then(unwrap),

  update: (id: number, patch: Partial<MemberInput>) =>
    request<One<Member>>(`/members/${id}`, { method: 'PATCH', body: patch }).then(unwrap),

  remove: (id: number) => request<void>(`/members/${id}`, { method: 'DELETE' }),

  loans: (id: number, query: PageQuery, signal?: AbortSignal) =>
    request<Paginated<Loan>>(`/members/${id}/loans`, { query, signal }),

  fines: (id: number, query: PageQuery, signal?: AbortSignal) =>
    request<Paginated<Fine>>(`/members/${id}/fines`, { query, signal }),
}

export const loansApi = {
  list: (query: PageQuery & { status?: LoanStatusFilter }, signal?: AbortSignal) =>
    request<Paginated<Loan>>('/loans', { query, signal }),

  issue: (input: { book_id: number; member_id: number }) =>
    request<One<Loan>>('/loans', { method: 'POST', body: input }).then(unwrap),

  return: (id: number) => request<One<ReturnResult>>(`/loans/${id}/return`, { method: 'POST' }).then(unwrap),
}

export const finesApi = {
  pay: (id: number) => request<One<Fine>>(`/fines/${id}/pay`, { method: 'POST' }).then(unwrap),
}

/** Tokenni tekshirish: himoyalangan eng arzon so'rov. 401 bo'lsa global handler ishga tushmaydi. */
export function verifyToken(token: string, signal?: AbortSignal): Promise<Paginated<Book>> {
  return request<Paginated<Book>>('/books', {
    query: { per_page: 1 },
    token,
    signal,
    skipUnauthorizedHandler: true,
  })
}

function isHealth(value: unknown): value is Health {
  return typeof value === 'object' && value !== null && typeof (value as { status?: unknown }).status === 'string'
}

/**
 * GET /health tokensiz. Baza ishlamasa 503 va tanasi {"status":"degraded", ...} bo'ladi;
 * bu xato emas, ma'lumot, shuning uchun tana status kodidan qat'i nazar qaytariladi.
 */
export async function fetchHealth(signal?: AbortSignal): Promise<Health> {
  const response = await rawFetch('/health', { headers: { Accept: 'application/json' }, signal })

  let body: unknown

  try {
    body = await response.json()
  } catch {
    body = undefined
  }

  if (!isHealth(body)) {
    // Health shaklida emas, va status 2xx emas (masalan proksining 502 sahifasi): bu oddiy HTTP xatosi.
    if (!response.ok) {
      throw toApiError(response, body)
    }

    // 2xx, lekin health emas: proksi noto'g'ri sozlangan (masalan index.html qaytyapti).
    throw new ApiError({
      status: response.status,
      code: 'INVALID_RESPONSE',
      message: 'Server kutilmagan javob qaytardi',
    })
  }

  return body
}
