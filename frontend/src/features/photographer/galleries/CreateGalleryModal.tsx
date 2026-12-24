import { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { X } from 'lucide-react';
import { apiClient, apiErrorMessage, type ApiEnvelope } from '@/lib/api';

interface Project {
  id: number;
  name: string;
  status: string;
  customer: {
    id: number;
    name: string;
  };
}

interface ProjectsResponse {
  projects: Project[];
}

interface CreateGalleryModalProps {
  projectId?: number; // Optional: if provided, use this project directly
  onClose: () => void;
  onSuccess: () => void;
}

export function CreateGalleryModal({ projectId, onClose, onSuccess }: CreateGalleryModalProps) {
  const [projects, setProjects] = useState<Project[]>([]);
  const [loadingProjects, setLoadingProjects] = useState(true);
  const [formData, setFormData] = useState({
    project_id: projectId?.toString() || '',
    title: '',
    description: '',
    status: 'draft',
    allow_downloads: false,
    expires_at: '',
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    // Only fetch projects if projectId is not provided
    if (!projectId) {
      fetchProjects();
    } else {
      setLoadingProjects(false);
    }
  }, [projectId]);

  const fetchProjects = async () => {
    try {
      setLoadingProjects(true);
      // Fetch projects that don't have galleries yet
      const response = await apiClient.get<ApiEnvelope<ProjectsResponse>>(
        '/photographer/projects?status=active&without_gallery=1'
      );
      setProjects(response.data.data.projects || []);
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setLoadingProjects(false);
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);

    try {
      await apiClient.post('/photographer/galleries', {
        project_id: parseInt(formData.project_id),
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
          <h2 className="text-2xl font-bold text-gray-900">Create New Gallery</h2>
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

          {/* Project Selection */}
          {!projectId && (
            <div>
              <Label htmlFor="project_id">Select Project *</Label>
              {loadingProjects ? (
                <div className="mt-1 text-sm text-gray-500">Loading projects...</div>
              ) : projects.length === 0 ? (
                <div className="mt-1 text-sm text-amber-600 bg-amber-50 border border-amber-200 rounded px-3 py-2">
                  No available projects. All your active projects already have galleries, or you need to create a project first.
                </div>
              ) : (
                <>
                  <select
                    id="project_id"
                    value={formData.project_id}
                    onChange={(e) => setFormData({ ...formData, project_id: e.target.value })}
                    required
                    className="mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    <option value="">Choose a project...</option>
                    {projects.map((project) => (
                      <option key={project.id} value={project.id}>
                        {project.name} - {project.customer.name}
                      </option>
                    ))}
                  </select>
                  <p className="text-xs text-gray-500 mt-1">
                    Each project can have only one gallery
                  </p>
                </>
              )}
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
              placeholder="e.g., Wedding Photos - John & Jane"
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
            <Label htmlFor="expires_at">Expiry Date (Optional)</Label>
            <Input
              id="expires_at"
              type="date"
              value={formData.expires_at}
              onChange={(e) => setFormData({ ...formData, expires_at: e.target.value })}
              min={new Date().toISOString().split('T')[0]}
              className="mt-1"
            />
            <p className="text-xs text-gray-500 mt-1">
              Gallery will be automatically hidden after this date
            </p>
          </div>

          {/* Actions */}
          <div className="flex gap-3 pt-4">
            <Button
              type="submit"
              disabled={
                loading || 
                loadingProjects || 
                !formData.project_id ||
                (!projectId && projects.length === 0)
              }
              className="flex-1"
            >
              {loading ? 'Creating...' : 'Create Gallery'}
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
