import type { BookInput } from '../../api/types'

export interface BookValues {
  isbn: string
  title: string
  author: string
  published_year: string
  total_copies: string
}

export type BookField = keyof BookValues

export const BOOK_FIELDS: readonly BookField[] = ['isbn', 'title', 'author', 'published_year', 'total_copies']

export const EARLIEST_YEAR = 1450

/** Server bilan bir xil qoida: chiziqcha va bo'shliqlar olib tashlanadi (978-0-13-235088-4). */
export function normalizeIsbn(value: string): string {
  return value.replace(/[\s-]+/g, '')
}

/** Qoidalar StoreBookRequest bilan bir xil; yakuniy hakam baribir server. */
export function validateBook(values: BookValues, currentYear: number = new Date().getFullYear()): Partial<Record<BookField, string>> {
  const errors: Partial<Record<BookField, string>> = {}
  const isbn = normalizeIsbn(values.isbn)

  if (isbn === '') {
    errors.isbn = 'ISBN majburiy'
  } else if (!/^(\d{10}|\d{13})$/.test(isbn)) {
    errors.isbn = "ISBN 10 yoki 13 ta raqamdan iborat bo'lishi kerak"
  }

  for (const field of ['title', 'author'] as const) {
    const label = field === 'title' ? 'Nom' : 'Muallif'
    const value = values[field].trim()

    if (value === '') {
      errors[field] = `${label} majburiy`
    } else if (value.length > 255) {
      errors[field] = `${label} 255 belgidan oshmasligi kerak`
    }
  }

  if (values.published_year.trim() !== '') {
    const year = Number(values.published_year)

    if (!Number.isInteger(year) || year < EARLIEST_YEAR || year > currentYear) {
      errors.published_year = `Yil ${EARLIEST_YEAR} va ${currentYear} oralig'ida bo'lishi kerak`
    }
  }

  const copies = Number(values.total_copies)

  if (values.total_copies.trim() === '' || !Number.isInteger(copies) || copies < 0 || copies > 1000) {
    errors.total_copies = "Nusxalar soni 0 dan 1000 gacha butun son bo'lishi kerak"
  }

  return errors
}

export function toBookInput(values: BookValues): BookInput {
  return {
    isbn: normalizeIsbn(values.isbn),
    title: values.title.trim(),
    author: values.author.trim(),
    published_year: values.published_year.trim() === '' ? null : Number(values.published_year),
    total_copies: Number(values.total_copies),
  }
}
