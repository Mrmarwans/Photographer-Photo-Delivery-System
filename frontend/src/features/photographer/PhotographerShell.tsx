import { NavLink, Outlet } from 'react-router-dom'
import { authToken } from '@/lib/api'

/**
 * Prototype navigation: Dashboard, Customers, Projects, Google Drive.
 * Only screens that exist are listed; the rest are added in their own phases.
 */
const NAV_ITEMS = [
  { to: '/studio/customers', label: 'Customers' },
  { to: '/studio/projects', label: 'Projects' },
  { to: '/studio/galleries', label: 'Galleries' },
  { to: '/studio/settings/google-drive', label: 'Settings' },
]

export function PhotographerShell() {
  const signedIn = authToken.get() !== null

  return (
    <div className="flex min-h-screen flex-col md:flex-row bg-[var(--bg)] text-[var(--text)]">
      <aside className="flex w-full flex-none flex-row items-center gap-1 overflow-x-auto border-b border-[var(--line)] bg-[var(--surface)] p-3 md:w-60 md:flex-col md:items-stretch md:border-r md:border-b-0 md:px-4 md:py-6">
        <div className="hidden font-serif text-[22px] font-medium md:mx-3 md:mb-6 md:block">
          Studio
        </div>
        {signedIn &&
          NAV_ITEMS.map((item) => (
            <NavLink key={item.to} to={item.to} className="nav">
              {item.label}
            </NavLink>
          ))}
      </aside>
      <main className="min-w-0 flex-1 px-4 py-6 md:px-10 md:py-8">
        <div className="max-w-[960px]">
          <Outlet />
        </div>
      </main>
    </div>
  )
}
