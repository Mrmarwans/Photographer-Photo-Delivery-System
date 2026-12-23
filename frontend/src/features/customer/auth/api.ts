import axios from 'axios'
import { type ApiEnvelope } from '@/lib/api'
import { customerAuth } from './authStore'

export interface Customer {
  id: number
  name: string
  email: string
  phone?: string
}

export interface RequestOtpResponse {
  success: boolean
  message: string
}

export interface VerifyOtpResponse {
  token: string
  customer: Customer
}

export interface ResendOtpResponse {
  success: boolean
  message: string
  cooldown_seconds?: number
}

/**
 * Create a dedicated API client for customer requests
 * This uses the customer token instead of photographer token
 */
const customerApiClient = axios.create({
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

// Interceptor to add customer token to requests
customerApiClient.interceptors.request.use((config) => {
  const token = customerAuth.getToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

/**
 * Request OTP for customer email
 */
export async function requestOtp(email: string) {
  const { data } = await customerApiClient.post<ApiEnvelope<RequestOtpResponse>>(
    '/customer/auth/request-otp',
    { email }
  )
  return data
}

/**
 * Verify OTP and authenticate customer
 */
export async function verifyOtp(email: string, otp: string) {
  const { data } = await customerApiClient.post<ApiEnvelope<VerifyOtpResponse>>(
    '/customer/auth/verify-otp',
    { email, otp }
  )
  return data
}

/**
 * Resend OTP to customer email
 */
export async function resendOtp(email: string) {
  const { data } = await customerApiClient.post<ApiEnvelope<ResendOtpResponse>>(
    '/customer/auth/resend-otp',
    { email }
  )
  return data
}

/**
 * Get current authenticated customer
 */
export async function getMe() {
  const { data } = await customerApiClient.get<ApiEnvelope<{ customer: Customer }>>(
    '/customer/auth/me'
  )
  return data
}

/**
 * Logout customer
 */
export async function logout() {
  const { data } = await customerApiClient.post<ApiEnvelope<null>>('/customer/auth/logout')
  return data
}
