-- ============================================================
-- Mmogo Marketplace – C2C E-Commerce for SA Informal Economy
-- Full Database Schema (MySQL 5.7+ / MariaDB 10.3+)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------
-- RBAC TABLES
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `roles` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(50)  NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id`       INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`)       REFERENCES `roles`(`id`)       ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- USERS
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username`       VARCHAR(50)  NOT NULL UNIQUE,
  `email`          VARCHAR(255) NOT NULL UNIQUE,
  `password_hash`  VARCHAR(255) NOT NULL,
  `full_name`      VARCHAR(100) DEFAULT NULL,
  `phone`          VARCHAR(20)  DEFAULT NULL,
  `location_area`  VARCHAR(100) DEFAULT NULL,
  `bio`            TEXT         DEFAULT NULL,
  `avatar`         VARCHAR(255) DEFAULT NULL,
  `email_verified` TINYINT(1)   NOT NULL DEFAULT 0,
  `phone_verified` TINYINT(1)   NOT NULL DEFAULT 0,
  `status`         ENUM('active','suspended') NOT NULL DEFAULT 'active',
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_roles` (
  `user_id`     INT UNSIGNED NOT NULL,
  `role_id`     INT UNSIGNED NOT NULL,
  `assigned_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `role_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- CATEGORIES
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `categories` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(100) NOT NULL,
  `slug`        VARCHAR(100) NOT NULL UNIQUE,
  `description` VARCHAR(255) DEFAULT NULL,
  `parent_id`   INT UNSIGNED DEFAULT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`parent_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- LISTINGS
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `listings` (
  `id`                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`                INT UNSIGNED NOT NULL,
  `category_id`            INT UNSIGNED DEFAULT NULL,
  `title`                  VARCHAR(200) NOT NULL,
  `description`            TEXT         NOT NULL,
  `listing_type`           ENUM('SALE','SWAP','TIME_SERVICE') NOT NULL,
  `item_condition`         ENUM('new','used','good','fair') DEFAULT NULL,
  `price`                  DECIMAL(10,2) DEFAULT NULL,
  `swap_wanted_text`       TEXT          DEFAULT NULL,
  `service_duration_minutes` INT UNSIGNED DEFAULT NULL,
  `service_price`          DECIMAL(10,2) DEFAULT NULL,
  `location_area`          VARCHAR(100) DEFAULT NULL,
  `status`                 ENUM('active','sold','swapped','closed','removed') NOT NULL DEFAULT 'active',
  `created_at`             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)      ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
  INDEX `idx_listing_type`   (`listing_type`),
  INDEX `idx_listing_status` (`status`),
  INDEX `idx_location`       (`location_area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `listing_images` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id` INT UNSIGNED NOT NULL,
  `file_path`  VARCHAR(255) NOT NULL,
  `is_primary` TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- OFFERS / NEGOTIATION
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `offers` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id`       INT UNSIGNED NOT NULL,
  `buyer_id`         INT UNSIGNED NOT NULL,
  `seller_id`        INT UNSIGNED NOT NULL,
  `offer_type`       ENUM('PRICE_OFFER','SWAP_OFFER') NOT NULL,
  `offer_amount`     DECIMAL(10,2) DEFAULT NULL,
  `swap_description` TEXT          DEFAULT NULL,
  `message`          TEXT          DEFAULT NULL,
  `status`           ENUM('PENDING','ACCEPTED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`buyer_id`)   REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`seller_id`)  REFERENCES `users`(`id`)    ON DELETE CASCADE,
  INDEX `idx_offer_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- CONVERSATIONS & MESSAGES
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `conversations` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id` INT UNSIGNED DEFAULT NULL,
  `offer_id`   INT UNSIGNED DEFAULT NULL,
  `user1_id`   INT UNSIGNED NOT NULL,
  `user2_id`   INT UNSIGNED NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`offer_id`)   REFERENCES `offers`(`id`)   ON DELETE SET NULL,
  FOREIGN KEY (`user1_id`)   REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`user2_id`)   REFERENCES `users`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `messages` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_id`       INT UNSIGNED NOT NULL,
  `body`            TEXT         NOT NULL,
  `is_read`         TINYINT(1)  NOT NULL DEFAULT 0,
  `created_at`      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`)       REFERENCES `users`(`id`)         ON DELETE CASCADE,
  INDEX `idx_conversation` (`conversation_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- TIMEBOX – SERVICE AVAILABILITY & BOOKINGS
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `service_availability` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `listing_id`     INT UNSIGNED NOT NULL,
  `available_date` DATE         NOT NULL,
  `start_time`     TIME         NOT NULL,
  `end_time`       TIME         NOT NULL,
  `is_booked`      TINYINT(1)  NOT NULL DEFAULT 0,
  `created_at`     DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`listing_id`) REFERENCES `listings`(`id`) ON DELETE CASCADE,
  INDEX `idx_avail_date` (`listing_id`, `available_date`, `is_booked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `bookings` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `availability_id`  INT UNSIGNED NOT NULL,
  `listing_id`       INT UNSIGNED NOT NULL,
  `buyer_id`         INT UNSIGNED NOT NULL,
  `seller_id`        INT UNSIGNED NOT NULL,
  `booking_date`     DATE         NOT NULL,
  `start_time`       TIME         NOT NULL,
  `end_time`         TIME         NOT NULL,
  `duration_minutes` INT UNSIGNED NOT NULL,
  `total_price`      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status`           ENUM('PENDING','CONFIRMED','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `notes`            TEXT         DEFAULT NULL,
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`availability_id`) REFERENCES `service_availability`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`listing_id`)      REFERENCES `listings`(`id`)             ON DELETE CASCADE,
  FOREIGN KEY (`buyer_id`)        REFERENCES `users`(`id`)                ON DELETE CASCADE,
  FOREIGN KEY (`seller_id`)       REFERENCES `users`(`id`)                ON DELETE CASCADE,
  INDEX `idx_booking_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------
-- DISPUTES / REPORTS
-- -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `disputes` (
  `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reporter_id`      INT UNSIGNED NOT NULL,
  `reported_user_id` INT UNSIGNED DEFAULT NULL,
  `listing_id`       INT UNSIGNED DEFAULT NULL,
  `booking_id`       INT UNSIGNED DEFAULT NULL,
  `offer_id`         INT UNSIGNED DEFAULT NULL,
  `dispute_type`     ENUM('listing','user','transaction','booking') NOT NULL,
  `subject`          VARCHAR(200) NOT NULL,
  `description`      TEXT         NOT NULL,
  `status`           ENUM('open','under_review','resolved','closed') NOT NULL DEFAULT 'open',
  `admin_notes`      TEXT         DEFAULT NULL,
  `resolved_by`      INT UNSIGNED DEFAULT NULL,
  `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`reporter_id`)      REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`reported_user_id`) REFERENCES `users`(`id`)    ON DELETE SET NULL,
  FOREIGN KEY (`listing_id`)       REFERENCES `listings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`booking_id`)       REFERENCES `bookings`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`offer_id`)         REFERENCES `offers`(`id`)   ON DELETE SET NULL,
  FOREIGN KEY (`resolved_by`)      REFERENCES `users`(`id`)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------
-- SEED DATA
-- -----------------------------------------------------------

-- Default roles
INSERT INTO `roles` (`name`, `description`) VALUES
  ('admin',     'Full platform administrator'),
  ('moderator', 'Content and user moderator'),
  ('user',      'Standard buyer/seller');

-- Default permissions
INSERT INTO `permissions` (`name`, `description`) VALUES
  ('manage_users',      'Activate / suspend user accounts'),
  ('manage_listings',   'Approve / remove any listing'),
  ('manage_categories', 'Create / edit / delete categories'),
  ('view_disputes',     'View dispute reports'),
  ('resolve_disputes',  'Resolve / close disputes'),
  ('manage_roles',      'Assign roles and permissions'),
  ('view_admin_dashboard', 'Access the admin dashboard'),
  ('view_offers',       'View all offers'),
  ('view_bookings',     'View all bookings');

-- Assign all permissions to admin role
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
  SELECT r.id, p.id FROM `roles` r, `permissions` p WHERE r.name = 'admin';

-- Assign limited permissions to moderator role
INSERT INTO `role_permissions` (`role_id`, `permission_id`)
  SELECT r.id, p.id FROM `roles` r, `permissions` p
  WHERE r.name = 'moderator'
    AND p.name IN ('manage_listings','view_disputes','resolve_disputes','view_admin_dashboard','view_offers','view_bookings');

-- Default categories for SA informal economy
INSERT INTO `categories` (`name`, `slug`, `description`) VALUES
  ('Electronics',       'electronics',       'Phones, laptops, accessories'),
  ('Clothing & Fashion','clothing-fashion',  'Apparel, shoes, accessories'),
  ('Home & Garden',     'home-garden',       'Furniture, appliances, decor'),
  ('Vehicles & Parts',  'vehicles-parts',    'Cars, bikes, spares'),
  ('Food & Agriculture','food-agriculture',  'Fresh produce, livestock, seeds'),
  ('Beauty & Health',   'beauty-health',     'Beauty products, wellness'),
  ('Sports & Outdoors', 'sports-outdoors',   'Sports gear, camping equipment'),
  ('Books & Education', 'books-education',   'Textbooks, stationery, courses'),
  ('Services',          'services',          'Skilled trades, tutoring, repairs'),
  ('Other',             'other',             'Anything else');

-- Default admin user (password: Admin@123)
INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `status`) VALUES
  ('admin', 'admin@kasikonnect.co.za', '$2y$10$xZUS0BwrooAPI7isBHNvm.7vrruF6NCvLC9FX1o/jgKn3Efrb/0LO', 'System Admin', 'active');

-- Assign admin role to admin user
INSERT INTO `user_roles` (`user_id`, `role_id`)
  SELECT u.id, r.id FROM `users` u, `roles` r WHERE u.username = 'admin' AND r.name = 'admin';

-- Demo users (password for all demo users: User@123)
INSERT INTO `users` (`username`, `email`, `password_hash`, `full_name`, `phone`, `location_area`, `bio`, `status`) VALUES
  ('nomsa_trades', 'nomsa@kasikonnect.co.za', '$2y$10$NLqFOSYcNK8FZidP8wkD1uL/O2U66gvCdY71kyzPji9rMH8oxOuUy', 'Nomsa Mkhize', '0712345678', 'Soweto, Gauteng', 'Community seller offering household goods and local produce.', 'active'),
  ('thabo_services', 'thabo@kasikonnect.co.za', '$2y$10$NLqFOSYcNK8FZidP8wkD1uL/O2U66gvCdY71kyzPji9rMH8oxOuUy', 'Thabo Dlamini', '0823456789', 'Khayelitsha, Western Cape', 'Mobile repair and tutoring services for local families.', 'active'),
  ('lerato_buyer', 'lerato@kasikonnect.co.za', '$2y$10$NLqFOSYcNK8FZidP8wkD1uL/O2U66gvCdY71kyzPji9rMH8oxOuUy', 'Lerato Ndlovu', '0834567890', 'Mamelodi, Gauteng', 'Buyer account used for offers, bookings and messaging demos.', 'active');

INSERT INTO `user_roles` (`user_id`, `role_id`)
  SELECT u.id, r.id FROM `users` u, `roles` r
  WHERE u.username IN ('nomsa_trades', 'thabo_services', 'lerato_buyer') AND r.name = 'user';

-- Demo listings
INSERT INTO `listings` (`user_id`, `category_id`, `title`, `description`, `listing_type`, `item_condition`, `price`, `swap_wanted_text`, `service_duration_minutes`, `service_price`, `location_area`, `status`) VALUES
  ((SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM categories WHERE slug = 'food-agriculture'), 'Fresh Veggie Box - Weekend Harvest', 'A mixed produce box with spinach, tomatoes, onions and seasonal extras. Prepared for collection or local delivery.', 'SALE', 'new', 185.00, NULL, NULL, NULL, 'Soweto, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM categories WHERE slug = 'home-garden'), 'Two-Seater Couch for Swap', 'Clean used couch, ideal for a student room or small lounge. Looking for a microwave or small fridge.', 'SWAP', 'good', NULL, 'Microwave, bar fridge, or equivalent household appliance.', NULL, NULL, 'Soweto, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'thabo_services'), (SELECT id FROM categories WHERE slug = 'services'), 'Phone Screen Replacement Consultation', 'Book a consultation for phone screen replacement pricing, parts check and repair timing.', 'TIME_SERVICE', NULL, NULL, NULL, 45, 120.00, 'Khayelitsha, Western Cape', 'active'),
  ((SELECT id FROM users WHERE username = 'thabo_services'), (SELECT id FROM categories WHERE slug = 'books-education'), 'Maths Tutoring Session - Grade 10 to 12', 'One-on-one maths support for algebra, functions and exam preparation. Bring your own textbook or past paper.', 'TIME_SERVICE', NULL, NULL, NULL, 60, 180.00, 'Khayelitsha, Western Cape', 'active'),
  ((SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM categories WHERE slug = 'books-education'), 'Graphing Calculator Starter Pack', 'Casio-style scientific calculator with a protective sleeve and a small formula card set. Good for first-year modules.', 'SALE', 'good', 420.00, NULL, NULL, NULL, 'Mamelodi, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'thabo_services'), (SELECT id FROM categories WHERE slug = 'electronics'), 'HP ProBook 14 Student Laptop', 'Reliable 14-inch laptop for assignments, browsing, and online classes. Includes charger and padded sleeve.', 'SALE', 'used', 4800.00, NULL, NULL, NULL, 'Braamfontein, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM categories WHERE slug = 'electronics'), 'Noise-Cancelling Study Headphones', 'Over-ear wireless headphones with strong battery life and a clean carry pouch. Good for library work.', 'SALE', 'good', 690.00, NULL, NULL, NULL, 'Auckland Park, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM categories WHERE slug = 'books-education'), 'Textbook Stack for Calculator Swap', 'A bundle of economics and statistics textbooks with light notes in pencil. Looking for a calculator trade.', 'SWAP', 'good', NULL, 'Scientific calculator, stationery bundle, or study lamp.', NULL, NULL, 'Pretoria Central, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM categories WHERE slug = 'clothing-fashion'), 'Lab Coat and Safety Goggles Kit', 'White lab coat and safety goggles for practical sessions. Clean and ready for collection.', 'SWAP', 'good', NULL, 'USB-C hub, calculator, or anatomy notes.', NULL, NULL, 'Arcadia, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM categories WHERE slug = 'home-garden'), 'Mini Fridge for Residence Room', 'Compact residence fridge in working order. Good for drinks, lunch boxes, and shared-room basics.', 'SWAP', 'used', NULL, 'Desk chair, small microwave, or Bluetooth speaker.', NULL, NULL, 'Hatfield, Gauteng', 'active'),
  ((SELECT id FROM users WHERE username = 'thabo_services'), (SELECT id FROM categories WHERE slug = 'sports-outdoors'), 'Campus Bicycle with Lock', 'Lightweight commuter bicycle with a working lock and recently serviced brakes.', 'SALE', 'good', 1250.00, NULL, NULL, NULL, 'Bellville, Western Cape', 'active'),
  ((SELECT id FROM users WHERE username = 'thabo_services'), (SELECT id FROM categories WHERE slug = 'services'), 'CV Review and LinkedIn Polish', 'Book a practical CV review with wording fixes, layout notes, and a LinkedIn headline pass.', 'TIME_SERVICE', NULL, NULL, NULL, 45, 90.00, 'Online', 'active');

INSERT INTO `listing_images` (`listing_id`, `file_path`, `is_primary`, `sort_order`) VALUES
  ((SELECT id FROM listings WHERE title = 'Fresh Veggie Box - Weekend Harvest'), 'uploads/listings/unsplash-vegetables.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Two-Seater Couch for Swap'), 'uploads/listings/unsplash-couch.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Phone Screen Replacement Consultation'), 'uploads/listings/unsplash-phone.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Maths Tutoring Session - Grade 10 to 12'), 'uploads/listings/unsplash-tutoring.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Graphing Calculator Starter Pack'), 'uploads/listings/unsplash-calculator.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'HP ProBook 14 Student Laptop'), 'uploads/listings/unsplash-laptop.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Noise-Cancelling Study Headphones'), 'uploads/listings/unsplash-headphones.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Textbook Stack for Calculator Swap'), 'uploads/listings/unsplash-books.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Lab Coat and Safety Goggles Kit'), 'uploads/listings/unsplash-lab.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Mini Fridge for Residence Room'), 'uploads/listings/unsplash-fridge.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'Campus Bicycle with Lock'), 'uploads/listings/unsplash-bike.jpg', 1, 0),
  ((SELECT id FROM listings WHERE title = 'CV Review and LinkedIn Polish'), 'uploads/listings/unsplash-cv.jpg', 1, 0);

INSERT INTO `service_availability` (`listing_id`, `available_date`, `start_time`, `end_time`) VALUES
  ((SELECT id FROM listings WHERE title = 'Phone Screen Replacement Consultation'), DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '10:45:00'),
  ((SELECT id FROM listings WHERE title = 'Phone Screen Replacement Consultation'), DATE_ADD(CURDATE(), INTERVAL 3 DAY), '14:00:00', '14:45:00'),
  ((SELECT id FROM listings WHERE title = 'Maths Tutoring Session - Grade 10 to 12'), DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', '17:00:00'),
  ((SELECT id FROM listings WHERE title = 'Maths Tutoring Session - Grade 10 to 12'), DATE_ADD(CURDATE(), INTERVAL 4 DAY), '15:00:00', '16:00:00'),
  ((SELECT id FROM listings WHERE title = 'CV Review and LinkedIn Polish'), DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', '09:45:00'),
  ((SELECT id FROM listings WHERE title = 'CV Review and LinkedIn Polish'), DATE_ADD(CURDATE(), INTERVAL 5 DAY), '17:00:00', '17:45:00');

INSERT INTO `offers` (`listing_id`, `buyer_id`, `seller_id`, `offer_type`, `offer_amount`, `message`, `status`) VALUES
  ((SELECT id FROM listings WHERE title = 'Fresh Veggie Box - Weekend Harvest'), (SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM users WHERE username = 'nomsa_trades'), 'PRICE_OFFER', 160.00, 'Can I collect on Saturday morning?', 'PENDING'),
  ((SELECT id FROM listings WHERE title = 'Two-Seater Couch for Swap'), (SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM users WHERE username = 'nomsa_trades'), 'SWAP_OFFER', NULL, 'I can swap a compact microwave for the couch.', 'PENDING'),
  ((SELECT id FROM listings WHERE title = 'Lab Coat and Safety Goggles Kit'), (SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM users WHERE username = 'lerato_buyer'), 'SWAP_OFFER', NULL, 'I have a study lamp and USB-C hub available.', 'PENDING'),
  ((SELECT id FROM listings WHERE title = 'Graphing Calculator Starter Pack'), (SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM users WHERE username = 'lerato_buyer'), 'PRICE_OFFER', 380.00, 'Can collect after class tomorrow.', 'PENDING');

INSERT INTO `conversations` (`listing_id`, `user1_id`, `user2_id`) VALUES
  ((SELECT id FROM listings WHERE title = 'Fresh Veggie Box - Weekend Harvest'), (SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM users WHERE username = 'nomsa_trades'));

INSERT INTO `messages` (`conversation_id`, `sender_id`, `body`) VALUES
  ((SELECT id FROM conversations WHERE listing_id = (SELECT id FROM listings WHERE title = 'Fresh Veggie Box - Weekend Harvest') LIMIT 1), (SELECT id FROM users WHERE username = 'lerato_buyer'), 'Hi, is the veggie box still available this weekend?'),
  ((SELECT id FROM conversations WHERE listing_id = (SELECT id FROM listings WHERE title = 'Fresh Veggie Box - Weekend Harvest') LIMIT 1), (SELECT id FROM users WHERE username = 'nomsa_trades'), 'Yes, I can prepare one for Saturday collection.');

INSERT INTO `disputes` (`reporter_id`, `reported_user_id`, `listing_id`, `dispute_type`, `subject`, `description`, `status`) VALUES
  ((SELECT id FROM users WHERE username = 'lerato_buyer'), (SELECT id FROM users WHERE username = 'nomsa_trades'), (SELECT id FROM listings WHERE title = 'Fresh Veggie Box - Weekend Harvest'), 'listing', 'Demo moderation report', 'Sample report for demonstrating admin dispute review and resolution.', 'open');
