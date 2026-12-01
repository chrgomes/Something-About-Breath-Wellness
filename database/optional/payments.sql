-- =====================================================================
-- OPTIONAL — Payments module (future phase). NOT applied by default.
-- Apply only when integrating a PCI-compliant provider (e.g. Stripe Checkout / Payment Links).
--
-- NEVER store card numbers, CVV or expiry dates. Store only the provider's IDs
-- (payment intent / checkout session / charge / refund IDs) and amounts.
-- bookings.payment_status already exists and is set to 'not_required' until this is enabled.
-- =====================================================================

CREATE TABLE payments (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id           INT UNSIGNED NULL,
  event_registration_id INT UNSIGNED NULL,
  kind                 ENUM('deposit','full','balance','cancellation_fee') NOT NULL,
  amount_cents         INT UNSIGNED NOT NULL,
  currency             CHAR(3) NOT NULL DEFAULT 'CAD',
  provider             VARCHAR(30) NOT NULL,             -- 'stripe', 'in_person', 'etransfer'
  provider_reference   VARCHAR(120) NULL,                -- e.g. Stripe Checkout Session / PaymentIntent ID
  status               ENUM('pending','succeeded','failed','refunded','partially_refunded','cancelled') NOT NULL DEFAULT 'pending',
  receipt_url          VARCHAR(500) NULL,
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_payments_booking (booking_id),
  UNIQUE KEY uq_payments_provider_ref (provider, provider_reference),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_event_reg FOREIGN KEY (event_registration_id) REFERENCES event_registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_transactions (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id         INT UNSIGNED NOT NULL,
  event_type         VARCHAR(60) NOT NULL,               -- provider webhook event type
  provider_event_id  VARCHAR(120) NULL,                  -- for idempotent webhook handling
  payload_summary    VARCHAR(1000) NULL,                 -- never the raw card data
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ptx_event (provider_event_id),
  CONSTRAINT fk_ptx_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refunds (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id         INT UNSIGNED NOT NULL,
  amount_cents       INT UNSIGNED NOT NULL,
  reason             VARCHAR(300) NULL,
  provider_reference VARCHAR(120) NULL,
  status             ENUM('pending','succeeded','failed') NOT NULL DEFAULT 'pending',
  admin_user_id      INT UNSIGNED NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
  CONSTRAINT fk_refunds_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
