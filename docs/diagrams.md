# Mmogo Marketplace — Diagram Specifications

Use these textual specifications to create the required diagrams for your submission.

---

## 1. Context Diagram

### External Entities
1. **Buyer** (Standard User browsing/purchasing/booking)
2. **Seller** (Standard User listing items/services)
3. **Admin** (Platform administrator)

### System
- **Mmogo Marketplace System**

### Data Flows

| From | To | Data Flow |
|------|----|-----------|
| Buyer | System | Registration data, search queries, offers, booking requests, messages, dispute reports |
| System | Buyer | Listing results, offer status, booking confirmations, messages, notifications |
| Seller | System | Registration data, listing data, images, availability slots, offer responses, messages |
| System | Seller | Offer notifications, booking requests, messages, listing status |
| Admin | System | User management commands, listing moderation, dispute resolution, role assignments |
| System | Admin | Dashboard statistics, user/listing/dispute data, activity reports |

---

## 2. DFD Level 0

### Single Process
- **0.0 Mmogo Marketplace System**

### External Entities
- Buyer, Seller, Admin

### Data Stores
- D1: Users
- D2: Listings
- D3: Offers
- D4: Messages/Conversations
- D5: Bookings/Availability
- D6: Disputes
- D7: Roles/Permissions

---

## 3. DFD Level 1

### Processes

| Process | Name | Description |
|---------|------|-------------|
| 1.0 | User Management | Registration, login, profile management, authentication |
| 2.0 | Listing Management | Create, edit, delete, browse, search, filter listings |
| 3.0 | Offer Processing | Submit, accept, reject, cancel offers (price & swap) |
| 4.0 | Messaging | Create conversations, send/receive messages |
| 5.0 | TimeBox Booking | Manage availability, book slots, update booking status |
| 6.0 | Dispute Handling | Submit reports, admin review, resolve disputes |
| 7.0 | Administration | User moderation, listing moderation, RBAC, categories, dashboard |

### Key Data Flows (Level 1)

**Process 1.0 – User Management:**
- Buyer/Seller → 1.0: Registration form data (username, email, password, full name)
- 1.0 → D1 Users: Store hashed credentials + profile
- Buyer/Seller → 1.0: Login credentials
- 1.0 → Buyer/Seller: Session token / authentication response

**Process 2.0 – Listing Management:**
- Seller → 2.0: Listing details (title, description, type, price, images)
- 2.0 → D2 Listings: Store listing record
- 2.0 → D2 Listing Images: Store uploaded image paths
- Buyer → 2.0: Search query + filters
- 2.0 → Buyer: Filtered listing results

**Process 3.0 – Offer Processing:**
- Buyer → 3.0: Offer data (amount or swap description)
- 3.0 → D3 Offers: Store offer
- Seller → 3.0: Accept/reject decision
- 3.0 → D2 Listings: Update listing status (sold/swapped)

**Process 4.0 – Messaging:**
- User → 4.0: Message text
- 4.0 → D4 Conversations: Create/update thread
- 4.0 → D4 Messages: Store message

**Process 5.0 – TimeBox Booking:**
- Seller → 5.0: Availability slots (date, start time, end time)
- 5.0 → D5 Service Availability: Store slot
- Buyer → 5.0: Booking request
- 5.0 → D5 Bookings: Create booking record
- Seller → 5.0: Confirm/complete/cancel booking

**Process 6.0 – Dispute Handling:**
- User → 6.0: Report data (type, subject, description, IDs)
- 6.0 → D6 Disputes: Store dispute
- Admin → 6.0: Resolution (status change + notes)

**Process 7.0 – Administration:**
- Admin → 7.0: Management commands
- 7.0 → D1: Update user status
- 7.0 → D2: Update listing status
- 7.0 → D7: Manage roles/permissions

---

## 4. Use Case Diagram

### Actor: Standard User (Buyer/Seller)
- Register Account
- Login / Logout
- Edit Profile
- Create Listing (Sale / Swap / TimeBox)
- Edit Listing
- Delete Listing
- Browse & Search Listings
- View Listing Detail
- Make Price Offer
- Propose Swap Offer
- Accept / Reject / Cancel Offer
- Send Message
- View Inbox
- Set Service Availability (TimeBox)
- Book Time Slot
- View Booking History
- Confirm / Complete / Cancel Booking
- Report Listing / User / Transaction

### Actor: Admin
- Login to Admin Panel
- View Dashboard Statistics
- Manage Users (Activate / Suspend)
- Manage Listings (Remove / Restore)
- Manage Categories (CRUD)
- View All Offers
- View All Bookings
- View & Resolve Disputes
- Assign / Remove User Roles
- Manage Permissions

### Actor: Moderator (extends Admin, subset)
- Manage Listings
- View & Resolve Disputes
- View Offers
- View Bookings

### Include/Extend Relationships
- "Create Listing" includes "Upload Images"
- "Create Listing (TimeBox)" extends with "Set Availability Slots"
- "Make Offer" includes "Select Listing"
- "Book Time Slot" includes "View Available Slots"
- All authenticated actions include "Authenticate User"

---

## 5. Enhanced Entity-Relationship Diagram (EERD)

### Entities & Attributes

**USERS** (Strong Entity)
- PK: id (INT, AUTO_INCREMENT)
- username (VARCHAR 50, UNIQUE, NOT NULL)
- email (VARCHAR 255, UNIQUE, NOT NULL)
- password_hash (VARCHAR 255, NOT NULL)
- full_name (VARCHAR 100)
- phone (VARCHAR 20)
- location_area (VARCHAR 100)
- bio (TEXT)
- avatar (VARCHAR 255)
- email_verified (BOOLEAN)
- phone_verified (BOOLEAN)
- status (ENUM: active, suspended)
- created_at, updated_at (DATETIME)

**CATEGORIES** (Strong Entity, Self-referencing)
- PK: id
- name (VARCHAR 100)
- slug (VARCHAR 100, UNIQUE)
- description (VARCHAR 255)
- FK: parent_id → CATEGORIES(id) [self-referencing, optional]

**LISTINGS** (Strong Entity)
- PK: id
- FK: user_id → USERS(id) [NOT NULL]
- FK: category_id → CATEGORIES(id) [optional]
- title (VARCHAR 200, NOT NULL)
- description (TEXT, NOT NULL)
- listing_type (ENUM: SALE, SWAP, TIME_SERVICE)
- item_condition (ENUM: new, used, good, fair) [nullable]
- price (DECIMAL 10,2) [for SALE type]
- swap_wanted_text (TEXT) [for SWAP type]
- service_duration_minutes (INT) [for TIME_SERVICE]
- service_price (DECIMAL 10,2) [for TIME_SERVICE]
- location_area (VARCHAR 100)
- status (ENUM: active, sold, swapped, closed, removed)

**LISTING_IMAGES** (Weak Entity, depends on LISTINGS)
- PK: id
- FK: listing_id → LISTINGS(id) [NOT NULL]
- file_path (VARCHAR 255)
- is_primary (BOOLEAN)
- sort_order (TINYINT)

**OFFERS** (Associative Entity between LISTINGS and USERS)
- PK: id
- FK: listing_id → LISTINGS(id)
- FK: buyer_id → USERS(id)
- FK: seller_id → USERS(id)
- offer_type (ENUM: PRICE_OFFER, SWAP_OFFER)
- offer_amount (DECIMAL) [for PRICE_OFFER]
- swap_description (TEXT) [for SWAP_OFFER]
- message (TEXT)
- status (ENUM: PENDING, ACCEPTED, REJECTED, CANCELLED)

**CONVERSATIONS** (Associative Entity)
- PK: id
- FK: listing_id → LISTINGS(id) [optional]
- FK: offer_id → OFFERS(id) [optional]
- FK: user1_id → USERS(id)
- FK: user2_id → USERS(id)

**MESSAGES** (Weak Entity, depends on CONVERSATIONS)
- PK: id
- FK: conversation_id → CONVERSATIONS(id)
- FK: sender_id → USERS(id)
- body (TEXT, NOT NULL)
- is_read (BOOLEAN)

**SERVICE_AVAILABILITY** (Weak Entity, depends on LISTINGS)
- PK: id
- FK: listing_id → LISTINGS(id)
- available_date (DATE)
- start_time (TIME)
- end_time (TIME)
- is_booked (BOOLEAN)

**BOOKINGS** (Associative Entity)
- PK: id
- FK: availability_id → SERVICE_AVAILABILITY(id)
- FK: listing_id → LISTINGS(id)
- FK: buyer_id → USERS(id)
- FK: seller_id → USERS(id)
- booking_date (DATE)
- start_time, end_time (TIME)
- duration_minutes (INT)
- total_price (DECIMAL)
- status (ENUM: PENDING, CONFIRMED, COMPLETED, CANCELLED)
- notes (TEXT)

**DISPUTES** (Associative Entity)
- PK: id
- FK: reporter_id → USERS(id)
- FK: reported_user_id → USERS(id) [optional]
- FK: listing_id → LISTINGS(id) [optional]
- FK: booking_id → BOOKINGS(id) [optional]
- FK: offer_id → OFFERS(id) [optional]
- FK: resolved_by → USERS(id) [optional]
- dispute_type (ENUM: listing, user, transaction, booking)
- subject, description (TEXT)
- status (ENUM: open, under_review, resolved, closed)
- admin_notes (TEXT)

**ROLES** (Strong Entity)
- PK: id
- name (VARCHAR 50, UNIQUE)
- description (VARCHAR 255)

**PERMISSIONS** (Strong Entity)
- PK: id
- name (VARCHAR 100, UNIQUE)
- description (VARCHAR 255)

**ROLE_PERMISSIONS** (Junction / Associative)
- PK: (role_id, permission_id)
- FK: role_id → ROLES(id)
- FK: permission_id → PERMISSIONS(id)

**USER_ROLES** (Junction / Associative)
- PK: (user_id, role_id)
- FK: user_id → USERS(id)
- FK: role_id → ROLES(id)

### Relationships

| Relationship | Type | Description |
|-------------|------|-------------|
| USERS → LISTINGS | 1:M | A user creates many listings |
| CATEGORIES → LISTINGS | 1:M | A category contains many listings |
| CATEGORIES → CATEGORIES | 1:M (self) | Parent-child subcategories |
| LISTINGS → LISTING_IMAGES | 1:M | A listing has many images |
| LISTINGS → OFFERS | 1:M | A listing receives many offers |
| USERS → OFFERS (buyer) | 1:M | A buyer makes many offers |
| USERS → OFFERS (seller) | 1:M | A seller receives many offers |
| USERS → CONVERSATIONS | M:N | Two users in a conversation |
| CONVERSATIONS → MESSAGES | 1:M | A conversation has many messages |
| LISTINGS → SERVICE_AVAILABILITY | 1:M | A TimeBox listing has many slots |
| SERVICE_AVAILABILITY → BOOKINGS | 1:1 | One slot = one booking |
| LISTINGS → BOOKINGS | 1:M | A listing has many bookings |
| USERS → BOOKINGS (buyer) | 1:M | A buyer makes many bookings |
| USERS → BOOKINGS (seller) | 1:M | A seller receives many bookings |
| USERS → DISPUTES (reporter) | 1:M | A user files many disputes |
| ROLES → ROLE_PERMISSIONS → PERMISSIONS | M:N | Roles have many permissions |
| USERS → USER_ROLES → ROLES | M:N | Users have many roles |

### Specialisation/Generalisation
- **LISTINGS** uses a **type discriminator** (`listing_type`):
  - SALE subtype: uses `price`, `item_condition`
  - SWAP subtype: uses `swap_wanted_text`, `item_condition`
  - TIME_SERVICE subtype: uses `service_duration_minutes`, `service_price`
- This is implemented as a **single-table inheritance** pattern (all subtypes in one table with nullable columns)

---

## 6. CRC Cards (Class-Responsibility-Collaboration)

### Card: User
| | |
|-|-|
| **Class** | User |
| **Responsibilities** | Register, login, logout, manage profile, create listings, make offers, send messages, book services, file reports |
| **Collaborators** | Listing, Offer, Conversation, Message, Booking, Dispute, Role |

### Card: Listing
| | |
|-|-|
| **Class** | Listing |
| **Responsibilities** | Store item/service data, manage images, handle status changes (active→sold/swapped/closed), provide search/filter results |
| **Collaborators** | User, Category, ListingImage, Offer, ServiceAvailability, Booking |

### Card: ListingImage
| | |
|-|-|
| **Class** | ListingImage |
| **Responsibilities** | Store uploaded file path, track primary image, maintain sort order |
| **Collaborators** | Listing |

### Card: Category
| | |
|-|-|
| **Class** | Category |
| **Responsibilities** | Organise listings, support parent-child hierarchy, provide filter options |
| **Collaborators** | Listing |

### Card: Offer
| | |
|-|-|
| **Class** | Offer |
| **Responsibilities** | Store price/swap offer data, manage status workflow (Pending→Accepted/Rejected/Cancelled), link buyer and seller |
| **Collaborators** | User (buyer), User (seller), Listing |

### Card: Conversation
| | |
|-|-|
| **Class** | Conversation |
| **Responsibilities** | Link two users in a messaging thread, optionally link to a listing/offer |
| **Collaborators** | User, Message, Listing, Offer |

### Card: Message
| | |
|-|-|
| **Class** | Message |
| **Responsibilities** | Store message body, track read status, timestamp |
| **Collaborators** | Conversation, User |

### Card: ServiceAvailability
| | |
|-|-|
| **Class** | ServiceAvailability |
| **Responsibilities** | Store available date/time slots for TimeBox listings, track booking status |
| **Collaborators** | Listing, Booking |

### Card: Booking
| | |
|-|-|
| **Class** | Booking |
| **Responsibilities** | Record a booked time slot, manage status (Pending→Confirmed→Completed/Cancelled), store price and notes |
| **Collaborators** | User (buyer), User (seller), Listing, ServiceAvailability |

### Card: Dispute
| | |
|-|-|
| **Class** | Dispute |
| **Responsibilities** | Record report/complaint, link to related entities (user/listing/booking/offer), manage resolution status and admin notes |
| **Collaborators** | User (reporter), User (reported), Listing, Booking, Offer, Admin |

### Card: Role
| | |
|-|-|
| **Class** | Role |
| **Responsibilities** | Define a named role (admin/moderator/user), associate with permissions |
| **Collaborators** | Permission, User |

### Card: Permission
| | |
|-|-|
| **Class** | Permission |
| **Responsibilities** | Define a granular permission (e.g., manage_users, resolve_disputes), enable RBAC checks |
| **Collaborators** | Role |

### Card: Auth (Module)
| | |
|-|-|
| **Class** | Auth |
| **Responsibilities** | Handle session management, password hashing/verification, RBAC checks (hasRole, hasPermission), protect routes |
| **Collaborators** | User, Role, Permission |

### Card: AdminDashboard (Module)
| | |
|-|-|
| **Class** | AdminDashboard |
| **Responsibilities** | Display platform statistics, provide access to user/listing/category/dispute management, enforce RBAC |
| **Collaborators** | User, Listing, Category, Offer, Booking, Dispute, Role, Permission |

---

## 7. Sample SQL Queries (for Rubric)

### Search/Filter Query (Browse Listings)
```sql
-- Search by keyword + filter by type, category, price range, location
SELECT l.*, u.username,
       (SELECT file_path FROM listing_images
        WHERE listing_id = l.id ORDER BY is_primary DESC LIMIT 1) AS image
FROM listings l
INNER JOIN users u ON u.id = l.user_id
WHERE l.status = 'active'
  AND (l.title LIKE '%phone%' OR l.description LIKE '%phone%')
  AND l.listing_type = 'SALE'
  AND l.category_id = 1
  AND l.price BETWEEN 500 AND 5000
  AND l.location_area LIKE '%Johannesburg%'
ORDER BY l.created_at DESC
LIMIT 12 OFFSET 0;
```

### RBAC Permission Check
```sql
-- Check if user has a specific permission
SELECT DISTINCT p.name
FROM permissions p
INNER JOIN role_permissions rp ON rp.permission_id = p.id
INNER JOIN user_roles ur ON ur.role_id = rp.role_id
WHERE ur.user_id = 1
  AND p.name = 'manage_users';
```

### Unread Messages Count
```sql
SELECT COUNT(*)
FROM messages m
INNER JOIN conversations c ON c.id = m.conversation_id
WHERE m.is_read = 0
  AND m.sender_id != 1
  AND (c.user1_id = 1 OR c.user2_id = 1);
```

### Available TimeBox Slots
```sql
SELECT sa.*, l.title, l.service_price
FROM service_availability sa
INNER JOIN listings l ON l.id = sa.listing_id
WHERE sa.listing_id = 5
  AND sa.is_booked = 0
  AND sa.available_date >= CURDATE()
ORDER BY sa.available_date, sa.start_time;
```

### Dashboard Statistics
```sql
SELECT
  (SELECT COUNT(*) FROM users) AS total_users,
  (SELECT COUNT(*) FROM listings WHERE status = 'active') AS active_listings,
  (SELECT COUNT(*) FROM offers WHERE status = 'PENDING') AS pending_offers,
  (SELECT COUNT(*) FROM bookings WHERE status = 'PENDING') AS pending_bookings,
  (SELECT COUNT(*) FROM disputes WHERE status = 'open') AS open_disputes;
```
