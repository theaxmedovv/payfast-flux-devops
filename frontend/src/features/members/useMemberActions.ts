import { useMutation, useQueryClient } from '@tanstack/react-query'
import { membersApi } from '../../api/endpoints'
import type { Member } from '../../api/types'
import { useToast } from '../../components/toast-context'
import { describeError } from '../../lib/errors'

/** A'zoni bloklash/faollashtirish va o'chirish: ro'yxat va batafsil sahifada bir xil ishlaydi. */
export function useMemberActions(onDeleted?: () => void) {
  const queryClient = useQueryClient()
  const toast = useToast()

  const toggleBlock = useMutation({
    mutationFn: (member: Member) => membersApi.update(member.id, { status: member.status === 'active' ? 'blocked' : 'active' }),
    onSuccess: (member) => {
      toast.push('success', member.status === 'blocked' ? `${member.full_name} bloklandi` : `${member.full_name} faollashtirildi`)
      void queryClient.invalidateQueries()
    },
    onError: (error) => toast.push('error', describeError(error)),
  })

  const remove = useMutation({
    mutationFn: (member: Member) => membersApi.remove(member.id),
    onSuccess: (_data, member) => {
      toast.push('success', `${member.full_name} o'chirildi`)
      void queryClient.invalidateQueries()
      onDeleted?.()
    },
  })

  return { toggleBlock, remove }
}
