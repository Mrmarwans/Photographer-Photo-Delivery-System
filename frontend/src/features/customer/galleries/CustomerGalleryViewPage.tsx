import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { useParams, Link } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { getGallery, downloadGalleryZip } from './api'
import { CustomerPhotoViewer } from './CustomerPhotoViewer' 

export function CustomerGalleryViewPage() {
  const { galleryId } = useParams<{ galleryId: string }>()
  const [selectedPhotoIndex, setSelectedPhotoIndex] = useState<number | null>(null)
  const [isDownloadingZip, setIsDownloadingZip] = useState(false)

  const { data, isLoading, error } = useQuery({
    queryKey: ['customer', 'gallery', galleryId],
    queryFn: () => getGallery(Number(galleryId)),
    enabled: !!galleryId,
  })

  const handleDownloadZip = async () => {
    if (!data?.data.gallery || isDownloadingZip) return

    try {
      setIsDownloadingZip(true)
      await downloadGalleryZip(Number(galleryId), data.data.gallery.title)
    } catch (error) {
      console.error('ZIP download failed:', error)
      alert('Failed to download gallery. Please try again.')
    } finally {
      setIsDownloadingZip(false)
    }
  }

  if (isLoading) {
    return (
      <div style={{ padding: '32px 24px', maxWidth: '1200px', margin: '0 auto' }}>
        <p style={{ color: 'var(--muted)' }}>Loading gallery...</p>
      </div>
    )
  }

  if (error || !data?.success) {
    return (
      <div style={{ padding: '32px 24px', maxWidth: '1200px', margin: '0 auto' }}>
        <h1 style={{ fontSize: '32px', lineHeight: '40px', marginBottom: '16px' }}>
          Gallery Not Found
        </h1>
        <p style={{ color: 'var(--err)', marginBottom: '24px' }}>
          This gallery doesn't exist or you don't have access to it.
        </p>
        <Link to="/gallery/dashboard">
          <Button>Back to Galleries</Button>
        </Link>
      </div>
    )
  }

  const gallery = data.data.gallery

  return (
    <>
      <div style={{ padding: '32px 24px', maxWidth: '1400px', margin: '0 auto' }}>
        <Link
          to="/gallery/dashboard"
          style={{
            color: 'var(--accent)',
            textDecoration: 'none',
            fontSize: '14px',
            fontWeight: 500,
            display: 'inline-block',
            marginBottom: '16px',
          }}
        >
          ‹ Your galleries
        </Link>

        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'flex-start',
            marginBottom: '32px',
            gap: '24px',
            flexWrap: 'wrap',
          }}
        >
          <div>
            <h1 style={{ fontSize: '32px', lineHeight: '40px', margin: '0 0 8px' }}>
              {gallery.title}
            </h1>
            <p style={{ color: 'var(--muted)', fontSize: '14px', margin: 0 }}>
              {new Date(gallery.published_at).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
              })}{' '}
              · {gallery.photo_count} {gallery.photo_count === 1 ? 'photo' : 'photos'}
            </p>
            {gallery.description && (
              <p style={{ marginTop: '12px', color: 'var(--text)' }}>
                {gallery.description}
              </p>
            )}
          </div>

          {gallery.allow_downloads && (
            <Button onClick={handleDownloadZip} disabled={isDownloadingZip}>
              {isDownloadingZip ? 'Preparing ZIP...' : 'Download all (ZIP)'}
            </Button>
          )}
        </div>

        {gallery.photos.length === 0 ? (
          <div
            style={{
              textAlign: 'center',
              padding: '48px 24px',
              background: 'var(--sub)',
              borderRadius: '8px',
            }}
          >
            <p style={{ color: 'var(--muted)' }}>
              No photos in this gallery yet.
            </p>
          </div>
        ) : (
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))',
              gap: '12px',
            }}
          >
            {gallery.photos.map((photo, index) => (
              <button
                key={photo.id}
                onClick={() => setSelectedPhotoIndex(index)}
                style={{
                  border: 0,
                  padding: 0,
                  cursor: 'pointer',
                  background: 'none',
                  position: 'relative',
                  overflow: 'hidden',
                  borderRadius: '4px',
                }}
              >
                <div
                  style={{
                    width: '100%',
                    paddingBottom: '100%',
                    position: 'relative',
                    background: 'var(--sub)',
                  }}
                >
                  {photo.thumbnail_url ? (
                    <img
                      src={photo.thumbnail_url}
                      alt={photo.file_name}
                      style={{
                        position: 'absolute',
                        top: 0,
                        left: 0,
                        width: '100%',
                        height: '100%',
                        objectFit: 'cover',
                      }}
                      onError={(e) => {
                        // If thumbnail fails to load, hide image and show placeholder
                        e.currentTarget.style.display = 'none';
                        const placeholder = e.currentTarget.nextElementSibling as HTMLElement;
                        if (placeholder) {
                          placeholder.style.display = 'flex';
                        }
                      }}
                      onLoad={(e) => {
                        // If image loads successfully, hide placeholder
                        const placeholder = e.currentTarget.nextElementSibling as HTMLElement;
                        if (placeholder) {
                          placeholder.style.display = 'none';
                        }
                      }}
                    />
                  ) : null}
                  {/* Placeholder overlay - only shown when no thumbnail or load fails */}
                  <div
                    style={{
                      position: 'absolute',
                      inset: 0,
                      display: photo.thumbnail_url ? 'none' : 'flex',
                      flexDirection: 'column',
                      alignItems: 'center',
                      justifyContent: 'center',
                      background: 'var(--sub)',
                      color: 'var(--muted)',
                      fontSize: '48px',
                      padding: '8px',
                      textAlign: 'center',
                      wordBreak: 'break-word',
                    }}
                  >
                    📷
                    <span style={{ fontSize: '10px', marginTop: '8px' }}>
                      {photo.file_name}
                    </span>
                  </div>
                </div>
              </button>
            ))}
          </div>
        )}
      </div>

      {selectedPhotoIndex !== null && (
        <CustomerPhotoViewer
          photos={gallery.photos}
          initialIndex={selectedPhotoIndex}
          onClose={() => setSelectedPhotoIndex(null)}
          allowDownloads={gallery.allow_downloads}
          galleryId={Number(galleryId)}
        />
      )}
    </>
  )
}
