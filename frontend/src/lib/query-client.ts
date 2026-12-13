import { QueryClient } from '@tanstack/react-query'
import { ApiError, NetworkError } from '../api/client'

/**
 * API cheklovi daqiqasiga 60 ta so'rov (API_RATE_LIMIT), shuning uchun keraksiz qayta so'rovlar yo'q:
 * oyna fokusida qayta yuklash o'chirilgan, kesh 30 soniya yangi hisoblanadi, 4xx va 429 qayta urinilmaydi.
 */
export function createQueryClient(): QueryClient {
  return new QueryClient({
    defaultOptions: {
      queries: {
        staleTime: 30_000,
        refetchOnWindowFocus: false,
        retry: (failureCount, error) => {
          const transient = error instanceof NetworkError || (error instanceof ApiError && (error.status === 502 || error.status === 504))

          return transient && failureCount < 2
        },
      },
      mutations: { retry: false },
    },
  })
}
