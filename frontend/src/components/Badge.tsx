import type { LoanState } from '../lib/format'
import type { MemberStatus } from '../api/types'

type Tone = 'ok' | 'bad' | 'warn' | 'neutral'

export function Badge({ tone, children }: { tone: Tone; children: string }) {
  return <span className={`badge badge-${tone}`}>{children}</span>
}

export function MemberStatusBadge({ status }: { status: MemberStatus }) {
  return status === 'active' ? <Badge tone="ok">Faol</Badge> : <Badge tone="bad">Bloklangan</Badge>
}

const LOAN_LABEL: Record<LoanState, { tone: Tone; text: string }> = {
  active: { tone: 'neutral', text: 'Aktiv' },
  overdue: { tone: 'bad', text: 'Kechikkan' },
  returned: { tone: 'ok', text: 'Qaytarilgan' },
}

export function LoanStateBadge({ state }: { state: LoanState }) {
  const { tone, text } = LOAN_LABEL[state]

  return <Badge tone={tone}>{text}</Badge>
}

export function FineBadge({ paid }: { paid: boolean }) {
  return paid ? <Badge tone="ok">To'langan</Badge> : <Badge tone="warn">To'lanmagan</Badge>
}
