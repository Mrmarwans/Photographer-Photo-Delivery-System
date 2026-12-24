# Design Document

## 1. System Architecture

### 1.1 Overview
Phase 13 adds gallery management capabilities to the photographer dashboard, allowing them to:
- Edit gallery metadata
- Republish photos (add/remove/reorder)
- Manage customer access

This phase reuses existing authentication, authorization, and Google Drive integration from previous phases.

### 1.2 Components

**Backend:**
- `GalleryAccessController` - Manage customer access (already created)
- Update `GalleryController` - Add update endpoint
- Update `PhotoController` - Add bulk delete and reorder endpoints

**Frontend:**
- `EditGalleryModal` - Edit gallery details
- `ManageAccessModal` - View/add/remove customer access
- `RepublishPhotosModal` - Add/remove/reorder photos
- Update `PhotographerGalleryDetailPage` - Add management buttons

## 2. API Design

### 2.1 Edit Gallery Endpoints

#### Update Gallery Details
```
PUT /api/photographer/galleries/{id}
Authorization: Bearer {token}
Content-Type: application/json

Request Body:
{
  "name": "Updated Gallery Name",
  "description": "Updated description",
  "event_date": "2024-02-15",
  "expiry_date": "2024-03-15",
  "is_active": true
}

Response (200):
{
  "success": true,
  "message": "Gallery updated successfully",
  "data": {
    "id": 1,
    "name": "Updated Gallery Name",
    "description": "Updated description",
    "event_date": "2024-02-15",
    "expiry_date": "2024-03-15",
    "is_active": true,
    "photos_count": 25,
    "updated_at": "2024-02-20T10:30:00Z"
  }
}
```

### 2.2 Manage Access Endpoints

#### Get Gallery Access List
```
GET /api/photographer/galleries/{id}/access
Authorization: Bearer {token}

Response (200):
{
  "success": true,
  "data": {
    "gallery_id": 1,
    "gallery_name": "Wedding - John & Sarah",
    "total_customers": 5,
    "active_customers": 4,
    "revoked_customers": 1,
    "access_list": [
      {
        "id": 1,
        "customer": {
          "id": 10,
          "name": "John Doe",
          "email": "john@example.com",
          "phone": "+1234567890"
        },
        "status": "active",
        "granted_at": "2024-01-15T10:30:00Z",
        "revoked_at": null
      }
    ]
  }
}
```

#### Grant Access to Customer
```
POST /api/photographer/galleries/{id}/access
Authorization: Bearer {token}
Content-Type: application/json

Request Body:
{
  "customer_id": 10
}

Response (201):
{
  "success": true,
  "message": "Customer access granted successfully",
  "data": {
    "access_id": 15,
    "gallery_id": 1,
    "gallery_name": "Wedding - John & Sarah",
    "customer": {
      "id": 10,
      "name": "John Doe",
      "email": "john@example.com",
      "phone": "+1234567890"
    },
    "status": "active",
    "granted_at": "2024-02-20T10:30:00Z"
  }
}
```

#### Revoke Customer Access
```
DELETE /api/photographer/galleries/{id}/access/{customerId}
Authorization: Bearer {token}

Response (200):
{
  "success": true,
  "message": "Customer access revoked successfully",
  "data": {
    "access_id": 15,
    "gallery_id": 1,
    "customer_id": 10,
    "status": "revoked",
    "revoked_at": "2024-02-20T11:00:00Z"
  }
}
```

#### Get Available Customers (not yet granted access)
```
GET /api/photographer/galleries/{id}/access/available
Authorization: Bearer {token}

Response (200):
{
  "success": true,
  "data": {
    "gallery_id": 1,
    "gallery_name": "Wedding - John & Sarah",
    "total_available": 10,
    "customers": [
      {
        "id": 20,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "phone": "+1987654321"
      }
    ]
  }
}
```

#### Bulk Grant Access
```
POST /api/photographer/galleries/{id}/access/bulk-grant
Authorization: Bearer {token}
Content-Type: application/json

Request Body:
{
  "customer_ids": [10, 11, 12, 13]
}

Response (200):
{
  "success": true,
  "message": "Bulk access grant completed",
  "data": {
    "gallery_id": 1,
    "summary": {
      "total_requested": 4,
      "newly_granted": 3,
      "reactivated": 1,
      "skipped_already_active": 0
    },
    "granted_customer_ids": [10, 11, 12],
    "reactivated_customer_ids": [13]
  }
}
```

#### Bulk Revoke Access
```
POST /api/photographer/galleries/{id}/access/bulk-revoke
Authorization: Bearer {token}
Content-Type: application/json

Request Body:
{
  "customer_ids": [10, 11, 12]
}

Response (200):
{
  "success": true,
  "message": "Bulk access revoke completed",
  "data": {
    "gallery_id": 1,
    "summary": {
      "total_requested": 3,
      "revoked_count": 3
    }
  }
}
```

### 2.3 Republish Photos Endpoints

#### Sync Photos from Google Drive
```
POST /api/photographer/galleries/{id}/photos/sync
Authorization: Bearer {token}

Response (200):
{
  "success": true,
  "message": "Photos synced successfully",
  "data": {
    "gallery_id": 1,
    "total_in_drive": 30,
    "already_imported": 25,
    "newly_imported": 5,
    "failed": 0,
    "photos": [
      {
        "id": 101,
        "original_name": "IMG_5001.jpg",
        "size_bytes": 2048576,
        "thumbnail_url": "/api/customer/galleries/1/photos/101/thumbnail"
      }
    ]
  }
}
```

#### Bulk Delete Photos
```
DELETE /api/photographer/galleries/{id}/photos/bulk
Authorization: Bearer {token}
Content-Type: application/json

Request Body:
{
  "photo_ids": [101, 102, 103]
}

Response (200):
{
  "success": true,
  "message": "Photos deleted successfully",
  "data": {
    "deleted_count": 3,
    "deleted_photo_ids": [101, 102, 103]
  }
}
```

#### Reorder Photos (Already exists)
```
PUT /api/photographer/galleries/{id}/photos/reorder
Authorization: Bearer {token}
Content-Type: application/json

Request Body:
{
  "photo_orders": [
    {"id": 101, "order": 1},
    {"id": 102, "order": 2},
    {"id": 103, "order": 3}
  ]
}
```

## 3. Database Schema

### 3.1 Existing Tables (No changes needed)

**galleries table:**
- id, project_id, name, description, event_date, expiry_date, is_active, created_at, updated_at

**gallery_access table:**
- id, gallery_id, customer_id, status, granted_at, revoked_at

**photos table:**
- id, gallery_id, original_name, provider_file_id, thumbnail_url, size_bytes, order, created_at, updated_at

All required columns already exist from previous phases.

## 4. Frontend Design

### 4.1 Photographer Gallery Detail Page Updates

**Location:** `frontend/src/features/photographer/galleries/PhotographerGalleryDetailPage.tsx`

**New Action Buttons:**
```tsx
<div className="flex gap-3">
  <Button onClick={handleEditGallery}>
    <Edit2 className="w-4 h-4 mr-2" />
    Edit Gallery
  </Button>
  
  <Button onClick={handleManageAccess} variant="secondary">
    <Users className="w-4 h-4 mr-2" />
    Manage Access
  </Button>
  
  <Button onClick={handleRepublishPhotos} variant="secondary">
    <Upload className="w-4 h-4 mr-2" />
    Manage Photos
  </Button>
</div>
```

### 4.2 EditGalleryModal Component

**Location:** `frontend/src/features/photographer/galleries/EditGalleryModal.tsx`

**Features:**
- Pre-filled form with current gallery data
- Fields: name, description, event_date, expiry_date, is_active
- Validation: required fields, date logic
- Submit updates gallery via PUT request

**UI Structure:**
```tsx
<Modal title="Edit Gallery" onClose={onClose}>
  <Form onSubmit={handleSubmit}>
    <Input label="Gallery Name" value={name} required />
    <Textarea label="Description" value={description} />
    <DatePicker label="Event Date" value={eventDate} required />
    <DatePicker label="Expiry Date" value={expiryDate} />
    <Toggle label="Active" checked={isActive} />
    
    <div className="flex gap-3">
      <Button type="submit">Save Changes</Button>
      <Button variant="ghost" onClick={onClose}>Cancel</Button>
    </div>
  </Form>
</Modal>
```

### 4.3 ManageAccessModal Component

**Location:** `frontend/src/features/photographer/galleries/ManageAccessModal.tsx`

**Features:**
- Display list of customers with access
- Show status (active/revoked), granted date
- Add customer dropdown/search
- Remove access button with confirmation
- Bulk operations (optional)

**UI Structure:**
```tsx
<Modal title="Manage Customer Access" size="large" onClose={onClose}>
  {/* Summary Stats */}
  <div className="grid grid-cols-3 gap-4 mb-6">
    <StatCard label="Total Customers" value={totalCustomers} />
    <StatCard label="Active Access" value={activeCustomers} />
    <StatCard label="Revoked Access" value={revokedCustomers} />
  </div>
  
  {/* Add Customer Section */}
  <div className="mb-6">
    <h3>Grant Access</h3>
    <Select 
      options={availableCustomers} 
      onChange={setSelectedCustomer}
      placeholder="Select customer..."
    />
    <Button onClick={handleGrantAccess}>Grant Access</Button>
  </div>
  
  {/* Customers List */}
  <div>
    <h3>Customers with Access</h3>
    <Table>
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Status</th>
          <th>Granted At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        {accessList.map(access => (
          <tr key={access.id}>
            <td>{access.customer.name}</td>
            <td>{access.customer.email}</td>
            <td>
              <Badge variant={access.status === 'active' ? 'success' : 'danger'}>
                {access.status}
              </Badge>
            </td>
            <td>{formatDate(access.granted_at)}</td>
            <td>
              {access.status === 'active' && (
                <Button 
                  size="sm" 
                  variant="danger"
                  onClick={() => handleRevokeAccess(access.customer.id)}
                >
                  Revoke
                </Button>
              )}
            </td>
          </tr>
        ))}
      </tbody>
    </Table>
  </div>
</Modal>
```

### 4.4 RepublishPhotosModal Component

**Location:** `frontend/src/features/photographer/galleries/RepublishPhotosModal.tsx`

**Features:**
- Display current photos in gallery
- Upload new photos (reuse existing upload component)
- Sync from Google Drive button
- Delete photos with confirmation
- Reorder photos (drag-and-drop)

**UI Structure:**
```tsx
<Modal title="Manage Photos" size="large" onClose={onClose}>
  {/* Actions */}
  <div className="flex gap-3 mb-6">
    <Button onClick={handleUploadPhotos}>
      <Upload className="w-4 h-4 mr-2" />
      Upload New Photos
    </Button>
    <Button variant="secondary" onClick={handleSyncFromDrive}>
      <RefreshCw className="w-4 h-4 mr-2" />
      Sync from Google Drive
    </Button>
  </div>
  
  {/* Photo Grid */}
  <div className="grid grid-cols-4 gap-4">
    {photos.map((photo, index) => (
      <PhotoCard 
        key={photo.id}
        photo={photo}
        onDelete={() => handleDeletePhoto(photo.id)}
        onReorder={(newIndex) => handleReorder(photo.id, newIndex)}
        draggable
      />
    ))}
  </div>
  
  {/* Summary */}
  <div className="mt-6 text-sm text-gray-600">
    Total Photos: {photos.length}
  </div>
</Modal>
```

## 5. Security & Authorization

### 5.1 Authorization Rules

**All Gallery Management Endpoints:**
1. User must be authenticated as photographer
2. Gallery must belong to authenticated photographer (via project relationship)
3. Customer (when managing access) must belong to authenticated photographer

**Implementation:**
```php
// In all gallery management methods
$photographerId = auth()->id();

if ($gallery->project->photographer_id !== $photographerId) {
    return response()->json([
        'success' => false,
        'message' => 'Unauthorized: This gallery does not belong to you',
    ], 403);
}
```

### 5.2 Customer Access Security

**When customer access is revoked:**
- Customer immediately loses access to gallery
- Customer gallery endpoints check `status = 'active'` in gallery_access table
- No cached permissions

**Implementation in CustomerGalleryController:**
```php
$access = GalleryAccess::where('gallery_id', $gallery->id)
    ->where('customer_id', $customerId)
    ->where('status', 'active')
    ->first();

if (!$access) {
    return response()->json([
        'success' => false,
        'message' => 'Access denied or revoked',
    ], 403);
}
```

## 6. Validation Rules

### 6.1 Edit Gallery Validation

```php
$request->validate([
    'name' => 'required|string|max:255',
    'description' => 'nullable|string|max:2000',
    'event_date' => 'required|date',
    'expiry_date' => 'nullable|date|after:event_date',
    'is_active' => 'required|boolean',
]);
```

### 6.2 Grant Access Validation

```php
$request->validate([
    'customer_id' => [
        'required',
        'integer',
        Rule::exists('customers', 'id')->where(function ($query) use ($photographerId) {
            $query->where('photographer_id', $photographerId);
        }),
    ],
]);
```

### 6.3 Bulk Operations Validation

```php
$request->validate([
    'customer_ids' => 'required|array|min:1|max:50',
    'customer_ids.*' => [
        'required',
        'integer',
        Rule::exists('customers', 'id')->where(function ($query) use ($photographerId) {
            $query->where('photographer_id', $photographerId);
        }),
    ],
]);
```

## 7. Error Handling

### 7.1 Common Error Responses

**403 Forbidden - Unauthorized Gallery Access:**
```json
{
  "success": false,
  "message": "Unauthorized: This gallery does not belong to you"
}
```

**400 Bad Request - Customer Already Has Access:**
```json
{
  "success": false,
  "message": "Customer already has active access to this gallery"
}
```

**404 Not Found - Customer Access Not Found:**
```json
{
  "success": false,
  "message": "Customer does not have active access to this gallery"
}
```

**422 Validation Error:**
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "name": ["The name field is required."],
    "event_date": ["The event date must be a valid date."]
  }
}
```

## 8. Testing Strategy

### 8.1 Backend API Tests

**GalleryAccessController Tests:**
- Test photographer can view access list for their gallery
- Test photographer cannot view access for other photographer's gallery
- Test grant access to valid customer
- Test cannot grant access to other photographer's customer
- Test revoke access removes active access
- Test bulk grant/revoke operations
- Test available customers list excludes already granted

**GalleryController Update Tests:**
- Test photographer can update their gallery
- Test photographer cannot update other photographer's gallery
- Test validation rules (required fields, date logic)
- Test is_active toggle affects customer access

### 8.2 Frontend Component Tests

**ManageAccessModal Tests:**
- Renders customer list correctly
- Grant access button adds customer
- Revoke button removes access with confirmation
- Available customers dropdown excludes granted customers

**EditGalleryModal Tests:**
- Form pre-fills with gallery data
- Validation works (required fields)
- Submit updates gallery and closes modal

### 8.3 Integration Tests

**End-to-End Scenarios:**
1. Photographer edits gallery → Changes persist → Customer sees updated info
2. Photographer grants access → Customer can immediately view gallery
3. Photographer revokes access → Customer gets 403 when accessing gallery
4. Photographer uploads new photos → Photos appear in customer view
5. Photographer deletes photos → Photos removed from customer view

## 9. Performance Considerations

### 9.1 Database Queries

**Optimize access checks:**
- Index on `gallery_access(gallery_id, customer_id, status)`
- Eager load customer relationships when fetching access list

**Gallery updates:**
- Use Laravel's `update()` method for single query
- Cache gallery data if needed (future optimization)

### 9.2 Frontend Performance

**ManageAccessModal:**
- Paginate customer list if > 100 customers
- Use search/filter for large customer lists
- Load available customers on-demand (not on modal open)

**RepublishPhotosModal:**
- Load photos in batches if gallery has > 100 photos
- Use virtual scrolling for large photo lists

## 10. Future Enhancements (Out of Scope)

- Activity logs: Track all gallery/access changes
- Analytics: View counts, download stats per customer
- Email notifications: Notify customers when access granted/revoked
- Scheduled access: Grant access on specific future date
- Bulk gallery operations: Apply changes to multiple galleries at once
- Customer groups: Grant access to customer groups instead of individuals

## 11. Implementation Order

**Phase 1: Gallery Edit (Simple)**
1. Add `update()` method to GalleryController
2. Create EditGalleryModal component
3. Add "Edit Gallery" button to gallery detail page
4. Test gallery updates

**Phase 2: Manage Access (Core feature)**
1. Register GalleryAccessController routes
2. Create ManageAccessModal component
3. Implement grant/revoke access
4. Add "Manage Access" button to gallery detail page
5. Test access management

**Phase 3: Republish Photos (Complex)**
1. Add sync endpoint to PhotoController
2. Add bulk delete endpoint
3. Create RepublishPhotosModal component
4. Implement drag-and-drop reorder
5. Add "Manage Photos" button
6. Test photo management

**Phase 4: Polish & Testing**
1. Add loading states
2. Add confirmation dialogs
3. Error handling and user feedback
4. End-to-end testing
5. Documentation update
