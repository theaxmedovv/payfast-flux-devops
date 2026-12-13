import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { healthyApi } from '../../test/defaults'
import { apiError, fine, member, page } from '../../test/factories'
import { renderApp } from '../../test/render'

const ali = member({ id: 1 })

function setup() {
  const api = healthyApi()

  api.on('GET', '/api/v1/members', { json: page([ali, member({ id: 2, full_name: 'Vali Aliyev', email: 'vali@example.com' })]) })
  api.on('GET', '/api/v1/members/1', { json: { data: ali } })
  api.on('GET', '/api/v1/members/1/fines', {
    json: page([fine({ id: 9, loan_id: 5, amount: 3000 }), fine({ id: 10, loan_id: 4, amount: 2000, paid_at: '2026-12-10T09:00:00Z' })]),
  })

  return api
}

describe('Jarimalar sahifasi', () => {
  it("a'zo tanlanmaguncha tanlagich ko'rsatiladi, tanlangach jarimalar chiqadi", async () => {
    const api = setup()

    const { user } = renderApp('/fines')

    expect(await screen.findByText(/a'zo bo'yicha ko'riladi/)).toBeInTheDocument()
    expect(api.callsTo('GET', /\/fines$/)).toHaveLength(0)

    await user.click(await screen.findByRole('button', { name: /Ali Valiyev/ }))

    const table = await screen.findByRole('table', { name: "A'zoning jarimalari" })
    expect(within(table).getByText("To'lanmagan")).toBeInTheDocument()
    expect(within(table).getByText("To'langan")).toBeInTheDocument()
    expect(screen.getByText(/To'lanmagan jami:/)).toHaveTextContent("3 000 so'm")
  })

  it("URL'dagi member parametri bilan to'g'ridan-to'g'ri ochiladi va 'Boshqa a'zo' tanlagichga qaytaradi", async () => {
    setup()

    const { user } = renderApp('/fines?member=1')

    expect(await screen.findByRole('link', { name: 'Ali Valiyev' })).toHaveAttribute('href', '/members/1')

    await user.click(screen.getByRole('button', { name: "Boshqa a'zo" }))

    expect(await screen.findByText(/a'zo bo'yicha ko'riladi/)).toBeInTheDocument()
  })

  it("jarima yo'q a'zo uchun bo'sh holat chiqadi", async () => {
    const api = setup()
    api.on('GET', '/api/v1/members/1/fines', { json: page([]) })

    renderApp('/fines?member=1')

    expect(await screen.findByText("Jarima yo'q")).toBeInTheDocument()
  })

  it("to'lash tasdiqlash so'raydi, keyin POST yuboradi va jadval yangilanadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/fines/9/pay', () => {
      api.on('GET', '/api/v1/members/1/fines', {
        json: page([fine({ id: 9, loan_id: 5, amount: 3000, paid_at: '2026-12-13T09:00:00Z' }), fine({ id: 10, loan_id: 4, amount: 2000, paid_at: '2026-12-10T09:00:00Z' })]),
      })

      return { json: { data: fine({ id: 9, amount: 3000, paid_at: '2026-12-13T09:00:00Z' }) } }
    })

    const { user } = renderApp('/fines?member=1')

    await user.click(await screen.findByRole('button', { name: "To'lash: 9-jarima" }))

    const dialog = screen.getByRole('dialog', { name: "Jarimani to'lash" })
    expect(api.callsTo('POST', '/api/v1/fines/9/pay')).toHaveLength(0)

    await user.click(within(dialog).getByRole('button', { name: "To'langan deb belgilash" }))

    await waitFor(() => expect(api.callsTo('POST', '/api/v1/fines/9/pay')).toHaveLength(1))
    await waitFor(() => expect(screen.queryByRole('button', { name: "To'lash: 9-jarima" })).not.toBeInTheDocument())
    expect(screen.getByText(/To'lanmagan jami:/)).toHaveTextContent("0 so'm")
  })

  it("noto'g'ri member parametrida tanlagichga qaytadi", async () => {
    setup()

    renderApp('/fines?member=abc')

    expect(await screen.findByText(/a'zo bo'yicha ko'riladi/)).toBeInTheDocument()
  })

  it("a'zo topilmasa xatoni ko'rsatadi", async () => {
    const api = setup()
    api.on('GET', '/api/v1/members/1', apiError(404, 'NOT_FOUND', 'Resurs topilmadi'))
    api.on('GET', '/api/v1/members/1/fines', apiError(404, 'NOT_FOUND', 'Resurs topilmadi'))

    renderApp('/fines?member=1')

    expect((await screen.findAllByText('Resurs topilmadi')).length).toBeGreaterThan(0)
  })
})
