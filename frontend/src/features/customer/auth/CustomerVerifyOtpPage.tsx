import { useState, useRef, useEffect } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { useMutation } from '@tanstack/react-query'
import { Button } from '@/components/ui/button'
import { apiErrorMessage } from '@/lib/api'
import { verifyOtp, resendOtp } from './api'
import { customerAuth } from './authStore'

export function CustomerVerifyOtpPage() {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const galleryId = searchParams.get('gallery')

  const email = customerAuth.getEmail()

  // If no email stored, redirect back to login
  useEffect(() => {
    if (!email) {
      const params = galleryId ? `?gallery=${galleryId}` : ''
      navigate(`/gallery/login${params}`, { replace: true })
    }
  }, [email, navigate, galleryId])

  const [otp, setOtp] = useState(['', '', '', '', '', ''])
  const [error, setError] = useState('')
  const [resendCooldown, setResendCooldown] = useState(0)
  const inputRefs = useRef<(HTMLInputElement | null)[]>([])

  // Resend cooldown timer
  useEffect(() => {
    if (resendCooldown > 0) {
      const timer = setTimeout(() => setResendCooldown(resendCooldown - 1), 1000)
      return () => clearTimeout(timer)
    }
  }, [resendCooldown])

  const verifyOtpMutation = useMutation({
    mutationFn: (otpCode: string) => verifyOtp(email!, otpCode),
    onSuccess: (response) => {
      if (response.success && response.data) {
        // Store token in customer auth store
        customerAuth.setToken(response.data.token)

        // Show success briefly then redirect
        navigate('/gallery/verified', { replace: true })
      }
    },
    onError: (err) => {
      setError(apiErrorMessage(err, 'Invalid or expired code. Please try again.'))
      // Clear OTP inputs on error
      setOtp(['', '', '', '', '', ''])
      inputRefs.current[0]?.focus()
    },
  })

  const resendOtpMutation = useMutation({
    mutationFn: () => resendOtp(email!),
    onSuccess: () => {
      setError('')
      setResendCooldown(60) // Start 60-second cooldown
      setOtp(['', '', '', '', '', ''])
      inputRefs.current[0]?.focus()
    },
    onError: (err) => {
      setError(apiErrorMessage(err, 'Failed to resend code. Please try again.'))
    },
  })

  const handleOtpChange = (index: number, value: string) => {
    // Only allow digits
    if (value && !/^\d$/.test(value)) return

    const newOtp = [...otp]
    newOtp[index] = value
    setOtp(newOtp)
    setError('')

    // Auto-focus next input
    if (value && index < 5) {
      inputRefs.current[index + 1]?.focus()
    }

    // Auto-submit when all 6 digits are entered
    if (value && index === 5 && newOtp.every((digit) => digit !== '')) {
      const otpCode = newOtp.join('')
      verifyOtpMutation.mutate(otpCode)
    }
  }

  const handleKeyDown = (index: number, e: React.KeyboardEvent<HTMLInputElement>) => {
    if (e.key === 'Backspace' && !otp[index] && index > 0) {
      inputRefs.current[index - 1]?.focus()
    }
  }

  const handlePaste = (e: React.ClipboardEvent) => {
    e.preventDefault()
    const pastedData = e.clipboardData.getData('text').trim()

    // Extract only digits
    const digits = pastedData.replace(/\D/g, '').slice(0, 6)

    if (digits.length === 6) {
      setOtp(digits.split(''))
      setError('')
      inputRefs.current[5]?.focus()
      
      // Auto-submit
      verifyOtpMutation.mutate(digits)
    }
  }

  const handleVerify = () => {
    const otpCode = otp.join('')
    if (otpCode.length !== 6) {
      setError('Please enter the complete 6-digit code.')
      return
    }
    verifyOtpMutation.mutate(otpCode)
  }

  const handleResend = () => {
    if (resendCooldown > 0) return
    resendOtpMutation.mutate()
  }

  const handleChangeEmail = () => {
    const params = galleryId ? `?gallery=${galleryId}` : ''
    navigate(`/gallery/login${params}`)
  }

  const maskedEmail = email
    ? email.replace(/(.{1})(.*)(@.*)/, '$1***$3')
    : ''

  if (!email) return null

  return (
    <div style={{ maxWidth: '420px', margin: '80px auto 0', padding: '0 16px' }}>
      <h1 style={{ fontSize: '32px', lineHeight: '40px', margin: '0 0 8px' }}>
        Enter your code
      </h1>
      <p style={{ color: 'var(--muted)', marginTop: '8px', fontSize: '14px' }}>
        Sent to {maskedEmail}
      </p>

      <div
        style={{
          display: 'flex',
          gap: '8px',
          margin: '24px 0',
        }}
        onPaste={handlePaste}
      >
        {otp.map((digit, index) => (
          <input
            key={index}
            ref={(el) => { inputRefs.current[index] = el }}
            type="text"
            inputMode="numeric"
            maxLength={1}
            value={digit}
            onChange={(e) => handleOtpChange(index, e.target.value)}
            onKeyDown={(e) => handleKeyDown(index, e)}
            disabled={verifyOtpMutation.isPending}
            autoFocus={index === 0}
            style={{
              width: '100%',
              minWidth: 0,
              height: '56px',
              textAlign: 'center',
              fontSize: '20px',
              border: '1px solid var(--line)',
              borderRadius: '8px',
              background: 'var(--surface)',
            }}
            aria-label={`Digit ${index + 1}`}
          />
        ))}
      </div>

      {error && (
        <p
          style={{
            color: 'var(--err)',
            fontSize: '13px',
            marginTop: '6px',
            minHeight: '18px',
          }}
          role="alert"
        >
          {error}
        </p>
      )}

      <Button
        onClick={handleVerify}
        disabled={verifyOtpMutation.isPending || otp.some((d) => !d)}
        style={{ width: '100%', marginTop: '16px' }}
      >
        {verifyOtpMutation.isPending ? 'Verifying...' : 'Verify'}
      </Button>

      <div
        style={{
          marginTop: '12px',
          display: 'flex',
          gap: '20px',
          flexWrap: 'wrap',
          justifyContent: 'center',
        }}
      >
        <button
          type="button"
          onClick={handleChangeEmail}
          className="link"
          style={{
            border: 0,
            background: 'none',
            color: 'var(--accent)',
            fontSize: '14px',
            fontWeight: 500,
            padding: 0,
            minHeight: '44px',
            cursor: 'pointer',
          }}
        >
          Use a different email
        </button>

        <button
          type="button"
          onClick={handleResend}
          disabled={resendCooldown > 0 || resendOtpMutation.isPending}
          className="link"
          style={{
            border: 0,
            background: 'none',
            color: 'var(--accent)',
            fontSize: '14px',
            fontWeight: 500,
            padding: 0,
            minHeight: '44px',
            cursor: resendCooldown > 0 ? 'not-allowed' : 'pointer',
            opacity: resendCooldown > 0 ? 0.5 : 1,
          }}
        >
          {resendCooldown > 0
            ? `Resend code (${resendCooldown}s)`
            : resendOtpMutation.isPending
            ? 'Sending...'
            : 'Resend code'}
        </button>
      </div>
    </div>
  )
}
