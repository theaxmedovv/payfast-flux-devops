import { screen, waitFor, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { healthyApi } from '../../test/defaults'
import { apiError, member, page } from '../../test/factories'
import { renderApp } from '../../test/render'

const ali = member({ id: 1 })
const vali = member({ id: 2, full_name: 'Vali Aliyev', email: 'vali@example.com', phone: null, status: 'blocked' })

function setup() {
  const api = healthyApi()
  api.on('GET', '/api/v1/members', { json: page([ali, vali]) })

  return api
}

describe("A'zolar sahifasi", () => {
  it("a'zolar va ularning holatini ko'rsatadi", async () => {
    setup()

    renderApp('/members')

    expect(await screen.findByRole('link', { name: 'Ali Valiyev' })).toHaveAttribute('href', '/members/1')
    expect(screen.getByText('vali@example.com')).toBeInTheDocument()
    expect(screen.getByText('Faol')).toBeInTheDocument()
    expect(screen.getByText('Bloklangan')).toBeInTheDocument()
    expect(document.title).toBe("A'zolar - Flux Kutubxona")
  })

  it("bloklash faqat status maydonini PATCH qiladi va xabar beradi", async () => {
    const api = setup()
    api.on('PATCH', '/api/v1/members/1', ({ body }) => ({ json: { data: { ...ali, ...(body as object) } } }))

    const { user } = renderApp('/members')

    await user.click(await screen.findByRole('button', { name: 'Bloklash: Ali Valiyev' }))

    await waitFor(() => expect(api.callsTo('PATCH', '/api/v1/members/1')).toHaveLength(1))
    expect(api.callsTo('PATCH', '/api/v1/members/1')[0]?.body).toEqual({ status: 'blocked' })
    expect(await screen.findByText('Ali Valiyev bloklandi')).toBeInTheDocument()
  })

  it("bloklangan a'zoni faollashtiradi", async () => {
    const api = setup()
    api.on('PATCH', '/api/v1/members/2', ({ body }) => ({ json: { data: { ...vali, ...(body as object) } } }))

    const { user } = renderApp('/members')

    await user.click(await screen.findByRole('button', { name: 'Faollashtirish: Vali Aliyev' }))

    await waitFor(() => expect(api.callsTo('PATCH', '/api/v1/members/2')).toHaveLength(1))
    expect(api.callsTo('PATCH', '/api/v1/members/2')[0]?.body).toEqual({ status: 'active' })
  })

  it("bloklash muvaffaqiyatsiz bo'lsa xatoni ko'rsatadi", async () => {
    const api = setup()
    api.on('PATCH', '/api/v1/members/1', apiError(503, 'DEPENDENCY_UNAVAILABLE', "Berilmalar xizmati vaqtincha ishlamayapti"))

    const { user } = renderApp('/members')

    await user.click(await screen.findByRole('button', { name: 'Bloklash: Ali Valiyev' }))

    expect(await screen.findByText('Berilmalar xizmati vaqtincha ishlamayapti')).toBeInTheDocument()
  })

  it("yangi a'zo: telefon formati tekshiriladi, email kichik harfga o'tadi, bo'sh telefon null bo'ladi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/members', ({ body }) => ({ status: 201, json: { data: { ...ali, id: 3, ...(body as object) } } }))

    const { user } = renderApp('/members')

    await user.click(await screen.findByRole('button', { name: "A'zo qo'shish" }))

    const dialog = screen.getByRole('dialog', { name: "A'zo qo'shish" })
    await user.type(within(dialog).getByLabelText(/^F\.I\.Sh\./), 'Nodira Karimova')
    await user.type(within(dialog).getByLabelText(/^Email/), 'Nodira@Example.COM')
    await user.type(within(dialog).getByLabelText(/^Telefon/), '12345')
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    expect(within(dialog).getByText("Telefon +998XXXXXXXXX formatida bo'lishi kerak")).toBeInTheDocument()
    expect(api.callsTo('POST', '/api/v1/members')).toHaveLength(0)

    await user.clear(within(dialog).getByLabelText(/^Telefon/))
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    await waitFor(() => expect(api.callsTo('POST', '/api/v1/members')).toHaveLength(1))
    expect(api.callsTo('POST', '/api/v1/members')[0]?.body).toEqual({
      full_name: 'Nodira Karimova',
      email: 'nodira@example.com',
      phone: null,
      status: 'active',
    })
    expect(await screen.findByText("Nodira Karimova qo'shildi")).toBeInTheDocument()
  })

  it("email band bo'lsa server xabarini email maydoni ostida ko'rsatadi", async () => {
    const api = setup()
    api.on('POST', '/api/v1/members', apiError(422, 'VALIDATION_ERROR', "Ma'lumotlar noto'g'ri", { email: ['Email allaqachon mavjud'] }))

    const { user } = renderApp('/members')

    await user.click(await screen.findByRole('button', { name: "A'zo qo'shish" }))

    const dialog = screen.getByRole('dialog', { name: "A'zo qo'shish" })
    await user.type(within(dialog).getByLabelText(/^F\.I\.Sh\./), 'Nodira Karimova')
    await user.type(within(dialog).getByLabelText(/^Email/), 'ali@example.com')
    await user.click(within(dialog).getByRole('button', { name: 'Saqlash' }))

    expect(await within(dialog).findByText('Email allaqachon mavjud')).toBeInTheDocument()
    expect(within(dialog).getByLabelText(/^Email/)).toBeInvalid()
  })

  it("aktiv berilmasi bor a'zoni o'chirishda server xabari dialogda qoladi", async () => {
    const api = setup()
    api.on('DELETE', '/api/v1/members/1', apiError(409, 'HAS_ACTIVE_LOANS', "A'zoda aktiv berilmalar bor, o'chirib bo'lmaydi"))

    const { user } = renderApp('/members')

    await user.click(await screen.findByRole('button', { name: "O'chirish: Ali Valiyev" }))

    const dialog = screen.getByRole('dialog', { name: "A'zoni o'chirish" })
    await user.click(within(dialog).getByRole('button', { name: "O'chirish" }))

    expect(await within(dialog).findByText("A'zoda aktiv berilmalar bor, o'chirib bo'lmaydi")).toBeInTheDocument()
  })
})
