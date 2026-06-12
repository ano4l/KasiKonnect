# KasiKonnect User Manual

## 1. Manual Overview

KasiKonnect is a consumer-to-consumer marketplace for buying, selling, swapping, and booking services. It supports normal sale listings, swap/barter listings, TimeBox service bookings, offers, user-to-user messages, reports, and an administrator back office.

This manual explains how customers and administrators use the application effectively. It is designed for Deliverable 3, criterion 3.1: clarity, technical stack documentation, and step-by-step feature guides.

## 2. Assessment Alignment

| Marking Requirement | Where It Is Covered |
|---|---|
| Technical Stack | Section 3 lists the technologies, runtime, database, authentication, security, deployment, and optional Supabase/Vercel stack. |
| System Features | Section 4 breaks down customer and administrator functionality. |
| Operational Guide | Sections 6 and 7 provide step-by-step instructions for customers and administrators. |
| Screenshots | Each operating area references a screenshot from the `screenshots/` folder. |
| Clarity | The manual is separated by role, task, expected outcome, and troubleshooting guidance. |

## 3. Technical Stack

### 3.1 Primary PHP/MySQL Web Application

| Layer | Technology | Purpose |
|---|---|---|
| Front end | HTML5 | Structures pages, forms, listing cards, tables, navigation, and admin layouts. |
| Styling | CSS3 in `assets/css/style.css` | Provides the responsive visual design, marketplace layout, forms, cards, badges, and admin panels. |
| Client scripting | Vanilla JavaScript in `assets/js/app.js` | Handles menu toggles, client-side form validation, filters, galleries, and confirmation prompts. |
| Back end | PHP | Processes registration, login, listings, offers, messaging, bookings, disputes, and admin actions. |
| Database access | PDO MySQL | Provides prepared database queries for secure MySQL access. |
| Database | MySQL 8.0 in Docker; schema compatible with MySQL 5.7+ / MariaDB 10.3+ | Stores users, roles, categories, listings, images, offers, conversations, bookings, disputes, and permissions. |
| Web server | Apache 2.4 | Serves PHP pages and static assets. |
| Container runtime | Docker Compose | Runs the local `web` service and `db` service for development and demonstration. |
| Icons | `lucide-static` | Supplies SVG icons used in navigation, buttons, badges, and dashboards. |
| File storage | Local `uploads/listings/` folder | Stores listing images uploaded by users. |

### 3.2 Authentication and Security

| Security Area | Implementation |
|---|---|
| Password security | Passwords are hashed with PHP `password_hash()` and verified with `password_verify()`. |
| Sessions | PHP sessions store the logged-in user's user ID and username. |
| Authorization | Role-based access control uses roles, permissions, and helper functions such as `requireAdmin()` and `requirePermission()`. |
| SQL injection protection | Database operations use PDO prepared statements. |
| CSRF protection | Forms include CSRF tokens and server-side verification. |
| Output escaping | HTML output is escaped with helper functions to reduce cross-site scripting risk. |
| Upload validation | Listing image uploads check file size and allowed MIME types. |
| Server protection | `.htaccess` protects sensitive folders such as `includes/` and `database/`. |

### 3.3 Optional Supabase/Vercel Stack in the Repository

The repository also contains a `supabase-vercel` folder for a Vercel-ready static marketplace app. The operational screenshots in this manual focus on the primary running PHP/MySQL application, but the technical stack also includes:

| Technology | Purpose |
|---|---|
| Node.js scripts | Build and verification commands for the static Supabase/Vercel app. |
| Vercel | Static frontend hosting target. |
| Supabase | Auth, database, storage, RPC, and Edge Function backend for the static app. |
| `@supabase/supabase-js` | Browser client used by the static app. |
| `@supabase/ssr` | Installed for future server/client/middleware helpers if migrated to a framework. |
| Supabase Edge Functions | Email/order workflow support in the static app area. |
| Resend | Email delivery integration for transactional messages in the Supabase/Vercel setup. |

## 4. System Features

### 4.1 Public Visitor Features

Public visitors can:

- View the public landing page.
- Register a new account.
- Sign in with username/email and password.
- Use available magic link or OAuth sign-in options where Supabase Auth is configured.

### 4.2 Customer Features

Customers are standard users who can act as buyers, sellers, service providers, or swappers. Customer features include:

- Browse active listings.
- Search by keyword.
- Filter listings by type, category, location, and sort order.
- View listing details and seller information.
- Create sale listings, swap listings, and TimeBox service listings.
- Upload listing images.
- Edit or remove their own listings.
- Make price offers on sale listings.
- Make swap proposals on barter listings.
- Review received and sent offers.
- Accept, reject, or cancel offers where the action is allowed.
- Send and receive listing-related messages.
- Add service availability slots for TimeBox service listings.
- Book available TimeBox service slots.
- View booking history and booking statuses.
- View and edit profile information.
- Report listings, users, bookings, offers, or transactions.

### 4.3 Administrator Features

Administrators manage the health, safety, and structure of the marketplace. Admin features include:

- View platform totals and recent activity on the dashboard.
- Search users.
- Suspend and reactivate users.
- Search and filter listings.
- Remove and restore listings.
- Add, edit, and delete categories.
- View all platform offers.
- View all platform bookings.
- Review disputes and reports.
- Update dispute status and admin notes.
- Assign and remove user roles.
- Review role-permission mapping.

## 5. Getting Started

### 5.1 Open the Application

1. Open the application URL in a browser.
2. For the local Docker demo, use `http://localhost:8080`.
3. The public landing page appears with links to register or sign in.

![Public landing page](screenshots/01-public-home.png)

### 5.2 Create a Customer Account

1. Select **Register** from the public navigation.
2. Enter a username.
3. Enter your full name.
4. Enter a valid email address.
5. Enter and confirm a password.
6. Select **Register**.
7. After successful registration, the system signs the user in and opens the marketplace.

![Register account screen](screenshots/02-register-account.png)

### 5.3 Sign In

1. Select **Sign in**.
2. Enter your username or email address.
3. Enter your password.
4. Select **Sign In**.
5. If the details are correct and the account is active, the marketplace opens.

Demo customer account:

| Username | Password |
|---|---|
| `lerato_buyer` | `User@123` |

![Login screen](screenshots/03-login-screen.png)

## 6. Customer Operational Guide

### 6.1 Use the Marketplace Home

The logged-in marketplace home gives a quick overview of listing types, categories, and recommended listings.

Steps:

1. Sign in as a customer.
2. Use the top search bar to search for campus deals, swaps, or services.
3. Select **Marketplace** to return to the home view.
4. Use the quick action cards to create listings, open the barter board, or review offers.
5. Use category links to browse a specific marketplace area.

Expected result: the customer can quickly start a buying, selling, swapping, or booking task from one screen.

![Customer marketplace home](screenshots/04-customer-marketplace-home.png)

### 6.2 Browse, Search, Filter, and Sort Listings

Steps:

1. Select **Listings** in the top navigation.
2. Enter keywords in the search field if you are looking for a specific item or service.
3. Select a listing type:
   - **Sale** for fixed-price products.
   - **Swap** for barter listings.
   - **Service** for TimeBox service listings.
4. Select a category if needed.
5. Enter a location or area if needed.
6. Choose a sort order, such as newest first.
7. Select **Search**.
8. Review the listing cards and select a listing to open the detail page.

Expected result: the results list updates to show matching active listings.

![Browse listings](screenshots/05-customer-browse-listings.png)

### 6.3 Filter for TimeBox Services

Steps:

1. Open **Listings**.
2. Set the listing type filter to **Service**.
3. Select **Search**.
4. Open a service listing to view available slots.

Expected result: the page shows only service listings that can be booked through TimeBox.

![Service listing filter](screenshots/06-customer-service-filter.png)

### 6.4 View a Sale Listing

Steps:

1. Open **Listings** or use the marketplace home.
2. Select a sale listing card.
3. Review the title, image, seller, location, condition, price, and description.
4. Use the action buttons to make an offer or contact the seller where available.
5. Use the report option if the listing is suspicious or incorrect.

Expected result: the buyer can evaluate the listing before making an offer.

![Sale listing detail](screenshots/07-customer-sale-listing-detail.png)

### 6.5 Make a Price Offer

Steps:

1. Open a sale listing.
2. Select **Make Offer**.
3. Enter the amount you want to offer.
4. Add a short message for the seller.
5. Select **Submit Offer**.
6. Open **Offers** later to monitor the offer status.

Expected result: the seller receives a pending price offer and can accept or reject it.

![Make price offer](screenshots/08-customer-make-price-offer.png)

### 6.6 Use the Barter Board

The barter board focuses on swap listings where users trade goods instead of paying cash.

Steps:

1. Select **Bartering** in the top navigation.
2. Use the search field to find swap items.
3. Use category and location filters to narrow results.
4. Review what each user is offering and what they want in exchange.
5. Select **Propose swap** on a suitable listing.
6. Enter your swap proposal and submit it.

Expected result: a swap offer is created and appears in the sender's and receiver's offer areas.

![Bartering screen](screenshots/09-customer-bartering.png)

### 6.7 Create a Listing

Customers can create three listing types:

- **Item for Sale** for products with a price.
- **Swap Item** for bartering.
- **TimeBox Service** for bookable services.

Steps:

1. Select **Create** in the navigation.
2. Choose the listing type.
3. Select a category.
4. Enter a clear title.
5. Enter a detailed description.
6. Enter the location or area.
7. Complete the type-specific fields:
   - For sale listings: enter price and condition.
   - Swap listings: enter condition and what you want in return.
   - TimeBox services: enter duration and service price.
8. Upload up to the allowed number of listing images.
9. Select **Create Listing**.

Expected result: the listing is saved and appears on the marketplace if valid.

![Create listing form](screenshots/10-customer-create-listing.png)

### 6.8 Manage Offers

The **Offers** page is split into received and sent offers.

Steps for received offers:

1. Select **Offers**.
2. Review offers made on your listings.
3. Check the listing title, buyer, amount or swap description, message, and status.
4. Select **Accept** when you agree to the offer.
5. Select **Reject** when you do not want to proceed.

Steps for sent offers:

1. Select **Offers**.
2. Review offers you sent to other sellers.
3. Check whether each offer is pending, accepted, rejected, or cancelled.
4. Cancel a pending offer if you no longer want to proceed.

Expected result: both buyers and sellers can track negotiations without losing context.

![Customer offers](screenshots/11-customer-offers.png)

### 6.9 Use the Inbox

Steps:

1. Select **Inbox**.
2. Review conversation previews.
3. Look for unread message indicators.
4. Select a conversation to open the thread.

Expected result: the customer sees all listing-related conversations in one place.

![Customer inbox](screenshots/12-customer-inbox.png)

### 6.10 Send a Message

Steps:

1. Open a conversation from **Inbox**.
2. Read the previous messages.
3. Type a response in the message field.
4. Select **Send**.
5. Return to **Inbox** to see the updated thread.

Expected result: the new message is saved to the conversation and visible to both participants.

![Conversation thread](screenshots/13-customer-conversation.png)

### 6.11 View a TimeBox Service Listing

TimeBox services are listings for time-based services such as tutoring, consultations, repairs, or CV review sessions.

Steps:

1. Open **Listings**.
2. Filter listing type to **Service**.
3. Select a service listing.
4. Review the duration, price, provider, description, and available time slots.
5. Select an available slot to start the booking process.

Expected result: the customer can select a service session before booking.

![TimeBox service detail](screenshots/14-customer-timebox-service-detail.png)

### 6.12 Book a TimeBox Slot

Steps:

1. Open a TimeBox service listing.
2. Select an available slot.
3. Review the service title, date, start time, end time, duration, and total price.
4. Add notes for the service provider if needed.
5. Select **Confirm Booking**.
6. Open **My Bookings** to track booking status.

Expected result: the selected slot becomes booked and a booking record is created.

![Book slot screen](screenshots/15-customer-book-slot.png)

### 6.13 Review My Bookings

Steps:

1. Open the bookings page from the relevant link or by returning after booking.
2. Review bookings where you are the buyer.
3. Review bookings where you are the seller/service provider.
4. Check status values such as pending, confirmed, completed, or cancelled.
5. Use available status actions where permitted.

Expected result: customers can manage their booking commitments and service-provider actions.

![Customer bookings](screenshots/16-customer-my-bookings.png)

### 6.14 View and Edit Profile

Steps:

1. Select your username in the top navigation or open **Profile**.
2. Review your profile details and active listings.
3. Select the edit option if you need to update your profile.
4. Update full name, email, phone, location, or bio.
5. Save changes.

Expected result: profile details stay up to date for trading and communication.

![Customer profile](screenshots/17-customer-profile.png)

### 6.15 Report a Problem

Reports help administrators handle unsafe, incorrect, or disputed marketplace activity.

Steps:

1. Open the relevant listing, booking, offer, or user profile.
2. Select the report action, or open the report form with known IDs.
3. Select the dispute type:
   - Listing.
   - User.
   - Transaction.
   - Booking.
4. Confirm or enter the related listing, user, booking, or offer ID.
5. Enter a clear subject.
6. Enter a detailed description of the problem.
7. Select **Submit Report**.

Expected result: the report is saved as a dispute for administrator review.

![Report form](screenshots/18-customer-report-form.png)

### 6.16 Log Out

Steps:

1. Select **Logout** in the top navigation.
2. Confirm that the public sign-in/register navigation is shown.

Expected result: the session ends and protected pages require login again.

## 7. Administrator Operational Guide

### 7.1 Sign In as Administrator

Steps:

1. Open the login screen.
2. Enter the admin username and password.
3. Select **Sign In**.
4. Select the **Admin** button in the top navigation, or open `/admin/`.

Demo administrator account:

| Username | Password |
|---|---|
| `admin` | `Admin@123` |

Security note: change the default admin password before using the application outside a demo or assessment environment.

### 7.2 Use the Admin Dashboard

The dashboard gives administrators a live overview of marketplace activity.

Steps:

1. Open `/admin/`.
2. Review the platform counters:
   - Total users.
   - Active listings.
   - Pending offers.
   - Pending bookings.
   - Open disputes.
   - Total messages.
3. Review recent listings.
4. Review recent trust/dispute activity.
5. Use sidebar links to open management sections.

Expected result: the administrator can quickly identify platform activity that needs attention.

![Admin dashboard](screenshots/19-admin-dashboard.png)

### 7.3 Manage Users

Steps:

1. Select **Users** in the admin sidebar.
2. Use the search field to find a user by username, email, or name.
3. Review each user's status and role information.
4. Select **Suspend** for users who should not trade.
5. Select **Activate** to restore a suspended account.
6. Confirm actions when prompted.

Expected result: administrators can control whether users can participate in the marketplace.

![Admin users](screenshots/20-admin-users.png)

### 7.4 Manage Listings

Steps:

1. Select **Listings** in the admin sidebar.
2. Search by title, description, seller, or related text.
3. Filter by status if needed.
4. Filter by listing type if needed.
5. Review seller, type, price/service information, status, and dates.
6. Select **Remove** to take an unsuitable listing off the marketplace.
7. Select **Restore** to return a removed listing to active status.

Expected result: marketplace content stays accurate, appropriate, and visible only when allowed.

![Admin listings](screenshots/21-admin-listings.png)

### 7.5 Manage Categories

Steps:

1. Select **Categories** in the admin sidebar.
2. Add a new category by entering name, optional slug, and description.
3. Select **Add**.
4. Edit a category name directly in the category list.
5. Select **Save** to apply changes.
6. Delete unused categories only when they are no longer needed.

Expected result: listing categories remain organized and useful for browsing/filtering.

![Admin categories](screenshots/22-admin-categories.png)

### 7.6 Monitor Offers

Steps:

1. Select **Offers** in the admin sidebar.
2. Filter offers by status if needed.
3. Review offer type, listing, buyer, seller, amount, message, and status.
4. Use the information to understand marketplace negotiation activity.

Expected result: administrators can monitor offers across the platform without entering each user's account.

![Admin offers](screenshots/23-admin-offers.png)

### 7.7 Monitor Bookings

Steps:

1. Select **Bookings** in the admin sidebar.
2. Filter by booking status if needed.
3. Review service listing, buyer, seller, date, time, total price, and status.
4. Use this view to investigate booking disputes or platform activity.

Expected result: administrators can see the full TimeBox booking pipeline.

![Admin bookings](screenshots/24-admin-bookings.png)

### 7.8 Review the Dispute Queue

Steps:

1. Select **Disputes** in the admin sidebar.
2. Filter by dispute status if needed.
3. Review the reporter, dispute type, subject, and current status.
4. Open a dispute that needs investigation.

Expected result: administrators can find open reports quickly.

![Admin disputes](screenshots/25-admin-disputes.png)

### 7.9 Resolve a Dispute

Steps:

1. Open a dispute from the dispute queue.
2. Review the reporter, reported user, related listing, subject, and description.
3. Select the appropriate status:
   - Open.
   - Under review.
   - Resolved.
   - Closed.
4. Add admin notes explaining the action taken.
5. Select **Update**.

Expected result: the dispute record is updated with status, admin notes, and resolver information.

![Admin dispute detail](screenshots/26-admin-dispute-detail.png)

### 7.10 Manage Roles and Permissions

Steps:

1. Select **Roles & Permissions** in the admin sidebar.
2. Review available roles and their permissions.
3. In the role assignment form, select a user.
4. Select a role.
5. Select **Assign**.
6. Remove a role from a user only when that user no longer needs that access.

Expected result: users receive only the permissions required for their responsibilities.

![Admin roles and permissions](screenshots/27-admin-roles-permissions.png)

### 7.11 Return to the Marketplace

Steps:

1. Select **Back to Site** or **Back to marketplace**.
2. Continue using the public/customer side of the application.
3. Select **Logout** when admin work is complete.

Expected result: administrators can move between admin and marketplace views without opening a separate account.

## 8. Common User Scenarios

### 8.1 Buyer Purchases an Item

1. Register or sign in.
2. Open **Listings**.
3. Search for the item.
4. Open the listing detail page.
5. Select **Make Offer**.
6. Enter the offer amount and message.
7. Submit the offer.
8. Monitor the offer status under **Offers**.
9. Use **Inbox** to arrange collection or delivery after the seller responds.

### 8.2 Seller Publishes an Item for Sale

1. Sign in.
2. Select **Create**.
3. Choose **Item for Sale**.
4. Enter category, title, description, location, price, and condition.
5. Upload listing images.
6. Select **Create Listing**.
7. Watch **Offers** and **Inbox** for buyer activity.

### 8.3 User Proposes a Swap

1. Sign in.
2. Select **Bartering**.
3. Search or filter swap listings.
4. Open a suitable swap listing.
5. Select **Propose swap**.
6. Describe what you are offering.
7. Submit the swap proposal.
8. Track the response under **Offers**.

### 8.4 Service Provider Publishes a TimeBox Service

1. Sign in.
2. Select **Create**.
3. Choose **TimeBox Service**.
4. Enter service title, description, duration, service price, category, and location.
5. Create the listing.
6. Open **My Listings** and manage availability.
7. Add available dates and times.
8. Monitor **My Bookings** for customer bookings.

### 8.5 Customer Books a TimeBox Service

1. Sign in.
2. Open **Listings**.
3. Filter to **Service**.
4. Open a service listing.
5. Select an available slot.
6. Confirm the booking and add notes.
7. Track booking status under **My Bookings**.

### 8.6 Admin Handles a Report

1. Sign in as admin.
2. Open **Admin**.
3. Select **Disputes**.
4. Open an open dispute.
5. Review the details and related records.
6. Update the status and notes.
7. Remove a listing or suspend a user if the investigation requires it.

## 9. Troubleshooting

| Problem | Likely Cause | What To Do |
|---|---|---|
| Cannot log in | Wrong username/email, wrong password, or suspended account | Re-enter credentials. If suspended, contact an administrator. |
| Listing image will not upload | File type or size is not allowed | Use JPG, PNG, GIF, or WebP images within the configured size limit. |
| Search returns no results | Filters are too narrow | Clear filters or search using broader keywords. |
| Cannot access admin pages | User lacks admin permission | Sign in with an admin account or ask an admin to assign the correct role. |
| Cannot book a service slot | Slot is already booked, invalid, or belongs to your own listing | Choose another available slot. |
| Offer action is not available | User is not the seller/buyer allowed to take that action, or offer is no longer pending | Check the offer status and role. |
| Report form needs an ID | Report was opened manually instead of from a related page | Copy the related listing, user, booking, or offer ID from the relevant page if known. |

## 10. Good Practice for Users

- Use clear listing titles and honest descriptions.
- Upload accurate photos.
- Keep contact and location details up to date.
- Keep all negotiation details in offers and messages where possible.
- Report suspicious listings or unsafe behavior.
- Cancel or update bookings early if plans change.

## 11. Good Practice for Administrators

- Change the default admin password immediately after deployment.
- Give admin permissions only to users who need them.
- Review open disputes regularly.
- Suspend accounts only when there is a clear reason.
- Keep category names simple and useful.
- Remove listings that are misleading, duplicate, unsafe, or against platform rules.
- Use admin notes when resolving disputes so future reviewers understand the decision.

## 12. Screenshot Set

The full screenshot set is stored in `screenshots/` and indexed in `02-screenshot-index.md`.

Screenshot capture details:

- Source: live local Docker application at `http://localhost:8080`.
- Date: 2026-06-12.
- Viewport: `1440 x 1100`.
- Roles captured: public visitor, customer, administrator.
- Annotation policy: no arrows or circles were added because the clean screenshots and captions were accurate without extra visual markup.
