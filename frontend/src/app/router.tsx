import { Navigate, Route, Routes } from 'react-router-dom'
import {
  CustomerFoundationView,
  CustomerShell,
} from '@/features/customer/CustomerShell'
import {
  PhotographerFoundationView,
  PhotographerShell,
} from '@/features/photographer/PhotographerShell'

export function AppRouter() {
  return (
    <Routes>
      <Route path="/" element={<Navigate to="/studio" replace />} />
      <Route path="/studio" element={<PhotographerShell />}>
        <Route index element={<PhotographerFoundationView />} />
      </Route>
      <Route path="/gallery" element={<CustomerShell />}>
        <Route index element={<CustomerFoundationView />} />
      </Route>
      <Route path="*" element={<Navigate to="/studio" replace />} />
    </Routes>
  )
}
