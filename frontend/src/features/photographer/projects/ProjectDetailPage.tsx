import { useEffect, useState } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { ArrowLeft, Plus, Folder } from 'lucide-react';
import { apiClient, apiErrorMessage, type ApiEnvelope } from '@/lib/api';
import { CreateGalleryModal } from '../galleries/CreateGalleryModal';

interface Project {
  id: number;
  name: string;
  description: string | null;
  status: string;
  shoot_date: string;
  created_at: string;
  customer: {
    id: number;
    user: {
      name: string;
      email: string;
    };
  };
  gallery: {
    id: number;
    title: string;
    status: string;
    photos_count: number;
  } | null;
}

export function ProjectDetailPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const navigate = useNavigate();
  const [project, setProject] = useState<Project | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [showCreateGallery, setShowCreateGallery] = useState(false);

  useEffect(() => {
    fetchProject();
  }, [projectId]);

  const fetchProject = async () => {
    try {
      setLoading(true);
      const response = await apiClient.get<ApiEnvelope<Project>>(
        `/photographer/projects/${projectId}`
      );
      setProject(response.data.data);
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  const handleGalleryCreated = () => {
    setShowCreateGallery(false);
    fetchProject(); // Refresh to show new gallery
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'completed':
        return 'bg-green-100 text-green-800';
      case 'in_progress':
        return 'bg-blue-100 text-blue-800';
      case 'planning':
        return 'bg-yellow-100 text-yellow-800';
      default:
        return 'bg-gray-100 text-gray-800';
    }
  };

  const formatStatus = (status: string) => {
    return status.replace('_', ' ').replace(/\b\w/g, (l) => l.toUpperCase());
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-gray-600">Loading project...</div>
      </div>
    );
  }

  if (error || !project) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-red-600">Error: {error || 'Project not found'}</div>
      </div>
    );
  }

  return (
    <div className="container mx-auto px-4 py-8">
      {/* Header */}
      <div className="mb-8">
        <Button variant="outline" onClick={() => navigate('/studio/projects')} className="mb-4">
          <ArrowLeft className="w-4 h-4 mr-2" />
          Back to Projects
        </Button>

        <div className="flex items-start justify-between">
          <div>
            <div className="flex items-center gap-3 mb-2">
              <h1 className="text-3xl font-bold text-gray-900">{project.name}</h1>
              <span
                className={`px-3 py-1 text-sm font-semibold rounded ${getStatusColor(
                  project.status
                )}`}
              >
                {formatStatus(project.status)}
              </span>
            </div>
            {project.description && (
              <p className="text-gray-600 mt-2">{project.description}</p>
            )}
          </div>
        </div>
      </div>

      {/* Project Info */}
      <div className="bg-white rounded-lg shadow p-6 mb-8">
        <h2 className="text-lg font-semibold text-gray-900 mb-4">Project Information</h2>
        <div className="grid grid-cols-2 gap-6">
          <div>
            <label className="text-sm font-medium text-gray-500">Customer</label>
            <div className="mt-1">
              <p className="text-gray-900">{project.customer.user.name}</p>
              <p className="text-sm text-gray-500">{project.customer.user.email}</p>
            </div>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Shoot Date</label>
            <p className="text-gray-900 mt-1">
              {new Date(project.shoot_date).toLocaleDateString()}
            </p>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Created</label>
            <p className="text-gray-900 mt-1">
              {new Date(project.created_at).toLocaleDateString()}
            </p>
          </div>
          <div>
            <label className="text-sm font-medium text-gray-500">Status</label>
            <p className="text-gray-900 mt-1">{formatStatus(project.status)}</p>
          </div>
        </div>
      </div>

      {/* Gallery Section */}
      <div className="bg-white rounded-lg shadow p-6">
        <div className="flex items-center justify-between mb-4">
          <h2 className="text-lg font-semibold text-gray-900">Gallery</h2>
          {!project.gallery && (
            <Button onClick={() => setShowCreateGallery(true)}>
              <Plus className="w-4 h-4 mr-2" />
              Create Gallery
            </Button>
          )}
        </div>

        {project.gallery ? (
          <Link
            to={`/studio/galleries/${project.gallery.id}`}
            className="block border border-gray-200 rounded-lg p-4 hover:border-blue-500 hover:shadow-md transition-all"
          >
            <div className="flex items-start justify-between">
              <div className="flex items-start gap-3">
                <Folder className="w-10 h-10 text-blue-600 flex-shrink-0" />
                <div>
                  <h3 className="font-semibold text-gray-900 mb-1">{project.gallery.title}</h3>
                  <div className="flex items-center gap-4 text-sm text-gray-500">
                    <span>{project.gallery.photos_count} photos</span>
                    <span
                      className={`px-2 py-0.5 text-xs font-semibold rounded ${
                        project.gallery.status === 'published'
                          ? 'bg-green-100 text-green-800'
                          : 'bg-gray-100 text-gray-800'
                      }`}
                    >
                      {project.gallery.status}
                    </span>
                  </div>
                </div>
              </div>
              <Button variant="outline">
                View Gallery
              </Button>
            </div>
          </Link>
        ) : (
          <div className="text-center py-12 border-2 border-dashed border-gray-300 rounded-lg">
            <Folder className="w-16 h-16 mx-auto text-gray-400 mb-4" />
            <h3 className="text-lg font-semibold text-gray-900 mb-2">No gallery yet</h3>
            <p className="text-gray-600 mb-6">Create a gallery for this project to upload photos</p>
            <Button onClick={() => setShowCreateGallery(true)}>
              <Plus className="w-4 h-4 mr-2" />
              Create Gallery
            </Button>
          </div>
        )}
      </div>

      {/* Create Gallery Modal */}
      {showCreateGallery && (
        <CreateGalleryModal
          projectId={project.id}
          onClose={() => setShowCreateGallery(false)}
          onSuccess={handleGalleryCreated}
        />
      )}
    </div>
  );
}
