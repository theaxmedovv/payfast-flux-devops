import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import type { FormEvent } from 'react'
import { Navigate, useLocation, useNavigate } from 'react-router-dom'
import { ApiError } from '../api/client'
import { verifyToken } from '../api/endpoints'
import { Alert } from '../components/States'
import { FieldShell } from '../components/Fields'
import { describeError } from '../lib/errors'
import { usePageTitle } from '../lib/hooks'
import { useAuth } from './useAuth'

function destination(state: unknown): string {
  const from = (state as { from?: unknown } | null)?.from

  return typeof from === 'string' && from.startsWith('/') && !from.startsWith('//') && !from.startsWith('/login') ? from : '/'
}

export function LoginPage() {
  usePageTitle('Kirish')

  const { isAuthenticated, sessionExpired, login } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const [token, setToken] = useState('')
  const [remember, setRemember] = useState(false)
  const [reveal, setReveal] = useState(false)

  const check = useMutation({
    mutationFn: (value: string) => verifyToken(value),
    onSuccess: (_data, value) => {
      login(value, remember)
      navigate(destination(location.state), { replace: true })
    },
  })

  if (isAuthenticated) {
    return <Navigate to={destination(location.state)} replace />
  }

  const submit = (event: FormEvent) => {
    event.preventDefault()

    const value = token.trim()

    if (value !== '' && !check.isPending) {
      check.mutate(value)
    }
  }

  const rejected = check.error instanceof ApiError && check.error.status === 401

  return (
    <main className="login">
      <form className="card login-card" onSubmit={submit} noValidate>
        <div className="login-brand">
          <img src="/favicon.svg" alt="" width="40" height="40" />
          <div>
            <h1>Flux Kutubxona</h1>
            <p className="muted">Boshqaruv paneli</p>
          </div>
        </div>

        {sessionExpired && !check.error ? (
          <Alert kind="info">Sessiya tugadi: token qabul qilinmadi. Qaytadan kiriting.</Alert>
        ) : null}

        <FieldShell
          label="API token"
          required
          hint="Token serverning .env faylidagi API_TOKEN qiymati."
          error={rejected ? "Token noto'g'ri. Uni serverdagi API_TOKEN bilan solishtiring." : undefined}
        >
          {(aria) => (
            <div className="input-row">
              <input
                {...aria}
                type={reveal ? 'text' : 'password'}
                value={token}
                onChange={(event) => setToken(event.target.value)}
                autoComplete="off"
                autoCapitalize="off"
                spellCheck={false}
                autoFocus
              />
              <button type="button" className="btn" onClick={() => setReveal((current) => !current)} aria-pressed={reveal}>
                {reveal ? 'Yashirish' : "Ko'rsatish"}
              </button>
            </div>
          )}
        </FieldShell>

        <label className="check">
          <input type="checkbox" checked={remember} onChange={(event) => setRemember(event.target.checked)} />
          <span>
            Shu qurilmada eslab qolish
            <span className="hint block">Belgilanmasa token faqat shu tab ochiq turguncha saqlanadi.</span>
          </span>
        </label>

        {check.error && !rejected ? <Alert kind="error">{describeError(check.error)}</Alert> : null}

        <button type="submit" className="btn btn-primary btn-block" disabled={token.trim() === '' || check.isPending}>
          {check.isPending ? 'Tekshirilmoqda...' : 'Kirish'}
        </button>
      </form>
    </main>
  )
}
