import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { MemoryRouter } from 'react-router-dom'
import { App } from '../App'
import { tokenStore } from '../auth/token-store'
import { ToastProvider } from '../components/ToastProvider'

/** Butun ilova, MemoryRouter ichida. authenticated=true bo'lsa token oldindan o'rnatiladi. */
export function renderApp(route = '/', { authenticated = true }: { authenticated?: boolean } = {}) {
  if (authenticated) {
    tokenStore.set('test-token', false)
  }

  const client = new QueryClient({
    defaultOptions: {
      queries: { retry: false, staleTime: 0, refetchOnWindowFocus: false },
      mutations: { retry: false },
    },
  })

  const user = userEvent.setup()

  const view = render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[route]}>
        <ToastProvider>
          <App />
        </ToastProvider>
      </MemoryRouter>
    </QueryClientProvider>,
  )

  return { user, client, ...view }
}
