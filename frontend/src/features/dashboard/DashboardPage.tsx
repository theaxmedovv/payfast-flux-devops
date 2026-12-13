import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { fetchHealth, loansApi, booksApi, membersApi } from '../../api/endpoints'
import type { Loan } from '../../api/types'
import { Badge } from '../../components/Badge'
import { ErrorState, Loading } from '../../components/States'
import { formatNumber } from '../../lib/format'
import { usePageTitle } from '../../lib/hooks'
import { bookLabel, memberLabel, useBookLookup, useMemberLookup } from '../lookups'
import { LoansTable } from '../loans/LoansTable'
import { ReturnLoanDialogs } from '../loans/ReturnLoanDialogs'

const CHECK_LABELS: Record<string, string> = { database: 'Baza', cache: 'Kesh' }

/** Umumiy holat: ok yoki degraded (masalan, baza o'chiq: 503). */
function ApiStatusBadge({ value }: { value: string }) {
  if (value === 'ok') {
    return <Badge tone="ok">Ishlayapti</Badge>
  }

  return value === 'degraded' ? <Badge tone="warn">Qisman ishlayapti</Badge> : <Badge tone="bad">Ishlamayapti</Badge>
}

/** Alohida tekshiruv: baza (ok, down) va kesh (ok, degraded: Redis o'chiq, zaxira kesh ishlayapti; local). */
function CheckBadge({ value }: { value: string }) {
  switch (value) {
    case 'ok':
      return <Badge tone="ok">Ishlayapti</Badge>
    case 'degraded':
      return <Badge tone="warn">Zaxira rejimi</Badge>
    case 'local':
      return <Badge tone="neutral">Lokal</Badge>
    default:
      return <Badge tone="bad">Ishlamayapti</Badge>
  }
}

function HealthCard() {
  const health = useQuery({
    queryKey: ['health'],
    queryFn: ({ signal }) => fetchHealth(signal),
    refetchInterval: 30_000,
    staleTime: 15_000,
    retry: false,
  })

  return (
    <section className="card" aria-labelledby="health-title">
      <h2 id="health-title">Tizim holati</h2>
      {health.isPending ? (
        <Loading />
      ) : health.isError ? (
        <ErrorState error={health.error} onRetry={() => void health.refetch()} />
      ) : (
        <dl className="facts facts-col">
          <div>
            <dt>API</dt>
            <dd>
              <ApiStatusBadge value={health.data.status} />
            </dd>
          </div>
          {Object.entries(health.data.checks ?? {}).map(([name, value]) => (
            <div key={name}>
              <dt>{CHECK_LABELS[name] ?? name}</dt>
              <dd>
                <CheckBadge value={value} />
              </dd>
            </div>
          ))}
          {health.data.version ? (
            <div>
              <dt>Versiya</dt>
              <dd className="mono">{health.data.version}</dd>
            </div>
          ) : null}
        </dl>
      )}
    </section>
  )
}

function Stat({ to, label, value }: { to: string; label: string; value: number | undefined }) {
  return (
    <Link to={to} className="stat">
      <span className="stat-label">{label}</span>{' '}
      <span className="stat-value">{value === undefined ? '...' : formatNumber(value)}</span>
    </Link>
  )
}

export function DashboardPage() {
  usePageTitle('Bosh sahifa')

  const [returning, setReturning] = useState<Loan | null>(null)

  // 4 ta yengil so'rov: har biri faqat meta.total uchun (per_page=1); kechikkanlar ro'yxati ham shu yerdan.
  const stats = useQuery({
    queryKey: ['stats'],
    queryFn: async ({ signal }) => {
      const [books, members, active, overdue] = await Promise.all([
        booksApi.list({ per_page: 1 }, signal),
        membersApi.list({ per_page: 1 }, signal),
        loansApi.list({ status: 'active', per_page: 1 }, signal),
        loansApi.list({ status: 'overdue', per_page: 5 }, signal),
      ])

      return {
        books: books.meta.total,
        members: members.meta.total,
        active: active.meta.total,
        overdueTotal: overdue.meta.total,
        overdue: overdue.data,
      }
    },
  })

  const overdue = stats.data?.overdue ?? []
  const books = useBookLookup(overdue.map((loan) => loan.book_id))
  const members = useMemberLookup(overdue.map((loan) => loan.member_id))

  return (
    <>
      <div className="page-head">
        <h1>Bosh sahifa</h1>
      </div>

      {stats.isError ? (
        <ErrorState error={stats.error} onRetry={() => void stats.refetch()} />
      ) : (
        <div className="stats">
          <Stat to="/books" label="Kitoblar" value={stats.data?.books} />
          <Stat to="/members" label="A'zolar" value={stats.data?.members} />
          <Stat to="/loans?status=active" label="Aktiv berilmalar" value={stats.data?.active} />
          <Stat to="/loans?status=overdue" label="Kechikkanlar" value={stats.data?.overdueTotal} />
        </div>
      )}

      <div className="dash-grid">
        <section aria-labelledby="overdue-title">
          <div className="section-head">
            <h2 id="overdue-title">Kechikkan berilmalar</h2>
            <Link to="/loans?status=overdue">Hammasi</Link>
          </div>
          {stats.isPending ? (
            <Loading />
          ) : stats.isError ? (
            // Xato yuqorida ko'rsatilgan; "kechikkan yo'q" deyish noto'g'ri bo'lardi, chunki ro'yxat yuklanmadi.
            <p className="muted card-flat">Ro'yxat yuklanmadi.</p>
          ) : overdue.length === 0 ? (
            <p className="muted card-flat">Kechikkan berilma yo'q.</p>
          ) : (
            <LoansTable
              caption="Kechikkan berilmalar"
              loans={overdue}
              books={books}
              members={members}
              showReturnedAt={false}
              onReturn={setReturning}
            />
          )}
        </section>

        <HealthCard />
      </div>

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
