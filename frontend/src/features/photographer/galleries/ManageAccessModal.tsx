import { useState, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { X, UserPlus, Trash2, AlertCircle } from 'lucide-react';
import {
  getGalleryAccess,
  getAvailableCustomers,
  grantAccess,
  revokeAccess,
  type GalleryAccessItem,
  type GalleryAccessCustomer,
} from '@/services/galleryAccessService';

interface ManageAccessModalProps {
  galleryId: number;
  galleryName: string;
  onClose: () => void;
}

export function ManageAccessModal({ galleryId, galleryName, onClose }: ManageAccessModalProps) {
  const [accessList, setAccessList] = useState<GalleryAccessItem[]>([]);
  const [availableCustomers, setAvailableCustomers] = useState<GalleryAccessCustomer[]>([]);
  const [selectedCustomerId, setSelectedCustomerId] = useState<number | null>(null);
  const [stats, setStats] = useState({ total: 0, active: 0, revoked: 0 });
  const [loading, setLoading] = useState(true);
  const [actionLoading, setActionLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  useEffect(() => {
    fetchData();
  }, [galleryId]);

  const fetchData = async () => {
    try {
      setLoading(true);
      const [accessData, customersData] = await Promise.all([
        getGalleryAccess(galleryId),
        getAvailableCustomers(galleryId),
      ]);

      setAccessList(accessData.data.access_list);
      setStats({
        total: accessData.data.total_customers,
        active: accessData.data.active_customers,
        revoked: accessData.data.revoked_customers,
      });
      setAvailableCustomers(customersData.data.customers);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to load data');
    } finally {
      setLoading(false);
    }
  };

  const handleGrantAccess = async () => {
    if (!selectedCustomerId) return;

    setActionLoading(true);
    setError(null);
    setSuccess(null);

    try {
      await grantAccess(galleryId, selectedCustomerId);
      setSuccess('Access granted successfully');
      setSelectedCustomerId(null);
      await fetchData(); // Refresh data
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to grant access');
    } finally {
      setActionLoading(false);
    }
  };

  const handleRevokeAccess = async (customerId: number, customerName: string) => {
    if (!confirm(`Are you sure you want to revoke access for ${customerName}?`)) {
      return;
    }

    setActionLoading(true);
    setError(null);
    setSuccess(null);

    try {
      await revokeAccess(galleryId, customerId);
      setSuccess('Access revoked successfully');
      await fetchData(); // Refresh data
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to revoke access');
    } finally {
      setActionLoading(false);
    }
  };

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
      <div className="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
        {/* Header */}
        <div className="flex items-center justify-between p-6 border-b border-gray-200">
          <div>
            <h2 className="text-2xl font-bold text-gray-900">Manage Customer Access</h2>
            <p className="text-sm text-gray-600 mt-1">{galleryName}</p>
          </div>
          <button
            onClick={onClose}
            className="text-gray-400 hover:text-gray-600 transition-colors"
          >
            <X className="w-6 h-6" />
          </button>
        </div>

        <div className="p-6 space-y-6">
          {/* Stats */}
          <div className="grid grid-cols-3 gap-4">
            <div className="bg-blue-50 rounded-lg p-4">
              <div className="text-2xl font-bold text-blue-900">{stats.total}</div>
              <div className="text-sm text-blue-700 mt-1">Total Customers</div>
            </div>
            <div className="bg-green-50 rounded-lg p-4">
              <div className="text-2xl font-bold text-green-900">{stats.active}</div>
              <div className="text-sm text-green-700 mt-1">Active Access</div>
            </div>
            <div className="bg-gray-50 rounded-lg p-4">
              <div className="text-2xl font-bold text-gray-900">{stats.revoked}</div>
              <div className="text-sm text-gray-700 mt-1">Revoked Access</div>
            </div>
          </div>

          {/* Messages */}
          {error && (
            <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded flex items-start gap-2">
              <AlertCircle className="w-5 h-5 flex-shrink-0 mt-0.5" />
              <span>{error}</span>
            </div>
          )}

          {success && (
            <div className="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
              {success}
            </div>
          )}

          {/* Grant Access Section */}
          <div className="bg-gray-50 rounded-lg p-4">
            <h3 className="text-lg font-semibold text-gray-900 mb-3">Grant Access</h3>
            <div className="flex gap-3">
              <select
                value={selectedCustomerId || ''}
                onChange={(e) => setSelectedCustomerId(Number(e.target.value) || null)}
                className="flex-1 rounded-md border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                disabled={actionLoading || availableCustomers.length === 0}
              >
                <option value="">
                  {availableCustomers.length === 0
                    ? 'No customers available'
                    : 'Select a customer...'}
                </option>
                {availableCustomers.map((customer) => (
                  <option key={customer.id} value={customer.id}>
                    {customer.name} ({customer.email})
                  </option>
                ))}
              </select>
              <Button
                onClick={handleGrantAccess}
                disabled={!selectedCustomerId || actionLoading}
              >
                <UserPlus className="w-4 h-4 mr-2" />
                Grant Access
              </Button>
            </div>
          </div>

          {/* Access List */}
          <div>
            <h3 className="text-lg font-semibold text-gray-900 mb-3">Customers with Access</h3>

            {loading ? (
              <div className="text-center py-8 text-gray-600">Loading...</div>
            ) : accessList.length === 0 ? (
              <div className="text-center py-8 text-gray-500">
                No customers have access to this gallery yet
              </div>
            ) : (
              <div className="border border-gray-200 rounded-lg overflow-hidden">
                <table className="w-full">
                  <thead className="bg-gray-50">
                    <tr>
                      <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Customer
                      </th>
                      <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Email
                      </th>
                      <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Status
                      </th>
                      <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Granted
                      </th>
                      <th className="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Actions
                      </th>
                    </tr>
                  </thead>
                  <tbody className="bg-white divide-y divide-gray-200">
                    {accessList.map((access) => (
                      <tr key={access.id}>
                        <td className="px-4 py-3 whitespace-nowrap">
                          <div className="text-sm font-medium text-gray-900">
                            {access.customer.name}
                          </div>
                        </td>
                        <td className="px-4 py-3 whitespace-nowrap">
                          <div className="text-sm text-gray-600">{access.customer.email}</div>
                        </td>
                        <td className="px-4 py-3 whitespace-nowrap">
                          <span
                            className={`px-2 py-1 text-xs font-semibold rounded ${
                              access.status === 'active'
                                ? 'bg-green-100 text-green-800'
                                : 'bg-gray-100 text-gray-800'
                            }`}
                          >
                            {access.status}
                          </span>
                        </td>
                        <td className="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                          {new Date(access.granted_at).toLocaleDateString()}
                        </td>
                        <td className="px-4 py-3 whitespace-nowrap text-right text-sm">
                          {access.status === 'active' && (
                            <button
                              onClick={() =>
                                handleRevokeAccess(access.customer.id, access.customer.name)
                              }
                              disabled={actionLoading}
                              className="text-red-600 hover:text-red-900 disabled:opacity-50 inline-flex items-center gap-1"
                            >
                              <Trash2 className="w-4 h-4" />
                              Revoke
                            </button>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>

          {/* Close Button */}
          <div className="flex justify-end pt-4 border-t border-gray-200">
            <Button onClick={onClose} variant="outline">
              Close
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}
