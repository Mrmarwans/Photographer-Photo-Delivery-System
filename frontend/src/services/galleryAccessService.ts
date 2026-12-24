import { apiClient, type ApiEnvelope } from '@/lib/api';

export interface GalleryAccessCustomer {
  id: number;
  name: string;
  email: string;
  phone?: string;
}

export interface GalleryAccessItem {
  id: number;
  customer: GalleryAccessCustomer;
  status: 'active' | 'revoked';
  granted_at: string;
  revoked_at: string | null;
}

export interface GalleryAccessResponse {
  gallery_id: number;
  gallery_name: string;
  total_customers: number;
  active_customers: number;
  revoked_customers: number;
  access_list: GalleryAccessItem[];
}

export interface AvailableCustomersResponse {
  gallery_id: number;
  gallery_name: string;
  total_available: number;
  customers: GalleryAccessCustomer[];
}

export interface GrantAccessResponse {
  access_id: number;
  gallery_id: number;
  gallery_name: string;
  customer: GalleryAccessCustomer;
  status: string;
  granted_at: string;
}

export interface RevokeAccessResponse {
  access_id: number;
  gallery_id: number;
  customer_id: number;
  status: string;
  revoked_at: string;
}

export interface BulkGrantResponse {
  gallery_id: number;
  gallery_name: string;
  summary: {
    total_requested: number;
    newly_granted: number;
    reactivated: number;
    skipped_already_active: number;
  };
  granted_customer_ids: number[];
  reactivated_customer_ids: number[];
  skipped_customer_ids: number[];
}

export interface BulkRevokeResponse {
  gallery_id: number;
  gallery_name: string;
  summary: {
    total_requested: number;
    revoked_count: number;
  };
}

/**
 * Get gallery access list
 */
export const getGalleryAccess = async (
  galleryId: number
): Promise<ApiEnvelope<GalleryAccessResponse>> => {
  const response = await apiClient.get(`/photographer/galleries/${galleryId}/access`);
  return response.data;
};

/**
 * Get available customers (not yet granted access)
 */
export const getAvailableCustomers = async (
  galleryId: number
): Promise<ApiEnvelope<AvailableCustomersResponse>> => {
  const response = await apiClient.get(
    `/photographer/galleries/${galleryId}/access/available`
  );
  return response.data;
};

/**
 * Grant access to a customer
 */
export const grantAccess = async (
  galleryId: number,
  customerId: number
): Promise<ApiEnvelope<GrantAccessResponse>> => {
  const response = await apiClient.post(
    `/photographer/galleries/${galleryId}/access`,
    { customer_id: customerId }
  );
  return response.data;
};

/**
 * Revoke access from a customer
 */
export const revokeAccess = async (
  galleryId: number,
  customerId: number
): Promise<ApiEnvelope<RevokeAccessResponse>> => {
  const response = await apiClient.delete(
    `/photographer/galleries/${galleryId}/access/${customerId}`
  );
  return response.data;
};

/**
 * Bulk grant access to multiple customers
 */
export const bulkGrantAccess = async (
  galleryId: number,
  customerIds: number[]
): Promise<ApiEnvelope<BulkGrantResponse>> => {
  const response = await apiClient.post(
    `/photographer/galleries/${galleryId}/access/bulk-grant`,
    { customer_ids: customerIds }
  );
  return response.data;
};

/**
 * Bulk revoke access from multiple customers
 */
export const bulkRevokeAccess = async (
  galleryId: number,
  customerIds: number[]
): Promise<ApiEnvelope<BulkRevokeResponse>> => {
  const response = await apiClient.post(
    `/photographer/galleries/${galleryId}/access/bulk-revoke`,
    { customer_ids: customerIds }
  );
  return response.data;
};

export default {
  getGalleryAccess,
  getAvailableCustomers,
  grantAccess,
  revokeAccess,
  bulkGrantAccess,
  bulkRevokeAccess,
};
