-- =====================================================================
-- 004 — Online payments: Stripe (primary) and PayPal (secondary)
--
-- Card details NEVER reach this server: clients pay on Stripe Checkout or PayPal's own pages.
-- Only amounts and the providers' reference IDs are stored here.
-- =====================================================================

SET NAMES utf8mb4;

-- What the practitioner wants to charge for a booking, if different from the estimate
-- (e.g. a custom quote, or a discount). NULL = use price estimate + travel fee.
ALTER TABLE bookings ADD COLUMN amount_due_cents INT UNSIGNED NULL AFTER travel_fee_cents;

ALTER TABLE event_registrations
  ADD COLUMN payment_status ENUM('not_required','unpaid','deposit_paid','paid','refunded','partially_refunded') NOT NULL DEFAULT 'not_required' AFTER status;

CREATE TABLE payments (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_id            INT UNSIGNED NULL,
  event_registration_id INT UNSIGNED NULL,
  kind                  ENUM('deposit','full','balance','manual') NOT NULL,
  amount_cents          INT UNSIGNED NOT NULL,
  refunded_cents        INT UNSIGNED NOT NULL DEFAULT 0,
  currency              CHAR(3) NOT NULL DEFAULT 'NZD',
  provider              ENUM('stripe','paypal','cash','bank_transfer','eftpos','other') NOT NULL,
  provider_reference    VARCHAR(120) NULL,   -- Stripe Checkout Session ID / PayPal order ID
  provider_payment_id   VARCHAR(120) NULL,   -- Stripe PaymentIntent ID / PayPal capture ID
  status                ENUM('pending','succeeded','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending',
  payer_email           VARCHAR(190) NULL,
  receipt_url           VARCHAR(500) NULL,
  note                  VARCHAR(500) NULL,
  admin_user_id         INT UNSIGNED NULL,   -- who recorded a manual payment
  paid_at               DATETIME NULL,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_payments_booking (booking_id),
  KEY idx_payments_event_reg (event_registration_id),
  KEY idx_payments_status (status, created_at),
  UNIQUE KEY uq_payments_provider_ref (provider, provider_reference),
  KEY idx_payments_provider_payment (provider, provider_payment_id),
  CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_event_reg FOREIGN KEY (event_registration_id) REFERENCES event_registrations(id) ON DELETE SET NULL,
  CONSTRAINT fk_payments_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Provider webhook events already processed (idempotency + audit trail)
CREATE TABLE payment_transactions (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id         INT UNSIGNED NULL,
  provider           VARCHAR(20) NOT NULL,
  event_type         VARCHAR(80) NOT NULL,
  provider_event_id  VARCHAR(120) NOT NULL,
  summary            VARCHAR(500) NULL,       -- never raw card data
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ptx_event (provider, provider_event_id),
  KEY idx_ptx_payment (payment_id),
  CONSTRAINT fk_ptx_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refunds (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  payment_id         INT UNSIGNED NOT NULL,
  amount_cents       INT UNSIGNED NOT NULL,
  reason             VARCHAR(300) NULL,
  provider_reference VARCHAR(120) NULL,     -- Stripe refund ID / PayPal refund ID
  status             ENUM('pending','succeeded','failed') NOT NULL DEFAULT 'succeeded',
  admin_user_id      INT UNSIGNED NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_refunds_provider_ref (provider_reference),
  KEY idx_refunds_payment (payment_id),
  CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE CASCADE,
  CONSTRAINT fk_refunds_user FOREIGN KEY (admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payment details in the confirmation emails ({{payment_instructions}} is empty when nothing is owed)
UPDATE email_templates SET body = REPLACE(body, 'How to prepare: {{preparation}}\n\n', 'How to prepare: {{preparation}}\n\n{{payment_instructions}}\n\n')
 WHERE template_key = 'booking_confirmed' AND body NOT LIKE '%{{payment_instructions}}%';
UPDATE email_templates SET body = REPLACE(body, '{{cancellation_info}}', '{{payment_instructions}}\n\n{{cancellation_info}}')
 WHERE template_key = 'event_registration_received' AND body NOT LIKE '%{{payment_instructions}}%';

INSERT INTO email_templates (template_key, name, recipient, subject, body, cta_label) VALUES
('payment_request', 'Payment request', 'client', 'Payment for {{service_name}} — {{reference}}',
'Hi {{client_first_name}},

Here are the details for your booking:

{{booking_details}}

Amount due now: {{amount_due}}

You can pay securely online by card or PayPal using the button below. Card details are handled by Stripe and PayPal and are never seen or stored by us.

{{bank_transfer}}

Warmly,
{{practitioner_name}}', 'Pay now'),

('payment_received', 'Payment received (receipt)', 'client', 'Payment received — thank you ({{reference}})',
'Hi {{client_first_name}},

Thank you — we have received your payment of {{amount}} by {{payment_method}}.

{{booking_details}}

Balance remaining: {{balance}}

Warmly,
{{practitioner_name}}', 'View your booking'),

('payment_refunded', 'Refund issued', 'client', 'Your refund of {{amount}} ({{reference}})',
'Hi {{client_first_name}},

We have issued a refund of {{amount}} to your original payment method ({{payment_method}}). Depending on your bank it can take 5–10 business days to appear.

{{message}}

Warmly,
{{practitioner_name}}', NULL),

('admin_payment_received', 'Admin: payment received', 'admin', 'Payment received: {{amount}} — {{reference}}',
'{{client_name}} paid {{amount}} by {{payment_method}}.

Balance remaining: {{balance}}

{{booking_details}}', 'Open in admin');
