import { useEffect } from 'react'
import type { RefObject } from 'react'

/** `trigger` o'zgarganda (masalan, yuborishga urinish soni yoki server xatosi) birinchi xato maydonga fokus beradi. */
export function useFocusFirstInvalid(form: RefObject<HTMLFormElement | null>, trigger: unknown): void {
  useEffect(() => {
    if (!trigger) {
      return
    }

    form.current?.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()
  }, [form, trigger])
}
