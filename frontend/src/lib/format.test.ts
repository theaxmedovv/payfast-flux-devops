import { describe, expect, it } from 'vitest'
import { pageWindow } from './pagination'
import { daysOverdue, formatDate, formatDateTime, formatMoney, formatNumber, loanState, todayInLibrary } from './format'

describe('format', () => {
  it("pulni uch xonali guruhlab so'm bilan yozadi", () => {
    expect(formatMoney(0)).toBe("0 so'm")
    expect(formatMoney(999)).toBe("999 so'm")
    expect(formatMoney(12000)).toBe("12 000 so'm")
    expect(formatMoney(1234567)).toBe("1 234 567 so'm")
  })

  it('formatNumber kasr qismini tashlaydi', () => {
    expect(formatNumber(1500.9)).toBe('1 500')
  })

  it("sanani KK.OO.YYYY ko'rinishiga o'tkazadi", () => {
    expect(formatDate('2026-12-27')).toBe('27.12.2026')
    expect(formatDate(null)).toBe('')
  })

  it('UTC vaqtni Toshkent vaqtida (UTC+5) ko\'rsatadi', () => {
    expect(formatDateTime('2026-12-27T09:05:00Z')).toBe('27.12.2026 14:05')
    expect(formatDateTime(null)).toBe('')
  })

  it("Toshkent sanasi UTC kunidan oldin o'tadi", () => {
    expect(todayInLibrary(new Date('2026-12-12T18:59:00Z'))).toBe('2026-12-12')
    expect(todayInLibrary(new Date('2026-12-12T19:00:00Z'))).toBe('2026-12-13')
  })
})

describe('loanState', () => {
  const today = '2026-12-13'

  it('qaytarilgan berilma kechikkan hisoblanmaydi', () => {
    expect(loanState({ returned_at: '2026-12-01T00:00:00Z', due_date: '2026-11-01' }, today)).toBe('returned')
  })

  it("muddati o'tgan va qaytarilmagan berilma kechikkan", () => {
    expect(loanState({ returned_at: null, due_date: '2026-12-12' }, today)).toBe('overdue')
  })

  it("muddat kuni o'zida kechikish yo'q (server bilan bir xil: muddat < bugun)", () => {
    expect(loanState({ returned_at: null, due_date: '2026-12-13' }, today)).toBe('active')
    expect(loanState({ returned_at: null, due_date: '2026-12-14' }, today)).toBe('active')
  })

  it('daysOverdue kun farqini beradi va manfiy bo\'lmaydi', () => {
    expect(daysOverdue('2026-12-10', today)).toBe(3)
    expect(daysOverdue('2026-12-20', today)).toBe(0)
  })
})

describe('pageWindow', () => {
  it("kam sahifada hammasini ko'rsatadi", () => {
    expect(pageWindow(1, 3)).toEqual([1, 2, 3])
  })

  it('uzoq oraliqlarni gap bilan almashtiradi', () => {
    expect(pageWindow(6, 20)).toEqual([1, 'gap', 5, 6, 7, 'gap', 20])
  })

  it('chetda keraksiz gap qo\'ymaydi', () => {
    expect(pageWindow(1, 20)).toEqual([1, 2, 'gap', 20])
    expect(pageWindow(20, 20)).toEqual([1, 'gap', 19, 20])
    expect(pageWindow(2, 5)).toEqual([1, 2, 3, 'gap', 5])
  })
})
