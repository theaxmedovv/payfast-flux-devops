import { useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from './useAuth'

/** Token yo'q (yoki 401 bilan bekor qilingan) bo'lsa login sahifasiga yo'naltiradi va keshni tozalaydi. */
export function RequireAuth() {
  const { isAuthenticated } = useAuth()
  const location = useLocation()
  const queryClient = useQueryClient()

  useEffect(() => {
    if (!isAuthenticated) {
      queryClient.clear()
    }
  }, [isAuthenticated, queryClient])

  if (!isAuthenticated) {
    return <Navigate to="/login" replace state={{ from: `${location.pathname}${location.search}` }} />
  }

  return <Outlet />
}
