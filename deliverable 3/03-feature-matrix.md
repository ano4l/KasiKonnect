# Feature Matrix

This matrix maps system functionality to the application pages that implement it. It can be used as a quick reference while marking the manual.

## Customer Features

| Feature | Purpose | Main Pages |
|---|---|---|
| Register account | Create a marketplace account with username, full name, email, and password. | `register.php` |
| Login and logout | Start and end a secure session. | `login.php`, `logout.php` |
| Browse marketplace | View active listings, search by keyword, filter by type/category/location, and sort results. | `index.php`, `browse.php` |
| View listing details | Inspect listing photos, seller details, item type, price/swap/service information, and actions. | `listing.php` |
| Create listing | Publish sale, swap, or TimeBox service listings with optional images. | `create-listing.php` |
| Edit/remove own listings | Maintain listings and remove old items from the marketplace. | `my-listings.php`, `edit-listing.php`, `delete-listing.php` |
| Bartering | Browse swap listings and create swap-specific posts. | `bartering.php`, `make-offer.php` |
| Make offer | Submit price offers for sale listings or swap proposals for swap listings. | `make-offer.php` |
| Manage offers | Review received offers, review sent offers, accept/reject/cancel where permitted. | `offers.php`, `offer-action.php` |
| Messaging | View inbox threads and send messages linked to listings. | `inbox.php`, `conversation.php` |
| Manage TimeBox availability | Sellers add or remove bookable service slots. | `manage-availability.php` |
| Book TimeBox service | Buyers confirm an available service slot and add notes. | `book-slot.php`, `my-bookings.php` |
| Manage bookings | Buyers and sellers view booking history and status actions. | `my-bookings.php` |
| Profile | View own profile, profile details, and listing activity. | `profile.php`, `edit-profile.php` |
| Report issue | Submit listing, user, transaction, or booking reports for admin review. | `report.php` |

## Administrator Features

| Feature | Purpose | Main Pages |
|---|---|---|
| Admin dashboard | View live totals for users, listings, pending offers, bookings, disputes, and messages. | `admin/index.php` |
| Manage users | Search users, view statuses/roles, suspend accounts, reactivate accounts. | `admin/users.php` |
| Manage listings | Search/filter listings and remove or restore marketplace listings. | `admin/listings.php` |
| Manage categories | Add, edit, and delete listing categories. | `admin/categories.php` |
| Monitor offers | View platform-wide offers and filter by status. | `admin/offers.php` |
| Monitor bookings | View platform-wide bookings and filter by status. | `admin/bookings.php` |
| Resolve disputes | Review reports, set dispute status, add admin notes, and record resolver. | `admin/disputes.php` |
| Manage access control | Assign and remove roles for users; view role-permission mapping. | `admin/roles.php` |

## Roles and Permissions

| Role | Intended User | Access Level |
|---|---|---|
| `user` | Standard customer/buyer/seller | Marketplace, listings, offers, messaging, bookings, reports, profile |
| `moderator` | Content or dispute reviewer | Limited admin access for listings, disputes, offers, and bookings |
| `admin` | Platform administrator | Full admin access including users, listings, categories, disputes, roles, offers, and bookings |

## Data Areas

| Data Area | Tables |
|---|---|
| Role-based access control | `roles`, `permissions`, `role_permissions`, `user_roles` |
| User accounts | `users` |
| Marketplace listings | `categories`, `listings`, `listing_images` |
| Offers and negotiations | `offers` |
| Messaging | `conversations`, `messages` |
| TimeBox services | `service_availability`, `bookings` |
| Trust and safety | `disputes` |
