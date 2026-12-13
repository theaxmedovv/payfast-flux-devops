import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { healthyApi } from '../../test/defaults'
import { apiError, book, loan, member, page } from '../../test/factories'
import { mockFetch } from '../../test/fetch-mock'
import { renderApp } from '../../test/render'

function setup() {
  const api = healthyApi()

  api.on('GET', '/api/v1/books', { json: page([book()], { total: 1200 }) })
  api.on('GET', '/api/v1/members', { json: page([member()], { total: 85 }) })
  api.on('GET', '/api/v1/loans', ({ query }) => {
    if (query.get('status') === 'overdue') {
      return { json: page([loan({ id: 5, book_id: 1, member_id: 1, due_date: '2020-01-01' })], { total: 4 }) }
    }

    return { json: page([], { total: 17 }) }
  })

  return api
}

describe('Bosh sahifa', () => {
  it("jami sonlarni meta.total'dan oladi va bo'limlarga havola beradi", async () => {
    const api = setup()

    renderApp('/')

    expect(await screen.findByRole('link', { name: /Kitoblar\s+1 200/ })).toHaveAttribute('href', '/books')
    expect(screen.getByRole('link', { name: /A'zolar\s+85/ })).toHaveAttribute('href', '/members')
    expect(screen.getByRole('link', { name: /Aktiv berilmalar\s+17/ })).toHaveAttribute('href', '/loans?status=active')
    expect(screen.getByRole('link', { name: /Kechikkanlar\s+4/ })).toHaveAttribute('href', '/loans?status=overdue')

    // Kitoblar va a'zolar soni uchun faqat bitta yozuv so'raladi.
    expect(api.callsTo('GET', '/api/v1/books').some((call) => call.query.get('per_page') === '1')).toBe(true)
  })

  it("kechikkan berilmalar ro'yxatini nomlar bilan ko'rsatadi", async () => {
    setup()

    renderApp('/')

    const table = await screen.findByRole('table', { name: 'Kechikkan berilmalar' })

    expect(await within(table).findByText('Clean Code')).toBeInTheDocument()
    expect(within(table).getByRole('link', { name: 'Ali Valiyev' })).toBeInTheDocument()
  })

  it("kechikkan berilma bo'lmasa shuni aytadi", async () => {
    const api = setup()
    api.on('GET', '/api/v1/loans', { json: page([], { total: 0 }) })

    renderApp('/')

    expect(await screen.findByText("Kechikkan berilma yo'q.")).toBeInTheDocument()
  })

  it("tizim holati: baza va kesh alohida ko'rsatiladi", async () => {
    setup()

    renderApp('/')

    const card = (await screen.findByRole('heading', { name: 'Tizim holati' })).closest('section') as HTMLElement

    expect(await within(card).findByText('Baza')).toBeInTheDocument()
    expect(within(card).getByText('Kesh')).toBeInTheDocument()
    expect(within(card).getByText('1.0.0')).toBeInTheDocument()
    expect(within(card).getAllByText('Ishlayapti')).toHaveLength(3)
    expect(await screen.findByText('API ishlayapti')).toBeInTheDocument()
  })

  it("baza ishlamasa (503, degraded) holatni xato emas, ma'lumot sifatida ko'rsatadi", async () => {
    const api = setup()
    api.on('GET', '/health', { status: 503, json: { status: 'degraded', checks: { database: 'down', cache: 'degraded' }, version: '1.0.0' } })

    renderApp('/')

    expect(await screen.findByText('API qisman ishlayapti')).toBeInTheDocument()

    const card = screen.getByRole('heading', { name: 'Tizim holati' }).closest('section') as HTMLElement
    expect(await within(card).findByText('Ishlamayapti')).toBeInTheDocument()
    expect(within(card).getByText('Qisman ishlayapti')).toBeInTheDocument()
    expect(within(card).getByText('Zaxira rejimi')).toBeInTheDocument()
  })

  it("API umuman javob bermasa sarlavhada shuni ko'rsatadi", async () => {
    const api = mockFetch()
    api.on('GET', '/health', { status: 502, text: '<html>Bad Gateway</html>', headers: { 'Content-Type': 'text/html' } })
    api.on('GET', '/api/v1/books', { json: page([]) })
    api.on('GET', '/api/v1/members', { json: page([]) })
    api.on('GET', '/api/v1/loans', { json: page([]) })

    renderApp('/')

    expect(await screen.findByText('API javob bermayapti')).toBeInTheDocument()

    // Tizim holati kartasi ham proksi xatosini "kutilmagan javob" deb emas, "javob bermayapti" deb tushuntiradi.
    const card = screen.getByRole('heading', { name: 'Tizim holati' }).closest('section') as HTMLElement
    expect(await within(card).findByText(/API hozir javob bermayapti/)).toBeInTheDocument()
    expect(within(card).queryByText(/Server kutilmagan javob/)).not.toBeInTheDocument()
  })

  it("statistika yuklanmasa 'kechikkan berilma yo'q' demaydi, xatoni va qayta urinishni ko'rsatadi", async () => {
    const api = setup()
    api.on('GET', '/api/v1/books', apiError(500, 'SERVER_ERROR', 'Ichki xato'))

    renderApp('/')

    expect(await screen.findByRole('button', { name: 'Qayta urinish' })).toBeInTheDocument()
    expect(screen.getByText("Ro'yxat yuklanmadi.")).toBeInTheDocument()
    expect(screen.queryByText("Kechikkan berilma yo'q.")).not.toBeInTheDocument()
  })
})
