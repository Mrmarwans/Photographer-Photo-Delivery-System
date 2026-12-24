import { useCallback, useState } from 'react';
import { Upload, X, CheckCircle, AlertCircle, Loader2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { apiClient, apiErrorMessage } from '@/lib/api';

interface UploadFile {
  id: string;
  file: File;
  progress: number;
  status: 'pending' | 'uploading' | 'success' | 'error';
  error?: string;
}

interface PhotoUploadZoneProps {
  galleryId: number;
  onUploadComplete: () => void;
}

export function PhotoUploadZone({ galleryId, onUploadComplete }: PhotoUploadZoneProps) {
  const [uploadFiles, setUploadFiles] = useState<UploadFile[]>([]);
  const [isDragging, setIsDragging] = useState(false);
  const [isUploading, setIsUploading] = useState(false);

  const handleDragOver = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    setIsDragging(true);
  }, []);

  const handleDragLeave = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    setIsDragging(false);
  }, []);

  const handleDrop = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    setIsDragging(false);

    const files = Array.from(e.dataTransfer.files).filter((file) =>
      file.type.startsWith('image/')
    );

    if (files.length > 0) {
      addFiles(files);
    }
  }, []);

  const handleFileSelect = useCallback((e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    if (files.length > 0) {
      addFiles(files);
    }
    // Reset input value to allow selecting same files again
    e.target.value = '';
  }, []);

  const addFiles = (files: File[]) => {
    const newUploadFiles: UploadFile[] = files.map((file) => ({
      id: `${Date.now()}-${Math.random()}`,
      file,
      progress: 0,
      status: 'pending',
    }));

    setUploadFiles((prev) => [...prev, ...newUploadFiles]);
  };

  const removeFile = (id: string) => {
    setUploadFiles((prev) => prev.filter((f) => f.id !== id));
  };

  const uploadPhotos = async () => {
    setIsUploading(true);

    // Filter only pending files
    const filesToUpload = uploadFiles.filter((f) => f.status === 'pending');

    for (const uploadFile of filesToUpload) {
      try {
        // Update status to uploading
        setUploadFiles((prev) =>
          prev.map((f) => (f.id === uploadFile.id ? { ...f, status: 'uploading' } : f))
        );

        // Create FormData
        const formData = new FormData();
        formData.append('photos[]', uploadFile.file);

        // Upload with progress tracking
        await apiClient.post(`/photographer/galleries/${galleryId}/photos`, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
          onUploadProgress: (progressEvent) => {
            const progress = progressEvent.total
              ? Math.round((progressEvent.loaded * 100) / progressEvent.total)
              : 0;

            setUploadFiles((prev) =>
              prev.map((f) => (f.id === uploadFile.id ? { ...f, progress } : f))
            );
          },
        });

        // Mark as success
        setUploadFiles((prev) =>
          prev.map((f) =>
            f.id === uploadFile.id ? { ...f, status: 'success', progress: 100 } : f
          )
        );
      } catch (err) {
        // Mark as error
        setUploadFiles((prev) =>
          prev.map((f) =>
            f.id === uploadFile.id
              ? { ...f, status: 'error', error: apiErrorMessage(err) }
              : f
          )
        );
      }
    }

    setIsUploading(false);

    // Check if all uploads were successful
    const allSuccess = uploadFiles.every((f) => f.status === 'success');
    if (allSuccess) {
      onUploadComplete();
      // Clear the list after a short delay
      setTimeout(() => setUploadFiles([]), 1000);
    }
  };

  const retryFailed = () => {
    setUploadFiles((prev) =>
      prev.map((f) => (f.status === 'error' ? { ...f, status: 'pending', error: undefined } : f))
    );
  };

  const clearCompleted = () => {
    setUploadFiles((prev) => prev.filter((f) => f.status !== 'success'));
  };

  const hasFiles = uploadFiles.length > 0;
  const hasPending = uploadFiles.some((f) => f.status === 'pending');
  const hasFailed = uploadFiles.some((f) => f.status === 'error');
  const hasSuccess = uploadFiles.some((f) => f.status === 'success');

  return (
    <div className="space-y-4">
      {/* Drop Zone */}
      <div
        onDragOver={handleDragOver}
        onDragLeave={handleDragLeave}
        onDrop={handleDrop}
        className={`border-2 border-dashed rounded-lg p-12 text-center transition-colors ${
          isDragging
            ? 'border-blue-500 bg-blue-50'
            : 'border-gray-300 hover:border-gray-400'
        }`}
      >
        <Upload className="w-12 h-12 mx-auto text-gray-400 mb-4" />
        <h3 className="text-lg font-semibold text-gray-900 mb-2">
          Drop photos here or click to browse
        </h3>
        <p className="text-sm text-gray-600 mb-4">
          Supports: JPG, PNG, GIF (Max 10MB per file)
        </p>
        <input
          type="file"
          multiple
          accept="image/*"
          onChange={handleFileSelect}
          className="hidden"
          id="file-upload"
        />
        <label htmlFor="file-upload">
          <Button type="button" onClick={() => document.getElementById('file-upload')?.click()}>
            Select Photos
          </Button>
        </label>
      </div>

      {/* File List */}
      {hasFiles && (
        <div className="bg-white rounded-lg shadow p-4">
          <div className="flex items-center justify-between mb-4">
            <h3 className="font-semibold text-gray-900">
              {uploadFiles.length} Photo{uploadFiles.length !== 1 ? 's' : ''}
            </h3>
            <div className="flex gap-2">
              {hasSuccess && (
                <Button variant="outline" onClick={clearCompleted}>
                  Clear Completed
                </Button>
              )}
              {hasFailed && (
                <Button variant="outline" onClick={retryFailed}>
                  Retry Failed
                </Button>
              )}
              {hasPending && !isUploading && (
                <Button onClick={uploadPhotos}>
                  <Upload className="w-4 h-4 mr-2" />
                  Upload {uploadFiles.filter((f) => f.status === 'pending').length} Photo
                  {uploadFiles.filter((f) => f.status === 'pending').length !== 1 ? 's' : ''}
                </Button>
              )}
            </div>
          </div>

          <div className="space-y-2 max-h-96 overflow-y-auto">
            {uploadFiles.map((uploadFile) => (
              <div
                key={uploadFile.id}
                className="flex items-center gap-3 p-3 border border-gray-200 rounded-lg"
              >
                {/* Preview */}
                <div className="w-16 h-16 flex-shrink-0 bg-gray-100 rounded overflow-hidden">
                  <img
                    src={URL.createObjectURL(uploadFile.file)}
                    alt={uploadFile.file.name}
                    className="w-full h-full object-cover"
                  />
                </div>

                {/* Info */}
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-medium text-gray-900 truncate">
                    {uploadFile.file.name}
                  </p>
                  <p className="text-xs text-gray-500">
                    {(uploadFile.file.size / 1024 / 1024).toFixed(2)} MB
                  </p>

                  {/* Progress Bar */}
                  {uploadFile.status === 'uploading' && (
                    <div className="mt-2">
                      <div className="w-full bg-gray-200 rounded-full h-1.5">
                        <div
                          className="bg-blue-600 h-1.5 rounded-full transition-all"
                          style={{ width: `${uploadFile.progress}%` }}
                        />
                      </div>
                      <p className="text-xs text-gray-500 mt-1">{uploadFile.progress}%</p>
                    </div>
                  )}

                  {/* Error Message */}
                  {uploadFile.status === 'error' && uploadFile.error && (
                    <p className="text-xs text-red-600 mt-1">{uploadFile.error}</p>
                  )}
                </div>

                {/* Status Icon */}
                <div className="flex-shrink-0">
                  {uploadFile.status === 'pending' && (
                    <button
                      onClick={() => removeFile(uploadFile.id)}
                      className="text-gray-400 hover:text-gray-600"
                    >
                      <X className="w-5 h-5" />
                    </button>
                  )}
                  {uploadFile.status === 'uploading' && (
                    <Loader2 className="w-5 h-5 text-blue-600 animate-spin" />
                  )}
                  {uploadFile.status === 'success' && (
                    <CheckCircle className="w-5 h-5 text-green-600" />
                  )}
                  {uploadFile.status === 'error' && (
                    <AlertCircle className="w-5 h-5 text-red-600" />
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
