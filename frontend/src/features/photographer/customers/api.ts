import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { apiClient, type ApiEnvelope } from '@/lib/api'

export interface Customer {
  id: number
  user: { id: number; name: string; email: string }
  phone: string | null
  projects_count: number
  galleries_count: number
  created_at: string
}

export interface NewCustomer {
  name: string
  email: string
}

const customersKey = ['photographer', 'customers'] as const

/** The prototype shows one plain list, so the first page uses the API's maximum size. */
const LIST_SIZE = 100

export function useCustomers() {
  return useQuery({
    queryKey: customersKey,
    queryFn: async () => {
      const { data } = await apiClient.get<
        ApiEnvelope<{ customers: Customer[]; pagination: { total: number } }>
      >('/photographer/customers', { params: { per_page: LIST_SIZE } })
      return data.data
    },
  })
}

export function useCreateCustomer() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (customer: NewCustomer) => {
      const { data } = await apiClient.post<ApiEnvelope<Customer>>(
        '/photographer/customers',
        customer,
      )
      return data.data
    },
    onSuccess: () => queryClient.invalidateQueries({ queryKey: customersKey }),
  })
}
