import axios, { isAxiosError } from 'axios'

const TOKEN_KEY = 'studio_token'

/** The photographer's Sanctum API token, kept for the browser session. */
export const authToken = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (token: string) => localStorage.setItem(TOKEN_KEY, token),
  clear: () => localStorage.removeItem(TOKEN_KEY),
}

/** Every backend response uses this shape (see backend App\Traits\ApiResponse). */
export interface ApiEnvelope<T> {
  success: boolean
  message: string
  data: T
  errors?: Record<string, string[]>
}

export const apiClient = axios.create({
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

apiClient.interceptors.request.use((config) => {
  const token = authToken.get()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

/** The server's message for a failed request, or a generic fallback. */
export function apiErrorMessage(
  error: unknown,
  fallback = 'Something went wrong. Please try again.',
) {
  if (isAxiosError<ApiEnvelope<unknown>>(error)) {
    const body = error.response?.data
    const firstFieldError = body?.errors
      ? Object.values(body.errors)[0]?.[0]
      : undefined
    return firstFieldError || body?.message || fallback
  }
  return fallback
}

export function apiStatus(error: unknown) {
  return isAxiosError(error) ? error.response?.status : undefined
}
