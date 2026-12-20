import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { membersApi } from '../../api/endpoints'
import type { Fine } from '../../api/types'
import { MemberStatusBadge } from '../../components/Badge'
import { Pagination } from '../../components/Pagination'
import { EmptyState, ErrorState, Loading } from '../../components/States'
import { usePageParam, usePageTitle } from '../../lib/hooks'
import { parseId } from '../../lib/ids'
import { formatMoney } from '../../lib/format'
import { MemberPicker } from '../pickers/MemberPicker'
import { FinesTable } from './FinesTable'
import { PayFineDialog } from './PayFineDialog'

const PAGE_SIZE = 20

export function FinesPage() {
  usePageTitle('Jarimalar')

  const [params, setParams] = useSearchParams()
  const [page, setPage] = usePageParam()
  const [paying, setPaying] = useState<Fine | null>(null)

  const memberId = parseId(params.get('member'))

  const member = useQuery({
    queryKey: ['members', 'detail', memberId],
    queryFn: ({ signal }) => membersApi.get(memberId ?? 0, signal),
    enabled: memberId !== null,
    retry: false,
  })

  const fines = useQuery({
    queryKey: ['fines', 'member', memberId, page],
    queryFn: ({ signal }) => membersApi.fines(memberId ?? 0, { page, per_page: PAGE_SIZE }, signal),
    enabled: memberId !== null,
    placeholderData: keepPreviousData,
  })

  const rows = fines.data?.data ?? []
  const singlePage = (fines.data?.meta.last_page ?? 1) <= 1
  const unpaid = rows.filter((fine) => fine.paid_at === null).reduce((sum, fine) => sum + fine.amount, 0)

  return (
    <>
      <div className="page-head">
        <h1>Jarimalar</h1>
      </div>

      {memberId === null ? (
        <div className="card">
          <p className="lead">Jarimalar a'zo bo'yicha ko'riladi. A'zoni tanlang.</p>
          <MemberPicker
            value={null}
            label="A'zo"
            onChange={(next) => {
              if (next) {
                setParams({ member: String(next.id) })
              }
            }}
          />
        </div>
      ) : (
        <>
          <div className="card member-bar">
            {member.isPending ? (
              <Loading label="A'zo yuklanmoqda..." />
            ) : member.isError ? (
              <ErrorState error={member.error} />
            ) : (
              <div>
                <h2>
                  <Link to={`/members/${member.data.id}`}>{member.data.full_name}</Link>
                </h2>
                <p className="muted">
                  {member.data.email} <MemberStatusBadge status={member.data.status} />
                </p>
              </div>
            )}
            <button type="button" className="btn" onClick={() => setParams({})}>
              Boshqa a'zo
            </button>
          </div>

          {fines.isPending ? (
            <Loading />
          ) : fines.isError && !fines.data ? (
            <ErrorState error={fines.error} onRetry={() => void fines.refetch()} />
          ) : rows.length === 0 ? (
            <EmptyState title="Jarima yo'q">Bu a'zoga jarima hisoblanmagan.</EmptyState>
          ) : (
            <>
              {singlePage ? (
                <p className="summary">
                  To'lanmagan jami: <strong>{formatMoney(unpaid)}</strong>
                </p>
              ) : null}
              <FinesTable caption="A'zoning jarimalari" fines={rows} busy={fines.isFetching} onPay={setPaying} />
              {fines.data ? <Pagination meta={fines.data.meta} onPageChange={setPage} /> : null}
            </>
          )}
        </>
      )}

      {paying ? <PayFineDialog fine={paying} onClose={() => setPaying(null)} /> : null}
    </>
  )
}
