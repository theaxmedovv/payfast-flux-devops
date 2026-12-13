import { vi } from 'vitest'

export interface MockCall {
  method: string
  path: string
  query: URLSearchParams
  headers: Headers
  body: unknown
}

export interface MockResponse {
  status?: number
  json?: unknown
  text?: string
  headers?: Record<string, string>
}

type Handler = MockResponse | ((call: MockCall) => MockResponse | Promise<MockResponse>)

interface Route {
  method: string
  pattern: RegExp
  handler: Handler
}

/** Marshrut yo'li "/api/v1/books/:id" kabi yoki RegExp bo'lishi mumkin; so'nggi qo'shilgani ustun. */
function toPattern(path: string | RegExp): RegExp {
  if (path instanceof RegExp) {
    return path
  }

  const escaped = path.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/:[a-z_]+/g, '[^/]+')

  return new RegExp(`^${escaped}$`)
}

export function mockFetch() {
  const routes: Route[] = []
  const calls: MockCall[] = []

  const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit): Promise<Response> => {
    const raw = typeof input === 'string' ? input : input instanceof URL ? input.href : input.url
    const url = new URL(raw, 'http://localhost')
    const method = (init?.method ?? 'GET').toUpperCase()

    const call: MockCall = {
      method,
      path: url.pathname,
      query: url.searchParams,
      headers: new Headers(init?.headers),
      body: typeof init?.body === 'string' ? (JSON.parse(init.body) as unknown) : undefined,
    }

    calls.push(call)

    const route = [...routes].reverse().find((candidate) => candidate.method === method && candidate.pattern.test(url.pathname))

    const response: MockResponse = route
      ? typeof route.handler === 'function'
        ? await route.handler(call)
        : route.handler
      : { status: 404, json: { error: { code: 'NOT_FOUND', message: 'Resurs topilmadi', details: {} } } }

    const status = response.status ?? 200
    const headers = { 'Content-Type': 'application/json', ...response.headers }
    const body = status === 204 ? null : (response.text ?? JSON.stringify(response.json ?? {}))

    return new Response(body, { status, headers })
  })

  vi.stubGlobal('fetch', fetchMock)

  return {
    fetch: fetchMock,
    calls,
    on(method: string, path: string | RegExp, handler: Handler) {
      routes.push({ method: method.toUpperCase(), pattern: toPattern(path), handler })
    },
    /** Berilgan metod va yo'lga ketgan so'rovlar. */
    callsTo(method: string, path: string | RegExp): MockCall[] {
      const pattern = toPattern(path)

      return calls.filter((call) => call.method === method.toUpperCase() && pattern.test(call.path))
    },
  }
}

export type FetchMock = ReturnType<typeof mockFetch>
