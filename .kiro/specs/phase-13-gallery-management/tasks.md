# Tasks

## Phase 1: Gallery Edit Feature

### Task 1.1: Backend - Add Gallery Update Endpoint
- [ ] Open `backend/app/Http/Controllers/Photographer/GalleryController.php`
- [ ] Add `update()` method with validation
- [ ] Verify photographer owns gallery before update
- [ ] Return updated gallery resource
- [ ] Test with Postman

### Task 1.2: Frontend - Create EditGalleryModal Component
- [ ] Create `frontend/src/features/photographer/galleries/EditGalleryModal.tsx`
- [ ] Build form with fields: name, description, event_date, expiry_date, is_active
- [ ] Add form validation
- [ ] Implement PUT request to update gallery
- [ ] Handle success/error states
- [ ] Add loading state during submission

### Task 1.3: Frontend - Integrate Edit Button
- [ ] Open `frontend/src/features/photographer/galleries/PhotographerGalleryDetailPage.tsx`
- [ ] Add "Edit Gallery" button
- [ ] Wire button to open EditGalleryModal
- [ ] Refresh gallery data after successful update
- [ ] Test edit flow end-to-end

## Phase 2: Manage Customer Access Feature

### Task 2.1: Backend - Register Gallery Access Routes
- [ ] Open `backend/routes/api.php`
- [ ] Uncomment/add gallery access routes:
  - `GET /photographer/galleries/{id}/access`
  - `POST /photographer/galleries/{id}/access`
  - `DELETE /photographer/galleries/{id}/access/{customerId}`
  - `GET /photographer/galleries/{id}/access/available`
  - `POST /photographer/galleries/{id}/access/bulk-grant`
  - `POST /photographer/galleries/{id}/access/bulk-revoke`
- [ ] Test routes are registered (php artisan route:list)

### Task 2.2: Backend - Verify GalleryAccessController
- [ ] Verify `backend/app/Http/Controllers/Photographer/GalleryAccessController.php` exists
- [ ] Review all methods (index, grant, revoke, availableCustomers, bulkGrant, bulkRevoke)
- [ ] Test authorization logic
- [ ] Test with Postman (all endpoints)

### Task 2.3: Backend - Update Customer Gallery Access Check
- [ ] Open `backend/app/Http/Controllers/Customer/GalleryController.php`
- [ ] Verify status check: `where('status', 'active')`
- [ ] Test revoked customers cannot access gallery
- [ ] Test active customers can access gallery

### Task 2.4: Frontend - Create API Service
- [ ] Create `frontend/src/services/galleryAccessService.ts`
- [ ] Add methods:
  - `getGalleryAccess(galleryId)`
  - `grantAccess(galleryId, customerId)`
  - `revokeAccess(galleryId, customerId)`
  - `getAvailableCustomers(galleryId)`
  - `bulkGrant(galleryId, customerIds)`
  - `bulkRevoke(galleryId, customerIds)`

### Task 2.5: Frontend - Create ManageAccessModal Component
- [ ] Create `frontend/src/features/photographer/galleries/ManageAccessModal.tsx`
- [ ] Display summary stats (total, active, revoked)
- [ ] Display customer access list table
- [ ] Add customer dropdown/select
- [ ] Implement grant access button
- [ ] Implement revoke access button with confirmation dialog
- [ ] Add loading states
- [ ] Handle errors with toast notifications

### Task 2.6: Frontend - Integrate Manage Access Button
- [ ] Open `frontend/src/features/photographer/galleries/PhotographerGalleryDetailPage.tsx`
- [ ] Add "Manage Access" button
- [ ] Wire button to open ManageAccessModal
- [ ] Test manage access flow end-to-end

## Phase 3: Republish Photos Feature

### Task 3.1: Backend - Add Sync Photos Endpoint
- [ ] Open `backend/app/Http/Controllers/Photographer/PhotoController.php`
- [ ] Add `sync()` method
- [ ] Connect to Google Drive service
- [ ] List files in gallery's Drive folder
- [ ] Compare with existing photos (by provider_file_id)
- [ ] Import new photos
- [ ] Generate thumbnails
- [ ] Return sync summary
- [ ] Test with Postman

### Task 3.2: Backend - Add Bulk Delete Endpoint
- [ ] Open `backend/app/Http/Controllers/Photographer/PhotoController.php`
- [ ] Add `bulkDelete()` method
- [ ] Accept array of photo IDs
- [ ] Verify all photos belong to photographer's gallery
- [ ] Delete photos from database
- [ ] Optionally delete from Google Drive
- [ ] Return deletion summary
- [ ] Test with Postman

### Task 3.3: Backend - Register Photo Management Routes
- [ ] Open `backend/routes/api.php`
- [ ] Add routes:
  - `POST /photographer/galleries/{id}/photos/sync`
  - `DELETE /photographer/galleries/{id}/photos/bulk`
- [ ] Test routes are registered

### Task 3.4: Frontend - Create Photo Management Service
- [ ] Create `frontend/src/services/photoManagementService.ts`
- [ ] Add methods:
  - `syncPhotos(galleryId)`
  - `bulkDeletePhotos(galleryId, photoIds)`
  - `reorderPhotos(galleryId, photoOrders)` (already exists, verify)

### Task 3.5: Frontend - Create RepublishPhotosModal Component
- [ ] Create `frontend/src/features/photographer/galleries/RepublishPhotosModal.tsx`
- [ ] Display photo grid
- [ ] Add "Upload New Photos" button (reuse existing upload component)
- [ ] Add "Sync from Drive" button
- [ ] Implement photo selection (checkboxes)
- [ ] Add "Delete Selected" button with confirmation
- [ ] Implement drag-and-drop reorder
- [ ] Show sync/upload/delete progress
- [ ] Handle errors with toast notifications

### Task 3.6: Frontend - Integrate Manage Photos Button
- [ ] Open `frontend/src/features/photographer/galleries/PhotographerGalleryDetailPage.tsx`
- [ ] Add "Manage Photos" button
- [ ] Wire button to open RepublishPhotosModal
- [ ] Refresh photo list after operations
- [ ] Test photo management flow end-to-end

## Phase 4: Polish & Testing

### Task 4.1: Add Confirmation Dialogs
- [ ] Add confirmation for revoke access
- [ ] Add confirmation for delete photos
- [ ] Add confirmation for deactivate gallery
- [ ] Use consistent dialog component

### Task 4.2: Improve Loading States
- [ ] Add skeletons for loading customer list
- [ ] Add skeletons for loading photo grid
- [ ] Add spinners for button actions
- [ ] Disable buttons during operations

### Task 4.3: Error Handling & User Feedback
- [ ] Review all error responses
- [ ] Add toast notifications for all actions
- [ ] Add specific error messages for common failures
- [ ] Handle network errors gracefully

### Task 4.4: Backend Testing
- [ ] Write tests for GalleryController update
- [ ] Write tests for GalleryAccessController (all methods)
- [ ] Write tests for PhotoController sync and bulk delete
- [ ] Test authorization (photographer ownership)
- [ ] Test validation rules

### Task 4.5: Frontend Testing
- [ ] Test EditGalleryModal (form validation, submit)
- [ ] Test ManageAccessModal (grant, revoke)
- [ ] Test RepublishPhotosModal (upload, sync, delete, reorder)
- [ ] Test all modals open/close correctly
- [ ] Test error handling

### Task 4.6: Integration Testing
- [ ] Test photographer edits gallery → customer sees changes
- [ ] Test photographer grants access → customer can view
- [ ] Test photographer revokes access → customer gets 403
- [ ] Test photographer adds photos → customer sees new photos
- [ ] Test photographer deletes photos → photos removed from customer view

### Task 4.7: Documentation
- [ ] Create PHASE_13_TESTING_GUIDE.md
- [ ] Update API documentation
- [ ] Add Postman collection for Phase 13
- [ ] Update README with Phase 13 features
- [ ] Document known limitations

### Task 4.8: Final Review
- [ ] Review all code for consistency
- [ ] Check for unused imports/variables
- [ ] Verify all TypeScript types
- [ ] Run linter and fix warnings
- [ ] Test on different screen sizes (responsive)
- [ ] Create demo video or screenshots

## Notes

**Priority Order:**
1. Phase 1 (Edit Gallery) - Simple, good starting point
2. Phase 2 (Manage Access) - Core feature, most important
3. Phase 3 (Republish Photos) - Most complex
4. Phase 4 (Polish) - Final touches

**Dependencies:**
- Phase 2 requires GalleryAccessController (already created)
- Phase 3 requires Google Drive service (already exists from Phase 7)
- All phases require authentication/authorization (already in place)

**Estimated Time:**
- Phase 1: 2-3 hours
- Phase 2: 4-5 hours
- Phase 3: 5-6 hours
- Phase 4: 3-4 hours
- **Total: 14-18 hours**
