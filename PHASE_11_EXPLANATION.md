# Phase 11 — Customer Gallery Access (Detailed Explanation)

## 🎯 What We Built

Phase 11 adds the ability for customers to view galleries they have access to. This is the core feature that makes the photo delivery system useful!

---

## 🧠 Understanding the Architecture

### The Authorization Model

Think of it like a **private club system**:

```
Photographer = Club Owner
Gallery = Private Event
Customer = Guest
gallery_access = Guest List
```

**Rules**:
1. Only club owner can create events (galleries)
2. Only invited guests (with gallery_access) can attend
3. Event must be "published" (not draft)
4. Event must not be expired

### Database Relationships

```
Customer (You logged in)
   ↓
   Has access to → gallery_access (Authorization bridge)
                      ↓
                      Links to → Gallery (Photo collection)
                                    ↓
                                    Contains → Photos (Individual images)
```

**The Security Chain**:
```sql
-- Backend checks FOUR things before showing a gallery:
1. gallery_access.customer_id = current_customer.id  (Is this YOUR access?)
2. gallery_access.status = 'active'                  (Access not revoked?)
3. galleries.status = 'published'                    (Gallery published?)
4. galleries.expires_at > NOW() OR NULL              (Not expired?)
```

---

## 📂 What Was Created

### Backend (1 Controller + Routes)

#### `CustomerGalleryController.php`
Three endpoints with security built-in:

**1. GET `/api/customer/galleries`** - List all accessible galleries
```php
// What it does:
1. Gets authenticated customer ID
2. Queries galleries table
3. Joins with gallery_access
4. Filters: status='active', is_published=true, not expired
5. Returns: gallery summary + photo count + cover image
```

**2. GET `/api/customer/galleries/{id}`** - Get specific gallery details
```php
// What it does:
1. Verifies customer has access to THIS gallery
2. Checks gallery is published and not expired
3. Loads ALL photos in gallery
4. Returns: full gallery + all photos with thumbnails
```

**3. GET `/api/customer/galleries/{id}/photos`** - Get photos only
```php
// Alternative endpoint if you just need photos
```

**Security in Every Endpoint**:
```php
// Every request does this check:
$gallery = Gallery::query()
    ->whereHas('customers', function ($query) use ($customer) {
        $query->where('customers.id', $customer->id)
              ->where('gallery_access.status', 'active');  // ← Authorization
    })
    ->where('status', 'published')   // ← Only published
    ->where(function ($query) {
        $query->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());  // ← Not expired
    })
    ->first();
```

### Frontend (3 Pages + API Client)

#### **1. Customer Dashboard** (`CustomerDashboardPage.tsx`)
**What it shows**:
- Welcome message with customer name
- Grid of accessible galleries
- Each gallery shows: cover photo, title, date, photo count
- Click gallery → opens gallery view

**Data flow**:
```
Customer logs in → Token saved
Dashboard loads → Calls getCustomerGalleries()
                → Backend checks access
                → Returns authorized galleries only
Display galleries → User clicks one
                 → Navigate to /gallery/view/123
```

#### **2. Gallery View Page** (`CustomerGalleryViewPage.tsx`)
**What it shows**:
- Gallery title + description
- Published date + photo count
- Photo grid (all photos as thumbnails)
- Download button (Phase 12 placeholder)
- Back to dashboard link

**Features**:
- Responsive grid layout
- Click any photo → opens full-screen viewer
- Hover effects on photo thumbnails

#### **3. Photo Viewer** (`CustomerPhotoViewer.tsx`)
**What it shows**:
- Full-screen black overlay
- Large preview of current photo
- Photo counter (e.g., "3 of 59")
- Previous/Next buttons
- Close button
- Download button (disabled, Phase 12)

**Controls**:
- Click arrows or use keyboard (←/→)
- Press Escape to close
- Photo filename shown at bottom

#### **4. API Client** (`galleries/api.ts`)
**Uses separate `customerApiClient`**:
- Always sends `customer_token` (not photographer token)
- Type-safe TypeScript interfaces
- Three API functions matching backend endpoints

---

## 🔐 Security Explanation

### Why We Need `gallery_access` Table

**Without it**:
```
Customer → Can see ALL galleries in database
           ❌ Privacy violation!
```

**With it**:
```
Customer → gallery_access checks → Only sees authorized galleries
           ✅ Secure!
```

### The Four-Layer Security Check

Every customer gallery request goes through:

1. **Authentication** (Laravel Sanctum)
   ```
   Is customer token valid?
   ```

2. **Customer Middleware** (EnsureUserIsCustomer)
   ```
   Is user role = 'customer'?
   ```

3. **Gallery Access** (Database query)
   ```
   Does customer have gallery_access record with status='active'?
   ```

4. **Gallery Status** (Business logic)
   ```
   Is gallery published AND not expired?
   ```

**All 4 must pass** ✅ → Customer sees gallery  
**Any fails** ❌ → 404 Not Found

---

## 🎨 UI Design - Matching the Prototype

### Customer Dashboard
Prototype reference: `section#c-dash`

**What we preserved**:
- Grid layout for galleries
- Cover image (200px height)
- Gallery title + metadata below
- Hover effects
- Clean, minimal design

**What we improved**:
- Real data from database (not hardcoded)
- Responsive grid (auto-fills based on screen size)
- Empty state message if no galleries
- Link wrapping for better accessibility

### Gallery View
Prototype reference: `section#c-gal`

**What we preserved**:
- Back link with "‹ Your galleries"
- Gallery title + date + photo count
- Download button (top right)
- Photo grid layout
- Photo thumbnails

**What we improved**:
- Real photo data
- Proper responsive grid
- Photo viewer modal
- Gallery description display

### Photo Viewer
Prototype reference: `div#viewer`

**What we preserved**:
- Full-screen overlay
- Dark background (#111110)
- Top bar with counter + close
- Large photo in center
- Previous/Next buttons (circular)
- Keyboard navigation

**What we improved**:
- Escape key to close
- Photo info at bottom
- Proper z-index layering

---

## 🔄 Complete User Flow

### Step-by-Step Customer Experience

**1. Customer logs in**
```
http://localhost:5173/gallery/login
↓ Enters email
↓ Receives OTP
↓ Enters OTP
✓ Authenticated
```

**2. Dashboard loads**
```
GET /api/customer/galleries
← Backend returns: [
    { id: 1, title: "Smith Wedding", photo_count: 59, ... },
    { id: 2, title: "Summer Portraits", photo_count: 12, ... }
  ]
Display: Grid of galleries with cover photos
```

**3. Customer clicks gallery**
```
Navigate to: /gallery/view/1
GET /api/customer/galleries/1
← Backend checks access + returns photos
Display: Gallery title, date, 59 photo thumbnails
```

**4. Customer clicks photo thumbnail**
```
Photo viewer opens (full-screen modal)
Shows: Large preview of photo
Controls: Previous/Next buttons, Escape to close
```

**5. Customer navigates photos**
```
Click Next → Shows photo 2
Click Next → Shows photo 3
Press ← key → Back to photo 2
Press Escape → Closes viewer, back to gallery
```

**6. Customer goes back**
```
Click "‹ Your galleries"
Back to: Dashboard with gallery list
```

---

## 🧪 Testing Scenarios

### Scenario 1: Happy Path

**Setup**:
1. Create customer in database
2. Create gallery with status='published'
3. Create gallery_access with status='active'
4. Upload some photos to gallery

**Test**:
1. Customer logs in → ✅ Dashboard shows gallery
2. Click gallery → ✅ Shows all photos
3. Click photo → ✅ Opens viewer
4. Navigate photos → ✅ Previous/Next works
5. Close viewer → ✅ Back to gallery

### Scenario 2: Access Denied

**Setup**:
1. Customer A exists
2. Gallery belongs to Customer B
3. No gallery_access for Customer A

**Test**:
1. Customer A logs in → ✅ Dashboard shows NO galleries
2. Customer A tries: `/gallery/view/1` → ❌ "Gallery Not Found"

**Expected**: Customer A cannot see Customer B's gallery ✅

### Scenario 3: Unpublished Gallery

**Setup**:
1. Customer has gallery_access
2. Gallery status='draft' (not published)

**Test**:
1. Customer logs in → ✅ Dashboard shows NO galleries
2. Direct URL → ❌ "Gallery Not Found"

**Expected**: Draft galleries are hidden ✅

### Scenario 4: Expired Gallery

**Setup**:
1. Customer has gallery_access
2. Gallery expires_at='2024-01-01' (past date)

**Test**:
1. Customer logs in → ✅ Dashboard shows NO galleries

**Expected**: Expired galleries are hidden ✅

### Scenario 5: Revoked Access

**Setup**:
1. Customer has gallery_access with status='revoked'

**Test**:
1. Customer logs in → ✅ Dashboard shows NO galleries

**Expected**: Revoked access blocks viewing ✅

---

## 📊 Data Flow Diagram

```
┌─────────────┐
│  Customer   │
│  Logs In    │
└──────┬──────┘
       │
       ▼
┌─────────────────────────────────┐
│ Dashboard Component             │
│ useQuery('customer/galleries')  │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│ customerApiClient               │
│ GET /api/customer/galleries     │
│ Authorization: Bearer {token}   │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│ CustomerGalleryController       │
│ 1. Authenticate                 │
│ 2. Get customer ID              │
│ 3. Query authorized galleries   │
│ 4. Filter: published, active    │
│ 5. Load photos + cover          │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│ Database Query                  │
│ SELECT galleries.*              │
│ FROM galleries                  │
│ JOIN gallery_access             │
│   ON galleries.id =             │
│      gallery_access.gallery_id  │
│ WHERE gallery_access.customer_id│
│   = {customer_id}               │
│ AND gallery_access.status =     │
│   'active'                      │
│ AND galleries.status =          │
│   'published'                   │
│ AND (galleries.expires_at > NOW │
│   OR galleries.expires_at NULL) │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│ JSON Response                   │
│ {                               │
│   "success": true,              │
│   "data": {                     │
│     "galleries": [...]          │
│   }                             │
│ }                               │
└──────┬──────────────────────────┘
       │
       ▼
┌─────────────────────────────────┐
│ Dashboard Renders               │
│ - Grid of galleries             │
│ - Cover photos                  │
│ - Titles + metadata             │
└─────────────────────────────────┘
```

---

## 🎯 Key Takeaways (Simple Explanation)

### For Beginners

**What is gallery access?**
- It's like a VIP list for a private party
- Photographer = party host
- Gallery = the party
- Customer = guest
- gallery_access = your name on the VIP list

**Why is it secure?**
- Backend checks your "VIP status" on every request
- You can ONLY see galleries on YOUR list
- Even if you guess another gallery's ID, you get "404 Not Found"

**How does the photo viewer work?**
- It's a modal (overlay) that appears on top
- Uses React state to track which photo is showing
- Keyboard events (←/→/Escape) control it
- CSS positions it fixed at full-screen

**What's the difference between thumbnail and preview?**
- **Thumbnail**: Small version for grids (faster loading)
- **Preview**: Medium version for viewer (better quality)
- **Original**: Full size (Phase 12 download only)

---

## 🛠️ Technical Details

### Backend Architecture

**Controller Layer**:
- `CustomerGalleryController` - Handles HTTP requests
- Returns JSON responses
- Authorization logic in queries

**Model Layer**:
- `Gallery` model with relationships
- `Customer` model with gallery access
- `Photo` model with file paths

**Security Layer**:
- Sanctum authentication middleware
- Customer role middleware
- Query-level authorization
- Status + expiry checks

### Frontend Architecture

**Component Layer**:
- `CustomerDashboardPage` - Gallery list
- `CustomerGalleryViewPage` - Photo grid
- `CustomerPhotoViewer` - Full-screen modal

**State Management**:
- TanStack Query for server state
- React useState for UI state (photo index)
- localStorage for auth token

**API Layer**:
- Dedicated `customerApiClient`
- Type-safe interfaces
- Automatic token injection

---

## ✅ Phase 11 Complete

**What works**:
- ✅ Customers see only their authorized galleries
- ✅ Dashboard shows gallery list with covers
- ✅ Gallery view shows all photos
- ✅ Photo viewer with navigation
- ✅ Full security enforcement
- ✅ Responsive design
- ✅ Keyboard navigation

**What's coming in Phase 12**:
- ⏳ Individual photo downloads
- ⏳ ZIP file gallery downloads
- ⏳ Download progress tracking

---

**Phase 11 Status**: ✅ COMPLETE  
**Next Phase**: Phase 12 — Downloads
