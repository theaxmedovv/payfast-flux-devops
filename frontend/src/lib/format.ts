import type { Loan } from '../api/types'

// Kutubxona vaqti: muddat va kechikish Toshkent sanasi bo'yicha hisoblanadi (BR-3).
export const LIBRARY_TIMEZONE = 'Asia/Tashkent'

export function formatNumber(value: number): string {
  return String(Math.trunc(value)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')
}

export function formatMoney(amount: number): string {
  return `${formatNumber(amount)} so'm`
}

/** "2026-12-27" -> "27.12.2026". */
export function formatDate(date: string | null | undefined): string {
  if (!date) {
    return ''
  }

  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(date)

  return match ? `${match[3]}.${match[2]}.${match[1]}` : date
}

const dateTimeFormat = new Intl.DateTimeFormat('en-GB', {
  timeZone: LIBRARY_TIMEZONE,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
  hour: '2-digit',
  minute: '2-digit',
  hourCycle: 'h23',
})

/** UTC ISO vaqt -> Toshkent vaqtida "27.12.2026 14:05". */
export function formatDateTime(iso: string | null | undefined): string {
  if (!iso) {
    return ''
  }

  const date = new Date(iso)

  if (Number.isNaN(date.getTime())) {
    return iso
  }

  const parts: Record<string, string> = {}

  for (const part of dateTimeFormat.formatToParts(date)) {
    parts[part.type] = part.value
  }

  return `${parts.day}.${parts.month}.${parts.year} ${parts.hour}:${parts.minute}`
}

const dayFormat = new Intl.DateTimeFormat('en-CA', {
  timeZone: LIBRARY_TIMEZONE,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
})

/** Toshkentdagi bugungi sana, "YYYY-MM-DD". */
export function todayInLibrary(now: Date = new Date()): string {
  return dayFormat.format(now)
}

export type LoanState = 'returned' | 'overdue' | 'active'

/** Kechikkan = qaytarilmagan va muddati Toshkent sanasidan oldin (server bilan bir xil qoida). */
export function loanState(loan: Pick<Loan, 'returned_at' | 'due_date'>, today: string = todayInLibrary()): LoanState {
  if (loan.returned_at) {
    return 'returned'
  }

  return loan.due_date < today ? 'overdue' : 'active'
}

export function daysOverdue(dueDate: string, today: string = todayInLibrary()): number {
  const diff = Date.parse(`${today}T00:00:00Z`) - Date.parse(`${dueDate}T00:00:00Z`)

  return Math.max(0, Math.round(diff / 86_400_000))
}
