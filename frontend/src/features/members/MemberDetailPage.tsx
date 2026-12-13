import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { membersApi } from '../../api/endpoints'
import type { Fine, Loan } from '../../api/types'
import { MemberStatusBadge } from '../../components/Badge'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Pagination } from '../../components/Pagination'
import { EmptyState, ErrorState, Loading } from '../../components/States'
import { describeError } from '../../lib/errors'
import { usePageTitle } from '../../lib/hooks'
import { parseId } from '../../lib/ids'
import { FinesTable } from '../fines/FinesTable'
import { PayFineDialog } from '../fines/PayFineDialog'
import { IssueLoanDialog } from '../loans/IssueLoanDialog'
import { LoansTable } from '../loans/LoansTable'
import { ReturnLoanDialogs } from '../loans/ReturnLoanDialogs'
import { bookLabel, useBookLookup } from '../lookups'
import { MemberFormDialog } from './MemberFormDialog'
import { useMemberActions } from './useMemberActions'

const PAGE_SIZE = 10

export function MemberDetailPage() {
  const { id } = useParams()
  const memberId = parseId(id)
  const navigate = useNavigate()

  const [editing, setEditing] = useState(false)
  const [deleting, setDeleting] = useState(false)
  const [issuing, setIssuing] = useState(false)
  const [returning, setReturning] = useState<Loan | null>(null)
  const [paying, setPaying] = useState<Fine | null>(null)
  const [loansPage, setLoansPage] = useState(1)
  const [finesPage, setFinesPage] = useState(1)

  const { toggleBlock, remove } = useMemberActions(() => navigate('/members', { replace: true }))

  const member = useQuery({
    queryKey: ['members', 'detail', memberId],
    queryFn: ({ signal }) => membersApi.get(memberId ?? 0, signal),
    enabled: memberId !== null,
    retry: false,
  })

  const loans = useQuery({
    queryKey: ['loans', 'member', memberId, loansPage],
    queryFn: ({ signal }) => membersApi.loans(memberId ?? 0, { page: loansPage, per_page: PAGE_SIZE }, signal),
    enabled: memberId !== null && member.isSuccess,
    placeholderData: keepPreviousData,
  })

  const fines = useQuery({
    queryKey: ['fines', 'member', memberId, finesPage],
    queryFn: ({ signal }) => membersApi.fines(memberId ?? 0, { page: finesPage, per_page: PAGE_SIZE }, signal),
    enabled: memberId !== null && member.isSuccess,
    placeholderData: keepPreviousData,
  })

  const loanRows = loans.data?.data ?? []
  const fineRows = fines.data?.data ?? []
  const books = useBookLookup(loanRows.map((loan) => loan.book_id))

  usePageTitle(member.data?.full_name ?? "A'zo")

  if (memberId === null) {
    return (
      <EmptyState title="A'zo topilmadi">
        <Link to="/members">A'zolar ro'yxatiga qaytish</Link>
      </EmptyState>
    )
  }

  if (member.isPending) {
    return <Loading />
  }

  if (member.isError) {
    return (
      <>
        <ErrorState error={member.error} onRetry={() => void member.refetch()} />
        <p>
          <Link to="/members">A'zolar ro'yxatiga qaytish</Link>
        </p>
      </>
    )
  }

  const current = member.data

  return (
    <>
      <p className="crumbs">
        <Link to="/members">A'zolar</Link>
      </p>

      <div className="page-head">
        <div>
          <h1>{current.full_name}</h1>
          <p className="muted">
            #{current.id} <MemberStatusBadge status={current.status} />
          </p>
        </div>
        <div className="head-actions">
          <button
            type="button"
            className="btn btn-primary"
            onClick={() => setIssuing(true)}
            disabled={current.status === 'blocked'}
            title={current.status === 'blocked' ? "Bloklangan a'zoga kitob berilmaydi" : undefined}
          >
            Kitob berish
          </button>
          <button type="button" className="btn" onClick={() => setEditing(true)}>
            Tahrirlash
          </button>
          <button type="button" className="btn" onClick={() => toggleBlock.mutate(current)} disabled={toggleBlock.isPending}>
            {current.status === 'active' ? 'Bloklash' : 'Faollashtirish'}
          </button>
          <button
            type="button"
            className="btn btn-danger-outline"
            onClick={() => {
              remove.reset()
              setDeleting(true)
            }}
          >
            O'chirish
          </button>
        </div>
      </div>

      <section className="card" aria-label="A'zo ma'lumotlari">
        <dl className="facts">
          <div>
            <dt>Email</dt>
            <dd>{current.email}</dd>
          </div>
          <div>
            <dt>Telefon</dt>
            <dd className="mono">{current.phone ?? 'kiritilmagan'}</dd>
          </div>
          <div>
            <dt>Aktiv berilmalar</dt>
            <dd>{current.active_loans_count ?? 0}</dd>
          </div>
        </dl>
      </section>

      <section aria-labelledby="member-loans">
        <h2 id="member-loans">Berilmalar</h2>
        {loans.isPending ? (
          <Loading />
        ) : loans.isError && !loans.data ? (
          <ErrorState error={loans.error} onRetry={() => void loans.refetch()} />
        ) : loanRows.length === 0 ? (
          <EmptyState title="Berilmalar yo'q" />
        ) : (
          <>
            <LoansTable caption="A'zoning berilmalari" loans={loanRows} books={books} busy={loans.isFetching} onReturn={setReturning} />
            {loans.data ? <Pagination meta={loans.data.meta} onPageChange={setLoansPage} label="Berilmalar sahifalari" /> : null}
          </>
        )}
      </section>

      <section aria-labelledby="member-fines">
        <h2 id="member-fines">Jarimalar</h2>
        {fines.isPending ? (
          <Loading />
        ) : fines.isError && !fines.data ? (
          <ErrorState error={fines.error} onRetry={() => void fines.refetch()} />
        ) : fineRows.length === 0 ? (
          <EmptyState title="Jarima yo'q" />
        ) : (
          <>
            <FinesTable caption="A'zoning jarimalari" fines={fineRows} busy={fines.isFetching} onPay={setPaying} />
            {fines.data ? <Pagination meta={fines.data.meta} onPageChange={setFinesPage} label="Jarimalar sahifalari" /> : null}
          </>
        )}
      </section>

      {editing ? <MemberFormDialog member={current} onClose={() => setEditing(false)} /> : null}

      {issuing ? <IssueLoanDialog initialMember={current} onClose={() => setIssuing(false)} /> : null}

      {returning ? (
        <ReturnLoanDialogs
          key={returning.id}
          loan={returning}
          bookTitle={bookLabel(books, returning.book_id)}
          memberName={current.full_name}
          onClose={() => setReturning(null)}
        />
      ) : null}

      {paying ? <PayFineDialog fine={paying} onClose={() => setPaying(null)} /> : null}

      {deleting ? (
        <ConfirmDialog
          title="A'zoni o'chirish"
          confirmLabel="O'chirish"
          danger
          pending={remove.isPending}
          error={remove.error ? describeError(remove.error) : null}
          onConfirm={() => remove.mutate(current)}
          onCancel={() => setDeleting(false)}
        >
          <p>
            <strong>{current.full_name}</strong> ({current.email}) o'chiriladi. Aktiv berilmasi yoki berilmalar tarixi bor a'zoni o'chirib bo'lmaydi.
          </p>
        </ConfirmDialog>
      ) : null}
    </>
  )
}
