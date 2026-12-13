import { describe, expect, it } from 'vitest'
import { normalizeIsbn, toBookInput, validateBook } from './validation'
import type { BookValues } from './validation'

const valid: BookValues = {
  isbn: '9780132350884',
  title: 'Clean Code',
  author: 'Robert Martin',
  published_year: '2008',
  total_copies: '3',
}

describe('validateBook', () => {
  it("to'g'ri ma'lumotda xato yo'q", () => {
    expect(validateBook(valid, 2026)).toEqual({})
  })

  it('ISBN chiziqcha va bo\'shliqlarsiz tekshiriladi', () => {
    expect(normalizeIsbn('978-0-13-235088-4')).toBe('9780132350884')
    expect(validateBook({ ...valid, isbn: '978-0-13-235088-4' }, 2026)).toEqual({})
    expect(validateBook({ ...valid, isbn: '0132350882' }, 2026)).toEqual({})
  })

  it("ISBN 10 yoki 13 raqam bo'lmasa rad etadi", () => {
    expect(validateBook({ ...valid, isbn: '12345' }, 2026).isbn).toContain('10 yoki 13')
    expect(validateBook({ ...valid, isbn: '97801323508XX' }, 2026).isbn).toContain('10 yoki 13')
    expect(validateBook({ ...valid, isbn: '' }, 2026).isbn).toBe('ISBN majburiy')
  })

  it("nom va muallif majburiy va 255 belgidan oshmaydi", () => {
    const errors = validateBook({ ...valid, title: '   ', author: 'x'.repeat(256) }, 2026)

    expect(errors.title).toBe('Nom majburiy')
    expect(errors.author).toContain('255')
  })

  it("yil ixtiyoriy; berilsa 1450 va joriy yil oralig'ida", () => {
    expect(validateBook({ ...valid, published_year: '' }, 2026)).toEqual({})
    expect(validateBook({ ...valid, published_year: '1449' }, 2026).published_year).toContain('1450')
    expect(validateBook({ ...valid, published_year: '2027' }, 2026).published_year).toContain('2026')
    expect(validateBook({ ...valid, published_year: '2000.5' }, 2026).published_year).toBeDefined()
  })

  it('nusxalar soni 0..1000 butun son', () => {
    expect(validateBook({ ...valid, total_copies: '0' }, 2026)).toEqual({})
    expect(validateBook({ ...valid, total_copies: '1000' }, 2026)).toEqual({})
    expect(validateBook({ ...valid, total_copies: '1001' }, 2026).total_copies).toBeDefined()
    expect(validateBook({ ...valid, total_copies: '-1' }, 2026).total_copies).toBeDefined()
    expect(validateBook({ ...valid, total_copies: '' }, 2026).total_copies).toBeDefined()
    expect(validateBook({ ...valid, total_copies: '1.5' }, 2026).total_copies).toBeDefined()
  })
})

describe('toBookInput', () => {
  it("API formatiga o'tkazadi: ISBN tozalanadi, bo'sh yil null bo'ladi", () => {
    expect(toBookInput({ ...valid, isbn: '978-0-13-235088-4', title: '  Clean Code ', published_year: '' })).toEqual({
      isbn: '9780132350884',
      title: 'Clean Code',
      author: 'Robert Martin',
      published_year: null,
      total_copies: 3,
    })
  })
})
