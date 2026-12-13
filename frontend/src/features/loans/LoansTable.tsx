import { Link } from 'react-router-dom'
import type { Book, Loan, Member } from '../../api/types'
import { LoanStateBadge } from '../../components/Badge'
import { formatDate, formatDateTime, loanState, todayInLibrary } from '../../lib/format'
import { bookLabel, memberLabel } from '../lookups'

interface LoansTableProps {
  caption: string
  loans: Loan[]
  books: ReadonlyMap<number, Book>
  /** Berilmasa "A'zo" ustuni ko'rsatilmaydi (a'zo sahifasida a'zo ma'lum). */
  members?: ReadonlyMap<number, Member>
  /** false bo'lsa "Qaytarilgan" ustuni ko'rsatilmaydi (faqat qaytarilmagan berilmalar ro'yxatida u doim bo'sh). */
  showReturnedAt?: boolean
  busy?: boolean
  onReturn: (loan: Loan) => void
}

export function LoansTable({ caption, loans, books, members, showReturnedAt = true, busy = false, onReturn }: LoansTableProps) {
  const today = todayInLibrary()

  return (
    <div className="table-wrap" aria-busy={busy}>
      <table>
        <caption className="sr-only">{caption}</caption>
        <thead>
          <tr>
            <th scope="col">ID</th>
            <th scope="col">Kitob</th>
            {members ? <th scope="col">A'zo</th> : null}
            <th scope="col">Berilgan</th>
            <th scope="col">Muddat</th>
            {showReturnedAt ? <th scope="col">Qaytarilgan</th> : null}
            <th scope="col">Holat</th>
            <th scope="col">
              <span className="sr-only">Amallar</span>
            </th>
          </tr>
        </thead>
        <tbody>
          {loans.map((loan) => {
            const state = loanState(loan, today)

            return (
              <tr key={loan.id}>
                <td className="num">{loan.id}</td>
                <td>{bookLabel(books, loan.book_id)}</td>
                {members ? (
                  <td>
                    <Link to={`/members/${loan.member_id}`}>{memberLabel(members, loan.member_id)}</Link>
                  </td>
                ) : null}
                <td>{formatDateTime(loan.issued_at)}</td>
                <td>{formatDate(loan.due_date)}</td>
                {showReturnedAt ? <td>{formatDateTime(loan.returned_at)}</td> : null}
                <td>
                  <LoanStateBadge state={state} />
                </td>
                <td className="actions">
                  {state === 'returned' ? null : (
                    <button type="button" className="btn btn-sm" onClick={() => onReturn(loan)}>
                      Qaytarish<span className="sr-only">: {bookLabel(books, loan.book_id)}</span>
                    </button>
                  )}
                </td>
              </tr>
            )
          })}
        </tbody>
      </table>
    </div>
  )
}
