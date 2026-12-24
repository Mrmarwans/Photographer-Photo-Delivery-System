import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { CheckCircle, XCircle, ExternalLink, AlertCircle, Loader2 } from 'lucide-react';
import { apiClient, apiErrorMessage, type ApiEnvelope } from '@/lib/api';

interface ConnectionStatus {
  connected: boolean;
  email?: string;
  connected_at?: string;
  root_folder?: {
    id: string;
    name: string;
  };
}

export function GoogleDriveSettingsPage() {
  const [status, setStatus] = useState<ConnectionStatus | null>(null);
  const [loading, setLoading] = useState(true);
  const [actionLoading, setActionLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  useEffect(() => {
    fetchStatus();
  }, []);

  const fetchStatus = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await apiClient.get<ApiEnvelope<ConnectionStatus>>(
        '/photographer/google-drive/status'
      );
      setStatus(response.data.data);
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setLoading(false);
    }
  };

  const handleConnect = async () => {
    try {
      setActionLoading(true);
      setError(null);
      
      // Get authorization URL from backend
      const response = await apiClient.get<ApiEnvelope<{ authorization_url: string }>>(
        '/photographer/google-drive/connect'
      );
      
      const authUrl = response.data.data.authorization_url;
      
      // Redirect to Google OAuth page
      window.location.href = authUrl;
    } catch (err) {
      setError(apiErrorMessage(err));
      setActionLoading(false);
    }
  };

  const handleDisconnect = async () => {
    if (!confirm('Are you sure you want to disconnect Google Drive? This will not delete your photos, but you won\'t be able to upload new ones until you reconnect.')) {
      return;
    }

    try {
      setActionLoading(true);
      setError(null);
      setSuccess(null);

      await apiClient.delete('/photographer/google-drive/disconnect');
      
      setSuccess('Google Drive disconnected successfully');
      fetchStatus(); // Refresh status
      
      setTimeout(() => setSuccess(null), 3000);
    } catch (err) {
      setError(apiErrorMessage(err));
    } finally {
      setActionLoading(false);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <Loader2 className="w-8 h-8 text-gray-600 animate-spin" />
      </div>
    );
  }

  return (
    <div className="container mx-auto px-4 py-8 max-w-4xl">
      <div className="mb-8">
        <h1 className="text-3xl font-bold text-gray-900">Google Drive Settings</h1>
        <p className="text-gray-600 mt-2">
          Connect your Google Drive account to store and manage your photos
        </p>
      </div>

      {/* Success/Error Messages */}
      {success && (
        <div className="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-6">
          {success}
        </div>
      )}

      {error && (
        <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-6">
          {error}
        </div>
      )}

      {/* Connection Status Card */}
      <div className="bg-white rounded-lg shadow-lg p-8 mb-6">
        <div className="flex items-start justify-between mb-6">
          <div className="flex items-center gap-4">
            {/* Google Drive Logo */}
            <div className="w-16 h-16 flex items-center justify-center bg-blue-50 rounded-lg">
              <svg className="w-10 h-10" viewBox="0 0 87.3 78" xmlns="http://www.w3.org/2000/svg">
                <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                <path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44a9.06 9.06 0 0 0 -1.2 4.5h27.5z" fill="#00ac47"/>
                <path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
                <path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
                <path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
                <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
              </svg>
            </div>

            {/* Status Info */}
            <div>
              <h2 className="text-2xl font-semibold text-gray-900 mb-1">Google Drive</h2>
              {status?.connected ? (
                <div className="flex items-center gap-2 text-green-600">
                  <CheckCircle className="w-5 h-5" />
                  <span className="font-medium">Connected</span>
                </div>
              ) : (
                <div className="flex items-center gap-2 text-gray-500">
                  <XCircle className="w-5 h-5" />
                  <span className="font-medium">Not Connected</span>
                </div>
              )}
            </div>
          </div>

          {/* Action Button */}
          <div>
            {status?.connected ? (
              <Button
                onClick={handleDisconnect}
                disabled={actionLoading}
                variant="outline"
              >
                {actionLoading ? (
                  <>
                    <Loader2 className="w-4 h-4 mr-2 animate-spin" />
                    Disconnecting...
                  </>
                ) : (
                  'Disconnect'
                )}
              </Button>
            ) : (
              <Button onClick={handleConnect} disabled={actionLoading}>
                {actionLoading ? (
                  <>
                    <Loader2 className="w-4 h-4 mr-2 animate-spin" />
                    Connecting...
                  </>
                ) : (
                  <>
                    <ExternalLink className="w-4 h-4 mr-2" />
                    Connect Google Drive
                  </>
                )}
              </Button>
            )}
          </div>
        </div>

        {/* Connected Account Details */}
        {status?.connected && (
          <div className="border-t border-gray-200 pt-6">
            <h3 className="text-sm font-semibold text-gray-900 mb-4">Connection Details</h3>
            <div className="space-y-3">
              {status.email && (
                <div className="flex items-start gap-3">
                  <div className="text-sm font-medium text-gray-500 w-32">Account:</div>
                  <div className="text-sm text-gray-900">{status.email}</div>
                </div>
              )}
              {status.connected_at && (
                <div className="flex items-start gap-3">
                  <div className="text-sm font-medium text-gray-500 w-32">Connected:</div>
                  <div className="text-sm text-gray-900">
                    {new Date(status.connected_at).toLocaleString()}
                  </div>
                </div>
              )}
              {status.root_folder && (
                <div className="flex items-start gap-3">
                  <div className="text-sm font-medium text-gray-500 w-32">Root Folder:</div>
                  <div className="text-sm text-gray-900">{status.root_folder.name}</div>
                </div>
              )}
            </div>
          </div>
        )}
      </div>

      {/* Information Box */}
      <div className="bg-blue-50 border border-blue-200 rounded-lg p-6">
        <div className="flex items-start gap-3">
          <AlertCircle className="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" />
          <div>
            <h3 className="font-semibold text-blue-900 mb-2">About Google Drive Integration</h3>
            <ul className="text-sm text-blue-800 space-y-1.5">
              <li>• Your photos are stored securely in your own Google Drive account</li>
              <li>• We only access the folders created for your galleries</li>
              <li>• You maintain full ownership and control of your photos</li>
              <li>• Disconnecting will not delete your photos from Google Drive</li>
              <li>• You can reconnect at any time without losing data</li>
            </ul>
          </div>
        </div>
      </div>

      {/* Not Connected Guide */}
      {!status?.connected && (
        <div className="bg-white rounded-lg shadow p-6 mt-6">
          <h3 className="text-lg font-semibold text-gray-900 mb-4">How to Connect</h3>
          <ol className="space-y-3 text-sm text-gray-700">
            <li className="flex items-start gap-3">
              <span className="flex-shrink-0 w-6 h-6 bg-blue-100 text-blue-700 rounded-full flex items-center justify-center font-semibold text-xs">
                1
              </span>
              <span>Click the "Connect Google Drive" button above</span>
            </li>
            <li className="flex items-start gap-3">
              <span className="flex-shrink-0 w-6 h-6 bg-blue-100 text-blue-700 rounded-full flex items-center justify-center font-semibold text-xs">
                2
              </span>
              <span>Sign in to your Google account (or select an account if already signed in)</span>
            </li>
            <li className="flex items-start gap-3">
              <span className="flex-shrink-0 w-6 h-6 bg-blue-100 text-blue-700 rounded-full flex items-center justify-center font-semibold text-xs">
                3
              </span>
              <span>Grant permission for the app to access your Google Drive</span>
            </li>
            <li className="flex items-start gap-3">
              <span className="flex-shrink-0 w-6 h-6 bg-blue-100 text-blue-700 rounded-full flex items-center justify-center font-semibold text-xs">
                4
              </span>
              <span>You'll be redirected back here with a connected account</span>
            </li>
          </ol>
        </div>
      )}
    </div>
  );
}
