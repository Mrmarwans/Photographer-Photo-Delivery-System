import { fireEvent, render, screen, waitFor } from '@testing-library/react'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { MemoryRouter } from 'react-router-dom'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { AppRouter } from '@/app/router'
import { apiClient, authToken } from '@/lib/api'

const photographer = { id: 1, name: 'Studio', email: 'studio@example.com', role: 'photographer' }

function customer(id: number, name: string, email: string, projects: number) {
  return {
    id,
    user: { id: id + 100, name, email },
    phone: null,
    projects_count: projects,
    galleries_count: 0,
    created_at: '2026-12-17T00:00:00Z',
  }
}

function ok<T>(data: T) {
  return Promise.resolve({ data: { success: true, message: 'ok', data } })
}

function mockGet(customers: ReturnType<typeof customer>[]) {
  return vi.spyOn(apiClient, 'get').mockImplementation((url: string) => {
    if (url === '/auth/me') return ok({ user: photographer })
    if (url === '/photographer/customers') {
      return ok({ customers, pagination: { total: customers.length } })
    }
    return Promise.reject(new Error(`Unexpected GET ${url}`))
  })
}

function renderAt(path: string) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[path]}>
        <AppRouter />
      </MemoryRouter>
    </QueryClientProvider>,
  )
}

beforeEach(() => authToken.set('test-token'))
afterEach(() => {
  vi.restoreAllMocks()
  localStorage.clear()
})

describe('Customers list', () => {
  it('shows each customer as "name · email" with the project count', async () => {
    mockGet([
      customer(1, 'A. Smith', 'a.smith@mail.com', 1),
      customer(2, 'B. Lee', 'b.lee@mail.com', 0),
    ])
    renderAt('/studio/customers')

    expect(await screen.findByText('A. Smith · a.smith@mail.com')).toBeInTheDocument()
    expect(screen.getByText('1 project')).toBeInTheDocument()
    expect(screen.getByText('0 projects')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Customers' })).toHaveAttribute('aria-current', 'page')
  })

  it('shows an empty state', async () => {
    mockGet([])
    renderAt('/studio/customers')
    expect(await screen.findByText('No customers yet.')).toBeInTheDocument()
  })

  it('signs out when the token is rejected', async () => {
    vi.spyOn(apiClient, 'get').mockRejectedValue(
      Object.assign(new Error('401'), { isAxiosError: true, response: { status: 401, data: {} } }),
    )
    renderAt('/studio/customers')

    expect(await screen.findByRole('heading', { name: 'Sign in' })).toBeInTheDocument()
    expect(authToken.get()).toBeNull()
  })
})

describe('New customer form', () => {
  it('shows the prototype message for missing fields and does not submit', async () => {
    mockGet([])
    const post = vi.spyOn(apiClient, 'post')
    renderAt('/studio/customers/new')

    fireEvent.click(await screen.findByRole('button', { name: 'Save' }))

    expect(await screen.findByText('Enter a name and a complete email address.')).toBeInTheDocument()
    expect(post).not.toHaveBeenCalled()
  })

  it('sends only name and email, then returns to the list', async () => {
    mockGet([])
    const post = vi
      .spyOn(apiClient, 'post')
      .mockImplementation(() => ok(customer(3, 'Anna Smith', 'anna@example.com', 0)))
    renderAt('/studio/customers/new')

    fireEvent.change(await screen.findByLabelText('Name'), { target: { value: 'Anna Smith' } })
    fireEvent.change(screen.getByLabelText('Email'), { target: { value: 'anna@example.com' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    await waitFor(() =>
      expect(post).toHaveBeenCalledWith('/photographer/customers', {
        name: 'Anna Smith',
        email: 'anna@example.com',
      }),
    )
    expect(await screen.findByRole('heading', { name: 'Customers' })).toBeInTheDocument()
  })

  it('shows the server message when the customer already exists', async () => {
    mockGet([])
    vi.spyOn(apiClient, 'post').mockRejectedValue(
      Object.assign(new Error('422'), {
        isAxiosError: true,
        response: {
          status: 422,
          data: { success: false, message: 'Validation failed', errors: { email: ['This customer is already in your list.'] } },
        },
      }),
    )
    renderAt('/studio/customers/new')

    fireEvent.change(await screen.findByLabelText('Name'), { target: { value: 'Anna' } })
    fireEvent.change(screen.getByLabelText('Email'), { target: { value: 'anna@example.com' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))

    expect(await screen.findByText('This customer is already in your list.')).toBeInTheDocument()
  })
})
