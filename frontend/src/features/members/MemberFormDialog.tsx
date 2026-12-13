import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useRef, useState } from 'react'
import type { FormEvent } from 'react'
import { membersApi } from '../../api/endpoints'
import type { Member, MemberInput } from '../../api/types'
import { SelectField, TextField } from '../../components/Fields'
import { Modal } from '../../components/Modal'
import { Alert } from '../../components/States'
import { useToast } from '../../components/toast-context'
import { splitFormError } from '../../lib/errors'
import { useFocusFirstInvalid } from '../../lib/useFocusFirstInvalid'
import { initialMemberValues, MEMBER_FIELDS, toMemberInput, validateMember } from './validation'
import type { MemberField, MemberValues } from './validation'

interface MemberFormDialogProps {
  /** null bo'lsa yangi a'zo qo'shiladi. */
  member: Member | null
  onClose: () => void
}

export function MemberFormDialog({ member, onClose }: MemberFormDialogProps) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const form = useRef<HTMLFormElement>(null)
  const [values, setValues] = useState<MemberValues>(() => initialMemberValues(member))
  const [clientErrors, setClientErrors] = useState<Partial<Record<MemberField, string>>>({})
  const [attempt, setAttempt] = useState(0)

  const save = useMutation({
    mutationFn: (input: MemberInput) => (member ? membersApi.update(member.id, input) : membersApi.create(input)),
    onSuccess: (saved) => {
      toast.push('success', member ? `${saved.full_name} yangilandi` : `${saved.full_name} qo'shildi`)
      void queryClient.invalidateQueries()
      onClose()
    },
  })

  const server = splitFormError<MemberField>(save.error, MEMBER_FIELDS)
  const errorOf = (field: MemberField) => clientErrors[field] ?? server.fields[field]

  useFocusFirstInvalid(form, attempt + (save.error ? 1000 : 0))

  const set = <K extends MemberField>(field: K) => (value: MemberValues[K]) => {
    setValues((current) => ({ ...current, [field]: value }))
    setClientErrors((current) => ({ ...current, [field]: undefined }))
    save.reset()
  }

  const submit = (event: FormEvent) => {
    event.preventDefault()

    const errors = validateMember(values)
    setClientErrors(errors)
    setAttempt((count) => count + 1)

    if (Object.keys(errors).length === 0) {
      save.mutate(toMemberInput(values))
    }
  }

  return (
    <Modal title={member ? "A'zoni tahrirlash" : "A'zo qo'shish"} onClose={onClose} locked={save.isPending}>
      <form ref={form} className="stack" onSubmit={submit} noValidate>
        <TextField
          label="F.I.Sh."
          required
          value={values.full_name}
          onChange={set('full_name')}
          maxLength={150}
          autoComplete="off"
          error={errorOf('full_name')}
        />
        <TextField
          label="Email"
          required
          type="email"
          value={values.email}
          onChange={set('email')}
          autoComplete="off"
          hint="Katta-kichik harfga e'tibor berilmaydi; takrorlanmas bo'lishi kerak."
          error={errorOf('email')}
        />
        <TextField
          label="Telefon"
          type="tel"
          value={values.phone}
          onChange={set('phone')}
          placeholder="+998901234567"
          autoComplete="off"
          hint="Ixtiyoriy. Format: +998 va 9 ta raqam."
          error={errorOf('phone')}
        />
        <SelectField
          label="Holat"
          value={values.status}
          onChange={(value) => set('status')(value === 'blocked' ? 'blocked' : 'active')}
          options={[
            { value: 'active', label: 'Faol' },
            { value: 'blocked', label: "Bloklangan (kitob berilmaydi)" },
          ]}
          error={errorOf('status')}
        />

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
