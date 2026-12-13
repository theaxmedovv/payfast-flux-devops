import type { ReactNode } from 'react'
import { Alert } from './States'
import { Modal } from './Modal'

interface ConfirmDialogProps {
  title: string
  children: ReactNode
  confirmLabel: string
  /** Qaytarib bo'lmaydigan yoki xavfli amal: tasdiqlash tugmasi qizil. */
  danger?: boolean
  pending?: boolean
  error?: string | null
  onConfirm: () => void
  onCancel: () => void
}

export function ConfirmDialog({
  title,
  children,
  confirmLabel,
  danger = false,
  pending = false,
  error = null,
  onConfirm,
  onCancel,
}: ConfirmDialogProps) {
  return (
    <Modal title={title} onClose={onCancel} locked={pending}>
      <div className="stack">
        <div>{children}</div>
        {error ? <Alert kind="error">{error}</Alert> : null}
        <div className="form-actions">
          <button type="button" className="btn" onClick={onCancel} disabled={pending}>
            Bekor qilish
          </button>
          <button
            type="button"
            className={danger ? 'btn btn-danger' : 'btn btn-primary'}
            onClick={onConfirm}
            disabled={pending}
          >
            {pending ? 'Bajarilmoqda...' : confirmLabel}
          </button>
        </div>
      </div>
    </Modal>
  )
}
