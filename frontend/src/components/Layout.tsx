import { useQuery } from '@tanstack/react-query'
import { useEffect, useRef } from 'react'
import { Link, NavLink, Outlet, useLocation } from 'react-router-dom'
import { fetchHealth } from '../api/endpoints'
import { useAuth } from '../auth/useAuth'
import { Icon } from './Icon'
import type { IconName } from './Icon'

const NAV: { to: string; label: string; icon: IconName; end?: boolean }[] = [
  { to: '/', label: 'Bosh sahifa', icon: 'home', end: true },
  { to: '/books', label: 'Kitoblar', icon: 'book' },
  { to: '/members', label: "A'zolar", icon: 'users' },
  { to: '/loans', label: 'Berilmalar', icon: 'repeat' },
  { to: '/fines', label: 'Jarimalar', icon: 'banknote' },
]

function HealthBadge() {
  const health = useQuery({
    queryKey: ['health'],
    queryFn: ({ signal }) => fetchHealth(signal),
    refetchInterval: 30_000,
    staleTime: 15_000,
    retry: false,
  })

  let tone = 'neutral'
  let text = 'API tekshirilmoqda'

  if (health.isError) {
    tone = 'bad'
    text = 'API javob bermayapti'
  } else if (health.data) {
    const ok = health.data.status === 'ok'
    tone = ok ? 'ok' : 'warn'
    text = ok ? 'API ishlayapti' : 'API qisman ishlayapti'
  }

  return (
    <span className={`badge badge-${tone}`} role="status">
      <Icon name="activity" size={14} />
      {text}
    </span>
  )
}

export function Layout() {
  const { logout } = useAuth()
  const { pathname } = useLocation()
  const mainRef = useRef<HTMLElement>(null)
  const navListRef = useRef<HTMLUListElement>(null)

  // Sahifa almashganda fokus asosiy qismga o'tadi: ekran o'qigichlar yangi sahifani e'lon qiladi.
  useEffect(() => {
    mainRef.current?.focus({ preventScroll: true })

    // Tor ekranda menyu o'zi aylantiriladi (sahifa emas): faol bo'lim ko'rinib turishi kerak.
    const list = navListRef.current
    const active = list?.querySelector<HTMLElement>('a[aria-current="page"]')

    if (list && active) {
      list.scrollLeft = active.offsetLeft - (list.clientWidth - active.offsetWidth) / 2
    }
  }, [pathname])

  return (
    <>
      <a className="skip-link" href="#main">
        Asosiy mazmunga o'tish
      </a>
      <header className="app-header">
        <div className="container header-row">
          <Link to="/" className="brand">
            <img src="/favicon.svg" alt="" width="28" height="28" />
            <span>Flux Kutubxona</span>
          </Link>
          <nav aria-label="Asosiy" className="main-nav">
            <ul ref={navListRef}>
              {NAV.map((item) => (
                <li key={item.to}>
                  <NavLink to={item.to} end={item.end}>
                    <Icon name={item.icon} />
                    {item.label}
                  </NavLink>
                </li>
              ))}
            </ul>
          </nav>
          <div className="header-tools">
            <HealthBadge />
            <button type="button" className="btn btn-sm" onClick={logout}>
              <Icon name="logout" size={16} />
              Chiqish
            </button>
          </div>
        </div>
      </header>
      <main id="main" ref={mainRef} tabIndex={-1} className="container main">
        <Outlet />
      </main>
    </>
  )
}
