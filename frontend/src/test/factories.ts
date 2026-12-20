import type { Book, Fine, Loan, Member, Paginated } from '../api/types'

export function page<T>(items: T[], overrides: { total?: number; current?: number; last?: number; perPage?: number } = {}): Paginated<T> {
  const total = overrides.total ?? items.length
  const perPage = overrides.perPage ?? 20
  const current = overrides.current ?? 1

  return {
    data: items,
    links: { first: null, last: null, prev: null, next: null },
    meta: {
      current_page: current,
      from: items.length === 0 ? null : (current - 1) * perPage + 1,
      last_page: overrides.last ?? Math.max(1, Math.ceil(total / perPage)),
      per_page: perPage,
      to: items.length === 0 ? null : (current - 1) * perPage + items.length,
      total,
    },
  }
}

export function book(overrides: Partial<Book> = {}): Book {
  return {
    id: 1,
    isbn: '9780132350884',
    title: 'Clean Code',
    author: 'Robert Martin',
    published_year: 2008,
    total_copies: 3,
    available_copies: 2,
    created_at: '2026-12-01T08:00:00Z',
    updated_at: '2026-12-01T08:00:00Z',
    ...overrides,
  }
}

export function member(overrides: Partial<Member> = {}): Member {
  return {
    id: 1,
    full_name: 'Ali Valiyev',
    email: 'ali@example.com',
    phone: '+998901234567',
    status: 'active',
    created_at: '2026-12-01T08:00:00Z',
    updated_at: '2026-12-01T08:00:00Z',
    ...overrides,
  }
}

export function loan(overrides: Partial<Loan> = {}): Loan {
  return {
    id: 1,
    book_id: 1,
    member_id: 1,
    issued_at: '2026-12-01T08:00:00Z',
    due_date: '2999-01-01',
    returned_at: null,
    ...overrides,
  }
}

export function fine(overrides: Partial<Fine> = {}): Fine {
  return {
    id: 1,
    loan_id: 1,
    days_overdue: 3,
    rate_per_day: 1000,
    amount: 3000,
    paid_at: null,
    ...overrides,
  }
}

export const apiError = (status: number, code: string, message: string, details: Record<string, unknown> = {}) => ({
  status,
  json: { error: { code, message, details } },
})
