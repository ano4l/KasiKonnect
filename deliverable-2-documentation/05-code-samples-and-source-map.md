# Code Samples And Source Map

Use this file to choose focused code samples. The brief says not to print every line of code, so each entry below identifies a strong snippet, its source path, suggested line range, and what to explain.

## Sample PHP Code

| Topic | Source | Suggested lines | Explain this |
| --- | --- | --- | --- |
| Local registration and login | `includes/auth.php` | 44-113 | Validates account input, hashes passwords, verifies passwords, starts the session, and assigns the default user role. |
| Login protection and current user lookup | `includes/auth.php` | 15-42 | Shows how protected pages redirect guests and how the app loads the current user. |
| Role-based access control | `includes/auth.php` | 130-176 | Shows role/permission lookup and the admin gate used by the dashboard. |
| CSRF protection | `includes/functions.php` | 55-76 | Generates hidden CSRF fields and verifies state-changing POST requests. |
| Image upload validation | `includes/functions.php` | 118-146 | Validates MIME type, file size, safe extension, and generated file name before saving uploads. |
| Supabase OAuth and magic link setup | `includes/supabase-auth.php` | 111-162 | Builds Google OAuth and magic-link requests with state and PKCE protection. |
| Supabase local user bridge | `includes/supabase-auth.php` | 224-286 | Finds or creates a local MySQL user after Supabase authentication and starts the PHP session. |
| Marketplace search and filtering | `browse.php` | 15-80 | Builds a prepared SQL query for keyword, category, type, price, and location filters. |
| Bartering post and search | `bartering.php` | 20-123 | Creates swap listings, uploads images, and filters active swap listings. |
| Offer creation | `make-offer.php` | 32-60 | Validates price or swap offers and inserts an offer linked to buyer, seller, and listing. |
| Offer status workflow | `offer-action.php` | 16-43 | Accepts, rejects, or cancels offers and updates the listing status after acceptance. |
| Atomic service booking | `book-slot.php` | 35-59 | Claims a service slot with `is_booked = 0` inside a transaction before inserting the booking. |
| Messaging workflow | `conversation.php` | 21-75 | Creates or loads a conversation, inserts messages, updates timestamps, and marks messages as read. |
| Admin dashboard statistics | `admin/index.php` | 11-24 | Counts users, active listings, pending offers, bookings, disputes, and messages. |
| Admin moderation | `admin/users.php` | 14-32 | Suspends or reactivates users with permission and CSRF checks. |
| Role assignment | `admin/roles.php` | 15-24, 54-69 | Assigns roles to users and lists role/permission data. |

## Sample HTML / Template Code

| Topic | Source | Suggested lines | Explain this |
| --- | --- | --- | --- |
| Public gated CTA | `index.php` | 8-25 | Shows the public landing page before authentication. |
| Auth screen | `login.php` | 33-82 | Shows email/password login, Google login button, and magic-link form. |
| Marketplace home | `index.php` | 58-181 | Shows authenticated marketplace layout, search, stats, categories, and listing cards. |
| Bartering interface | `bartering.php` | 136-220 | Shows the swap creation form and bartering dashboard UI. |
| Listing detail actions | `listing.php` | 60-145 | Shows sale, swap, and service-specific actions on a listing. |
| Admin dashboard UI | `admin/index.php` | 36-115 | Shows admin statistic cards and recent listing/dispute tables. |

## Sample JavaScript Code

| Topic | Source | Suggested lines | Explain this |
| --- | --- | --- | --- |
| Mobile navigation and magic-link email handoff | `assets/js/app.js` | 5-28 | Opens the mobile nav and copies the email field into the magic-link form before submit. |
| Dynamic listing form fields | `assets/js/app.js` | 36-50 | Shows or hides sale, swap, and service fields based on listing type. |
| Client-side validation | `assets/js/app.js` | 53-101 | Checks required fields, email format, minimum password length, matching passwords, and positive prices. |
| Image previews | `assets/js/app.js` | 118-141 | Previews uploaded listing images and limits the number of selected files. |
| Gallery and filter interactions | `assets/js/app.js` | 146-171 | Switches listing gallery thumbnails and submits browse filters automatically. |

## Sample CSS Code

| Topic | Source | Suggested lines | Explain this |
| --- | --- | --- | --- |
| Design tokens | `assets/css/style.css` | 1-28 | Defines colours, radii, shadows, typography, and transitions used across the app. |
| Glass navigation | `assets/css/style.css` | 82-136 | Shows the sticky rounded glass-style navigation bar. |
| Button system | `assets/css/style.css` | 426-466 | Shows shared button styles for primary, outline, soft, and compact actions. |
| Listing cards | `assets/css/style.css` | 596-650 | Shows the responsive card grid and image placeholders. |
| Auth layout | `assets/css/style.css` | 789-900 | Shows the polished sign-in/register flow. |
| Public CTA | `assets/css/style.css` | 933-980 | Shows the gated marketing page with a single call-to-action. |
| Marketplace layout | `assets/css/style.css` | 996-1160 | Shows the authenticated marketplace panel system. |
| Admin layout | `assets/css/style.css` | 1511-1585 | Shows admin dashboard grids and cards. |
| Bartering screen | `assets/css/style.css` | 1621-1835 | Shows the barter hero, side panel, form, and swap board styling. |
| Responsive rules | `assets/css/style.css` | 2039-2275 | Shows desktop-to-mobile layout changes. |

## Sample MySQL Code And Table Screenshots

| Topic | Source | Suggested lines | Explain or screenshot this |
| --- | --- | --- | --- |
| Roles and permissions | `database/schema.sql` | 12-31, 239-264 | RBAC tables and seed permissions. |
| Users and user roles | `database/schema.sql` | 38-61, 280-294 | Local users, hashed passwords, and default/admin role assignments. |
| Categories and listings | `database/schema.sql` | 68-112, 267-303 | Category table, listing table, listing images, and demo listing seed data. |
| Offers | `database/schema.sql` | 119-134, 310-311 | Price/swap offer structure and sample offer. |
| Conversations and messages | `database/schema.sql` | 141-164, 313-318 | Threaded messaging tables and seed messages. |
| Service availability and bookings | `database/schema.sql` | 171-202, 304-308 | Bookable slot design and booking relationships. |
| Disputes | `database/schema.sql` | 209-229, 320-321 | Report/dispute workflow and admin resolution fields. |

For MySQL table screenshots, open phpMyAdmin or your database client and capture these tables: `users`, `roles`, `permissions`, `user_roles`, `categories`, `listings`, `listing_images`, `offers`, `conversations`, `messages`, `service_availability`, `bookings`, and `disputes`.

