// API shartnomasi (docs/microservices.md va README bilan bir xil). Vaqtlar UTC ISO-8601,
// due_date esa Toshkent sanasi (YYYY-MM-DD).

export interface PageLinks {
  first: string | null
  last: string | null
  prev: string | null
  next: string | null
}

export interface PageMeta {
  current_page: number
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
}

export interface Paginated<T> {
  data: T[]
  links: PageLinks
  meta: PageMeta
}

export interface Book {
  id: number
  isbn: string
  title: string
  author: string
  published_year: number | null
  total_copies: number
  available_copies: number
  created_at: string
  updated_at: string
}

export interface BookInput {
  isbn: string
  title: string
  author: string
  published_year: number | null
  total_copies: number
}

export type MemberStatus = 'active' | 'blocked'

export interface Member {
  id: number
  full_name: string
  email: string
  phone: string | null
  status: MemberStatus
  /** Faqat GET /members/{id} javobida bor. */
  active_loans_count?: number
  created_at: string
  updated_at: string
}

export interface MemberInput {
  full_name: string
  email: string
  phone: string | null
  status: MemberStatus
}

export interface Loan {
  id: number
  book_id: number
  member_id: number
  issued_at: string
  due_date: string
  returned_at: string | null
}

export interface Fine {
  id: number
  loan_id: number
  days_overdue: number
  rate_per_day: number
  amount: number
  paid_at: string | null
}

export interface ReturnResult {
  loan: Loan
  fine: Fine | null
}

export type LoanStatusFilter = 'active' | 'returned' | 'overdue'

export interface Health {
  status: string
  checks?: Record<string, string>
  version?: string
}

// type (interface emas): QueryParams'dagi indeks imzosiga faqat type alias moslashadi.
export type PageQuery = {
  page?: number
  per_page?: number
}
