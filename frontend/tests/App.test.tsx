import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { afterEach, describe, expect, it } from 'vitest'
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

afterEach(() => localStorage.clear())

describe('App shells', () => {
  it('sends a signed-out photographer to the sign-in screen', () => {
    renderAt('/studio')
    expect(screen.getByRole('heading', { name: 'Sign in' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'Customers' })).not.toBeInTheDocument()
  })

  it('renders the isolated customer shell', () => {
    renderAt('/gallery')
    expect(
      screen.getByRole('heading', { name: 'Private Gallery' }),
    ).toBeInTheDocument()
  })
})
