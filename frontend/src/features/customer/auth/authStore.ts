/**
 * Customer Authentication State Management
 * Manages customer token and authentication state separately from photographer
 */

const CUSTOMER_TOKEN_KEY = 'customer_token'
const CUSTOMER_EMAIL_KEY = 'customer_email'

export const customerAuth = {
  /**
   * Get stored customer token
   */
  getToken: (): string | null => {
    return localStorage.getItem(CUSTOMER_TOKEN_KEY)
  },

  /**
   * Store customer token
   */
  setToken: (token: string): void => {
    localStorage.setItem(CUSTOMER_TOKEN_KEY, token)
  },

  /**
   * Clear customer token
   */
  clearToken: (): void => {
    localStorage.removeItem(CUSTOMER_TOKEN_KEY)
    localStorage.removeItem(CUSTOMER_EMAIL_KEY)
  },

  /**
   * Store customer email (for OTP flow)
   */
  setEmail: (email: string): void => {
    localStorage.setItem(CUSTOMER_EMAIL_KEY, email)
  },

  /**
   * Get stored customer email
   */
  getEmail: (): string | null => {
    return localStorage.getItem(CUSTOMER_EMAIL_KEY)
  },

  /**
   * Check if customer is authenticated
   */
  isAuthenticated: (): boolean => {
    return !!customerAuth.getToken()
  },
}
