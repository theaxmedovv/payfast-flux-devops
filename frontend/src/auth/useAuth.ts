import { useQueryClient } from '@tanstack/react-query'
import { useCallback, useSyncExternalStore } from 'react'
import { tokenStore } from './token-store'

export function useAuth() {
  const snapshot = useSyncExternalStore(tokenStore.subscribe, tokenStore.getSnapshot)
  const queryClient = useQueryClient()

  const login = useCallback((token: string, remember: boolean) => {
    tokenStore.set(token, remember)
  }, [])

  const logout = useCallback(() => {
    tokenStore.clear()
    queryClient.clear()
  }, [queryClient])

  return {
    token: snapshot.token,
    isAuthenticated: snapshot.token !== null,
    sessionExpired: snapshot.expired,
    login,
    logout,
  }
}
