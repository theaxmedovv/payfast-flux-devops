import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { membersApi } from '../../api/endpoints'
import type { Member } from '../../api/types'
import { Picker } from './Picker'

const LIST_SIZE = 100
const VISIBLE = 8

interface MemberPickerProps {
  value: Member | null
  onChange: (member: Member | null) => void
  error?: string
  /** false bo'lsa bloklangan a'zolar ko'rinadi, lekin tanlab bo'lmaydi (kitob berish uchun). */
  allowBlocked?: boolean
  label?: string
}

function describe(member: Member): string {
  return [member.email, member.phone].filter(Boolean).join(', ')
}

/**
 * A'zolar API'da qidiruv parametri yo'q, shuning uchun birinchi 100 ta a'zo olinib brauzerda filtrlanadi.
 * Ro'yxatda yo'q a'zoni ID raqamini yozib topish mumkin (GET /members/{id}).
 */
export function MemberPicker({ value, onChange, error, allowBlocked = true, label = "A'zo" }: MemberPickerProps) {
  const [query, setQuery] = useState('')

  const list = useQuery({
    queryKey: ['members', 'picker'],
    queryFn: ({ signal }) => membersApi.list({ per_page: LIST_SIZE }, signal),
  })

  const members = list.data?.data ?? []
  const term = query.trim().toLowerCase()
  const numericId = /^\d{1,15}$/.test(term) ? Number(term) : null
  const inList = numericId !== null && members.some((member) => member.id === numericId)

  const byId = useQuery({
    queryKey: ['members', 'detail', numericId],
    queryFn: ({ signal }) => membersApi.get(numericId ?? 0, signal),
    enabled: numericId !== null && numericId > 0 && list.isSuccess && !inList,
    retry: false,
  })

  const matches = members.filter(
    (member) =>
      term === '' ||
      member.full_name.toLowerCase().includes(term) ||
      member.email.toLowerCase().includes(term) ||
      (member.phone ?? '').includes(term) ||
      String(member.id) === term,
  )

  const candidates = byId.data && !inList ? [byId.data, ...matches] : matches
  const total = list.data?.meta.total ?? 0

  return (
    <Picker
      label={label}
      placeholder="Ism, email, telefon yoki ID"
      hint={total > LIST_SIZE ? `Dastlabki ${LIST_SIZE} a'zo ichidan qidiriladi; boshqasini ID raqami bilan toping.` : undefined}
      query={query}
      onQueryChange={setQuery}
      loading={list.isFetching}
      error={list.error}
      fieldError={error}
      emptyText="A'zo topilmadi"
      options={candidates.slice(0, VISIBLE).map((member) => ({
        id: member.id,
        primary: `${member.full_name} (#${member.id})`,
        secondary: describe(member),
        disabledReason: !allowBlocked && member.status === 'blocked' ? 'Bloklangan' : undefined,
      }))}
      selected={value ? { id: value.id, primary: `${value.full_name} (#${value.id})`, secondary: describe(value) } : null}
      onSelect={(id) => onChange(candidates.find((member) => member.id === id) ?? null)}
      onClear={() => onChange(null)}
    />
  )
}
