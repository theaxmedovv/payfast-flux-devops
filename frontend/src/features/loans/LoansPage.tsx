import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { loansApi } from '../../api/endpoints'
import type { Loan, LoanStatusFilter } from '../../api/types'
import { Icon } from '../../components/Icon'
import { Pagination } from '../../components/Pagination'
import { EmptyState, ErrorState, Loading } from '../../components/States'
import { usePageParam, usePageTitle } from '../../lib/hooks'
import { bookLabel, memberLabel, useBookLookup, useMemberLookup } from '../lookups'
import { IssueLoanDialog } from './IssueLoanDialog'
import { LoansTable } from './LoansTable'
import { ReturnLoanDialogs } from './ReturnLoanDialogs'

const PAGE_SIZE = 20

const FILTERS: { value: '' | LoanStatusFilter; label: string }[] = [
  { value: '', label: 'Hammasi' },
  { value: 'active', label: 'Aktiv' },
  { value: 'overdue', label: 'Kechikkan' },
  { value: 'returned', label: 'Qaytarilgan' },
]

function parseStatus(value: string | null): '' | LoanStatusFilter {
  return value === 'active' || value === 'returned' || value === 'overdue' ? value : ''
}

export function LoansPage() {
  usePageTitle('Berilmalar')

  const [params, setParams] = useSearchParams()
  const [page, setPage] = usePageParam()
  const [issuing, setIssuing] = useState(false)
  const [returning, setReturning] = useState<Loan | null>(null)

  const status = parseStatus(params.get('status'))

  const loans = useQuery({
    queryKey: ['loans', 'list', { status, page }],
    queryFn: ({ signal }) => loansApi.list({ status: status || undefined, page, per_page: PAGE_SIZE }, signal),
    placeholderData: keepPreviousData,
  })

  const rows = loans.data?.data ?? []
  const books = useBookLookup(rows.map((loan) => loan.book_id))
  const members = useMemberLookup(rows.map((loan) => loan.member_id))

  const setStatus = (next: '' | LoanStatusFilter) => {
    setParams(next === '' ? {} : { status: next })
  }

  return (
    <>
      <div className="page-head">
        <h1>Berilmalar</h1>
        <button type="button" className="btn btn-primary" onClick={() => setIssuing(true)}>
          <Icon name="plus" size={16} />
          Kitob berish
        </button>
      </div>

      <div className="toolbar">
        <div className="segmented" role="group" aria-label="Holat bo'yicha filtr">
          {FILTERS.map((filter) => (
            <button
              key={filter.value}
              type="button"
              className={filter.value === status ? 'seg seg-active' : 'seg'}
              aria-pressed={filter.value === status}
              onClick={() => setStatus(filter.value)}
            >
              {filter.label}
            </button>
          ))}
        </div>
        <p className="hint">Aktiv: hali qaytarilmagan berilmalar (kechikkanlari ham kiradi).</p>
      </div>

      {loans.isPending ? (
        <Loading />
      ) : loans.isError && !loans.data ? (
        <ErrorState error={loans.error} onRetry={() => void loans.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState title="Berilmalar topilmadi">
          {status ? "Boshqa holatni tanlab ko'ring." : 'Birinchi berilmani "Kitob berish" tugmasi bilan kiriting.'}
        </EmptyState>
      ) : (
        <>
          <LoansTable
            caption="Berilmalar ro'yxati"
            loans={rows}
            books={books}
            members={members}
            busy={loans.isFetching}
            onReturn={setReturning}
          />
          {loans.data ? <Pagination meta={loans.data.meta} onPageChange={setPage} /> : null}
        </>
      )}

      {issuing ? <IssueLoanDialog onClose={() => setIssuing(false)} /> : null}

      {returning ? (
        <ReturnLoanDialogs
          key={returning.id}
          loan={returning}
          bookTitle={bookLabel(books, returning.book_id)}
          memberName={memberLabel(members, returning.member_id)}
          onClose={() => setReturning(null)}
        />
      ) : null}
    </>
  )
}
