import { useEffect, useState } from 'react';
import { useParams, useNavigate } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { Edit2, Users, Upload, ArrowLeft, Share2, Check } from 'lucide-react';
import { EditGalleryModal } from './EditGalleryModal';
import { ManageAccessModal } from './ManageAccessModal';
import { PhotoUploadZone } from '../photos/PhotoUploadZone';
import { PhotoGrid } from '../photos/PhotoGrid';
import { apiClient, apiErrorMessage, type ApiEnvelope } from '@/lib/api';

interface Gallery {
  id: number;
  title: string;
  description: string | null;
  status: string;
  allow_downloads: boolean;
  expires_at: string | null;
  photos_count: number;
  created_at: string;
  project: {
    id: number;
    name: string;
    status: string;
    customer: {
      id: number;
      name: string;
    };
  };
}

interface Photo {
  id: number;
  original_name: string;
  size_bytes: number;
  mime_type: string;
  processing_status: string;
  thumbnail_url?: string;
  preview_path?: string;
  created_at: string;
}

interface PhotosData {
  photos: Photo[];
  meta: {
    total: number;
  };
}

export function GalleryDetailPage() {
  const { galleryId } = useParams<{ galleryId: string }>();
  const navigate = useNavigate();
  const [gallery, setGallery] = useState<Gallery | null>(null);
  const [photos, setPhotos] = useState<Photo[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadingPhotos, setLoadingPhotos] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [showEditModal, setShowEditModal] = useState(false);
  const [showAccessModal, setShowAccessModal] = useState(false);
  const [showUploadZone, setShowUploadZone] = useState(false);
  const [publishLoading, setPublishLoading] = useState(false);
  const [publishError, setPublishError] = useState<string | null>(null);
  const [publishSuccess, setPublishSuccess] = useState<string | null>(null);
  const [linkCopied, setLinkCopied] = useState(false);

  useEffect(() => {
    fetchGallery();
    fetchPhotos();
  }, [galleryId]);

  const fetchGallery = async () => {
    try {
      setLoading(true);
      const response = await apiClient.get<ApiEnvelope<Gallery>>(
        `/photographer/galleries/${galleryId}`
      );
      setGallery(response.data.data);
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  const fetchPhotos = async () => {
    try {
      setLoadingPhotos(true);
      const response = await apiClient.get<ApiEnvelope<PhotosData>>(
        `/photographer/galleries/${galleryId}/photos`
      );
      setPhotos(response.data.data.photos);
    } catch (err) {
      console.error('Error fetching photos:', err);
    } finally {
      setLoadingPhotos(false);
    }
  };

  const handleEditSuccess = () => {
    setShowEditModal(false);
    fetchGallery(); // Refresh gallery data
  };

  const handleUploadComplete = () => {
    fetchPhotos(); // Refresh photos
    fetchGallery(); // Update photo count
    setShowUploadZone(false);
  };

  const handlePhotoDeleted = () => {
    fetchPhotos(); // Refresh photos
    fetchGallery(); // Update photo count
  };

  const handlePublish = async () => {
    if (!confirm('Are you sure you want to publish this gallery? It will become visible to customers.')) {
      return;
    }

    setPublishLoading(true);
    setPublishError(null);
    setPublishSuccess(null);

    try {
      await apiClient.post(`/photographer/galleries/${galleryId}/publish`);
      setPublishSuccess('Gallery published successfully!');
      fetchGallery(); // Refresh to show new status
      
      // Clear success message after 3 seconds
      setTimeout(() => setPublishSuccess(null), 3000);
    } catch (err) {
      setPublishError(apiErrorMessage(err));
    } finally {
      setPublishLoading(false);
    }
  };

  const handleUnpublish = async () => {
    if (!confirm('Are you sure you want to unpublish this gallery? Customers will no longer be able to access it.')) {
      return;
    }

    setPublishLoading(true);
    setPublishError(null);
    setPublishSuccess(null);

    try {
      await apiClient.post(`/photographer/galleries/${galleryId}/unpublish`);
      setPublishSuccess('Gallery unpublished successfully!');
      fetchGallery(); // Refresh to show new status
      
      // Clear success message after 3 seconds
      setTimeout(() => setPublishSuccess(null), 3000);
    } catch (err) {
      setPublishError(apiErrorMessage(err));
    } finally {
      setPublishLoading(false);
    }
  };

  const handleCopyLink = async () => {
    const galleryLink = `${window.location.origin}/gallery/login?g=${galleryId}`;
    
    try {
      await navigator.clipboard.writeText(galleryLink);
      setLinkCopied(true);
      
      // Reset copy state after 2 seconds
      setTimeout(() => setLinkCopied(false), 2000);
    } catch (err) {
      console.error('Failed to copy link:', err);
      // Fallback: show alert with link if clipboard fails
      alert(`Copy this link:\n\n${galleryLink}`);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-gray-600">Loading gallery...</div>
      </div>
    );
  }

  if (error || !gallery) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-red-600">Error: {error || 'Gallery not found'}</div>
      </div>
    );
  }

  return (
    <div className="container mx-auto px-4 py-8">
      {/* Header */}
      <div className="mb-8">
        <Button variant="outline" onClick={() => navigate('/studio/galleries')} className="mb-4">
          <ArrowLeft className="w-4 h-4 mr-2" />
          Back to Galleries
        </Button>

        {/* Success/Error Messages */}
        {publishSuccess && (
          <div className="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-4">
            {publishSuccess}
          </div>
        )}
        
        {publishError && (
          <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4">
            {publishError}
          </div>
        )}

        <div className="flex items-start justify-between">
          <div>
            <div className="flex items-center gap-3 mb-2">
              <h1 className="text-3xl font-bold text-gray-900">{gallery.title}</h1>
              <span
                className={`px-3 py-1 text-sm font-semibold rounded ${
                  gallery.status === 'published'
                    ? 'bg-green-100 text-green-800'
                    : 'bg-gray-100 text-gray-800'
                }`}
              >
                {gallery.status}
              </span>
            </div>
            {gallery.description && (
              <p className="text-gray-600 mt-2">{gallery.description}</p>
            )}
          </div>

          <div className="flex gap-3 flex-wrap">
            {/* Share Button (only for published galleries) */}
            {gallery.status === 'published' && (
              <Button onClick={handleCopyLink} variant="default">
                {linkCopied ? (
                  <>
                    <Check className="w-4 h-4 mr-2" />
                    Link Copied!
                  </>
                ) : (
                  <>
                    <Share2 className="w-4 h-4 mr-2" />
                    Share Gallery
                  </>
                )}
              </Button>
            )}

            {/* Publish/Unpublish Button */}
            {gallery.status === 'draft' ? (
              <Button 
                onClick={handlePublish} 
                disabled={publishLoading || gallery.photos_count === 0}
                title={gallery.photos_count === 0 ? 'Upload photos before publishing' : ''}
              >
                {publishLoading ? 'Publishing...' : 'Publish Gallery'}
              </Button>
            ) : (
              <Button 
                onClick={handleUnpublish} 
                disabled={publishLoading}
                variant="outline"
              >
                {publishLoading ? 'Unpublishing...' : 'Unpublish Gallery'}
              </Button>
            )}

            <Button onClick={() => setShowEditModal(true)} variant="outline">
              <Edit2 className="w-4 h-4 mr-2" />
              Edit
            </Button>
            <Button onClick={() => setShowAccessModal(true)} variant="outline">
              <Users className="w-4 h-4 mr-2" />
              Access
            </Button>
            <Button onClick={() => setShowUploadZone(!showUploadZone)} variant="outline">
              <Upload className="w-4 h-4 mr-2" />
              {showUploadZone ? 'Hide' : 'Upload'}
            </Button>
          </div>
        </div>
      </div>

      {/* Gallery Info */}
      <div className="bg-white rounded-lg shadow p-6 mb-8">
        <h2 className="text-lg font-semibold text-gray-900 mb-4">Gallery Information</h2>
        
        {/* Draft Status Info */}
        {gallery.status === 'draft' && (
          <div className="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
            <div className="flex items-start gap-3">
              <div className="flex-shrink-0">
                <svg className="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                  <path fillRule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clipRule="evenodd" />
                </svg>
              </div>
              <div className="flex-1">
                <h3 className="text-sm font-medium text-blue-900 mb-1">Gallery is in Draft</h3>
                <p className="text-sm text-blue-700">
                  This gallery is not visible to customers yet. 
                  {gallery.photos_count === 0 
                    ? ' Upload photos and then publish the gallery to make it available.'
                    : ' Click "Publish Gallery" to make it visible to customers.'}
                </p>
              </div>
            </div>
          </div>
        )}
        
        {/* Published Status Info */}
        {gallery.status === 'published' && (
          <div className="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
            <div className="flex items-start gap-3">
              <div className="flex-shrink-0">
                <svg className="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                  <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                </svg>
              </div>
              <div className="flex-1">
                <h3 className="text-sm font-medium text-green-900 mb-1">Gallery is Published</h3>
                <p className="text-sm text-green-700 mb-3">
                  This gallery is visible to customers with access. You can unpublish it at any time to hide it.
                </p>
                <div className="bg-white border border-green-200 rounded p-3 mt-2">
                  <label className="text-xs font-medium text-green-900 block mb-1">
                    Shareable Link
                  </label>
                  <div className="flex items-center gap-2">
                    <code className="text-sm text-green-800 flex-1 overflow-x-auto">
                      {window.location.origin}/gallery/login?g={galleryId}
                    </code>
                    <Button 
                      variant="outline" 
                      onClick={handleCopyLink}
                      className="flex-shrink-0 text-xs py-1 px-2"
                    >
                      {linkCopied ? (
                        <>
                          <Check className="w-3 h-3 mr-1" />
                          Copied
                        </>
                      ) : (
                        <>
                          <Share2 className="w-3 h-3 mr-1" />
                          Copy
                        </>
                      )}
                    </Button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        )}
        
        <div className="grid grid-cols-2 gap-6">
          <div>
            <label className="text-sm font-medium text-gray-500">Customer</label>
            <p className="text-gray-900 mt-1">{gallery.project.customer.name}</p>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Photos</label>
            <p className="text-gray-900 mt-1">{gallery.photos_count} photos</p>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Downloads</label>
            <p className="text-gray-900 mt-1">
              {gallery.allow_downloads ? 'Enabled' : 'Disabled'}
            </p>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Expires</label>
            <p className="text-gray-900 mt-1">
              {gallery.expires_at
                ? new Date(gallery.expires_at).toLocaleDateString()
                : 'Never'}
            </p>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Created</label>
            <p className="text-gray-900 mt-1">
              {new Date(gallery.created_at).toLocaleDateString()}
            </p>
          </div>
        </div>
      </div>

      {/* Upload Zone */}
      {showUploadZone && (
        <div className="mb-8">
          <PhotoUploadZone
            galleryId={parseInt(galleryId!)}
            onUploadComplete={handleUploadComplete}
          />
        </div>
      )}

      {/* Photos Grid */}
      <div className="bg-white rounded-lg shadow p-6">
        <div className="flex items-center justify-between mb-6">
          <h2 className="text-lg font-semibold text-gray-900">
            Photos ({photos.length})
          </h2>
          {!showUploadZone && (
            <Button onClick={() => setShowUploadZone(true)}>
              <Upload className="w-4 h-4 mr-2" />
              Upload Photos
            </Button>
          )}
        </div>

        {loadingPhotos ? (
          <div className="text-center py-12">
            <div className="text-gray-600">Loading photos...</div>
          </div>
        ) : (
          <PhotoGrid photos={photos} onPhotoDeleted={handlePhotoDeleted} />
        )}
      </div>

      {/* Modals */}
      {showEditModal && (
        <EditGalleryModal
          gallery={gallery}
          onClose={() => setShowEditModal(false)}
          onSuccess={handleEditSuccess}
        />
      )}

      {showAccessModal && (
        <ManageAccessModal
          galleryId={gallery.id}
          galleryName={gallery.title}
          onClose={() => setShowAccessModal(false)}
        />
      )}
    </div>
  );
}
