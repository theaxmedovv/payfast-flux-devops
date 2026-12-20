import type { Fine } from '../../api/types'
import { FineBadge } from '../../components/Badge'
import { formatDateTime, formatMoney } from '../../lib/format'

interface FinesTableProps {
  caption: string
  fines: Fine[]
  busy?: boolean
  onPay: (fine: Fine) => void
}

export function FinesTable({ caption, fines, busy = false, onPay }: FinesTableProps) {
  return (
    <div className="table-wrap" aria-busy={busy}>
      <table>
        <caption className="sr-only">{caption}</caption>
        <thead>
          <tr>
            <th scope="col">ID</th>
            <th scope="col">Berilma</th>
            <th scope="col">Kechikish</th>
            <th scope="col">Kuniga</th>
            <th scope="col">Summa</th>
            <th scope="col">Holat</th>
            <th scope="col">
              <span className="sr-only">Amallar</span>
            </th>
          </tr>
        </thead>
        <tbody>
          {fines.map((fine) => (
            <tr key={fine.id}>
              <td className="num">{fine.id}</td>
              <td className="num">#{fine.loan_id}</td>
              <td>{fine.days_overdue} kun</td>
              <td>{formatMoney(fine.rate_per_day)}</td>
              <td>
                <strong>{formatMoney(fine.amount)}</strong>
              </td>
              <td>
                <FineBadge paid={fine.paid_at !== null} />
                {fine.paid_at ? <span className="muted block">{formatDateTime(fine.paid_at)}</span> : null}
              </td>
              <td className="actions">
                {fine.paid_at ? null : (
                  <button type="button" className="btn btn-sm" onClick={() => onPay(fine)}>
                    To'lash<span className="sr-only">: {fine.id}-jarima</span>
                  </button>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
