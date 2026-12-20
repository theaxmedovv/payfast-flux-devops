import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { healthyApi } from '../../test/defaults'
import { apiError, book, page } from '../../test/factories'
import { renderApp } from '../../test/render'

const clean = book({ id: 1 })
const dune = book({ id: 2, isbn: '9780441013593', title: 'Dune', author: 'Frank Herbert', published_year: 1965, total_copies: 1, available_copies: 0 })

function setup() {
  const api = healthyApi()

  api.on('GET', '/api/v1/books', ({ query }) => {
    const q = query.get('q')?.toLowerCase()

    return { json: page([clean, dune].filter((item) => !q || item.title.toLowerCase().includes(q))) }
  })

  return api
}

describe('Kitoblar sahifasi', () => {
  it("ro'yxatni, nusxalar sonini va sahifalash ma'lumotini ko'rsatadi", async () => {
    setup()

    renderApp('/books')

    expect(await screen.findByText('Clean Code')).toBeInTheDocument()
    expect(screen.getByText('Dune')).toBeInTheDocument()
    expect(screen.getByText('2 / 3')).toBeInTheDocument()
    expect(screen.getByText('0 / 1')).toHaveClass('text-bad')
    expect(screen.getByText('1-2 / 2')).toBeInTheDocument()
    expect(document.title).toBe('Kitoblar - Flux Kutubxona')
  })

  it("bo'sh ro'yxatda yo'riqnoma chiqadi", async () => {
    const api = healthyApi()
    api.on('GET', '/api/v1/books', { json: page([]) })

    renderApp('/books')

    expect(await screen.findByText("Hozircha kitob yo'q")).toBeInTheDocument()
  })

  it("qidiruv q parametri bilan ketadi va har harfga alohida so'rov yubormaydi", async () => {
    const api = setup()

    const { user } = renderApp('/books')

    await screen.findByText('Dune')
    await user.type(screen.getByRole('searchbox', { name: 'Kitoblarni qidirish' }), 'dune')

    await waitFor(() => expect(screen.queryByText('Clean Code')).not.toBeInTheDocument())

    const terms = api.callsTo('GET', '/api/v1/books').map((call) => call.query.get('q'))
    expect(terms).toContain('dune')
    expect(terms.filter((term) => term !== null && term.length > 0 && term.length < 4)).toEqual([])
  })

  it("topilmagan qidiruvda 'Hech narsa topilmadi' deydi", async () => {
    setup()

    const { user } = renderApp('/books')

    await screen.findByText('Dune')
    await user.type(screen.getByRole('searchbox', { name: 'Kitoblarni qidirish' }), 'yoq-kitob')

    expect(await screen.findByText('Hech narsa topilmadi')).toBeInTheDocument()
  })

  it("sahifa almashtirganda page parametri bilan so'raydi", async () => {
    const api = healthyApi()
    api.on('GET', '/api/v1/books', ({ query }) => {
      const current = Number(query.get('page') ?? 1)

      return { json: page([book({ id: current, title: `Kitob ${current}` })], { total: 45, current }) }
    })

    const { user } = renderApp('/books')

    expect(await screen.findByText('Kitob 1')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: '2-sahifa' }))

    expect(await screen.findByText('Kitob 2')).toBeInTheDocument()
    expect(api.callsTo('GET', '/api/v1/books').some((call) => call.query.get('page') === '2')).toBe(true)
  })

  it("yangi kitob: avval mijoz tekshiruvi, keyin POST va xabarnoma", async () => {
    const api = setup()
    api.on('POST', '/api/v1/books', ({ body }) => ({ status: 201, json: { data: book({ id: 3, ...(body as object) }) } }))

    const { user } = renderApp('/books')

    await user.click(await screen.findByRole('button', { name: "Kitob qo'shish" }))

    const dialog = screen.getByRole('dialog', { name: "Kitob qo'shish" })
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    expect(within(dialog).getByText('ISBN majburiy')).toBeInTheDocument()
    expect(within(dialog).getByText('Nom majburiy')).toBeInTheDocument()
    expect(within(dialog).getByText('Muallif majburiy')).toBeInTheDocument()
    expect(within(dialog).getByLabelText(/^ISBN/)).toHaveFocus()
    expect(api.callsTo('POST', '/api/v1/books')).toHaveLength(0)

    await user.type(within(dialog).getByLabelText(/^ISBN/), '978-0-441-01359-3')
    await user.type(within(dialog).getByLabelText(/^Nom/), '  Dune  ')
    await user.type(within(dialog).getByLabelText(/^Muallif/), 'Frank Herbert')
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    await waitFor(() => expect(api.callsTo('POST', '/api/v1/books')).toHaveLength(1))
    expect(api.callsTo('POST', '/api/v1/books')[0]?.body).toEqual({
      isbn: '9780441013593',
      title: 'Dune',
      author: 'Frank Herbert',
      published_year: null,
      total_copies: 1,
    })
    expect(await screen.findByText(/"Dune" qo'shildi/)).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it("server 422 xatosini kerakli maydon ostida ko'rsatadi va dialog ochiq qoladi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/books', apiError(422, 'VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", { isbn: ['ISBN allaqachon mavjud'] }))

    const { user } = renderApp('/books')

    await user.click(await screen.findByRole('button', { name: "Kitob qo'shish" }))

    const dialog = screen.getByRole('dialog', { name: "Kitob qo'shish" })
    await user.type(within(dialog).getByLabelText(/^ISBN/), '9780132350884')
    await user.type(within(dialog).getByLabelText(/^Nom/), 'Clean Code')
    await user.type(within(dialog).getByLabelText(/^Muallif/), 'Robert Martin')
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    expect(await within(dialog).findByText('ISBN allaqachon mavjud')).toBeInTheDocument()
    expect(within(dialog).getByLabelText(/^ISBN/)).toBeInvalid()
    expect(dialog).toBeInTheDocument()
  })

  it("tahrirlashda joriy qiymatlar to'ldirilgan bo'ladi va PATCH yuboriladi", async () => {
    const api = setup()
    api.on('PATCH', '/api/v1/books/1', ({ body }) => ({ json: { data: book({ ...(body as object) }) } }))

    const { user } = renderApp('/books')

    await user.click(await screen.findByRole('button', { name: 'Tahrirlash: Clean Code' }))

    const dialog = screen.getByRole('dialog', { name: 'Kitobni tahrirlash' })
    expect(within(dialog).getByLabelText(/^ISBN/)).toHaveValue('9780132350884')
    expect(within(dialog).getByLabelText(/^Nashr yili/)).toHaveValue(2008)

    const title = within(dialog).getByLabelText(/^Nom/)
    await user.clear(title)
    await user.type(title, 'Clean Code 2')
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    await waitFor(() => expect(api.callsTo('PATCH', '/api/v1/books/1')).toHaveLength(1))
    expect(api.callsTo('PATCH', '/api/v1/books/1')[0]?.body).toMatchObject({ title: 'Clean Code 2', published_year: 2008, total_copies: 3 })
  })

  it("total_copies qoldiqdan kam bo'lsa server xabari maydon ostida chiqadi (BR-9)", async () => {
    const api = setup()
    api.on(
      'PATCH',
      '/api/v1/books/1',
      apiError(422, 'VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", { total_copies: ["total_copies hozir qo'ldagi nusxalar sonidan (2) kam bo'lishi mumkin emas"] }),
    )

    const { user } = renderApp('/books')

    await user.click(await screen.findByRole('button', { name: 'Tahrirlash: Clean Code' }))

    const dialog = screen.getByRole('dialog', { name: 'Kitobni tahrirlash' })
    const copies = within(dialog).getByLabelText(/^Jami nusxalar/)
    await user.clear(copies)
    await user.type(copies, '1')
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    expect(await within(dialog).findByText(/qo'ldagi nusxalar sonidan \(2\)/)).toBeInTheDocument()
  })

  it("o'chirishda 409 xabari dialog ichida ko'rinadi, muvaffaqiyatda xabarnoma chiqadi", async () => {
    const api = setup()
    api.on('DELETE', '/api/v1/books/1', apiError(409, 'HAS_LOAN_HISTORY', "Kitobda berilmalar tarixi bor, o'chirib bo'lmaydi"))

    const { user } = renderApp('/books')

    await user.click(await screen.findByRole('button', { name: "O'chirish: Clean Code" }))

    const dialog = screen.getByRole('dialog', { name: "Kitobni o'chirish" })
    await user.click(within(dialog).getByRole('button', { name: "O'chirish" }))

    expect(await within(dialog).findByText("Kitobda berilmalar tarixi bor, o'chirib bo'lmaydi")).toBeInTheDocument()
    expect(dialog).toBeInTheDocument()

    api.on('DELETE', '/api/v1/books/1', { status: 204 })
    await user.click(within(dialog).getByRole('button', { name: "O'chirish" }))

    expect(await screen.findByText(/"Clean Code" o'chirildi/)).toBeInTheDocument()
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
  })

  it("so'rovlar chegarasi (429) bo'lsa kutish vaqtini aytadi va qayta urinish tugmasi bor", async () => {
    const api = healthyApi()
    api.on('GET', '/api/v1/books', { ...apiError(429, 'TOO_MANY_REQUESTS', 'x'), headers: { 'Retry-After': '42' } })

    renderApp('/books')

    expect(await screen.findByText(/42 soniyadan keyin/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Qayta urinish' })).toBeInTheDocument()
  })
})
