import { Link, Route, Routes } from 'react-router-dom'
import { LoginPage } from './auth/LoginPage'
import { RequireAuth } from './auth/RequireAuth'
import { Layout } from './components/Layout'
import { EmptyState } from './components/States'
import { BooksPage } from './features/books/BooksPage'
import { DashboardPage } from './features/dashboard/DashboardPage'
import { FinesPage } from './features/fines/FinesPage'
import { LoansPage } from './features/loans/LoansPage'
import { MemberDetailPage } from './features/members/MemberDetailPage'
import { MembersPage } from './features/members/MembersPage'
import { usePageTitle } from './lib/hooks'

function NotFoundPage() {
  usePageTitle('Sahifa topilmadi')

  return (
    <EmptyState title="Sahifa topilmadi">
      <Link to="/">Bosh sahifaga qaytish</Link>
    </EmptyState>
  )
}

export function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route element={<RequireAuth />}>
        <Route element={<Layout />}>
          <Route index element={<DashboardPage />} />
          <Route path="books" element={<BooksPage />} />
          <Route path="members" element={<MembersPage />} />
          <Route path="members/:id" element={<MemberDetailPage />} />
          <Route path="loans" element={<LoansPage />} />
          <Route path="fines" element={<FinesPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Route>
    </Routes>
  )
}
