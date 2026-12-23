# Requirements Document

## Introduction

### 1.1 Purpose
Enable photographers to manage their galleries after creation by editing gallery details, republishing photos (adding/replacing), and managing customer access permissions.

### 1.2 Scope
This phase covers:
- Edit gallery metadata (name, description, dates, visibility)
- Republish gallery photos (add new photos, replace existing photos)
- Manage customer access (add/remove customers from galleries)
- Maintain security: photographers can only manage their own galleries

Out of scope for this phase:
- Analytics and download statistics
- Activity logs and audit trails
- Bulk operations across multiple galleries

### 1.3 Context
Currently, once a gallery is created (Phase 10), photographers cannot modify it. Phase 13 adds essential post-creation management capabilities while maintaining the existing security model (photographer ownership, customer access control).

## Requirements

### 2. Acceptance Criteria

#### 2.1 Edit Gallery Details

**2.1.1** WHERE the user is an authenticated photographer WHEN they view a gallery they own THEN the system SHALL display an "Edit Gallery" button.

**2.1.2** WHERE the user is an authenticated photographer WHEN they click "Edit Gallery" THEN the system SHALL display a modal/form with current gallery details pre-filled (name, description, event date, expiry date, is_active).

**2.1.3** WHERE the user is editing gallery details WHEN they submit valid changes THEN the system SHALL:
- Update the gallery record in the database
- Return the updated gallery data
- Display a success message
- Refresh the gallery view with new details

**2.1.4** WHERE the user is editing gallery details WHEN they submit invalid data (empty name, event_date > expiry_date, etc.) THEN the system SHALL:
- Reject the update
- Display validation error messages
- Keep the form open with current values

**2.1.5** WHERE the user is editing gallery details WHEN they toggle `is_active` to false THEN the system SHALL prevent customers from accessing the gallery until reactivated.

**2.1.6** WHERE a photographer attempts to edit a gallery WHEN the gallery belongs to another photographer THEN the system SHALL return 403 Forbidden.

#### 2.2 Republish Gallery Photos

**2.2.1** WHERE the user is an authenticated photographer WHEN they view a gallery they own THEN the system SHALL display a "Republish Photos" or "Manage Photos" button.

**2.2.2** WHERE the user clicks "Republish Photos" WHEN the Google Drive folder for the gallery exists THEN the system SHALL:
- Display current photos in the gallery
- Provide an interface to upload additional photos
- Show a "Sync from Drive" option to import new photos from the linked folder

**2.2.3** WHERE the user uploads new photos to the gallery WHEN the upload is successful THEN the system SHALL:
- Store new photos in the same Google Drive folder
- Create photo records linked to the gallery
- Generate thumbnails
- Preserve existing photo order
- Append new photos at the end or allow photographer to specify order

**2.2.4** WHERE the user syncs from Google Drive WHEN new photos exist in the Drive folder THEN the system SHALL:
- Import new photos not yet in the database
- Create photo records with thumbnails
- Skip photos already imported (based on provider_file_id)

**2.2.5** WHERE the user attempts to delete a photo from a gallery WHEN the photo exists THEN the system SHALL:
- Remove the photo record from the database
- Optionally delete the file from Google Drive (or just unlink it)
- Display confirmation before deletion
- Prevent deletion if the photo has been downloaded by customers (optional soft-delete)

**2.2.6** WHERE the user attempts to replace a photo WHEN they upload a new file for an existing photo THEN the system SHALL:
- Replace the Google Drive file
- Update the photo record (new file_id, size, thumbnail)
- Maintain the same photo ID and order position

**2.2.7** WHERE the user attempts to reorder photos WHEN they drag-and-drop or specify new order THEN the system SHALL update the `order` field for affected photos.

**2.2.8** WHERE a photographer attempts to republish photos for a gallery WHEN the gallery belongs to another photographer THEN the system SHALL return 403 Forbidden.

#### 2.3 Manage Customer Access

**2.3.1** WHERE the user is an authenticated photographer WHEN they view a gallery they own THEN the system SHALL display a "Manage Access" or "Customers" button.

**2.3.2** WHERE the user clicks "Manage Access" WHEN the gallery has customers THEN the system SHALL display:
- List of customers with current access (name, email, access_granted_at)
- Option to remove access for each customer
- Option to add new customers to the gallery

**2.3.3** WHERE the user adds a new customer to a gallery WHEN the customer exists in the photographer's customer list THEN the system SHALL:
- Create a gallery_access record
- Send notification email to the customer (optional, based on existing notification preferences)
- Display success message

**2.3.4** WHERE the user adds a customer to a gallery WHEN the customer does not exist THEN the system SHALL:
- Display an error message prompting to create the customer first (via Phase 9 customer management)
- Or provide inline customer creation (name, email, phone)

**2.3.5** WHERE the user removes a customer from a gallery WHEN the customer has access THEN the system SHALL:
- Soft-delete or hard-delete the gallery_access record
- Prevent the customer from accessing the gallery immediately
- Display confirmation before removal
- Optionally notify the customer (based on preferences)

**2.3.6** WHERE a customer has been removed from a gallery WHEN they attempt to access the gallery THEN the system SHALL return 403 Forbidden with "Access removed" message.

**2.3.7** WHERE a photographer attempts to manage access for a gallery WHEN the gallery belongs to another photographer THEN the system SHALL return 403 Forbidden.

**2.3.8** WHERE the user views the customer access list WHEN customers exist THEN the system SHALL display:
- Customer name
- Customer email
- Access granted date
- Last viewed date (if tracked)
- Download count (if tracked - out of scope for Phase 13 core, but structure should allow future addition)

### 3. Technical Requirements

#### 3.1 Backend API Endpoints

**3.1.1** The system SHALL provide the following API endpoints:

**Edit Gallery:**
- `PUT /api/photographer/galleries/{id}` - Update gallery details
- Request body: `{ name, description, event_date, expiry_date, is_active }`
- Response: Updated GalleryResource

**Republish Photos:**
- `POST /api/photographer/galleries/{id}/photos/upload` - Upload new photos
- `POST /api/photographer/galleries/{id}/photos/sync` - Sync from Google Drive
- `DELETE /api/photographer/galleries/{id}/photos/{photoId}` - Remove photo
- `PUT /api/photographer/galleries/{id}/photos/{photoId}/replace` - Replace photo file
- `PUT /api/photographer/galleries/{id}/photos/reorder` - Update photo order

**Manage Access:**
- `GET /api/photographer/galleries/{id}/customers` - List customers with access
- `POST /api/photographer/galleries/{id}/customers` - Grant access to customer
- `DELETE /api/photographer/galleries/{id}/customers/{customerId}` - Remove access

#### 3.2 Frontend Components

**3.2.1** The system SHALL provide the following React components:

- `EditGalleryModal` - Form to edit gallery details
- `RepublishPhotosModal` - Interface to upload/sync/manage photos
- `ManageAccessModal` - Interface to view/add/remove customer access
- `PhotoUploadZone` - Drag-and-drop photo upload (reuse from Phase 10 if applicable)
- `CustomerAccessList` - Table/list of customers with access

**3.2.2** The photographer gallery detail page SHALL display action buttons:
- Edit Gallery
- Republish Photos
- Manage Access

#### 3.3 Security

**3.3.1** All gallery management operations SHALL verify:
- User is authenticated as photographer
- Gallery belongs to the authenticated photographer
- Customer (when managing access) belongs to the authenticated photographer

**3.3.2** When a customer's access is removed, their session SHALL immediately lose access (no cached permissions).

#### 3.4 Data Validation

**3.4.1** Gallery edit validation:
- `name`: required, string, max 255 characters
- `description`: optional, string, max 2000 characters
- `event_date`: required, date, not in the future (or allow future dates - business decision)
- `expiry_date`: optional, date, must be after event_date
- `is_active`: required, boolean

**3.4.2** Photo upload validation:
- File type: same as Phase 10 (JPEG, PNG, etc.)
- File size: same limits as Phase 10
- Google Drive storage limits apply

**3.4.3** Customer access validation:
- Customer must exist and belong to photographer
- Customer cannot be added twice to same gallery (unique constraint)

### 4. User Experience

#### 4.1 Edit Gallery Flow

1. Photographer navigates to gallery detail page
2. Clicks "Edit Gallery" button
3. Modal opens with pre-filled form
4. Photographer updates fields
5. Clicks "Save Changes"
6. System validates and updates
7. Modal closes, gallery view refreshes with updated data

#### 4.2 Republish Photos Flow

1. Photographer navigates to gallery detail page
2. Clicks "Republish Photos" button
3. Modal opens showing current photos
4. Photographer chooses action:
   - **Upload New Photos**: Drag-and-drop or browse files → Upload → Photos added
   - **Sync from Drive**: Click "Sync from Drive" → System imports new photos → Success message
   - **Delete Photo**: Click delete icon on photo → Confirmation dialog → Photo removed
   - **Replace Photo**: Click replace icon → Upload new file → Photo updated
   - **Reorder Photos**: Drag-and-drop to reorder → Click "Save Order" → Order updated
5. Modal displays updated photo list

#### 4.3 Manage Access Flow

1. Photographer navigates to gallery detail page
2. Clicks "Manage Access" button
3. Modal opens showing customer list
4. Photographer chooses action:
   - **Add Customer**: Click "Add Customer" → Select from dropdown or search → Click "Grant Access" → Customer added, email sent (optional)
   - **Remove Customer**: Click "Remove" on customer row → Confirmation dialog → Access revoked
5. Modal displays updated customer list

### 5. Non-Functional Requirements

**5.1** Performance: Gallery updates SHALL complete within 2 seconds (excluding photo uploads).

**5.2** Usability: All modals SHALL be responsive and work on mobile devices.

**5.3** Auditability: Gallery edits, photo changes, and access changes SHOULD be logged (optional for Phase 13 core, but database structure should support future audit logs).

**5.4** Reversibility: Deleted photos SHOULD be soft-deleted to allow recovery (business decision: hard delete vs soft delete).

### 6. Assumptions and Dependencies

**6.1** Existing functionality from previous phases remains intact:
- Gallery creation (Phase 10)
- Google Drive integration (Phase 7)
- Customer management (Phase 9)
- Customer gallery access (Phase 11)

**6.2** Google Drive API quotas are sufficient for republish operations.

**6.3** Email notifications for access changes are optional and depend on existing notification system.

**6.4** Photo order management uses the existing `order` column in the photos table.

### 7. Future Enhancements (Out of Scope)

- **Analytics Dashboard**: View counts, download statistics per photo/gallery
- **Activity Logs**: Detailed audit trail of all gallery changes
- **Bulk Operations**: Apply changes to multiple galleries at once
- **Gallery Templates**: Save and reuse gallery settings
- **Scheduled Publishing**: Set future date for gallery activation
- **Customer Notifications**: Automated emails when galleries are updated
- **Photo Approval Workflow**: Customers select favorite photos before photographer finalizes gallery
