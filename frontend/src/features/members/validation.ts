import type { Member, MemberInput, MemberStatus } from '../../api/types'

export interface MemberValues {
  full_name: string
  email: string
  phone: string
  status: MemberStatus
}

export type MemberField = keyof MemberValues

export const MEMBER_FIELDS: readonly MemberField[] = ['full_name', 'email', 'phone', 'status']

export function initialMemberValues(member: Member | null): MemberValues {
  return {
    full_name: member?.full_name ?? '',
    email: member?.email ?? '',
    phone: member?.phone ?? '',
    status: member?.status ?? 'active',
  }
}

// Brauzerning type="email" tekshiruvi bilan deyarli bir xil; yakuniy tekshiruv serverda.
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

/** Qoidalar StoreMemberRequest bilan bir xil. */
export function validateMember(values: MemberValues): Partial<Record<MemberField, string>> {
  const errors: Partial<Record<MemberField, string>> = {}
  const name = values.full_name.trim()
  const email = values.email.trim()
  const phone = values.phone.trim()

  if (name.length < 2) {
    errors.full_name = "F.I.Sh. kamida 2 ta belgidan iborat bo'lishi kerak"
  } else if (name.length > 150) {
    errors.full_name = 'F.I.Sh. 150 belgidan oshmasligi kerak'
  }

  if (email === '') {
    errors.email = 'Email majburiy'
  } else if (email.length > 255 || !EMAIL.test(email)) {
    errors.email = "Email noto'g'ri formatda"
  }

  if (phone !== '' && !/^\+998\d{9}$/.test(phone)) {
    errors.phone = "Telefon +998XXXXXXXXX formatida bo'lishi kerak"
  }

  return errors
}

export function toMemberInput(values: MemberValues): MemberInput {
  return {
    full_name: values.full_name.trim(),
    email: values.email.trim().toLowerCase(),
    phone: values.phone.trim() === '' ? null : values.phone.trim(),
    status: values.status,
  }
}
