import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { loansApi } from '../../api/endpoints'
import type { Book, Member } from '../../api/types'
import { Modal } from '../../components/Modal'
import { Alert } from '../../components/States'
import { useToast } from '../../components/toast-context'
import { splitFormError } from '../../lib/errors'
import { formatDate } from '../../lib/format'
import { BookPicker } from '../pickers/BookPicker'
import { MemberPicker } from '../pickers/MemberPicker'

type Field = 'book_id' | 'member_id'

interface IssueLoanDialogProps {
  /** A'zo sahifasidan ochilganda a'zo oldindan tanlangan bo'ladi. */
  initialMember?: Member | null
  onClose: () => void
}

export function IssueLoanDialog({ initialMember = null, onClose }: IssueLoanDialogProps) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [book, setBook] = useState<Book | null>(null)
  const [member, setMember] = useState<Member | null>(initialMember)
  const [missing, setMissing] = useState<Partial<Record<Field, string>>>({})

  const issue = useMutation({
    mutationFn: (input: { book_id: number; member_id: number }) => loansApi.issue(input),
    onSuccess: (loan) => {
      toast.push('success', `Kitob berildi. Qaytarish muddati: ${formatDate(loan.due_date)}`)
      void queryClient.invalidateQueries()
      onClose()
    },
    onError: () => {
      // NO_COPIES_AVAILABLE va shunga o'xshash holatlarda nusxalar soni eskirgan bo'ladi.
      void queryClient.invalidateQueries()
    },
  })

  const server = splitFormError<Field>(issue.error, ['book_id', 'member_id'])

  const submit = (event: FormEvent) => {
    event.preventDefault()

    const errors: Partial<Record<Field, string>> = {}

    if (!book) {
      errors.book_id = 'Kitobni tanlang'
    }

    if (!member) {
      errors.member_id = "A'zoni tanlang"
    }

    setMissing(errors)

    if (book && member) {
      issue.mutate({ book_id: book.id, member_id: member.id })
    }
  }

  return (
    <Modal title="Kitob berish" onClose={onClose} locked={issue.isPending} size="lg">
      <form className="stack" onSubmit={submit} noValidate>
        <BookPicker
          value={book}
          error={missing.book_id ?? server.fields.book_id}
          onChange={(next) => {
            setBook(next)
            setMissing((current) => ({ ...current, book_id: undefined }))
            issue.reset()
          }}
        />
        <MemberPicker
          value={member}
          allowBlocked={false}
          error={missing.member_id ?? server.fields.member_id}
          onChange={(next) => {
            setMember(next)
            setMissing((current) => ({ ...current, member_id: undefined }))
            issue.reset()
          }}
        />

        {server.general ? <Alert kind="error">{server.general}</Alert> : null}

        <div className="form-actions">
          <button type="button" className="btn" onClick={onClose} disabled={issue.isPending}>
            Bekor qilish
          </button>
          <button type="submit" className="btn btn-primary" disabled={issue.isPending}>
            {issue.isPending ? 'Berilmoqda...' : 'Kitob berish'}
          </button>
        </div>
      </form>
    </Modal>
  )
}
