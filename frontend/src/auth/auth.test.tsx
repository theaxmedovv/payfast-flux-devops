import { screen, waitFor } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { apiError, page } from '../test/factories'
import { healthyApi } from '../test/defaults'
import { renderApp } from '../test/render'
import { tokenStore } from './token-store'

const TOKEN_KEY = 'flux.api-token'

function dashboardApi() {
  const api = healthyApi()
  api.on('GET', '/api/v1/books', { json: page([]) })
  api.on('GET', '/api/v1/members', { json: page([]) })
  api.on('GET', '/api/v1/loans', { json: page([]) })

  return api
}

describe('kirish', () => {
  it("tokensiz foydalanuvchi himoyalangan sahifadan login sahifasiga yo'naltiriladi", async () => {
    dashboardApi()

    renderApp('/books', { authenticated: false })

    expect(await screen.findByRole('heading', { name: 'Flux Kutubxona' })).toBeInTheDocument()
    expect(screen.getByLabelText(/API token/)).toBeInTheDocument()
  })

  it("noto'g'ri token rad etiladi va hech qayerda saqlanmaydi", async () => {
    const api = dashboardApi()
    api.on('GET', '/api/v1/books', apiError(401, 'UNAUTHORIZED', "Token yo'q yoki noto'g'ri"))

    const { user } = renderApp('/', { authenticated: false })

    await user.type(await screen.findByLabelText(/API token/), 'wrong-token')
    await user.click(screen.getByRole('button', { name: 'Kirish' }))

    expect(await screen.findByText(/Token noto'g'ri/)).toBeInTheDocument()
    expect(tokenStore.getToken()).toBeNull()
    expect(window.sessionStorage.getItem(TOKEN_KEY)).toBeNull()
    expect(window.localStorage.getItem(TOKEN_KEY)).toBeNull()
  })

  it("to'g'ri token sessionStorage'ga yoziladi va keyingi so'rovlar Bearer bilan ketadi", async () => {
    const api = dashboardApi()

    const { user } = renderApp('/', { authenticated: false })

    await user.type(await screen.findByLabelText(/API token/), 'good-token')
    await user.click(screen.getByRole('button', { name: 'Kirish' }))

    expect(await screen.findByRole('heading', { name: 'Bosh sahifa' })).toBeInTheDocument()
    expect(window.sessionStorage.getItem(TOKEN_KEY)).toBe('good-token')
    expect(window.localStorage.getItem(TOKEN_KEY)).toBeNull()

    await waitFor(() => expect(api.callsTo('GET', '/api/v1/loans').length).toBeGreaterThan(0))
    for (const call of api.calls.filter((c) => c.path.startsWith('/api/v1/'))) {
      expect(call.headers.get('Authorization')).toBe('Bearer good-token')
    }
  })

  it("'eslab qolish' belgilansa token localStorage'ga yoziladi", async () => {
    dashboardApi()

    const { user } = renderApp('/', { authenticated: false })

    await user.type(await screen.findByLabelText(/API token/), 'kept-token')
    await user.click(screen.getByRole('checkbox', { name: /eslab qolish/ }))
    await user.click(screen.getByRole('button', { name: 'Kirish' }))

    await screen.findByRole('heading', { name: 'Bosh sahifa' })
    expect(window.localStorage.getItem(TOKEN_KEY)).toBe('kept-token')
    expect(window.sessionStorage.getItem(TOKEN_KEY)).toBeNull()
  })

  it("token maydoni yashirin va 'Ko'rsatish' tugmasi uni ochadi", async () => {
    dashboardApi()

    const { user } = renderApp('/', { authenticated: false })

    const field = await screen.findByLabelText(/API token/)
    expect(field).toHaveAttribute('type', 'password')

    await user.click(screen.getByRole('button', { name: "Ko'rsatish" }))

    expect(field).toHaveAttribute('type', 'text')
  })

  it("server javob bermasa tarmoq xabari ko'rsatiladi", async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

    const { user } = renderApp('/', { authenticated: false })

    await user.type(await screen.findByLabelText(/API token/), 'any')
    await user.click(screen.getByRole('button', { name: 'Kirish' }))

    expect(await screen.findByText(/Serverga ulanib bo'lmadi/)).toBeInTheDocument()
  })

  it("sessiya paytida 401 kelsa login sahifasiga qaytaradi va sababini aytadi", async () => {
    const api = healthyApi()
    api.on('GET', '/api/v1/books', apiError(401, 'UNAUTHORIZED', "Token yo'q yoki noto'g'ri"))

    renderApp('/books')

    expect(await screen.findByText(/Sessiya tugadi/)).toBeInTheDocument()
    expect(screen.getByLabelText(/API token/)).toBeInTheDocument()
    expect(tokenStore.getToken()).toBeNull()
  })

  it("'Chiqish' tokenni o'chiradi va login sahifasini ochadi", async () => {
    dashboardApi()

    const { user } = renderApp('/')

    await user.click(await screen.findByRole('button', { name: 'Chiqish' }))

    expect(await screen.findByLabelText(/API token/)).toBeInTheDocument()
    expect(tokenStore.getToken()).toBeNull()
  })

  it('mavjud bo\'lmagan sahifada 404 xabari chiqadi', async () => {
    dashboardApi()

    renderApp('/yoq-sahifa')

    expect(await screen.findByText('Sahifa topilmadi')).toBeInTheDocument()
  })
})
