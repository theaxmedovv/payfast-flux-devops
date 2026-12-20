import type { Fine } from '../../api/types'
import { ConfirmDialog } from '../../components/ConfirmDialog'
import { describeError } from '../../lib/errors'
import { formatMoney } from '../../lib/format'
import { usePayFine } from './usePayFine'

export function PayFineDialog({ fine, onClose }: { fine: Fine; onClose: () => void }) {
  const pay = usePayFine(onClose)

  return (
    <ConfirmDialog
      title="Jarimani to'lash"
      confirmLabel="To'langan deb belgilash"
      pending={pay.isPending}
      error={pay.error ? describeError(pay.error) : null}
      onConfirm={() => pay.mutate(fine.id)}
      onCancel={onClose}
    >
      <p>
        {fine.id}-jarima: {fine.days_overdue} kun kechikish, jami <strong>{formatMoney(fine.amount)}</strong>. To'langan deb belgilangach, bu
        amalni qaytarib bo'lmaydi.
      </p>
    </ConfirmDialog>
  )
}
