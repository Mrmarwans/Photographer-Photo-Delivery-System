import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { describe, expect, it } from 'vitest'
import { AppRouter } from '@/app/router'

function renderAt(path: string) {
  const queryClient = new QueryClient()
  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[path]}>
        <AppRouter />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

describe('Phase 1 foundation shells', () => {
  it('renders the isolated photographer shell', () => {
    renderAt('/studio')
    expect(screen.getByRole('heading', { name: 'Studio' })).toBeInTheDocument()
  })

  it('renders the isolated customer shell', () => {
    renderAt('/gallery')
    expect(
      screen.getByRole('heading', { name: 'Private Gallery' }),
    ).toBeInTheDocument()
  })
})
