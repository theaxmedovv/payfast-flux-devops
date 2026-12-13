import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { booksApi } from '../../api/endpoints'
import type { Book } from '../../api/types'
import { useDebouncedValue } from '../../lib/hooks'
import { Picker } from './Picker'

interface BookPickerProps {
  value: Book | null
  onChange: (book: Book | null) => void
  error?: string
}

/** Kitobni nom, muallif yoki ISBN bo'yicha serverda qidiradi (GET /books?q=). */
export function BookPicker({ value, onChange, error }: BookPickerProps) {
  const [query, setQuery] = useState('')
  const term = useDebouncedValue(query.trim(), 250)

  const search = useQuery({
    queryKey: ['books', 'picker', term],
    queryFn: ({ signal }) => booksApi.list({ q: term || undefined, per_page: 8 }, signal),
    placeholderData: keepPreviousData,
  })

  const books = search.data?.data ?? []

  return (
    <Picker
      label="Kitob"
      placeholder="Nom, muallif yoki ISBN"
      query={query}
      onQueryChange={setQuery}
      loading={search.isFetching}
      error={search.error}
      fieldError={error}
      options={books.map((book) => ({
        id: book.id,
        primary: book.title,
        secondary: `${book.author}, ISBN ${book.isbn}, mavjud nusxa: ${book.available_copies}`,
        disabledReason: book.available_copies < 1 ? "Nusxa yo'q" : undefined,
      }))}
      selected={value ? { id: value.id, primary: value.title, secondary: `${value.author}, ISBN ${value.isbn}` } : null}
      onSelect={(id) => onChange(books.find((book) => book.id === id) ?? null)}
      onClear={() => onChange(null)}
    />
  )
}
