import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { apiClient, authToken, type ApiEnvelope } from '@/lib/api'

export interface Photographer {
  id: number
  name: string
  email: string
  role: string
}

export const meQueryKey = ['photographer', 'me'] as const

/** The signed-in photographer, or an error if the token is missing or no longer valid. */
export function useCurrentPhotographer() {
  const hasToken = authToken.get() !== null

  return useQuery({
    queryKey: meQueryKey,
    enabled: hasToken,
    retry: false,
    queryFn: async () => {
      const { data } =
        await apiClient.get<ApiEnvelope<{ user: Photographer }>>('/auth/me')
      return data.data.user
    },
  })
}

export function useLogin() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: async (credentials: { email: string; password: string }) => {
      const { data } = await apiClient.post<
        ApiEnvelope<{ user: Photographer; access_token: string }>
      >('/auth/login', credentials)
      return data.data
    },
    onSuccess: ({ user, access_token }) => {
      authToken.set(access_token)
      queryClient.setQueryData(meQueryKey, user)
    },
  })
}
