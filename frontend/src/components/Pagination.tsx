import type { PageMeta } from '../api/types'
import { formatNumber } from '../lib/format'
import { pageWindow } from '../lib/pagination'

interface PaginationProps {
  meta: PageMeta
  onPageChange: (page: number) => void
  /** Bir sahifada ikkita sahifalash bo'lsa, nav belgisini farqlash uchun. */
  label?: string
}

export function Pagination({ meta, onPageChange, label = 'Sahifalar' }: PaginationProps) {
  if (meta.total === 0) {
    return null
  }

  const { current_page: current, last_page: last } = meta

  return (
    <div className="pagination">
      <p className="muted" aria-live="polite">
        {formatNumber(meta.from ?? 0)}-{formatNumber(meta.to ?? 0)} / {formatNumber(meta.total)}
      </p>
      {last > 1 ? (
        <nav aria-label={label}>
          <ul>
            <li>
              <button type="button" className="btn btn-sm" disabled={current <= 1} onClick={() => onPageChange(current - 1)}>
                Oldingi
              </button>
            </li>
            {pageWindow(current, last).map((page, index) =>
              page === 'gap' ? (
                <li key={`gap-${index}`} className="gap" aria-hidden="true">
                  ...
                </li>
              ) : (
                <li key={page}>
                  <button
                    type="button"
                    className={page === current ? 'btn btn-sm btn-primary' : 'btn btn-sm'}
                    aria-current={page === current ? 'page' : undefined}
                    aria-label={`${page}-sahifa`}
                    onClick={() => onPageChange(page)}
                  >
                    {page}
                  </button>
                </li>
              ),
            )}
            <li>
              <button type="button" className="btn btn-sm" disabled={current >= last} onClick={() => onPageChange(current + 1)}>
                Keyingi
              </button>
            </li>
          </ul>
        </nav>
      ) : null}
    </div>
  )
}
