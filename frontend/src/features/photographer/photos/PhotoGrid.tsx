import { useState } from 'react';
import { Trash2, Eye, Loader2 } from 'lucide-react';
import { apiClient, apiErrorMessage } from '@/lib/api';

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

interface PhotoGridProps {
  photos: Photo[];
  onPhotoDeleted: () => void;
}

export function PhotoGrid({ photos, onPhotoDeleted }: PhotoGridProps) {
  const [deletingId, setDeletingId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);

  const handleDelete = async (photoId: number, photoName: string) => {
    if (!confirm(`Are you sure you want to delete "${photoName}"?`)) {
      return;
    }

    setDeletingId(photoId);
    setError(null);

    try {
      await apiClient.delete(`/photographer/photos/${photoId}`);
      onPhotoDeleted();
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setDeletingId(null);
    }
  };

  const getStatusBadge = (status: string) => {
    switch (status) {
      case 'completed':
        return <span className="text-xs px-2 py-1 bg-green-100 text-green-800 rounded">Ready</span>;
      case 'processing':
        return (
          <span className="text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded flex items-center gap-1">
            <Loader2 className="w-3 h-3 animate-spin" />
            Processing
          </span>
        );
      case 'pending':
        return <span className="text-xs px-2 py-1 bg-yellow-100 text-yellow-800 rounded">Pending</span>;
      case 'failed':
        return <span className="text-xs px-2 py-1 bg-red-100 text-red-800 rounded">Failed</span>;
      default:
        return <span className="text-xs px-2 py-1 bg-gray-100 text-gray-800 rounded">{status}</span>;
    }
  };

  if (photos.length === 0) {
    return (
      <div className="text-center py-12 bg-gray-50 rounded-lg">
        <Eye className="w-12 h-12 mx-auto text-gray-400 mb-3" />
        <p className="text-gray-600">No photos in this gallery yet</p>
        <p className="text-sm text-gray-500 mt-1">Upload photos to get started</p>
      </div>
    );
  }

  return (
    <div>
      {error && (
        <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4">
          {error}
        </div>
      )}

      <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        {photos.map((photo) => (
          <div
            key={photo.id}
            className="group relative bg-white rounded-lg shadow hover:shadow-lg transition-shadow overflow-hidden"
          >
            {/* Photo Preview */}
            <div className="aspect-square bg-gray-100 relative">
              {photo.thumbnail_url ? (
                <img
                  src={photo.thumbnail_url}
                  alt={photo.original_name}
                  className="w-full h-full object-cover"
                />
              ) : (
                <div className="w-full h-full flex items-center justify-center">
                  <Loader2 className="w-8 h-8 text-gray-400 animate-spin" />
                </div>
              )}

              {/* Hover Overlay */}
              <div className="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-all flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100">
                <button
                  className="p-2 bg-white rounded-full hover:bg-gray-100 transition-colors"
                  title="View photo"
                >
                  <Eye className="w-4 h-4 text-gray-700" />
                </button>
                <button
                  onClick={() => handleDelete(photo.id, photo.original_name)}
                  disabled={deletingId === photo.id}
                  className="p-2 bg-white rounded-full hover:bg-red-50 transition-colors disabled:opacity-50"
                  title="Delete photo"
                >
                  {deletingId === photo.id ? (
                    <Loader2 className="w-4 h-4 text-red-600 animate-spin" />
                  ) : (
                    <Trash2 className="w-4 h-4 text-red-600" />
                  )}
                </button>
              </div>

              {/* Status Badge */}
              <div className="absolute top-2 right-2">
                {getStatusBadge(photo.processing_status)}
              </div>
            </div>

            {/* Photo Info */}
            <div className="p-3">
              <p className="text-sm font-medium text-gray-900 truncate" title={photo.original_name}>
                {photo.original_name}
              </p>
              <p className="text-xs text-gray-500 mt-1">
                {(photo.size_bytes / 1024 / 1024).toFixed(2)} MB
              </p>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
