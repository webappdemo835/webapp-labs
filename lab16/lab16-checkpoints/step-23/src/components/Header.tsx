import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { NavLink } from 'react-router'
import { postLogout } from '../api/queries.ts'
import { signOut } from '../api/session.ts'
import { useAuthSession } from '../features/auth/useAuthSession.ts'
import { useAuthState } from '../hooks/useAuthState.ts'
import { useUiStore } from '../stores/uiStore.ts'
import { LanguageSwitch } from './LanguageSwitch.tsx'
import { Button } from './ui/Button.tsx'

const link = 'rounded px-2 py-1 underline-offset-4 hover:underline aria-[current=page]:font-semibold aria-[current=page]:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600'

export function Header() {
  const { t } = useTranslation()
  const { user, can } = useAuthSession()
  const authState = useAuthState()
  const [logoutFailed, setLogoutFailed] = useState(false)
  const open = useUiStore((s) => s.sidebarOpen)
  const toggle = useUiStore((s) => s.toggleSidebar)
  return (
    <header className="border-b border-slate-300 bg-white">
      <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-3">
        <span className="text-xl font-semibold text-brand-700">{t('app.name')}</span>
        <button
          type="button"
          aria-expanded={open}
          aria-controls="main-nav"
          onClick={toggle}
          className="min-h-10 rounded-md border border-slate-500 px-3 md:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600"
        >
          {t('nav.menu')}
        </button>
        <nav
          id="main-nav"
          aria-label={t('nav.main')}
          className={`${open ? 'flex' : 'hidden'} w-full flex-col gap-2 md:flex md:w-auto md:flex-row md:items-center md:gap-4`}
        >
          <NavLink to="/tasks" end className={link}>
            {t('nav.tasks')}
          </NavLink>
          {can('create') ? (
            <NavLink to="/tasks/new" className={link}>
              {t('nav.newTask')}
            </NavLink>
          ) : null}
          {user.role === 'admin' ? (
            <NavLink to="/admin" className={link}>
              {t('nav.admin')}
            </NavLink>
          ) : null}
          <NavLink to="/about" className={link}>
            {t('nav.about')}
          </NavLink>
          <LanguageSwitch />
          <span className="text-sm text-slate-700">
            {user.name} ({user.role})
          </span>
          <Button
            variant="secondary"
            disabled={authState === 'ending'}
            onClick={() => {
              setLogoutFailed(false)
              void signOut(postLogout).then((ok) => setLogoutFailed(!ok))
            }}
          >
            {t('auth.logout')}
          </Button>
          {logoutFailed ? (
            <span role="alert" className="text-sm text-red-900">
              {t('auth.logoutFailed')}
            </span>
          ) : null}
        </nav>
      </div>
    </header>
  )
}
