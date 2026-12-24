import { Navigate, Route, Routes } from 'react-router-dom'
import { CustomerShell } from '@/features/customer/CustomerShell'
import { CustomerLoginPage } from '@/features/customer/auth/CustomerLoginPage'
import { CustomerVerifyOtpPage } from '@/features/customer/auth/CustomerVerifyOtpPage'
import { CustomerVerifiedPage } from '@/features/customer/auth/CustomerVerifiedPage'
import { CustomerDashboardPage } from '@/features/customer/CustomerDashboardPage'
import { CustomerGalleryViewPage } from '@/features/customer/galleries/CustomerGalleryViewPage'
import { LoginPage } from '@/features/photographer/auth/LoginPage'
import { RequireAuth } from '@/features/photographer/auth/RequireAuth'
import { CustomersPage } from '@/features/photographer/customers/CustomersPage'
import { NewCustomerPage } from '@/features/photographer/customers/NewCustomerPage'
import { ProjectsPage } from '@/features/photographer/projects/ProjectsPage'
import { ProjectDetailPage } from '@/features/photographer/projects/ProjectDetailPage'
import { GalleriesPage } from '@/features/photographer/galleries/GalleriesPage'
import { GalleryDetailPage } from '@/features/photographer/galleries/GalleryDetailPage'
import { GoogleDriveSettingsPage } from '@/features/photographer/settings/GoogleDriveSettingsPage'
import { GoogleDriveCallbackPage } from '@/features/photographer/settings/GoogleDriveCallbackPage'
import { PhotographerShell } from '@/features/photographer/PhotographerShell'

export function AppRouter() {
  return (
    <Routes>
      <Route path="/" element={<Navigate to="/studio" replace />} />
      <Route path="/studio" element={<PhotographerShell />}>
        <Route path="login" element={<LoginPage />} />
        <Route element={<RequireAuth />}>
          {/* The dashboard arrives in a later phase; until then, start at Customers. */}
          <Route index element={<Navigate to="customers" replace />} />
          <Route path="customers" element={<CustomersPage />} />
          <Route path="customers/new" element={<NewCustomerPage />} />
          <Route path="projects" element={<ProjectsPage />} />
          <Route path="projects/:projectId" element={<ProjectDetailPage />} />
          <Route path="galleries" element={<GalleriesPage />} />
          <Route path="galleries/:galleryId" element={<GalleryDetailPage />} />
          <Route path="settings/google-drive" element={<GoogleDriveSettingsPage />} />
          <Route path="settings/google-drive/callback" element={<GoogleDriveCallbackPage />} />
        </Route>
      </Route>
      <Route path="/gallery" element={<CustomerShell />}>
        <Route index element={<Navigate to="login" replace />} />
        <Route path="login" element={<CustomerLoginPage />} />
        <Route path="verify-otp" element={<CustomerVerifyOtpPage />} />
        <Route path="verified" element={<CustomerVerifiedPage />} />
        <Route path="dashboard" element={<CustomerDashboardPage />} />
        <Route path="view/:galleryId" element={<CustomerGalleryViewPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/studio" replace />} />
    </Routes>
  )
}
