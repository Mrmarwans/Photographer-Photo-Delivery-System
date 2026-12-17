import { Outlet } from 'react-router-dom'

export function CustomerShell() {
  return (
    <div className="min-h-screen bg-[var(--bg)] text-[var(--text)]">
      <header className="flex h-16 items-center justify-between border-b border-[var(--line)] bg-[var(--surface)] px-6">
        <span className="font-serif text-[20px] font-medium">Studio Name</span>
      </header>
      <main className="mx-auto max-w-[1200px] px-6 py-8">
        <Outlet />
      </main>
    </div>
  )
}

export function CustomerFoundationView() {
  return (
    <section className="mx-auto mt-10 max-w-[420px] text-center space-y-3">
      <h1>Private Gallery</h1>
      <p className="text-sm text-[var(--muted)]">
        Customer gallery portal foundation ready.
      </p>
    </section>
  )
}
