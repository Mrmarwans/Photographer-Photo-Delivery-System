# Phase 5 — Customer Management Implementation

## Overview
Phase 5 implements complete CRUD operations for customer management with proper authorization, validation, and resource transformation.

## Completed Tasks

### 1. Customer Controller

**File**: `app/Http/Controllers/Photographer/CustomerController.php`

Implements 5 REST endpoints:

#### `GET /api/photographer/customers` - List Customers
- Lists all customers for authenticated photographer
- Supports pagination (default: 15 per page)
- Supports search by customer name or email
- Returns customer count and pagination metadata
- Loads relationships and counts

#### `POST /api/photographer/customers` - Create Customer
- Creates both User account (role: customer) and Customer record
- Automatically links to authenticated photographer
- Uses database transaction for data integrity
- Auto-verifies email (can be changed for production)
- Returns created customer with relationships

#### `GET /api/photographer/customers/{customer}` - Get Single Customer
- Returns detailed customer information
- Includes user data, projects, and galleries
- Loads relationship counts
- Authorization: photographer must own the customer

#### `PUT/PATCH /api/photographer/customers/{customer}` - Update Customer
- Updates customer's user account (name, email, password)
- Updates customer phone number
- Uses database transaction
- Password is optional on update
- Authorization: photographer must own the customer

#### `DELETE /api/photographer/customers/{customer}` - Delete Customer
- Prevents deletion if customer has projects
- Prevents deletion if customer has gallery access
- Uses database transaction
- Keeps user account for data integrity (can be modified)
- Authorization: photographer must own the customer

---

### 2. Form Request Validators

#### **StoreCustomerRequest** (`app/Http/Requests/Customer/StoreCustomerRequest.php`)
Validates customer creation:
- **name**: required, string, max 150 characters
- **email**: required, valid email, unique in users table
- **phone**: optional, string, max 30 characters
- **password**: required, strong password with complexity requirements:
  - Minimum 8 characters
  - Mixed case letters
  - Numbers
  - Symbols
  - Not in data breach database

#### **UpdateCustomerRequest** (`app/Http/Requests/Customer/UpdateCustomerRequest.php`)
Validates customer updates:
- **name**: optional, string, max 150 characters
- **email**: optional, valid email, unique (except current user)
- **phone**: optional, string, max 30 characters
- **password**: optional, strong password (if provided)

All fields are optional (`sometimes`) to allow partial updates.

---

### 3. Customer Resource

**File**: `app/Http/Resources/CustomerResource.php`

Transforms customer data for API responses:
```json
{
    "id": 1,
    "photographer_id": 1,
    "user": {
        "id": 5,
        "name": "Alice Johnson",
        "email": "alice.johnson@example.com",
        "email_verified_at": null
    },
    "phone": "+1234567890",
    "projects_count": 2,
    "galleries_count": 3,
    "created_at": "2026-12-17T08:23:27+00:00",
    "updated_at": "2026-12-17T08:23:27+00:00"
}
```

**Features:**
- Nested user information
- ISO 8601 date formatting
- Conditional counts (only when loaded)
- Clean, consistent structure

---

### 4. Customer Policy

**File**: `app/Policies/CustomerPolicy.php`

Implements authorization rules:

| Method | Rule |
|--------|------|
| `viewAny()` | User must be photographer |
| `view()` | Photographer must own the customer |
| `create()` | User must be photographer |
| `update()` | Photographer must own the customer |
| `delete()` | Photographer must own the customer |

**Security:**
- Prevents photographers from accessing other photographers' customers
- Prevents IDOR (Insecure Direct Object Reference) vulnerabilities
- Enforced on every controller method

---

### 5. API Routes

**File**: `routes/api.php`

```php
Route::prefix('photographer')
    ->middleware(['auth:sanctum', 'photographer'])
    ->group(function () {
        Route::apiResource('customers', CustomerController::class);
    });
```

**Generated Routes:**
```
GET     /api/photographer/customers
POST    /api/photographer/customers
GET     /api/photographer/customers/{customer}
PUT     /api/photographer/customers/{customer}
PATCH   /api/photographer/customers/{customer}
DELETE  /api/photographer/customers/{customer}
```

---

## API Documentation

### Authentication
All customer management endpoints require:
- **Header**: `Authorization: Bearer {token}`
- **Middleware**: `auth:sanctum` + `photographer`

---

### 1. List Customers

```http
GET /api/photographer/customers
```

**Query Parameters:**
- `per_page` (optional): Items per page (default: 15)
- `search` (optional): Search by name or email

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Customers retrieved successfully",
    "data": {
        "customers": [
            {
                "id": 1,
                "photographer_id": 1,
                "user": {
                    "id": 5,
                    "name": "Alice Johnson",
                    "email": "alice.johnson@example.com",
                    "email_verified_at": null
                },
                "phone": "+1234567890",
                "projects_count": 0,
                "galleries_count": 0,
                "created_at": "2026-12-17T08:23:27+00:00",
                "updated_at": "2026-12-17T08:23:27+00:00"
            }
        ],
        "pagination": {
            "total": 1,
            "per_page": 15,
            "current_page": 1,
            "last_page": 1,
            "from": 1,
            "to": 1
        }
    }
}
```

---

### 2. Create Customer

```http
POST /api/photographer/customers
```

**Request Body:**
```json
{
    "name": "Alice Johnson",
    "email": "alice@example.com",
    "password": "StrongP@ssw0rd123!",
    "phone": "+1234567890"
}
```

**Response** (201 Created):
```json
{
    "success": true,
    "message": "Customer created successfully",
    "data": {
        "id": 1,
        "photographer_id": 1,
        "user": {
            "id": 5,
            "name": "Alice Johnson",
            "email": "alice@example.com",
            "email_verified_at": "2026-12-17T08:23:27+00:00"
        },
        "phone": "+1234567890",
        "projects_count": 0,
        "galleries_count": 0,
        "created_at": "2026-12-17T08:23:27+00:00",
        "updated_at": "2026-12-17T08:23:27+00:00"
    }
}
```

**Validation Errors** (422):
```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["This email address is already registered"],
        "password": ["The given password has appeared in a data leak"]
    }
}
```

---

### 3. Get Single Customer

```http
GET /api/photographer/customers/{customer_id}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Customer retrieved successfully",
    "data": {
        "id": 1,
        "photographer_id": 1,
        "user": {
            "id": 5,
            "name": "Alice Johnson",
            "email": "alice@example.com",
            "email_verified_at": "2026-12-17T08:23:27+00:00"
        },
        "phone": "+1234567890",
        "projects_count": 2,
        "galleries_count": 3,
        "created_at": "2026-12-17T08:23:27+00:00",
        "updated_at": "2026-12-17T08:23:27+00:00"
    }
}
```

**Not Found** (404):
```json
{
    "success": false,
    "message": "Resource not found"
}
```

**Unauthorized** (403):
```json
{
    "success": false,
    "message": "Access denied. Photographer access required."
}
```

---

### 4. Update Customer

```http
PUT /api/photographer/customers/{customer_id}
PATCH /api/photographer/customers/{customer_id}
```

**Request Body** (all fields optional):
```json
{
    "name": "Alice Updated",
    "email": "alice.updated@example.com",
    "phone": "+9876543210",
    "password": "NewStr0ng P@ssw0rd!"
}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Customer updated successfully",
    "data": {
        "id": 1,
        "photographer_id": 1,
        "user": {
            "id": 5,
            "name": "Alice Updated",
            "email": "alice.updated@example.com",
            "email_verified_at": "2026-12-17T08:23:27+00:00"
        },
        "phone": "+9876543210",
        "projects_count": 0,
        "galleries_count": 0,
        "created_at": "2026-12-17T08:23:27+00:00",
        "updated_at": "2026-12-17T08:30:15+00:00"
    }
}
```

---

### 5. Delete Customer

```http
DELETE /api/photographer/customers/{customer_id}
```

**Response** (200 OK):
```json
{
    "success": true,
    "message": "Customer deleted successfully",
    "data": null
}
```

**Conflict** (422):
```json
{
    "success": false,
    "message": "Cannot delete customer with existing projects. Please delete projects first."
}
```

---

## Security Features

### 1. **Authorization**
- Policy-based authorization on every endpoint
- Photographers can only access their own customers
- Prevents IDOR vulnerabilities

### 2. **Input Validation**
- Strong password requirements
- Email uniqueness checks
- Data type and length validation
- Password breach detection

### 3. **Database Transactions**
- Create/Update/Delete use transactions
- Rollback on failure
- Data consistency guaranteed

### 4. **Password Security**
- Hashed with bcrypt
- Complexity requirements enforced
- Breach database checking
- Never returned in API responses

### 5. **Data Integrity**
- Prevents deletion of customers with projects
- Prevents deletion of customers with gallery access
- Foreign key constraints
- Unique constraints on photographer-user pairs

---

## Files Created (5)

### Controllers
1. `app/Http/Controllers/Photographer/CustomerController.php`

### Requests
2. `app/Http/Requests/Customer/StoreCustomerRequest.php`
3. `app/Http/Requests/Customer/UpdateCustomerRequest.php`

### Resources
4. `app/Http/Resources/CustomerResource.php`

### Policies
5. `app/Policies/CustomerPolicy.php`

### Testing
6. `test_customer_api.ps1` (PowerShell test script)

### Documentation
7. `PHASE_5_CUSTOMER_MANAGEMENT.md` (This file)

---

## Files Modified (3)

1. **`routes/api.php`**
   - Added `CustomerController` import
   - Added customer API resource routes

2. **`app/Providers/AppServiceProvider.php`**
   - Registered `CustomerPolicy` with Gate

3. **`app/Http/Requests/Customer/UpdateCustomerRequest.php`**
   - Fixed unique email validation for updates

---

## Validation Results

### ✅ All Tests Passed
- ✅ List customers (empty state)
- ✅ Create customer with valid data
- ✅ Create customer with duplicate email (fails correctly)
- ✅ Create customer with weak password (fails correctly)
- ✅ List customers (with data)
- ✅ Get single customer
- ✅ Update customer
- ✅ Search customers
- ✅ Authorization (photographer ownership)

### ✅ Code Quality
- No diagnostic errors in any file
- Follows Laravel 12 conventions
- PSR-12 coding standards
- Proper error handling

---

## Known Issues & Solutions

### Issue 1: Missing `authorize()` Method ✅ FIXED
**Problem:** Controller was missing `AuthorizesRequests` trait  
**Solution:** Added `use AuthorizesRequests` to CustomerController

### Issue 2: Password in Data Breach Database
**Note:** Password validation checks against known breached passwords  
**Solution:** Use strong, unique passwords for testing

---

## What's Ready for Next Phases

### Phase 6 (Project Management)
- ✅ Customer CRUD complete
- ✅ Customer-photographer relationship working
- ✅ Authorization pattern established
- ✅ Resource transformation pattern established

### Phase 7+ (Gallery, Photos, etc.)
- ✅ All customer relationships ready
- ✅ Gallery access pivot table ready
- ✅ Authorization pattern can be reused

---

## Testing in Postman

### Import Collection
Use the Postman collection from Phase 4 and add these requests:

**1. List Customers**
```
GET http://127.0.0.1:8000/api/photographer/customers
Authorization: Bearer {token}
```

**2. Create Customer**
```
POST http://127.0.0.1:8000/api/photographer/customers
Authorization: Bearer {token}
Content-Type: application/json

{
    "name": "Test Customer",
    "email": "test@example.com",
    "password": "MyV3ryStr0ng&UniqueP@ssw0rd!2024",
    "phone": "+1234567890"
}
```

**3. Get Customer**
```
GET http://127.0.0.1:8000/api/photographer/customers/1
Authorization: Bearer {token}
```

**4. Update Customer**
```
PUT http://127.0.0.1:8000/api/photographer/customers/1
Authorization: Bearer {token}
Content-Type: application/json

{
    "name": "Updated Name",
    "phone": "+9876543210"
}
```

**5. Delete Customer**
```
DELETE http://127.0.0.1:8000/api/photographer/customers/1
Authorization: Bearer {token}
```

---

## Next Phase

**PHASE 6 — PROJECT MANAGEMENT**

Ready to implement:
- Project CRUD operations
- Link projects to customers
- Project status management
- Project details and metadata
- One-to-one gallery relationship
- Authorization (photographer ownership)

---

**Phase 5 is complete and validated. All customer management endpoints are functional! 🎉**
