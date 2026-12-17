import { Outlet } from 'react-router-dom'

export function PhotographerShell() {
  return (
    <div className="flex min-h-screen flex-col md:flex-row bg-[var(--bg)] text-[var(--text)]">
      <aside className="flex w-full flex-none flex-row items-center gap-1 overflow-x-auto border-b border-[var(--line)] bg-[var(--surface)] p-3 md:w-60 md:flex-col md:items-stretch md:border-r md:border-b-0 md:px-4 md:py-6">
        <div className="hidden font-serif text-[22px] font-medium md:mx-3 md:mb-6 md:block">
          Studio
        </div>
        <span className="inline-flex h-11 items-center rounded-lg bg-[var(--accent-bg)] px-3 text-sm font-medium text-[var(--accent)] whitespace-nowrap">
          Foundation
        </span>
      </aside>
      <main className="min-w-0 flex-1 px-4 py-6 md:px-10 md:py-8">
        <div className="max-w-[960px]">
          <Outlet />
        </div>
      </main>
    </div>
  )
}

export function PhotographerFoundationView() {
  return (
    <section className="space-y-2">
      <h1>Studio</h1>
      <p className="text-sm text-[var(--muted)]">
        Photographer workspace foundation ready.
      </p>
    </section>
  )
}
