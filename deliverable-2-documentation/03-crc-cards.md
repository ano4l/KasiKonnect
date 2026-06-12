# Class Responsibility Collaborator Cards

| Class / module | Responsibilities | Collaborators |
| --- | --- | --- |
| User | Register, sign in, manage profile details, create listings, make offers, send messages, book services, file reports. | Listing, Offer, Conversation, Message, Booking, Dispute, Role |
| Auth | Manage sessions, validate credentials, hash and verify passwords, enforce login, check roles and permissions. | User, Role, Permission, SupabaseAuth |
| SupabaseAuth | Start Google OAuth, request magic links, verify Supabase sessions, find or create a matching local account. | Auth, User, Supabase Auth API |
| Listing | Store sale, swap, or service listing data; support listing status changes; provide searchable marketplace records. | User, Category, ListingImage, Offer, ServiceAvailability, Booking |
| ListingImage | Store uploaded image path, primary image flag, and image ordering for a listing. | Listing |
| Category | Organise listings and provide filtering options for browse and barter screens. | Listing |
| Offer | Record price offers and swap offers; manage pending, accepted, rejected, and cancelled states. | Listing, User (buyer), User (seller), Conversation |
| BarterListing | Represent swap-only listings and match them with swap offers from other users. | Listing, Offer, Category, User |
| Conversation | Link two users in a thread, optionally attached to a listing or offer. | User, Message, Listing, Offer |
| Message | Store the message body, sender, read status, and timestamp for a conversation. | Conversation, User |
| ServiceAvailability | Store dates and time slots for bookable service listings, and track whether a slot has been claimed. | Listing, Booking |
| Booking | Reserve a service availability slot, record buyer/seller details, price, notes, and status. | ServiceAvailability, Listing, User |
| Dispute | Record reports about users, listings, transactions, or bookings and store admin resolution notes. | User, Listing, Offer, Booking, AdminDashboard |
| Role | Define an account role such as admin, moderator, or user. | User, Permission |
| Permission | Define granular access rights such as manage users, manage listings, view bookings, or resolve disputes. | Role, Auth |
| AdminDashboard | Show platform statistics and provide moderation tools for users, listings, offers, bookings, disputes, categories, and roles. | User, Listing, Offer, Booking, Dispute, Role, Permission |

