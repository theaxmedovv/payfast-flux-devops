import { useMutation, useQueryClient } from '@tanstack/react-query'
import { finesApi } from '../../api/endpoints'
import { useToast } from '../../components/toast-context'
import { formatMoney } from '../../lib/format'

/** Jarimani to'langan deb belgilash. ALREADY_PAID bo'lsa ham ro'yxat yangilanadi (boshqa oynada to'langan bo'lishi mumkin). */
export function usePayFine(onPaid?: () => void) {
  const queryClient = useQueryClient()
  const toast = useToast()

  return useMutation({
    mutationFn: (fineId: number) => finesApi.pay(fineId),
    onSuccess: (fine) => {
      toast.push('success', `Jarima to'langan deb belgilandi: ${formatMoney(fine.amount)}`)
      void queryClient.invalidateQueries()
      onPaid?.()
    },
    onError: () => {
      void queryClient.invalidateQueries()
    },
  })
}
