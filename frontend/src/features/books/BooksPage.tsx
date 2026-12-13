import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { booksApi } from '../../api/endpoints'
import type { Book } from '../../api/types'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Icon } from '../../components/Icon'
import { Pagination } from '../../components/Pagination'
import { EmptyState, ErrorState, Loading } from '../../components/States'
import { useToast } from '../../components/toast-context'
import { describeError } from '../../lib/errors'
import { useDebouncedValue, usePageParam, usePageTitle } from '../../lib/hooks'
import { BookFormDialog } from './BookFormDialog'

const PAGE_SIZE = 20

export function BooksPage() {
  usePageTitle('Kitoblar')

  const queryClient = useQueryClient()
  const toast = useToast()
  const [params, setParams] = useSearchParams()
  const [page, setPage] = usePageParam()
  const [editing, setEditing] = useState<Book | 'new' | null>(null)
  const [deleting, setDeleting] = useState<Book | null>(null)

  const q = params.get('q') ?? ''
  const term = useDebouncedValue(q.trim(), 300)

  const books = useQuery({
    queryKey: ['books', 'list', { q: term, page }],
    queryFn: ({ signal }) => booksApi.list({ q: term || undefined, page, per_page: PAGE_SIZE }, signal),
    placeholderData: keepPreviousData,
  })

  const remove = useMutation({
    mutationFn: (book: Book) => booksApi.remove(book.id),
    onSuccess: (_data, book) => {
      toast.push('success', `"${book.title}" o'chirildi`)
      setDeleting(null)
      void queryClient.invalidateQueries()
    },
  })

  const onSearch = (value: string) => {
    setParams(
      (current) => {
        const next = new URLSearchParams(current)

        if (value === '') {
          next.delete('q')
        } else {
          next.set('q', value)
        }

        next.delete('page')

        return next
      },
      { replace: true },
    )
  }

  const rows = books.data?.data ?? []

  return (
    <>
      <div className="page-head">
        <h1>Kitoblar</h1>
        <button type="button" className="btn btn-primary" onClick={() => setEditing('new')}>
          <Icon name="plus" size={16} />
          Kitob qo'shish
        </button>
      </div>

      <div className="toolbar">
        <div className="search">
          <Icon name="search" />
          <label htmlFor="book-search" className="sr-only">
            Kitoblarni qidirish
          </label>
          <input
            id="book-search"
            type="search"
            value={q}
            onChange={(event) => onSearch(event.target.value)}
            placeholder="Nom, muallif yoki ISBN bo'yicha qidirish"
            autoComplete="off"
          />
        </div>
      </div>

      {books.isPending ? (
        <Loading />
      ) : books.isError && !books.data ? (
        <ErrorState error={books.error} onRetry={() => void books.refetch()} />
      ) : rows.length === 0 ? (
        <EmptyState title={term ? 'Hech narsa topilmadi' : "Hozircha kitob yo'q"}>
          {term ? "Qidiruv so'zini o'zgartirib ko'ring." : "Birinchi kitobni \"Kitob qo'shish\" tugmasi bilan kiriting."}
        </EmptyState>
      ) : (
        <>
          <div className="table-wrap" aria-busy={books.isFetching}>
            <table>
              <caption className="sr-only">Kitoblar ro'yxati</caption>
              <thead>
                <tr>
                  <th scope="col">ID</th>
                  <th scope="col">Nom</th>
                  <th scope="col">Muallif</th>
                  <th scope="col">ISBN</th>
                  <th scope="col">Yil</th>
                  <th scope="col" title="Mavjud / jami nusxalar">
                    Nusxalar
                  </th>
                  <th scope="col">
                    <span className="sr-only">Amallar</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {rows.map((book) => (
                  <tr key={book.id}>
                    <td className="num">{book.id}</td>
                    <td>{book.title}</td>
                    <td>{book.author}</td>
                    <td className="mono">{book.isbn}</td>
                    <td>{book.published_year ?? ''}</td>
                    <td>
                      <span className={book.available_copies === 0 ? 'text-bad' : undefined}>
                        {book.available_copies} / {book.total_copies}
                      </span>
                    </td>
                    <td className="actions">
                      <button type="button" className="btn btn-sm" onClick={() => setEditing(book)}>
                        Tahrirlash<span className="sr-only">: {book.title}</span>
                      </button>
                      <button
                        type="button"
                        className="btn btn-sm btn-danger-outline"
                        onClick={() => {
                          remove.reset()
                          setDeleting(book)
                        }}
                      >
                        O'chirish<span className="sr-only">: {book.title}</span>
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {books.data ? <Pagination meta={books.data.meta} onPageChange={setPage} /> : null}
        </>
      )}

      {editing ? <BookFormDialog book={editing === 'new' ? null : editing} onClose={() => setEditing(null)} /> : null}

      {deleting ? (
        <ConfirmDialog
          title="Kitobni o'chirish"
          confirmLabel="O'chirish"
          danger
          pending={remove.isPending}
          error={remove.error ? describeError(remove.error) : null}
          onConfirm={() => remove.mutate(deleting)}
          onCancel={() => setDeleting(null)}
        >
          <p>
            <strong>{deleting.title}</strong> ({deleting.author}) kitobi o'chiriladi. Berilmalar tarixi bor kitobni o'chirib bo'lmaydi.
          </p>
        </ConfirmDialog>
      ) : null}
    </>
  )
}
