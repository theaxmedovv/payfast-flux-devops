import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useRef, useState } from 'react'
import type { FormEvent } from 'react'
import { booksApi } from '../../api/endpoints'
import type { Book, BookInput } from '../../api/types'
import { TextField } from '../../components/Fields'
import { Modal } from '../../components/Modal'
import { Alert } from '../../components/States'
import { useToast } from '../../components/toast-context'
import { splitFormError } from '../../lib/errors'
import { useFocusFirstInvalid } from '../../lib/useFocusFirstInvalid'
import { BOOK_FIELDS, EARLIEST_YEAR, toBookInput, validateBook } from './validation'
import type { BookField, BookValues } from './validation'

function initialValues(book: Book | null): BookValues {
  return {
    isbn: book?.isbn ?? '',
    title: book?.title ?? '',
    author: book?.author ?? '',
    published_year: book?.published_year == null ? '' : String(book.published_year),
    total_copies: book ? String(book.total_copies) : '1',
  }
}

interface BookFormDialogProps {
  /** null bo'lsa yangi kitob qo'shiladi. */
  book: Book | null
  onClose: () => void
}

export function BookFormDialog({ book, onClose }: BookFormDialogProps) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const form = useRef<HTMLFormElement>(null)
  const [values, setValues] = useState(() => initialValues(book))
  const [clientErrors, setClientErrors] = useState<Partial<Record<BookField, string>>>({})
  const [attempt, setAttempt] = useState(0)

  const save = useMutation({
    mutationFn: (input: BookInput) => (book ? booksApi.update(book.id, input) : booksApi.create(input)),
    onSuccess: (saved) => {
      toast.push('success', book ? `"${saved.title}" yangilandi` : `"${saved.title}" qo'shildi`)
      void queryClient.invalidateQueries()
      onClose()
    },
  })

  const server = splitFormError<BookField>(save.error, BOOK_FIELDS)
  const errorOf = (field: BookField) => clientErrors[field] ?? server.fields[field]

  useFocusFirstInvalid(form, attempt + (save.error ? 1000 : 0))

  const set = (field: BookField) => (value: string) => {
    setValues((current) => ({ ...current, [field]: value }))
    setClientErrors((current) => ({ ...current, [field]: undefined }))
    save.reset()
  }

  const submit = (event: FormEvent) => {
    event.preventDefault()

    const errors = validateBook(values)
    setClientErrors(errors)
    setAttempt((count) => count + 1)

    if (Object.keys(errors).length === 0) {
      save.mutate(toBookInput(values))
    }
  }

  return (
    <Modal title={book ? 'Kitobni tahrirlash' : "Kitob qo'shish"} onClose={onClose} locked={save.isPending}>
      <form ref={form} className="stack" onSubmit={submit} noValidate>
        <TextField
          label="ISBN"
          required
          value={values.isbn}
          onChange={set('isbn')}
          inputMode="numeric"
          autoComplete="off"
          placeholder="9780132350884"
          hint="10 yoki 13 ta raqam; chiziqcha va bo'shliqlar avtomatik olib tashlanadi."
          error={errorOf('isbn')}
        />
        <TextField label="Nom" required value={values.title} onChange={set('title')} maxLength={255} error={errorOf('title')} />
        <TextField label="Muallif" required value={values.author} onChange={set('author')} maxLength={255} error={errorOf('author')} />
        <div className="form-grid">
          <TextField
            label="Nashr yili"
            type="number"
            inputMode="numeric"
            value={values.published_year}
            onChange={set('published_year')}
            min={EARLIEST_YEAR}
            hint="Ixtiyoriy."
            error={errorOf('published_year')}
          />
          <TextField
            label="Jami nusxalar"
            required
            type="number"
            inputMode="numeric"
            value={values.total_copies}
            onChange={set('total_copies')}
            min={0}
            max={1000}
            error={errorOf('total_copies')}
          />
        </div>

        {server.general ? <Alert kind="error">{server.general}</Alert> : null}

        <div className="form-actions">
          <button type="button" className="btn" onClick={onClose} disabled={save.isPending}>
            Bekor qilish
          </button>
          <button type="submit" className="btn btn-primary" disabled={save.isPending}>
            {save.isPending ? 'Saqlanmoqda...' : 'Saqlash'}
          </button>
        </div>
      </form>
    </Modal>
  )
}
