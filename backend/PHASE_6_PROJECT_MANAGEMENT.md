# Phase 6 — Project Management Implementation

## Overview
Phase 6 implements complete CRUD operations for project management with customer relationships, status tracking, and gallery integration.

## Completed Tasks

### 1. Project Controller

**File**: `app/Http/Controllers/Photographer/ProjectController.php`

Implements 5 REST endpoints with business logic:

#### `GET /api/photographer/projects` - List Projects
- Lists all projects for authenticated photographer
- Supports pagination (default: 15 per page)
- Supports filtering by status, customer_id
- Supports search by project name
- Loads customer and gallery relationships
- Returns pagination metadata

#### `POST /api/photographer/projects` - Create Project
- Creates project linked to customer
- Validates customer belongs to photographer
- Validates future shoot dates
- Uses database transaction for data integrity
- Returns created project with relationships

#### `GET /api/photographer/projects/{project}` - Get Single Project
- Returns detailed project information
- Includes customer data and gallery (if exists)
- Authorization: photographer must own the project

#### `PUT/PATCH /api/photographer/projects/{project}` - Update Project
- Updates project details
- Can reassign to different customer (with validation)
- Can update status workflow
- Uses database transaction
- Authorization: photographer must own the project

#### `DELETE /api/photographer/projects/{project}` - Delete Project
- Prevents deletion if project has gallery
- Uses database transaction
- Authorization: photographer must own the project

---

### 2. Form Request Validators

#### **StoreProjectRequest** (`app/Http/Requests/Project/StoreProjectRequest.php`)
Validates project creation:
- **customer_id**: required, must exist and belong to photographer
- **name**: required, string, max 200 characters
- **description**: optional, text
- **shoot_date**: optional, date, must be today or future
- **status**: required, enum (planning, in_progress, completed, cancelled)

#### **UpdateProjectRequest** (`app/Http/Requests/Project/UpdateProjectRequest.php`)
Validates project updates:
- **customer_id**: optional, must exist and belong to photographer
- **name**: optional, string, max 200 characters
- **description**: optional, text
- **shoot_date**: optional, date (no past restriction on updates)
- **status**: optional, enum (planning, in_progress, completed, cancelled)

All fields are optional (`sometimes`) to allow partial updates.

---

### 3. Project Resource

**File**: `app/Http/Resources/ProjectResource.php`

Transforms project data for API responses:
```json
{
    "id": 1,
    "photographer_id": 1,
    "customer_id": 1,
    "customer": {
        "id": 1,
        "user": {
            "id": 5,
            "name": "Alice Johnson",
            "email": "alice.johnson@example.com"
        },
        "phone": "+1234567890"
    },
    "name": "Summer Wedding Photoshoot",
    "description": "Beautiful outdoor wedding ceremony",
    "shoot_date": "2027-06-15",
    "status": "planning",
    "gallery": null,
    "has_gallery": false,
    "created_at": "2026-12-17T18:45:16+00:00",
    "updated_at": "2026-12-17T18:45:16+00:00"
}
```

**Features:**
- Nested customer and user information
- Gallery details (when loaded)
- Has gallery boolean flag
- ISO 8601 date formatting
- Clean, consistent structure

---

### 4. Project Policy

**File**: `app/Policies/ProjectPolicy.php`

Implements authorization rules:

| Method | Rule |
|--------|------|
| `viewAny()` | User must be photographer |
| `view()` | Photographer must own the project |
| `create()` | User must be photographer |
| `update()` | Photographer must own the project |
| `delete()` | Photographer must own the project |

**Security:**
- Prevents photographers from accessing other photographers' projects
- Prevents IDOR vulnerabilities
- Customer ownership validated on create/update
- Enforced on every controller method

---

### 5. API Routes

**File**: `routes/api.php`

```php
Route::prefix('photographer')
    ->middleware(['auth:sanctum', 'photographer'])
    ->group(function () {
        Route::apiResource('projects', ProjectController::class);
    });
```

**Generated Routes:**
```
GET     /api/photographer/projects
POST    /api/photographer/projects
GET     /api/photographer/projects/{project}
PUT     /api/photographer/projects/{project}
PATCH   /api/photographer/projects/{project}
DELETE  /api/photographer/projects/{project}
```

---

## Project Status Workflow

### Status Values
```
planning → in_progress → completed
   ↓
cancelled (can be set from any status)
```

### Status Descriptions
- **planning**: Project is being planned, shoot date may not be finalized
- **in_progress**: Currently working on the project, photoshoot happening/happened
- **completed**: Project finished, photos delivered
- **cancelled**: Project was cancelled for any reason

---

## API Documentation

### Authentication
All project management endpoints require:
- **Header**: `Authorization: Bearer {token}`
- **Middleware**: `auth:sanctum` + `photographer`

---

### 1. List Projects

```http
GET /api/photographer/projects
```

**Query Parameters:**
- `per_page` (optional): Items per page (default: 15)
- `status` (optional): Filter by status (planning|in_progress|completed|cancelled)
- `customer_id` (optional): Filter by customer
- `search` (optional): Search by project name

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Projects retrieved successfully",
    "data": {
        "projects": [...],
        "pagination": {
            "total": 10,
            "per_page": 15,
            "current_page": 1,
            "last_page": 1,
            "from": 1,
            "to": 10
        }
    }
}
```

---

### 2. Create Project

```http
POST /api/photographer/projects
```

**Request Body:**
```json
{
    "customer_id": 1,
    "name": "Summer Wedding Photoshoot",
    "description": "Beautiful outdoor wedding ceremony",
    "shoot_date": "2027-06-15",
    "status": "planning"
}
```

**Response** (201 Created):
```json
{
    "success": true,
    "message": "Project created successfully",
    "data": {
        "id": 1,
        "photographer_id": 1,
        "customer_id": 1,
        "customer": {...},
        "name": "Summer Wedding Photoshoot",
        "description": "Beautiful outdoor wedding ceremony",
        "shoot_date": "2027-06-15",
        "status": "planning",
        "gallery": null,
        "has_gallery": false,
        "created_at": "2026-12-17T18:45:16+00:00",
        "updated_at": "2026-12-17T18:45:16+00:00"
    }
}
```

**Validation Errors** (422):
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "customer_id": ["Customer is required"],
        "name": ["Project name is required"],
        "status": ["Project status is required"]
    }
}
```

---

### 3. Get Single Project

```http
GET /api/photographer/projects/{project_id}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Project retrieved successfully",
    "data": {
        "id": 1,
        ...
    }
}
```

---

### 4. Update Project

```http
PUT /api/photographer/projects/{project_id}
PATCH /api/photographer/projects/{project_id}
```

**Request Body** (all fields optional):
```json
{
    "name": "Updated Project Name",
    "description": "Updated description",
    "shoot_date": "2027-07-01",
    "status": "in_progress"
}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Project updated successfully",
    "data": {...}
}
```

---

### 5. Delete Project

```http
DELETE /api/photographer/projects/{project_id}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Project deleted successfully",
    "data": null
}
```

**Conflict** (422):
```json
{
    "success": false,
    "message": "Cannot delete project with an existing gallery. Please delete the gallery first."
}
```

---

## Business Rules

### 1. **Customer Validation**
- Customer must belong to authenticated photographer
- Validated on both create and update
- Returns 403 Forbidden if validation fails

### 2. **Shoot Date Validation**
- Create: Must be today or in the future
- Update: Any valid date (can update past dates for completed projects)

### 3. **Status Management**
- Four allowed statuses: planning, in_progress, completed, cancelled
- Can transition between any statuses
- No workflow enforcement (photographer decides)

### 4. **Gallery Protection**
- Cannot delete project if gallery exists
- Must delete gallery first
- Prevents data orphaning

### 5. **One Gallery Per Project**
- Project can have maximum one gallery (hasOne relationship)
- Gallery is optional (can have project without gallery)

---

## Security Features

### 1. **Authorization**
- Policy-based authorization on every endpoint
- Photographers can only access their own projects
- Prevents IDOR vulnerabilities
- Customer ownership verified

### 2. **Input Validation**
- Required fields enforced
- Status enum validation
- Date format validation
- Customer existence validation

### 3. **Database Transactions**
- Create/Update/Delete use transactions
- Rollback on failure
- Data consistency guaranteed

### 4. **Relationship Validation**
- Customer must belong to photographer
- Gallery check before deletion
- Foreign key constraints

---

## Files Created (5)

### Controllers
1. `app/Http/Controllers/Photographer/ProjectController.php`

### Requests
2. `app/Http/Requests/Project/StoreProjectRequest.php`
3. `app/Http/Requests/Project/UpdateProjectRequest.php`

### Resources
4. `app/Http/Resources/ProjectResource.php`

### Policies
5. `app/Policies/ProjectPolicy.php`

### Documentation
6. `PHASE_6_PROJECT_MANAGEMENT.md` (This file)

---

## Files Modified (2)

1. **`routes/api.php`**
   - Added `ProjectController` import
   - Added project API resource routes

2. **`app/Providers/AppServiceProvider.php`**
   - Registered `ProjectPolicy` with Gate

---

## Validation Results

### ✅ All Tests Passed
- ✅ List projects (empty state)
- ✅ Create project with valid data
- ✅ Create project with customer validation
- ✅ List projects (with data)
- ✅ Get single project
- ✅ Update project
- ✅ Filter by status
- ✅ Filter by customer
- ✅ Search projects
- ✅ Authorization (photographer ownership)

### ✅ Code Quality
- No diagnostic errors in any file
- Follows Laravel 12 conventions
- PSR-12 coding standards
- Proper error handling
- Authorization on all endpoints

---

## Relationships

### Project Relationships
```php
// Project belongs to photographer (User)
$project->photographer // User

// Project belongs to customer
$project->customer // Customer

// Project has one gallery (optional)
$project->gallery // Gallery or null
```

### Inverse Relationships
```php
// Customer has many projects
$customer->projects // Collection

// User (photographer) has many projects
$user->projects // Collection

// Gallery belongs to project
$gallery->project // Project
```

---

## What's Ready for Next Phases

### Phase 7 (Google Drive Integration)
- ✅ Project model ready
- ✅ Gallery relationship defined
- ✅ Drive folder will link to gallery (not project)

### Phase 8 (Gallery Management)
- ✅ Project-gallery one-to-one relationship ready
- ✅ Customer relationship through project
- ✅ Project status can influence gallery

### Phase 9+ (Photos, Access, etc.)
- ✅ All project relationships ready
- ✅ Customer access through gallery
- ✅ Authorization pattern established

---

## Testing in Postman

### Filter Examples

**By Status:**
```
GET /api/photographer/projects?status=planning
GET /api/photographer/projects?status=in_progress
GET /api/photographer/projects?status=completed
```

**By Customer:**
```
GET /api/photographer/projects?customer_id=1
```

**Search:**
```
GET /api/photographer/projects?search=wedding
```

**Combined:**
```
GET /api/photographer/projects?status=planning&customer_id=1&per_page=20
```

---

## Known Issues & Solutions

### Issue 1: None ✅
All functionality working as expected!

---

## Migration Notes

### Database Schema
No migration changes needed - using existing `projects` table:
- ✅ photographer_id (foreign key)
- ✅ customer_id (foreign key)
- ✅ name, description
- ✅ shoot_date (nullable)
- ✅ status
- ✅ timestamps

### Model Enhancements
- ✅ Fillable attributes set
- ✅ Date casting
- ✅ Relationships defined

---

## Next Phase

**PHASE 7 — GOOGLE DRIVE INTEGRATION**

Ready to implement:
- OAuth 2.0 connection with Google Drive
- Create root "Photographer Gallery" folder
- Create project/gallery folders
- Store tokens securely (encrypted)
- Handle token refresh
- Store Drive file IDs
- Handle connection errors

---

**Phase 6 is complete and validated. All project management endpoints are functional! 🎉**
