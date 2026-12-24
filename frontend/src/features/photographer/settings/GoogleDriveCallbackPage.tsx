import { useEffect, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { Loader2, CheckCircle, XCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';

export function GoogleDriveCallbackPage() {
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const [status, setStatus] = useState<'processing' | 'success' | 'error'>('processing');
  const [message, setMessage] = useState('Connecting to Google Drive...');

  useEffect(() => {
    // Check for error in URL params
    const error = searchParams.get('error');
    const success = searchParams.get('success');
    
    if (error) {
      setStatus('error');
      setMessage(decodeURIComponent(error));
      return;
    }

    if (success === '1') {
      // Backend successfully processed the OAuth callback
      setStatus('success');
      setMessage('Successfully connected to Google Drive!');
      
      // Redirect to settings page after 2 seconds
      setTimeout(() => {
        navigate('/studio/settings/google-drive');
      }, 2000);
    } else {
      // Invalid or missing parameters
      setStatus('error');
      setMessage('Invalid callback parameters. Please try connecting again.');
    }
  }, [searchParams, navigate]);

  return (
    <div className="min-h-screen flex items-center justify-center bg-gray-50">
      <div className="bg-white rounded-lg shadow-xl p-12 max-w-md w-full text-center">
        {status === 'processing' && (
          <>
            <Loader2 className="w-16 h-16 mx-auto text-blue-600 animate-spin mb-6" />
            <h2 className="text-2xl font-bold text-gray-900 mb-2">Connecting...</h2>
            <p className="text-gray-600">{message}</p>
          </>
        )}

        {status === 'success' && (
          <>
            <CheckCircle className="w-16 h-16 mx-auto text-green-600 mb-6" />
            <h2 className="text-2xl font-bold text-gray-900 mb-2">Success!</h2>
            <p className="text-gray-600 mb-6">{message}</p>
            <p className="text-sm text-gray-500">Redirecting to settings...</p>
          </>
        )}

        {status === 'error' && (
          <>
            <XCircle className="w-16 h-16 mx-auto text-red-600 mb-6" />
            <h2 className="text-2xl font-bold text-gray-900 mb-2">Connection Failed</h2>
            <p className="text-gray-600 mb-6">{message}</p>
            <Button onClick={() => navigate('/studio/settings/google-drive')}>
              Back to Settings
            </Button>
          </>
        )}
      </div>
    </div>
  );
}
