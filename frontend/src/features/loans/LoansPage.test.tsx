import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { healthyApi } from '../../test/defaults'
import { apiError, book, fine, loan, member, page } from '../../test/factories'
import { renderApp } from '../../test/render'

const clean = book({ id: 1 })
const dune = book({ id: 2, isbn: '9780441013593', title: 'Dune', author: 'Frank Herbert', total_copies: 1, available_copies: 0 })
const ali = member({ id: 1 })
const vali = member({ id: 2, full_name: 'Vali Aliyev', email: 'vali@example.com', phone: null, status: 'blocked' })

const overdue = loan({ id: 5, book_id: 1, member_id: 1, due_date: '2020-01-01' })
const active = loan({ id: 6, book_id: 2, member_id: 1, due_date: '2999-01-01' })
const returned = loan({ id: 7, book_id: 1, member_id: 1, due_date: '2020-01-01', returned_at: '2026-12-01T09:00:00Z' })

function setup() {
  const api = healthyApi()

  api.on('GET', '/api/v1/books', { json: page([clean, dune]) })
  api.on('GET', '/api/v1/members', { json: page([ali, vali]) })
  api.on('GET', '/api/v1/loans', ({ query }) => {
    const status = query.get('status')
    const items = [overdue, active, returned].filter((item) => {
      if (status === 'overdue') {
        return item.id === 5
      }

      if (status === 'active') {
        return item.returned_at === null
      }

      if (status === 'returned') {
        return item.returned_at !== null
      }

      return true
    })

    return { json: page(items) }
  })

  return api
}

describe('Berilmalar sahifasi', () => {
  it("berilmalarni kitob va a'zo nomlari bilan, holati bo'yicha belgilab ko'rsatadi", async () => {
    setup()

    renderApp('/loans')

    const table = await screen.findByRole('table', { name: "Berilmalar ro'yxati" })

    expect(await within(table).findAllByText('Clean Code')).toHaveLength(2)
    expect(within(table).getByText('Dune')).toBeInTheDocument()
    expect(within(table).getAllByRole('link', { name: 'Ali Valiyev' })).toHaveLength(3)
    expect(within(table).getByText('Kechikkan', { selector: '.badge' })).toBeInTheDocument()
    expect(within(table).getByText('Aktiv', { selector: '.badge' })).toBeInTheDocument()
    expect(within(table).getByText('Qaytarilgan', { selector: '.badge' })).toBeInTheDocument()
    // Qaytarilgan berilmada "Qaytarish" tugmasi yo'q.
    expect(within(table).getAllByRole('button', { name: /^Qaytarish/ })).toHaveLength(2)
  })

  it("holat filtri status parametri bilan so'raydi va tanlanganini belgilaydi", async () => {
    const api = setup()

    const { user } = renderApp('/loans')

    await screen.findByRole('table', { name: "Berilmalar ro'yxati" })
    await user.click(screen.getByRole('button', { name: 'Kechikkan' }))

    await waitFor(() => expect(api.callsTo('GET', '/api/v1/loans').some((call) => call.query.get('status') === 'overdue')).toBe(true))
    expect(screen.getByRole('button', { name: 'Kechikkan' })).toHaveAttribute('aria-pressed', 'true')
    expect(screen.getByRole('button', { name: 'Hammasi' })).toHaveAttribute('aria-pressed', 'false')
    await waitFor(() => expect(screen.queryByText('Dune')).not.toBeInTheDocument())
  })

  it("noto'g'ri status parametrini e'tiborsiz qoldiradi", async () => {
    const api = setup()

    renderApp('/loans?status=hammasi')

    await screen.findByRole('table', { name: "Berilmalar ro'yxati" })
    expect(api.callsTo('GET', '/api/v1/loans').every((call) => call.query.get('status') === null)).toBe(true)
  })

  it("kechikkan berilmani qaytarish: tasdiqlash, jarima natijasi va to'lash", async () => {
    const api = setup()
    api.on('POST', '/api/v1/loans/5/return', {
      json: { data: { loan: { ...overdue, returned_at: '2026-12-13T09:00:00Z' }, fine: fine({ id: 9, loan_id: 5, days_overdue: 3, rate_per_day: 1000, amount: 3000 }) } },
    })
    api.on('POST', '/api/v1/fines/9/pay', { json: { data: fine({ id: 9, loan_id: 5, paid_at: '2026-12-13T09:01:00Z' }) } })

    const { user } = renderApp('/loans')

    const table = await screen.findByRole('table', { name: "Berilmalar ro'yxati" })
    await within(table).findAllByText('Clean Code')
    await user.click(within(table).getAllByRole('button', { name: 'Qaytarish: Clean Code' })[0] as HTMLElement)

    const confirm = screen.getByRole('dialog', { name: 'Kitobni qaytarish' })
    expect(within(confirm).getByText(/Clean Code/)).toBeInTheDocument()
    expect(api.callsTo('POST', '/api/v1/loans/5/return')).toHaveLength(0)

    await user.click(within(confirm).getByRole('button', { name: 'Qaytarish' }))

    const result = await screen.findByRole('dialog', { name: 'Kitob qaytarildi' })
    expect(within(result).getByText('3 kun')).toBeInTheDocument()
    expect(within(result).getByText("1 000 so'm")).toBeInTheDocument()
    expect(within(result).getByText("3 000 so'm")).toBeInTheDocument()

    await user.click(within(result).getByRole('button', { name: "Jarimani to'langan deb belgilash" }))

    await waitFor(() => expect(api.callsTo('POST', '/api/v1/fines/9/pay')).toHaveLength(1))
    expect(await within(result).findByText("Jarima to'langan deb belgilandi.")).toBeInTheDocument()
    expect(within(result).queryByRole('button', { name: "Jarimani to'langan deb belgilash" })).not.toBeInTheDocument()
  })

  it("muddatida qaytarilsa jarima yo'qligini aytadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/loans/6/return', { json: { data: { loan: { ...active, returned_at: '2026-12-13T09:00:00Z' }, fine: null } } })

    const { user } = renderApp('/loans')

    const table = await screen.findByRole('table', { name: "Berilmalar ro'yxati" })
    await user.click(await within(table).findByRole('button', { name: 'Qaytarish: Dune' }))
    await user.click(within(screen.getByRole('dialog', { name: 'Kitobni qaytarish' })).getByRole('button', { name: 'Qaytarish' }))

    const result = await screen.findByRole('dialog', { name: 'Kitob qaytarildi' })
    expect(within(result).getByText("Kechikish yo'q, jarima hisoblanmadi.")).toBeInTheDocument()
    expect(within(result).queryByText('Jarima hisoblandi')).not.toBeInTheDocument()
  })

  it("allaqachon qaytarilgan bo'lsa server xabarini tasdiqlash oynasida ko'rsatadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/loans/6/return', apiError(409, 'ALREADY_RETURNED', 'Bu berilma allaqachon qaytarilgan'))

    const { user } = renderApp('/loans')

    const table = await screen.findByRole('table', { name: "Berilmalar ro'yxati" })
    await user.click(await within(table).findByRole('button', { name: 'Qaytarish: Dune' }))

    const confirm = screen.getByRole('dialog', { name: 'Kitobni qaytarish' })
    await user.click(within(confirm).getByRole('button', { name: 'Qaytarish' }))

    expect(await within(confirm).findByText('Bu berilma allaqachon qaytarilgan')).toBeInTheDocument()
  })
})

describe('Kitob berish', () => {
  async function openIssueDialog() {
    const view = renderApp('/loans')

    await view.user.click(await screen.findByRole('button', { name: 'Kitob berish' }))

    return { ...view, dialog: await screen.findByRole('dialog', { name: 'Kitob berish' }) }
  }

  it("kitob va a'zoni tanlab berilmani yaratadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/loans', { status: 201, json: { data: loan({ id: 9, book_id: 1, member_id: 1, due_date: '2026-12-27' }) } })

    const { user, dialog } = await openIssueDialog()

    await user.click(await within(dialog).findByRole('button', { name: /Clean Code/ }))
    await user.click(await within(dialog).findByRole('button', { name: /Ali Valiyev/ }))
    await user.click(within(dialog).getByRole('button', { name: 'Kitob berish' }))

    await waitFor(() => expect(api.callsTo('POST', '/api/v1/loans')).toHaveLength(1))
    expect(api.callsTo('POST', '/api/v1/loans')[0]?.body).toEqual({ book_id: 1, member_id: 1 })
    expect(await screen.findByText('Kitob berildi. Qaytarish muddati: 27.12.2026')).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it("tanlamasdan yuborilsa ikkala maydonda xato ko'rsatadi va so'rov ketmaydi", async () => {
    const api = setup()

    const { user, dialog } = await openIssueDialog()

    await user.click(within(dialog).getByRole('button', { name: 'Kitob berish' }))

    expect(within(dialog).getByText('Kitobni tanlang')).toBeInTheDocument()
    expect(within(dialog).getByText("A'zoni tanlang")).toBeInTheDocument()
    expect(api.callsTo('POST', '/api/v1/loans')).toHaveLength(0)
  })

  it("nusxasi qolmagan kitobni va bloklangan a'zoni tanlab bo'lmaydi", async () => {
    setup()

    const { dialog } = await openIssueDialog()

    const noCopies = await within(dialog).findByRole('button', { name: /Dune/ })
    expect(noCopies).toBeDisabled()
    expect(within(noCopies).getByText("Nusxa yo'q")).toBeInTheDocument()

    const blocked = await within(dialog).findByRole('button', { name: /Vali Aliyev/ })
    expect(blocked).toBeDisabled()
    expect(within(blocked).getByText('Bloklangan')).toBeInTheDocument()
  })

  it("a'zoni nomi bo'yicha filtrlaydi", async () => {
    setup()

    const { user, dialog } = await openIssueDialog()

    await within(dialog).findByRole('button', { name: /Ali Valiyev/ })
    await user.type(within(dialog).getByLabelText("A'zo"), 'vali@')

    await waitFor(() => expect(within(dialog).queryByRole('button', { name: /Ali Valiyev/ })).not.toBeInTheDocument())
    expect(within(dialog).getByRole('button', { name: /Vali Aliyev/ })).toBeInTheDocument()
  })

  it("server biznes xatosini (LOAN_LIMIT_REACHED) oynada ko'rsatadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/loans', apiError(409, 'LOAN_LIMIT_REACHED', "A'zoda bir vaqtda 3 tadan ortiq kitob bo'lishi mumkin emas"))

    const { user, dialog } = await openIssueDialog()

    await user.click(await within(dialog).findByRole('button', { name: /Clean Code/ }))
    await user.click(await within(dialog).findByRole('button', { name: /Ali Valiyev/ }))
    await user.click(within(dialog).getByRole('button', { name: 'Kitob berish' }))

    expect(await within(dialog).findByText("A'zoda bir vaqtda 3 tadan ortiq kitob bo'lishi mumkin emas")).toBeInTheDocument()
    expect(dialog).toBeInTheDocument()
  })

  it("tanlangan kitobni 'O'zgartirish' bilan qayta tanlash mumkin", async () => {
    setup()

    const { user, dialog } = await openIssueDialog()

    await user.click(await within(dialog).findByRole('button', { name: /Clean Code/ }))
    expect(within(dialog).getByRole('group', { name: 'Kitob' })).toHaveTextContent('Clean Code')

    await user.click(within(dialog).getByRole('button', { name: "O'zgartirish" }))

    expect(within(dialog).getByLabelText('Kitob')).toBeInTheDocument()
  })
})
