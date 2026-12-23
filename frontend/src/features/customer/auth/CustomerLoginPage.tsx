import { useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useMutation } from '@tanstack/react-query'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { apiErrorMessage } from '@/lib/api'
import { requestOtp } from './api'
import { customerAuth } from './authStore'

export function CustomerLoginPage() {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const galleryId = searchParams.get('gallery')

  const [email, setEmail] = useState('')
  const [error, setError] = useState('')

  const requestOtpMutation = useMutation({
    mutationFn: (email: string) => requestOtp(email),
    onSuccess: () => {
      // Store email for OTP verification page
      customerAuth.setEmail(email)
      
      // Navigate to OTP verification page
      const params = galleryId ? `?gallery=${galleryId}` : ''
      navigate(`/gallery/verify-otp${params}`)
    },
    onError: (err) => {
      setError(apiErrorMessage(err, 'Failed to send verification code. Please try again.'))
    },
  })

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault()
    setError('')

    // Validate email
    const trimmedEmail = email.trim().toLowerCase()
    if (!trimmedEmail) {
      setError('Please enter your email address.')
      return
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
      setError('Please enter a valid email address.')
      return
    }

    requestOtpMutation.mutate(trimmedEmail)
  }

  return (
    <div style={{ maxWidth: '420px', margin: '80px auto 0', padding: '0 16px' }}>
      <div style={{ textAlign: 'center', marginBottom: '32px' }}>
        <div
          style={{
            height: '220px',
            maxWidth: '480px',
            margin: '0 auto 24px',
            borderRadius: '4px',
            background: '#C4B8A6',
          }}
          role="img"
          aria-label="Gallery cover placeholder"
        />
        <h1 style={{ fontSize: '32px', lineHeight: '40px', margin: '0 0 12px' }}>
          Your Private Gallery
        </h1>
        <p
          style={{
            color: 'var(--muted)',
            maxWidth: '420px',
            margin: '12px auto 0',
            fontSize: '16px',
            lineHeight: '24px',
          }}
        >
          This gallery is private. We'll email you a code to confirm it's you.
        </p>
      </div>

      <form onSubmit={handleSubmit}>
        <div>
          <h2 style={{ fontSize: '24px', lineHeight: '32px', marginBottom: '8px' }}>
            Confirm your email
          </h2>
          <p style={{ color: 'var(--muted)', marginTop: '8px', fontSize: '14px' }}>
            No account or Google login needed.
          </p>
        </div>

        <div style={{ marginTop: '24px' }}>
          <Label htmlFor="email">Email</Label>
          <Input
            id="email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="your.email@example.com"
            disabled={requestOtpMutation.isPending}
            autoFocus
            required
          />
          {error && (
            <p
              style={{
                color: 'var(--err)',
                fontSize: '13px',
                marginTop: '6px',
              }}
              role="alert"
            >
              {error}
            </p>
          )}
        </div>

        <div style={{ marginTop: '16px' }}>
          <Button
            type="submit"
            disabled={requestOtpMutation.isPending}
            style={{ width: '100%' }}
          >
            {requestOtpMutation.isPending ? 'Sending code...' : 'Send code'}
          </Button>
        </div>
      </form>
    </div>
  )
}
