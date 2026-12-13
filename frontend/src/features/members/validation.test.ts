import { describe, expect, it } from 'vitest'
import { toMemberInput, validateMember } from './validation'
import type { MemberValues } from './validation'

const valid: MemberValues = { full_name: 'Ali Valiyev', email: 'ali@example.com', phone: '+998901234567', status: 'active' }

describe('validateMember', () => {
  it("to'g'ri ma'lumotda xato yo'q", () => {
    expect(validateMember(valid)).toEqual({})
  })

  it("telefon ixtiyoriy, berilsa +998 va 9 raqam bo'lishi shart", () => {
    expect(validateMember({ ...valid, phone: '' })).toEqual({})
    expect(validateMember({ ...valid, phone: '+99890123456' }).phone).toContain('+998XXXXXXXXX')
    expect(validateMember({ ...valid, phone: '901234567' }).phone).toBeDefined()
    expect(validateMember({ ...valid, phone: '+9989012345678' }).phone).toBeDefined()
  })

  it('F.I.Sh. 2..150 belgi', () => {
    expect(validateMember({ ...valid, full_name: 'A' }).full_name).toContain('2')
    expect(validateMember({ ...valid, full_name: ' A ' }).full_name).toBeDefined()
    expect(validateMember({ ...valid, full_name: 'x'.repeat(151) }).full_name).toContain('150')
  })

  it("email majburiy va formati to'g'ri bo'lishi kerak", () => {
    expect(validateMember({ ...valid, email: '' }).email).toBe('Email majburiy')
    expect(validateMember({ ...valid, email: 'ali@' }).email).toBeDefined()
    expect(validateMember({ ...valid, email: 'ali example@x.uz' }).email).toBeDefined()
  })
})

describe('toMemberInput', () => {
  it("emailni kichik harfga, bo'sh telefonni null'ga o'tkazadi", () => {
    expect(toMemberInput({ ...valid, full_name: '  Ali Valiyev ', email: ' Ali@Example.COM ', phone: '  ' })).toEqual({
      full_name: 'Ali Valiyev',
      email: 'ali@example.com',
      phone: null,
      status: 'active',
    })
  })
})
