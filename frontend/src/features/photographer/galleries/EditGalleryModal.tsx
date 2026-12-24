import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { X } from 'lucide-react';
import { apiClient, apiErrorMessage, type ApiEnvelope } from '@/lib/api';

interface Gallery {
  id: number;
  title: string;
  description: string | null;
  status: string;
  allow_downloads: boolean;
  expires_at: string | null;
}

interface EditGalleryModalProps {
  gallery: Gallery;
  onClose: () => void;
  onSuccess: () => void;
}

export function EditGalleryModal({ gallery, onClose, onSuccess }: EditGalleryModalProps) {
  const [formData, setFormData] = useState({
    title: gallery.title,
    description: gallery.description || '',
    status: gallery.status,
    allow_downloads: gallery.allow_downloads,
    expires_at: gallery.expires_at ? gallery.expires_at.split('T')[0] : '',
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);

    try {
      await apiClient.put<ApiEnvelope<Gallery>>(`/photographer/galleries/${gallery.id}`, {
        title: formData.title,
        description: formData.description || null,
        status: formData.status,
        allow_downloads: formData.allow_downloads,
        expires_at: formData.expires_at ? `${formData.expires_at}T23:59:59Z` : null,
      });

      onSuccess();
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div className="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between p-6 border-b border-gray-200">
          <h2 className="text-2xl font-bold text-gray-900">Edit Gallery</h2>
          <button
            onClick={onClose}
            className="text-gray-400 hover:text-gray-600 transition-colors"
          >
            <X className="w-6 h-6" />
          </button>
        </div>

        {/* Form */}
        <form onSubmit={handleSubmit} className="p-6 space-y-6">
          {error && (
            <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
              {error}
            </div>
          )}

          {/* Title */}
          <div>
            <Label htmlFor="title">Gallery Title *</Label>
            <Input
              id="title"
              type="text"
              value={formData.title}
              onChange={(e) => setFormData({ ...formData, title: e.target.value })}
              required
              maxLength={200}
              className="mt-1"
            />
          </div>

          {/* Description */}
          <div>
            <Label htmlFor="description">Description</Label>
            <textarea
              id="description"
              value={formData.description}
              onChange={(e) => setFormData({ ...formData, description: e.target.value })}
              rows={4}
              maxLength={5000}
              className="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="Describe this gallery..."
            />
          </div>

          {/* Status */}
          <div>
            <Label htmlFor="status">Status *</Label>
            <select
              id="status"
              value={formData.status}
              onChange={(e) => setFormData({ ...formData, status: e.target.value })}
              className="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="draft">Draft</option>
              <option value="published">Published</option>
            </select>
            <p className="text-xs text-gray-500 mt-1">
              Draft galleries are hidden from customers
            </p>
          </div>

          {/* Allow Downloads */}
          <div className="flex items-center gap-3">
            <input
              id="allow_downloads"
              type="checkbox"
              checked={formData.allow_downloads}
              onChange={(e) => setFormData({ ...formData, allow_downloads: e.target.checked })}
              className="w-4 h-4 text-blue-600 rounded focus:ring-2 focus:ring-blue-500"
            />
            <Label htmlFor="allow_downloads" className="cursor-pointer">
              Allow customers to download photos
            </Label>
          </div>

          {/* Expiry Date */}
          <div>
            <Label htmlFor="expires_at">Expiry Date</Label>
            <Input
              id="expires_at"
              type="date"
              value={formData.expires_at}
              onChange={(e) => setFormData({ ...formData, expires_at: e.target.value })}
              className="mt-1"
            />
            <p className="text-xs text-gray-500 mt-1">
              Gallery will be automatically hidden after this date
            </p>
          </div>

          {/* Actions */}
          <div className="flex gap-3 pt-4">
            <Button type="submit" disabled={loading} className="flex-1">
              {loading ? 'Saving...' : 'Save Changes'}
            </Button>
            <Button type="button" variant="outline" onClick={onClose} className="flex-1">
              Cancel
            </Button>
          </div>
        </form>
      </div>
    </div>
  );
}
