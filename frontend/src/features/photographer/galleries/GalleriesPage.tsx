import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { Plus, Calendar, Image, Users, Share2, Check } from 'lucide-react';
import { apiClient, apiErrorMessage, type ApiEnvelope } from '@/lib/api';
import { CreateGalleryModal } from './CreateGalleryModal';

interface Gallery {
  id: number;
  title: string;
  description: string | null;
  status: string;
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

interface GalleriesData {
  galleries: Gallery[];
  pagination: {
    total: number;
    per_page: number;
    current_page: number;
    last_page: number;
  };
}

export function GalleriesPage() {
  const [galleries, setGalleries] = useState<Gallery[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [copiedGalleryId, setCopiedGalleryId] = useState<number | null>(null);

  useEffect(() => {
    fetchGalleries();
  }, []);

  const fetchGalleries = async () => {
    try {
      setLoading(true);
      const response = await apiClient.get<ApiEnvelope<GalleriesData>>('/photographer/galleries');
      setGalleries(response.data.data.galleries);
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  const handleCreateSuccess = () => {
    setShowCreateModal(false);
    fetchGalleries(); // Refresh the list
  };

  const handleCopyLink = async (galleryId: number, event: React.MouseEvent) => {
    event.preventDefault(); // Prevent navigation to gallery detail
    event.stopPropagation();
    
    const galleryLink = `${window.location.origin}/gallery/login?g=${galleryId}`;
    
    try {
      await navigator.clipboard.writeText(galleryLink);
      setCopiedGalleryId(galleryId);
      
      // Reset copy state after 2 seconds
      setTimeout(() => setCopiedGalleryId(null), 2000);
    } catch (err) {
      console.error('Failed to copy link:', err);
      alert(`Copy this link:\n\n${galleryLink}`);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-gray-600">Loading galleries...</div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-red-600">Error: {error}</div>
      </div>
    );
  }

  return (
    <div className="container mx-auto px-4 py-8">
      <div className="flex items-center justify-between mb-8">
        <div>
          <h1 className="text-3xl font-bold text-gray-900">Galleries</h1>
          <p className="text-gray-600 mt-1">Manage your photo galleries</p>
        </div>
        <Button onClick={() => setShowCreateModal(true)}>
          <Plus className="w-4 h-4 mr-2" />
          Create Gallery
        </Button>
      </div>

      {galleries.length === 0 ? (
        <div className="text-center py-12">
          <Image className="w-16 h-16 mx-auto text-gray-400 mb-4" />
          <h3 className="text-xl font-semibold text-gray-900 mb-2">No galleries yet</h3>
          <p className="text-gray-600 mb-6">Create your first gallery to get started</p>
          <Button onClick={() => setShowCreateModal(true)}>
            <Plus className="w-4 h-4 mr-2" />
            Create Gallery
          </Button>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {galleries.map((gallery) => (
            <div key={gallery.id} className="bg-white rounded-lg shadow hover:shadow-lg transition-shadow">
              <Link
                to={`/studio/galleries/${gallery.id}`}
                className="block p-6"
              >
                <div className="flex items-start justify-between mb-4">
                  <h3 className="text-xl font-semibold text-gray-900">{gallery.title}</h3>
                  <span
                    className={`px-2 py-1 text-xs font-semibold rounded ${
                      gallery.status === 'published'
                        ? 'bg-green-100 text-green-800'
                        : 'bg-gray-100 text-gray-800'
                    }`}
                  >
                    {gallery.status}
                  </span>
                </div>

                {gallery.description && (
                  <p className="text-gray-600 text-sm mb-4 line-clamp-2">
                    {gallery.description}
                  </p>
                )}

                <div className="flex items-center gap-4 text-sm text-gray-500">
                  <div className="flex items-center gap-1">
                    <Image className="w-4 h-4" />
                    <span>{gallery.photos_count} photos</span>
                  </div>
                  <div className="flex items-center gap-1">
                    <Users className="w-4 h-4" />
                    <span>{gallery.project.customer.name}</span>
                  </div>
                </div>

                <div className="mt-4 pt-4 border-t border-gray-100">
                  <div className="flex items-center gap-1 text-xs text-gray-400">
                    <Calendar className="w-3 h-3" />
                    <span>Created {new Date(gallery.created_at).toLocaleDateString()}</span>
                  </div>
                </div>
              </Link>

              {/* Share button for published galleries */}
              {gallery.status === 'published' && (
                <div className="px-6 pb-4">
                  <Button
                    variant="outline"
                    className="w-full text-sm py-2"
                    onClick={(e) => handleCopyLink(gallery.id, e)}
                  >
                    {copiedGalleryId === gallery.id ? (
                      <>
                        <Check className="w-3 h-3 mr-2" />
                        Link Copied!
                      </>
                    ) : (
                      <>
                        <Share2 className="w-3 h-3 mr-2" />
                        Share Gallery
                      </>
                    )}
                  </Button>
                </div>
              )}
            </div>
          ))}
        </div>
      )}

      {/* Create Gallery Modal */}
      {showCreateModal && (
        <CreateGalleryModal
          onClose={() => setShowCreateModal(false)}
          onSuccess={handleCreateSuccess}
        />
      )}
    </div>
  );
}
