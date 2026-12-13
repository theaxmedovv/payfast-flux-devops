import { useEffect, useId, useRef } from 'react'
import type { ReactNode } from 'react'
import { Icon } from './Icon'

interface ModalProps {
  title: string
  onClose: () => void
  children: ReactNode
  /** true bo'lsa Esc va tashqariga bosish oynani yopmaydi (so'rov ketayotganda). */
  locked?: boolean
  size?: 'md' | 'lg'
}

/**
 * Native <dialog> + showModal(): fokus tuzog'i, Esc va orqa fonni inert qilish brauzerning o'zidan.
 * Faqat ochiq paytda render qilinadi, shuning uchun forma holati har ochilganda yangidan boshlanadi.
 */
export function Modal({ title, onClose, children, locked = false, size = 'md' }: ModalProps) {
  const ref = useRef<HTMLDialogElement>(null)
  const titleId = useId()

  useEffect(() => {
    const dialog = ref.current

    if (!dialog) {
      return
    }

    if (!dialog.open) {
      dialog.showModal()
    }

    return () => {
      if (dialog.open) {
        dialog.close()
      }
    }
  }, [])

  return (
    <dialog
      ref={ref}
      className={`modal modal-${size}`}
      aria-labelledby={titleId}
      onCancel={(event) => {
        event.preventDefault()

        if (!locked) {
          onClose()
        }
      }}
      onClick={(event) => {
        if (event.target === ref.current && !locked) {
          onClose()
        }
      }}
    >
      <div className="modal-panel">
        <header className="modal-head">
          <h2 id={titleId}>{title}</h2>
          <button type="button" className="icon-btn" onClick={onClose} disabled={locked} aria-label="Yopish">
            <Icon name="x" />
          </button>
        </header>
        <div className="modal-body">{children}</div>
      </div>
    </dialog>
  )
}
