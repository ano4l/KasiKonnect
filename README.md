# Mmogo Marketplace

**A C2C (Consumer-to-Consumer) E-Commerce Web Application for South Africa's Informal Economy**

Built with: HTML · CSS · JavaScript · PHP · MySQL

---

## Features

| Feature | Description |
|---------|-------------|
| **Multi-type Listings** | Items for Sale (fixed price), Swap (trade), TimeBox services (time-based bookings) |
| **Offers & Negotiation** | Price offers and swap proposals with accept/reject workflow |
| **User-to-User Messaging** | Threaded conversations linked to listings |
| **TimeBox Bookings** | Sellers set availability slots; buyers book and manage sessions |
| **Disputes & Reports** | Users can report listings, users, or transactions |
| **Admin Dashboard (RBAC)** | Role-based access control with permissions system |

## User Roles

- **Standard User** — Register, login, create listings, browse, message, make offers, book services
- **Admin** — Full platform management (users, listings, categories, disputes, roles)
- **Moderator** — Subset of admin permissions (content moderation, dispute handling)

---

## Folder Structure

```
C2C/
├── index.php                 Homepage with latest listings
├── register.php              User registration
├── login.php                 User login
├── logout.php                Logout handler
├── profile.php               User profile (own or other's)
├── edit-profile.php          Edit own profile
├── browse.php                Browse/search/filter listings
├── create-listing.php        Create new listing (Sale/Swap/TimeBox)
├── listing.php               Single listing detail view
├── edit-listing.php          Edit own listing
├── delete-listing.php        Soft-delete listing
├── my-listings.php           Dashboard of own listings
├── make-offer.php            Submit price/swap offer
├── offers.php                View received & sent offers
├── offer-action.php          Accept/reject/cancel offer
├── inbox.php                 Message inbox
├── conversation.php          Chat thread view + send
├── manage-availability.php   Seller manages TimeBox slots
├── book-slot.php             Buyer books a time slot
├── my-bookings.php           Booking history (both roles)
├── report.php                File a dispute/report
│
├── admin/
│   ├── index.php             Admin dashboard with stats
│   ├── users.php             Manage users (activate/suspend)
│   ├── listings.php          Manage listings (approve/remove)
│   ├── categories.php        CRUD categories
│   ├── offers.php            View all offers
│   ├── bookings.php          View all bookings
│   ├── disputes.php          View/resolve disputes
│   └── roles.php             RBAC role & permission management
│
├── includes/
│   ├── config.php            DB credentials + app settings
│   ├── db.php                PDO database connection (singleton)
│   ├── auth.php              Authentication + RBAC helpers
│   ├── functions.php         Utility functions (CSRF, upload, pagination, etc.)
│   ├── header.php            Public-facing HTML header + nav
│   ├── footer.php            Public-facing HTML footer
│   ├── admin-header.php      Admin layout header + sidebar
│   └── admin-footer.php      Admin layout footer
│
├── assets/
│   ├── css/style.css         Main responsive stylesheet
│   └── js/app.js             Client-side JS (validation, filters, gallery)
│
├── uploads/
│   └── listings/             User-uploaded listing images
│
├── database/
│   └── schema.sql            Complete MySQL schema + seed data
│
├── docs/
│   └── diagrams.md           Diagram specifications (Context, DFD, Use Case, EERD, CRC)
│
├── .htaccess                 Apache security + config
└── README.md                 This file
```

---

## Deployment Guide (Shared Hosting)

### Prerequisites
- PHP 7.4+ with PDO MySQL extension
- MySQL 5.7+ or MariaDB 10.3+
- Apache web server with `mod_rewrite`

### Step 1: Create the Database
1. Log into your hosting control panel (cPanel / hPanel).
2. Go to **MySQL Databases** → Create a new database (e.g., `mmogo_db`).
3. Create a MySQL user and assign it **ALL PRIVILEGES** on the database.

### Step 2: Import the Schema
1. Go to **phpMyAdmin** in your control panel.
2. Select the database you created.
3. Click **Import** → Choose `database/schema.sql` → Click **Go**.
4. This creates all tables and seeds default roles, permissions, categories, and an admin user.

### Step 3: Configure Credentials
Edit `includes/config.php` and update:
```php
define('DB_HOST', 'localhost');       // usually 'localhost' on shared hosting
define('DB_NAME', 'your_db_name');   // the database you created
define('DB_USER', 'your_db_user');   // the MySQL user
define('DB_PASS', 'your_db_pass');   // the MySQL password
```

### Step 4: Upload Files
1. Use **File Manager** or FTP to upload all project files to `public_html/` (or a subdirectory).
2. Ensure the `uploads/listings/` directory exists and has write permissions (`chmod 755` or `777` depending on host).

### Step 5: Test
1. Visit your domain — you should see the homepage.
2. Register a new user account.
3. Login as admin: **username:** `admin` / **password:** `Admin@123`
4. Access admin panel at `/admin/`

### Troubleshooting
- **500 error?** Check `.htaccess` compatibility. Some hosts don't support all directives.
- **DB error?** Verify credentials in `config.php`. Ensure PDO MySQL extension is enabled.
- **Upload issues?** Ensure `uploads/listings/` is writable by the web server.
- **Base URL wrong?** The app auto-detects the base URL. No hardcoded `localhost` paths.

---

## Default Admin Credentials

| Username | Password    |
|----------|-------------|
| admin    | Admin@123   |

> ⚠️ **Change the admin password after first login** (via profile edit or directly in the database).

---

## Security Features

- Password hashing via `password_hash()` / `password_verify()` (bcrypt)
- Prepared statements (PDO) for all SQL queries — prevents SQL injection
- CSRF token protection on all forms
- Server-side input validation + `htmlspecialchars()` output escaping
- File upload validation (MIME type + file size limits)
- `.htaccess` blocks access to `includes/` and `database/` directories
- Session-based authentication with HTTP-only cookies

---

## Technology Stack

| Layer       | Technology                   |
|-------------|------------------------------|
| Front-end   | HTML5, CSS3, Vanilla JS      |
| Back-end    | PHP 7.4+ (procedural + PDO)  |
| Database    | MySQL 5.7+ / MariaDB 10.3+  |
| Web Server  | Apache (shared hosting)      |

No frameworks, CMS, or external dependencies — 100% custom code as required by the brief.
