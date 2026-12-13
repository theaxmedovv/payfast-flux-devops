import { useQueries, useQuery } from '@tanstack/react-query'
import type { UseQueryResult } from '@tanstack/react-query'
import { useMemo } from 'react'
import { booksApi, membersApi } from '../api/endpoints'
import type { Book, Member, Paginated } from '../api/types'

// Berilma faqat book_id va member_id qaytaradi. Nomlarni ko'rsatish uchun bitta katta ro'yxat
// (100 ta) olinadi; unda topilmagan ID'lar uchun alohida so'rov ketadi, lekin ko'pi bilan 10 ta:
// API cheklovi daqiqasiga 60 so'rov, shuning uchun qolganlari "Kitob #ID" ko'rinishida qoladi.
const LIST_SIZE = 100
const MAX_FALLBACKS = 10
const STALE = 60_000

function toMap<T extends { id: number }>(results: UseQueryResult<T>[]): Map<number, T> {
  return new Map(results.flatMap((result) => (result.data ? [[result.data.id, result.data] as [number, T]] : [])))
}

function createLookup<T extends { id: number }>(
  root: 'books' | 'members',
  list: (signal?: AbortSignal) => Promise<Paginated<T>>,
  get: (id: number, signal?: AbortSignal) => Promise<T>,
) {
  return function useLookup(ids: readonly number[]): ReadonlyMap<number, T> {
    const page = useQuery({ queryKey: [root, 'lookup'], queryFn: ({ signal }) => list(signal), staleTime: STALE })

    const known = useMemo(() => new Map((page.data?.data ?? []).map((item) => [item.id, item] as [number, T])), [page.data])

    const wanted = [...new Set(ids)].sort((a, b) => a - b).join(',')

    const missing = useMemo(
      () =>
        page.isSuccess
          ? wanted
              .split(',')
              .filter(Boolean)
              .map(Number)
              .filter((id) => !known.has(id))
              .slice(0, MAX_FALLBACKS)
          : [],
      [page.isSuccess, wanted, known],
    )

    const extra = useQueries({
      queries: missing.map((id) => ({
        queryKey: [root, 'detail', id],
        queryFn: ({ signal }: { signal: AbortSignal }) => get(id, signal),
        staleTime: STALE,
        retry: false,
      })),
      combine: toMap<T>,
    })

    return useMemo(() => new Map<number, T>([...known, ...extra]), [known, extra])
  }
}

export const useBookLookup = createLookup<Book>(
  'books',
  (signal) => booksApi.list({ per_page: LIST_SIZE }, signal),
  (id, signal) => booksApi.get(id, signal),
)

export const useMemberLookup = createLookup<Member>(
  'members',
  (signal) => membersApi.list({ per_page: LIST_SIZE }, signal),
  (id, signal) => membersApi.get(id, signal),
)

export const bookLabel = (books: ReadonlyMap<number, Book>, id: number): string => books.get(id)?.title ?? `Kitob #${id}`

export const memberLabel = (members: ReadonlyMap<number, Member>, id: number): string =>
  members.get(id)?.full_name ?? `A'zo #${id}`
