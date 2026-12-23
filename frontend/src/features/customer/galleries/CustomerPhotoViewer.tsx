import { useState, useEffect } from 'react'
import { downloadPhoto } from './api'
import type { Photo } from './api'

interface CustomerPhotoViewerProps {
  photos: Photo[]
  initialIndex: number
  onClose: () => void
  allowDownloads: boolean
  galleryId: number
}

export function CustomerPhotoViewer({
  photos,
  initialIndex,
  onClose,
  allowDownloads,
  galleryId,
}: CustomerPhotoViewerProps) {
  const [currentIndex, setCurrentIndex] = useState(initialIndex)
  const [isDownloading, setIsDownloading] = useState(false)

  const currentPhoto = photos[currentIndex]
  const totalPhotos = photos.length

  const goToPrevious = () => {
    setCurrentIndex((prev) => (prev > 0 ? prev - 1 : totalPhotos - 1))
  }

  const goToNext = () => {
    setCurrentIndex((prev) => (prev < totalPhotos - 1 ? prev + 1 : 0))
  }

  const handleDownload = async () => {
    if (!allowDownloads || isDownloading) return

    try {
      setIsDownloading(true)
      await downloadPhoto(galleryId, currentPhoto.id, currentPhoto.file_name)
    } catch (error) {
      console.error('Download failed:', error)
      alert('Failed to download photo. Please try again.')
    } finally {
      setIsDownloading(false)
    }
  }

  // Keyboard navigation
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose()
      if (e.key === 'ArrowLeft') goToPrevious()
      if (e.key === 'ArrowRight') goToNext()
    }

    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [currentIndex])

  return (
    <div
      style={{
        position: 'fixed',
        inset: 0,
        zIndex: 50,
        background: '#111110',
        color: '#F2F0EC',
        display: 'flex',
        flexDirection: 'column',
      }}
      role="dialog"
      aria-label="Photo viewer"
    >
      {/* Top Bar */}
      <div
        style={{
          height: '64px',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          padding: '0 16px',
          fontSize: '14px',
          borderBottom: '1px solid #3A3733',
        }}
      >
        <span>
          {currentIndex + 1} of {totalPhotos}
        </span>
        <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
          {allowDownloads && (
            <button
              onClick={handleDownload}
              disabled={isDownloading}
              style={{
                height: '44px',
                padding: '0 14px',
                borderRadius: '8px',
                border: '1px solid #6B665D',
                background: 'transparent',
                color: '#F2F0EC',
                fontSize: '14px',
                cursor: isDownloading ? 'not-allowed' : 'pointer',
                opacity: isDownloading ? 0.5 : 1,
              }}
            >
              {isDownloading ? 'Downloading...' : 'Download'}
            </button>
          )}
          <button
            onClick={onClose}
            style={{
              height: '44px',
              minWidth: '44px',
              padding: '0 14px',
              borderRadius: '8px',
              border: '1px solid #6B665D',
              background: 'transparent',
              color: '#F2F0EC',
              fontSize: '20px',
              cursor: 'pointer',
            }}
            aria-label="Close"
          >
            ✕
          </button>
        </div>
      </div>

      {/* Photo Display */}
      <div
        style={{
          flex: 1,
          position: 'relative',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          padding: '24px',
        }}
      >
        {currentPhoto.preview_url ? (
          <img
            src={currentPhoto.preview_url}
            alt={currentPhoto.file_name}
            style={{
              maxWidth: '100%',
              maxHeight: '100%',
              objectFit: 'contain',
              borderRadius: '4px',
            }}
            onError={(e) => {
              e.currentTarget.style.display = 'none';
            }}
          />
        ) : (
          <div
            style={{
              width: '400px',
              height: '400px',
              background: '#2B2926',
              borderRadius: '4px',
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              justifyContent: 'center',
              color: '#B5B0A6',
              gap: '16px',
            }}
          >
            <span style={{ fontSize: '64px' }}>📷</span>
            <p style={{ fontSize: '14px', textAlign: 'center', padding: '0 20px' }}>
              {currentPhoto.file_name}
            </p>
          </div>
        )}

        {/* Previous Button */}
        <button
          onClick={goToPrevious}
          style={{
            position: 'absolute',
            left: '16px',
            top: '50%',
            transform: 'translateY(-50%)',
            width: '48px',
            height: '48px',
            borderRadius: '24px',
            border: '1px solid #6B665D',
            background: '#1C1B19',
            color: '#F2F0EC',
            fontSize: '20px',
            cursor: 'pointer',
          }}
          aria-label="Previous photo"
        >
          ‹
        </button>

        {/* Next Button */}
        <button
          onClick={goToNext}
          style={{
            position: 'absolute',
            right: '16px',
            top: '50%',
            transform: 'translateY(-50%)',
            width: '48px',
            height: '48px',
            borderRadius: '24px',
            border: '1px solid #6B665D',
            background: '#1C1B19',
            color: '#F2F0EC',
            fontSize: '20px',
            cursor: 'pointer',
          }}
          aria-label="Next photo"
        >
          ›
        </button>
      </div>

      {/* Photo Info */}
      <div
        style={{
          padding: '16px 24px',
          borderTop: '1px solid #3A3733',
          fontSize: '14px',
          color: '#B5B0A6',
        }}
      >
        <p>{currentPhoto.file_name}</p>
      </div>
    </div>
  )
}
