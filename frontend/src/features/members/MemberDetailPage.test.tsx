import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { healthyApi } from '../../test/defaults'
import { apiError, book, fine, loan, member, page } from '../../test/factories'
import { renderApp } from '../../test/render'

function setup(options: { status?: 'active' | 'blocked' } = {}) {
  const api = healthyApi()

  api.on('GET', '/api/v1/members/1', {
    json: { data: member({ id: 1, status: options.status ?? 'active', active_loans_count: 2 }) },
  })
  api.on('GET', '/api/v1/members/1/loans', {
    json: page([loan({ id: 7, book_id: 1, member_id: 1, due_date: '2020-01-01' }), loan({ id: 8, book_id: 2, member_id: 1, due_date: '2999-01-01' })]),
  })
  api.on('GET', '/api/v1/members/1/fines', {
    json: page([fine({ id: 9, loan_id: 7, amount: 3000 }), fine({ id: 10, loan_id: 3, amount: 2000, paid_at: '2026-12-10T09:00:00Z' })]),
  })
  api.on('GET', '/api/v1/books', { json: page([book({ id: 1 }), book({ id: 2, title: 'Dune', author: 'Frank Herbert' })]) })

  return api
}

describe("A'zo sahifasi", () => {
  it("a'zo ma'lumotlari, berilmalari (kitob nomi bilan) va jarimalarini ko'rsatadi", async () => {
    setup()

    renderApp('/members/1')

    expect(await screen.findByRole('heading', { level: 1, name: 'Ali Valiyev' })).toBeInTheDocument()
    expect(screen.getByText('ali@example.com')).toBeInTheDocument()
    expect(screen.getByText('Aktiv berilmalar').nextElementSibling).toHaveTextContent('2')

    const loans = await screen.findByRole('table', { name: "A'zoning berilmalari" })
    expect(within(loans).getByText('Clean Code')).toBeInTheDocument()
    expect(within(loans).getByText('Dune')).toBeInTheDocument()
    expect(within(loans).getByText('Kechikkan')).toBeInTheDocument()
    expect(within(loans).getByText('Aktiv')).toBeInTheDocument()

    const fines = await screen.findByRole('table', { name: "A'zoning jarimalari" })
    expect(within(fines).getByText("3 000 so'm")).toBeInTheDocument()
    expect(within(fines).getByText("To'lanmagan")).toBeInTheDocument()
    expect(within(fines).getByText("To'langan")).toBeInTheDocument()
    expect(document.title).toBe('Ali Valiyev - Flux Kutubxona')
  })

  it("jarimani to'lash tasdiqlanadi va POST /fines/{id}/pay yuboriladi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/fines/9/pay', { json: { data: fine({ id: 9, amount: 3000, paid_at: '2026-12-13T09:00:00Z' }) } })

    const { user } = renderApp('/members/1')

    await user.click(await screen.findByRole('button', { name: "To'lash: 9-jarima" }))

    const dialog = screen.getByRole('dialog', { name: "Jarimani to'lash" })
    expect(within(dialog).getByText("3 000 so'm")).toBeInTheDocument()
    expect(api.callsTo('POST', '/api/v1/fines/9/pay')).toHaveLength(0)

    await user.click(within(dialog).getByRole('button', { name: "To'langan deb belgilash" }))

    await waitFor(() => expect(api.callsTo('POST', '/api/v1/fines/9/pay')).toHaveLength(1))
    expect(await screen.findByText("Jarima to'langan deb belgilandi: 3 000 so'm")).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it("to'langan jarimada ALREADY_PAID xabari dialogda ko'rinadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/fines/9/pay', apiError(409, 'ALREADY_PAID', "Bu jarima allaqachon to'langan"))

    const { user } = renderApp('/members/1')

    await user.click(await screen.findByRole('button', { name: "To'lash: 9-jarima" }))

    const dialog = screen.getByRole('dialog', { name: "Jarimani to'lash" })
    await user.click(within(dialog).getByRole('button', { name: "To'langan deb belgilash" }))

    expect(await within(dialog).findByText("Bu jarima allaqachon to'langan")).toBeInTheDocument()
  })

  it("bloklangan a'zoga kitob berish tugmasi o'chirilgan", async () => {
    setup({ status: 'blocked' })

    renderApp('/members/1')

    expect(await screen.findByRole('button', { name: 'Kitob berish' })).toBeDisabled()
  })

  it("a'zo topilmasa 404 xabarini ko'rsatadi va ro'yxatga qaytish havolasi bor", async () => {
    const api = healthyApi()
    api.on('GET', '/api/v1/members/99', apiError(404, 'NOT_FOUND', 'Resurs topilmadi'))

    renderApp('/members/99')

    expect(await screen.findByText('Resurs topilmadi')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: "A'zolar ro'yxatiga qaytish" })).toHaveAttribute('href', '/members')
  })

  it("noto'g'ri ID so'rov yubormasdan 'topilmadi' deydi", async () => {
    const api = healthyApi()

    renderApp('/members/abc')

    expect(await screen.findByText("A'zo topilmadi")).toBeInTheDocument()
    expect(api.calls.some((call) => call.path.startsWith('/api/v1/members/'))).toBe(false)
  })

  it("a'zoni o'chirgach ro'yxatga qaytadi", async () => {
    const api = setup()
    api.on('DELETE', '/api/v1/members/1', { status: 204 })
    api.on('GET', '/api/v1/members', { json: page([]) })

    const { user } = renderApp('/members/1')

    await user.click(await screen.findByRole('button', { name: "O'chirish" }))

    const dialog = screen.getByRole('dialog', { name: "A'zoni o'chirish" })
    await user.click(within(dialog).getByRole('button', { name: "O'chirish" }))

    expect(await screen.findByText("Hozircha a'zo yo'q")).toBeInTheDocument()
    expect(await screen.findByText("Ali Valiyev o'chirildi")).toBeInTheDocument()
  })
})
