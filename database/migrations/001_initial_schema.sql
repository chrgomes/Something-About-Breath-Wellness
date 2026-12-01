-- =====================================================================
-- 001 — Initial schema
-- MySQL 5.7+/8.0 and MariaDB 10.4+ · InnoDB · utf8mb4
-- All times are stored in the business time zone (config app.timezone).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Migration tracking
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS schema_migrations (
  version     VARCHAR(100) NOT NULL PRIMARY KEY,
  applied_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Authentication
-- ---------------------------------------------------------------------
CREATE TABLE admin_users (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(120) NOT NULL,
  email          VARCHAR(190) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           ENUM('owner','admin','editor') NOT NULL DEFAULT 'admin',
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at  DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_admin_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_reset_tokens (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  admin_user_id  INT UNSIGNED NOT NULL,
  token_hash     CHAR(64) NOT NULL,
  expires_at     DATETIME NOT NULL,
  used_at        DATETIME NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_prt_token (token_hash),
  KEY idx_prt_user (admin_user_id),
  CONSTRAINT fk_prt_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rate_limits (
  bucket    VARCHAR(191) NOT NULL PRIMARY KEY,
  hits      INT UNSIGNED NOT NULL DEFAULT 0,
  reset_at  DATETIME NOT NULL,
  KEY idx_rate_limits_reset (reset_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Settings (website, business, booking, SEO, notification groups)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
  setting_key    VARCHAR(100) NOT NULL PRIMARY KEY,
  setting_group  VARCHAR(50)  NOT NULL,
  setting_value  MEDIUMTEXT NULL,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_settings_group (setting_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-page SEO overrides for fixed routes (home, services, book, ...)
CREATE TABLE seo_settings (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  route_key         VARCHAR(60) NOT NULL,
  label             VARCHAR(120) NOT NULL,
  seo_title         VARCHAR(190) NULL,
  meta_description  VARCHAR(320) NULL,
  canonical_url     VARCHAR(255) NULL,
  og_image_id       INT UNSIGNED NULL,
  robots            VARCHAR(60) NULL,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_seo_route (route_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Media library
-- ---------------------------------------------------------------------
CREATE TABLE media (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  filename       VARCHAR(120) NOT NULL,          -- random name, e.g. 2026/12/ab12cd34.jpg
  thumb_filename VARCHAR(120) NULL,
  original_name  VARCHAR(190) NOT NULL,
  mime_type      VARCHAR(60)  NOT NULL,
  size_bytes     INT UNSIGNED NOT NULL,
  width          SMALLINT UNSIGNED NULL,
  height         SMALLINT UNSIGNED NULL,
  alt_text       VARCHAR(255) NULL,
  uploaded_by    INT UNSIGNED NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_media_created (created_at),
  CONSTRAINT fk_media_user FOREIGN KEY (uploaded_by) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Locations (studios, outdoor spots, in-home service areas)
-- ---------------------------------------------------------------------
CREATE TABLE locations (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(150) NOT NULL,
  slug            VARCHAR(160) NOT NULL,
  type            ENUM('studio','outdoor') NOT NULL,
  address_line    VARCHAR(190) NULL,
  city            VARCHAR(100) NULL,
  region          VARCHAR(100) NULL,
  postal_code     VARCHAR(20)  NULL,
  description     TEXT NULL,
  directions      TEXT NULL,
  parking         TEXT NULL,
  amenities       TEXT NULL,
  accessibility   TEXT NULL,
  weather_notes   TEXT NULL,
  map_url         VARCHAR(500) NULL,
  image_id        INT UNSIGNED NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  sort_order      SMALLINT NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_locations_slug (slug),
  KEY idx_locations_type_active (type, is_active),
  CONSTRAINT fk_locations_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Services
-- ---------------------------------------------------------------------
CREATE TABLE service_categories (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(120) NOT NULL,
  slug         VARCHAR(130) NOT NULL,
  description  TEXT NULL,
  sort_order   SMALLINT NOT NULL DEFAULT 0,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_service_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id        INT UNSIGNED NULL,
  name               VARCHAR(150) NOT NULL,
  slug               VARCHAR(160) NOT NULL,
  short_description  VARCHAR(300) NULL,
  description        MEDIUMTEXT NULL,
  duration_minutes   SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  pricing_type       ENUM('fixed','starting','per_person','quote','free') NOT NULL DEFAULT 'fixed',
  price_cents        INT UNSIGNED NULL,
  session_types      SET('individual','couples','small_group','group','corporate','custom') NOT NULL DEFAULT 'individual',
  min_participants   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  max_participants   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  booking_enabled    TINYINT(1) NOT NULL DEFAULT 1,
  is_featured        TINYINT(1) NOT NULL DEFAULT 0,
  is_active          TINYINT(1) NOT NULL DEFAULT 1,
  is_placeholder     TINYINT(1) NOT NULL DEFAULT 0,
  instructions       TEXT NULL,      -- additional instructions shown on the service page
  preparation        TEXT NULL,      -- "how to prepare", included in confirmation emails
  image_id           INT UNSIGNED NULL,
  sort_order         SMALLINT NOT NULL DEFAULT 0,
  seo_title          VARCHAR(190) NULL,
  meta_description   VARCHAR(320) NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_services_slug (slug),
  KEY idx_services_active (is_active, booking_enabled),
  KEY idx_services_featured (is_featured, is_active),
  CONSTRAINT fk_services_category FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_services_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which delivery formats a service supports. location_id NULL = any active location of that type.
CREATE TABLE service_location_options (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  service_id     INT UNSIGNED NOT NULL,
  location_type  ENUM('in_home','studio','outdoor') NOT NULL,
  location_id    INT UNSIGNED NULL,
  KEY idx_slo_service (service_id),
  KEY idx_slo_location (location_id),
  CONSTRAINT fk_slo_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  CONSTRAINT fk_slo_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Clients
-- ---------------------------------------------------------------------
CREATE TABLE clients (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  first_name           VARCHAR(80) NOT NULL,
  last_name            VARCHAR(80) NOT NULL,
  email                VARCHAR(190) NOT NULL,
  phone                VARCHAR(30) NULL,
  preferred_contact    ENUM('email','phone','text') NOT NULL DEFAULT 'email',
  marketing_consent    TINYINT(1) NOT NULL DEFAULT 0,
  last_booking_at      DATETIME NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_clients_email (email),
  KEY idx_clients_name (last_name, first_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE client_notes (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  client_id      INT UNSIGNED NOT NULL,
  admin_user_id  INT UNSIGNED NULL,
  note           TEXT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_client_notes_client (client_id),
  CONSTRAINT fk_client_notes_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT fk_client_notes_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Bookings (private appointments; request-to-book)
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference            VARCHAR(20) NOT NULL,
  client_id            INT UNSIGNED NOT NULL,
  service_id           INT UNSIGNED NULL,
  service_name         VARCHAR(150) NOT NULL,      -- snapshot at time of booking
  session_type         ENUM('individual','couples','small_group','group','corporate','custom') NOT NULL,
  location_type        ENUM('in_home','studio','outdoor') NOT NULL,
  location_id          INT UNSIGNED NULL,
  address_line         VARCHAR(190) NULL,          -- in-home only
  city                 VARCHAR(100) NULL,
  postal_code          VARCHAR(20) NULL,
  participants         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  starts_at            DATETIME NOT NULL,
  ends_at              DATETIME NOT NULL,
  status               ENUM('pending','confirmed','reschedule_requested','completed','cancelled','declined') NOT NULL DEFAULT 'pending',
  pricing_type         ENUM('fixed','starting','per_person','quote','free') NOT NULL,
  price_cents          INT UNSIGNED NULL,          -- estimated session price (excl. travel)
  travel_fee_cents     INT UNSIGNED NOT NULL DEFAULT 0,
  client_message       TEXT NULL,
  preferences          VARCHAR(500) NULL,
  proposed_starts_at   DATETIME NULL,              -- alternative time suggested by practitioner
  reschedule_note      TEXT NULL,                  -- client's reschedule request
  cancellation_reason  VARCHAR(500) NULL,
  manage_token_hash    CHAR(64) NOT NULL,          -- sha256 of the client's private manage-link token
  policies_accepted_at DATETIME NOT NULL,
  payment_status       ENUM('not_required','unpaid','deposit_paid','paid','refunded','partially_refunded') NOT NULL DEFAULT 'not_required',
  confirmed_at         DATETIME NULL,
  cancelled_at         DATETIME NULL,
  reminder_sent_at     DATETIME NULL,
  source_ip_hash       CHAR(16) NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bookings_reference (reference),
  KEY idx_bookings_starts (starts_at),
  KEY idx_bookings_status_starts (status, starts_at),
  KEY idx_bookings_client (client_id),
  KEY idx_bookings_service (service_id),
  KEY idx_bookings_location (location_id),
  CONSTRAINT fk_bookings_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
  CONSTRAINT fk_bookings_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
  CONSTRAINT fk_bookings_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_notes (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id     INT UNSIGNED NOT NULL,
  admin_user_id  INT UNSIGNED NULL,
  note           TEXT NOT NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_booking_notes_booking (booking_id),
  CONSTRAINT fk_booking_notes_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_booking_notes_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE booking_status_history (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id     INT UNSIGNED NOT NULL,
  from_status    VARCHAR(30) NULL,
  to_status      VARCHAR(30) NOT NULL,
  changed_by     ENUM('admin','client','system') NOT NULL,
  admin_user_id  INT UNSIGNED NULL,
  comment        VARCHAR(500) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_bsh_booking (booking_id),
  CONSTRAINT fk_bsh_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  CONSTRAINT fk_bsh_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Availability
--   availability_rules      = recurring weekly working hours (optionally per studio)
--   availability_exceptions = dated overrides: days off, vacations, holidays, blocked
--                             times (kind='unavailable') or extra hours (kind='available').
--                             Covers the "blocked_dates" and "blocked_times" concepts.
-- ---------------------------------------------------------------------
CREATE TABLE availability_rules (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  weekday      TINYINT UNSIGNED NOT NULL,      -- 1 = Monday ... 7 = Sunday (ISO-8601)
  start_time   TIME NOT NULL,
  end_time     TIME NOT NULL,
  location_id  INT UNSIGNED NULL,              -- NULL = applies to every location/format
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_avail_rules_weekday (weekday, is_active),
  CONSTRAINT fk_avail_rules_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE availability_exceptions (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  kind         ENUM('unavailable','available') NOT NULL DEFAULT 'unavailable',
  label        VARCHAR(150) NULL,              -- e.g. "Vacation", "Statutory holiday"
  start_date   DATE NOT NULL,
  end_date     DATE NOT NULL,
  start_time   TIME NULL,                      -- NULL start/end time = whole day(s)
  end_time     TIME NULL,
  location_id  INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_avail_exc_dates (start_date, end_date),
  CONSTRAINT fk_avail_exc_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Workshops & events
-- ---------------------------------------------------------------------
CREATE TABLE events (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title                  VARCHAR(190) NOT NULL,
  slug                   VARCHAR(200) NOT NULL,
  event_type             ENUM('class','workshop','special','seasonal','community','retreat') NOT NULL DEFAULT 'workshop',
  summary                VARCHAR(300) NULL,
  description            MEDIUMTEXT NULL,
  image_id               INT UNSIGNED NULL,
  starts_at              DATETIME NOT NULL,
  ends_at                DATETIME NOT NULL,
  location_id            INT UNSIGNED NULL,
  location_text          VARCHAR(255) NULL,     -- free text when not a saved location
  pricing_type           ENUM('fixed','starting','per_person','quote','free') NOT NULL DEFAULT 'per_person',
  price_cents            INT UNSIGNED NULL,
  capacity               SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  min_participants       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  max_per_registration   SMALLINT UNSIGNED NOT NULL DEFAULT 4,
  registration_open      TINYINT(1) NOT NULL DEFAULT 1,
  registration_deadline  DATETIME NULL,
  waitlist_enabled       TINYINT(1) NOT NULL DEFAULT 1,
  status                 ENUM('draft','published','cancelled','completed') NOT NULL DEFAULT 'draft',
  cancellation_info      TEXT NULL,
  is_featured            TINYINT(1) NOT NULL DEFAULT 0,
  seo_title              VARCHAR(190) NULL,
  meta_description       VARCHAR(320) NULL,
  created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_events_slug (slug),
  KEY idx_events_status_start (status, starts_at),
  CONSTRAINT fk_events_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE SET NULL,
  CONSTRAINT fk_events_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_registrations (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reference       VARCHAR(20) NOT NULL,
  event_id        INT UNSIGNED NOT NULL,
  client_id       INT UNSIGNED NOT NULL,
  participants    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status          ENUM('registered','waitlisted','cancelled','attended') NOT NULL DEFAULT 'registered',
  message         TEXT NULL,
  manage_token_hash CHAR(64) NOT NULL,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_reg_reference (reference),
  KEY idx_event_reg_event (event_id, status),
  KEY idx_event_reg_client (client_id),
  CONSTRAINT fk_event_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_event_reg_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Content
-- ---------------------------------------------------------------------
CREATE TABLE pages (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug              VARCHAR(160) NOT NULL,
  title             VARCHAR(190) NOT NULL,
  content           MEDIUMTEXT NULL,
  page_type         ENUM('standard','legal') NOT NULL DEFAULT 'standard',
  is_published      TINYINT(1) NOT NULL DEFAULT 1,
  show_in_footer    TINYINT(1) NOT NULL DEFAULT 0,
  is_placeholder    TINYINT(1) NOT NULL DEFAULT 0,
  seo_title         VARCHAR(190) NULL,
  meta_description  VARCHAR(320) NULL,
  canonical_url     VARCHAR(255) NULL,
  og_image_id       INT UNSIGNED NULL,
  robots            VARCHAR(60) NULL,
  sort_order        SMALLINT NOT NULL DEFAULT 0,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pages_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE testimonials (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  display_name      VARCHAR(120) NOT NULL,       -- name or approved display name, e.g. "Sarah K."
  content           TEXT NOT NULL,
  category_id       INT UNSIGNED NULL,
  service_id        INT UNSIGNED NULL,
  testimonial_date  DATE NULL,
  status            ENUM('pending','approved') NOT NULL DEFAULT 'pending',
  is_published      TINYINT(1) NOT NULL DEFAULT 0,
  is_featured       TINYINT(1) NOT NULL DEFAULT 0,
  is_placeholder    TINYINT(1) NOT NULL DEFAULT 0,
  sort_order        SMALLINT NOT NULL DEFAULT 0,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_testimonials_pub (status, is_published, is_featured),
  CONSTRAINT fk_testimonials_category FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_testimonials_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faqs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  question      VARCHAR(300) NOT NULL,
  answer        TEXT NOT NULL,
  topic         VARCHAR(80) NULL,
  show_on_home  TINYINT(1) NOT NULL DEFAULT 0,
  is_published  TINYINT(1) NOT NULL DEFAULT 1,
  sort_order    SMALLINT NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_faqs_pub (is_published, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blog_categories (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  slug        VARCHAR(130) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_blog_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blog_posts (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id       INT UNSIGNED NULL,
  title             VARCHAR(190) NOT NULL,
  slug              VARCHAR(200) NOT NULL,
  excerpt           VARCHAR(400) NULL,
  content           MEDIUMTEXT NULL,
  image_id          INT UNSIGNED NULL,
  author_name       VARCHAR(120) NULL,
  status            ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at      DATETIME NULL,
  seo_title         VARCHAR(190) NULL,
  meta_description  VARCHAR(320) NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_blog_posts_slug (slug),
  KEY idx_blog_posts_pub (status, published_at),
  CONSTRAINT fk_blog_posts_category FOREIGN KEY (category_id) REFERENCES blog_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_blog_posts_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contact & newsletter
-- ---------------------------------------------------------------------
CREATE TABLE contact_inquiries (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(120) NOT NULL,
  email          VARCHAR(190) NOT NULL,
  phone          VARCHAR(30) NULL,
  subject        VARCHAR(190) NOT NULL,
  inquiry_type   ENUM('general','private_session','group_booking','corporate','workshop','studio','other') NOT NULL DEFAULT 'general',
  message        TEXT NOT NULL,
  consent_at     DATETIME NOT NULL,
  status         ENUM('new','read','responded','archived') NOT NULL DEFAULT 'new',
  reply_message  TEXT NULL,
  responded_at   DATETIME NULL,
  source_ip_hash CHAR(16) NULL,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_inquiries_status (status, created_at),
  KEY idx_inquiries_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletter_subscribers (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email            VARCHAR(190) NOT NULL,
  first_name       VARCHAR(80) NULL,
  status           ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
  consent_at       DATETIME NOT NULL,
  unsubscribe_token CHAR(32) NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_newsletter_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notifications
-- ---------------------------------------------------------------------
CREATE TABLE email_templates (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  template_key  VARCHAR(60) NOT NULL,
  name          VARCHAR(120) NOT NULL,
  recipient     ENUM('client','admin') NOT NULL,
  subject       VARCHAR(190) NOT NULL,
  body          TEXT NOT NULL,              -- plain text with {{placeholders}}; wrapped in the branded layout
  cta_label     VARCHAR(80) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_templates_key (template_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_logs (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  template_key     VARCHAR(60) NULL,
  recipient_email  VARCHAR(190) NOT NULL,
  subject          VARCHAR(190) NOT NULL,
  status           ENUM('sent','failed','logged','skipped') NOT NULL,
  error            VARCHAR(500) NULL,
  related_type     VARCHAR(40) NULL,
  related_id       INT UNSIGNED NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notification_logs_created (created_at),
  KEY idx_notification_logs_related (related_type, related_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
