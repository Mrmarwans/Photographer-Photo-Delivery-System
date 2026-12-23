import { useEffect } from 'react'
import { useNavigate } from 'react-router-dom'

export function CustomerVerifiedPage() {
  const navigate = useNavigate()

  useEffect(() => {
    // Redirect to dashboard after 2 seconds
    const timer = setTimeout(() => {
      navigate('/gallery/dashboard', { replace: true })
    }, 2000)

    return () => clearTimeout(timer)
  }, [navigate])

  return (
    <div style={{ textAlign: 'center', maxWidth: '420px', margin: '80px auto 0', padding: '0 16px' }}>
      <div
        style={{
          width: '56px',
          height: '56px',
          borderRadius: '50%',
          background: 'var(--ok-bg)',
          color: 'var(--ok)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          fontSize: '28px',
          margin: '0 auto 16px',
        }}
        aria-hidden="true"
      >
        ✓
      </div>
      <h1 style={{ fontSize: '32px', lineHeight: '40px', margin: '0 0 8px' }}>
        You're verified
      </h1>
      <p
        style={{ color: 'var(--muted)', marginTop: '8px', fontSize: '14px' }}
        role="status"
      >
        Opening your gallery...
      </p>
    </div>
  )
}
