import axios from 'axios'
import { type ApiEnvelope } from '@/lib/api'
import { customerAuth } from '../auth/authStore'

/**
 * Dedicated customer API client
 * Uses customer_token from localStorage
 */
const customerApiClient = axios.create({
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

customerApiClient.interceptors.request.use((config) => {
  const token = customerAuth.getToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

export interface GallerySummary {
  id: number
  title: string
  description: string | null
  published_at: string
  expires_at: string | null
  allow_downloads: boolean
  photo_count: number
  cover_photo: {
    id: number
    thumbnail_url: string | null
  } | null
}

export interface Photo {
  id: number
  file_name: string
  file_size: number
  thumbnail_url: string | null
  preview_url: string | null
}

export interface GalleryDetail {
  id: number
  title: string
  description: string | null
  published_at: string
  expires_at: string | null
  allow_downloads: boolean
  photo_count: number
  photos: Photo[]
}

/**
 * Get all galleries accessible to the authenticated customer
 */
export async function getCustomerGalleries() {
  const { data } = await customerApiClient.get<ApiEnvelope<{ galleries: GallerySummary[] }>>(
    '/customer/galleries'
  )
  return data
}

/**
 * Get a specific gallery with all photos
 */
export async function getGallery(galleryId: number) {
  const { data } = await customerApiClient.get<ApiEnvelope<{ gallery: GalleryDetail }>>(
    `/customer/galleries/${galleryId}`
  )
  return data
}

/**
 * Get photos for a specific gallery
 */
export async function getGalleryPhotos(galleryId: number) {
  const { data} = await customerApiClient.get<ApiEnvelope<{ photos: Photo[] }>>(
    `/customer/galleries/${galleryId}/photos`
  )
  return data
}

/**
 * Download a single photo
 * Returns the download URL for the browser to handle
 */
export function getPhotoDownloadUrl(galleryId: number, photoId: number): string {
  const token = customerAuth.getToken()
  const baseUrl = customerApiClient.defaults.baseURL || '/api'
  return `${baseUrl}/customer/galleries/${galleryId}/photos/${photoId}/download?token=${token}`
}

/**
 * Download entire gallery as ZIP
 * Returns the download URL for the browser to handle
 */
export function getGalleryZipDownloadUrl(galleryId: number): string {
  const token = customerAuth.getToken()
  const baseUrl = customerApiClient.defaults.baseURL || '/api'
  return `${baseUrl}/customer/galleries/${galleryId}/download-zip?token=${token}`
}

/**
 * Download a photo directly (triggers browser download)
 */
export async function downloadPhoto(galleryId: number, photoId: number, filename: string) {
  try {
    const response = await customerApiClient.get(
      `/customer/galleries/${galleryId}/photos/${photoId}/download`,
      {
        responseType: 'blob',
      }
    )

    // Create blob link to download
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)

    return { success: true }
  } catch (error) {
    console.error('Download failed:', error)
    throw error
  }
}

/**
 * Download gallery as ZIP (triggers browser download)
 */
export async function downloadGalleryZip(galleryId: number, galleryTitle: string) {
  try {
    const response = await customerApiClient.get(
      `/customer/galleries/${galleryId}/download-zip`,
      {
        responseType: 'blob',
      }
    )

    // Create blob link to download
    const url = window.URL.createObjectURL(new Blob([response.data]))
    const link = document.createElement('a')
    link.href = url
    
    // Extract filename from Content-Disposition header if available
    const contentDisposition = response.headers['content-disposition']
    let filename = `${galleryTitle.replace(/[^a-zA-Z0-9]/g, '_')}_${Date.now()}.zip`
    
    if (contentDisposition) {
      const filenameMatch = contentDisposition.match(/filename="?([^"]+)"?/)
      if (filenameMatch) {
        filename = filenameMatch[1]
      }
    }
    
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(url)

    return { success: true }
  } catch (error) {
    console.error('Gallery ZIP download failed:', error)
    throw error
  }
}
