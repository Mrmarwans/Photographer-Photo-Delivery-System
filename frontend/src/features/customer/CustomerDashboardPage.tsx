import { useQuery } from '@tanstack/react-query'
import { useNavigate, Link } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { getMe } from './auth/api'
import { getCustomerGalleries } from './galleries/api'
import { customerAuth } from './auth/authStore'

export function CustomerDashboardPage() {
  const navigate = useNavigate()

  const { data: meData, isLoading: meLoading, error: meError } = useQuery({
    queryKey: ['customer', 'me'],
    queryFn: getMe,
  })

  const { data: galleriesData, isLoading: galleriesLoading } = useQuery({
    queryKey: ['customer', 'galleries'],
    queryFn: getCustomerGalleries,
    enabled: !!meData?.success,
  })

  const handleLogout = () => {
    customerAuth.clearToken()
    navigate('/gallery/login', { replace: true })
  }

  if (meLoading) {
    return (
      <div style={{ padding: '32px 24px', maxWidth: '1200px', margin: '0 auto' }}>
        <p style={{ color: 'var(--muted)' }}>Loading...</p>
      </div>
    )
  }

  if (meError || !meData?.success) {
    return (
      <div style={{ padding: '32px 24px', maxWidth: '1200px', margin: '0 auto' }}>
        <h1 style={{ fontSize: '32px', lineHeight: '40px', marginBottom: '16px' }}>
          Authentication Error
        </h1>
        <p style={{ color: 'var(--err)', marginBottom: '24px' }}>
          Unable to verify your session. Please sign in again.
        </p>
        <Button onClick={() => navigate('/gallery/login', { replace: true })}>
          Back to Sign In
        </Button>
      </div>
    )
  }

  const customer = meData.data.customer
  const galleries = galleriesData?.data?.galleries || []

  return (
    <div style={{ padding: '32px 24px', maxWidth: '1200px', margin: '0 auto' }}>
      <div
        style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          marginBottom: '32px',
          flexWrap: 'wrap',
          gap: '16px',
        }}
      >
        <div>
          <h1 style={{ fontSize: '32px', lineHeight: '40px', margin: 0 }}>
            Your Galleries
          </h1>
          <p style={{ color: 'var(--muted)', marginTop: '4px', fontSize: '14px' }}>
            Welcome, {customer.name}
          </p>
        </div>
        <Button variant="outline" onClick={handleLogout}>
          Sign Out
        </Button>
      </div>

      {galleriesLoading ? (
        <p style={{ color: 'var(--muted)' }}>Loading galleries...</p>
      ) : galleries.length === 0 ? (
        <div
          style={{
            textAlign: 'center',
            padding: '48px 24px',
            background: 'var(--sub)',
            borderRadius: '8px',
          }}
        >
          <p style={{ color: 'var(--muted)', fontSize: '16px' }}>
            No galleries available yet.
          </p>
          <p style={{ color: 'var(--muted)', fontSize: '14px', marginTop: '8px' }}>
            Your photographer will share galleries with you soon.
          </p>
        </div>
      ) : (
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))',
            gap: '24px',
          }}
        >
          {galleries.map((gallery) => (
            <Link
              key={gallery.id}
              to={`/gallery/view/${gallery.id}`}
              style={{
                textDecoration: 'none',
                color: 'inherit',
                display: 'block',
              }}
            >
              <div
                style={{
                  background: 'var(--surface)',
                  border: '1px solid var(--line)',
                  borderRadius: '8px',
                  overflow: 'hidden',
                  transition: 'transform 0.2s, box-shadow 0.2s',
                  cursor: 'pointer',
                }}
                onMouseEnter={(e) => {
                  e.currentTarget.style.transform = 'translateY(-2px)'
                  e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)'
                }}
                onMouseLeave={(e) => {
                  e.currentTarget.style.transform = 'translateY(0)'
                  e.currentTarget.style.boxShadow = 'none'
                }}
              >
                <div
                  style={{
                    height: '200px',
                    background: gallery.cover_photo?.thumbnail_url
                      ? `var(--sub)`
                      : '#C4B8A6',
                    position: 'relative',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    color: 'var(--muted)',
                    fontSize: '48px',
                  }}
                >
                  {gallery.cover_photo?.thumbnail_url ? (
                    <img
                      src={gallery.cover_photo.thumbnail_url}
                      alt={gallery.title}
                      style={{
                        position: 'absolute',
                        top: 0,
                        left: 0,
                        width: '100%',
                        height: '100%',
                        objectFit: 'cover',
                      }}
                      onError={(e) => {
                        e.currentTarget.style.display = 'none';
                      }}
                    />
                  ) : (
                    <span>📷</span>
                  )}
                </div>
                <div style={{ padding: '16px' }}>
                  <h3 style={{ fontSize: '18px', fontWeight: 500, margin: 0 }}>
                    {gallery.title}
                  </h3>
                  <p style={{ color: 'var(--muted)', fontSize: '14px', marginTop: '4px' }}>
                    {new Date(gallery.published_at).toLocaleDateString('en-US', {
                      year: 'numeric',
                      month: 'long',
                      day: 'numeric',
                    })}{' '}
                    · {gallery.photo_count} {gallery.photo_count === 1 ? 'photo' : 'photos'}
                  </p>
                </div>
              </div>
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}
