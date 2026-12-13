import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { loansApi } from '../../api/endpoints'
import type { Loan, ReturnResult } from '../../api/types'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { Modal } from '../../components/Modal'
import { Alert } from '../../components/States'
import { describeError } from '../../lib/errors'
import { formatDate, formatMoney } from '../../lib/format'
import { usePayFine } from '../fines/usePayFine'

interface ReturnLoanDialogsProps {
  loan: Loan
  bookTitle: string
  memberName: string
  onClose: () => void
}

/**
 * Qaytarish ikki bosqichli: avval tasdiqlash (qaytarilgan berilmani bekor qilib bo'lmaydi),
 * keyin natija oynasi: kechikish bo'lsa jarima summasi va uni to'lash tugmasi.
 */
export function ReturnLoanDialogs({ loan, bookTitle, memberName, onClose }: ReturnLoanDialogsProps) {
  const queryClient = useQueryClient()
  const [result, setResult] = useState<ReturnResult | null>(null)

  const giveBack = useMutation({
    mutationFn: () => loansApi.return(loan.id),
    onSuccess: (data) => {
      setResult(data)
      void queryClient.invalidateQueries()
    },
    onError: () => {
      // ALREADY_RETURNED va shunga o'xshash holatlarda jadval eskirgan bo'ladi.
      void queryClient.invalidateQueries()
    },
  })

  if (result) {
    return <ReturnResultDialog result={result} bookTitle={bookTitle} memberName={memberName} onClose={onClose} />
  }

  return (
    <ConfirmDialog
      title="Kitobni qaytarish"
      confirmLabel="Qaytarish"
      pending={giveBack.isPending}
      error={giveBack.error ? describeError(giveBack.error) : null}
      onConfirm={() => giveBack.mutate()}
      onCancel={onClose}
    >
      <p>
        <strong>{bookTitle}</strong> kitobi {memberName} nomidan qaytarilgan deb belgilanadi. Qaytarish muddati: {formatDate(loan.due_date)}.
        Kechikkan bo'lsa jarima avtomatik hisoblanadi.
      </p>
    </ConfirmDialog>
  )
}

interface ReturnResultDialogProps {
  result: ReturnResult
  bookTitle: string
  memberName: string
  onClose: () => void
}

function ReturnResultDialog({ result, bookTitle, memberName, onClose }: ReturnResultDialogProps) {
  const [paid, setPaid] = useState(false)
  const pay = usePayFine(() => setPaid(true))
  const { fine } = result

  return (
    <Modal title="Kitob qaytarildi" onClose={onClose} locked={pay.isPending}>
      <div className="stack">
        <Alert kind="success">
          <strong>{bookTitle}</strong> kitobi {memberName} nomidan qabul qilindi.
        </Alert>

        {fine ? (
          <section className="card-flat" aria-label="Jarima">
            <h3>Jarima hisoblandi</h3>
            <dl className="facts">
              <div>
                <dt>Kechikish</dt>
                <dd>{fine.days_overdue} kun</dd>
              </div>
              <div>
                <dt>Kuniga</dt>
                <dd>{formatMoney(fine.rate_per_day)}</dd>
              </div>
              <div>
                <dt>Jami</dt>
                <dd>
                  <strong>{formatMoney(fine.amount)}</strong>
                </dd>
              </div>
            </dl>
            {paid ? (
              <Alert kind="success">Jarima to'langan deb belgilandi.</Alert>
            ) : (
              <>
                {pay.error ? <Alert kind="error">{describeError(pay.error)}</Alert> : null}
                <button type="button" className="btn btn-primary" disabled={pay.isPending} onClick={() => pay.mutate(fine.id)}>
                  {pay.isPending ? 'Belgilanmoqda...' : "Jarimani to'langan deb belgilash"}
                </button>
              </>
            )}
          </section>
        ) : (
          <p className="muted">Kechikish yo'q, jarima hisoblanmadi.</p>
        )}

        <div className="form-actions">
          <button type="button" className="btn" onClick={onClose} disabled={pay.isPending}>
            Yopish
          </button>
        </div>
      </div>
    </Modal>
  )
}
