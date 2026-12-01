-- =====================================================================
-- 002 — Default content
-- Everything here is a STARTING POINT. Rows flagged is_placeholder = 1 or text containing
-- "[Placeholder]" must be reviewed and replaced by the business owner before launch.
-- No testimonials, credentials or prices here are real.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Service categories
-- ---------------------------------------------------------------------
INSERT INTO service_categories (id, name, slug, description, sort_order) VALUES
 (1, 'Yoga', 'yoga', 'Mindful, adaptable movement for every body and every level of experience.', 1),
 (2, 'Breathwork', 'breathwork', 'Guided breathing practices to help you slow down, notice and reset.', 2),
 (3, 'Combined sessions', 'combined', 'Movement, breath and stillness woven together into one session.', 3),
 (4, 'Groups, workshops & corporate', 'groups', 'Shared practice for friends, families, teams and communities.', 4);

-- ---------------------------------------------------------------------
-- Locations (placeholders — replace with real studios / outdoor spots)
-- ---------------------------------------------------------------------
INSERT INTO locations (id, name, slug, type, address_line, city, region, postal_code, description, directions, parking, amenities, accessibility, weather_notes, is_active, sort_order) VALUES
 (1, '[Placeholder] Partner Studio', 'partner-studio', 'studio', '123 Example Street, Suite 2', 'Toronto', 'ON', 'M0M 0M0',
  'A bright, quiet studio with natural light and wooden floors. Replace this text with your studio''s description.',
  'Replace with directions — nearest transit stop, entrance, buzzer number.',
  'Replace with parking details (street parking, nearby lots).',
  'Mats, blocks, bolsters and blankets provided. Change room and washroom on site.',
  'Replace with accurate accessibility information (steps, elevator, washroom access).',
  NULL, 1, 1),
 (2, '[Placeholder] Riverside Park', 'riverside-park', 'outdoor', NULL, 'Toronto', 'ON', NULL,
  'A peaceful lawn beneath mature trees, a short walk from the water. Replace with a real outdoor location.',
  'Exact meeting point is confirmed by email before each session.',
  'Street parking nearby.',
  'Mats provided. Public washrooms in season.',
  'Paths are paved; the session area is on level grass.',
  'Sessions run May to September, weather permitting.', 1, 2);

-- ---------------------------------------------------------------------
-- Services (placeholders — set real names, durations and prices in Admin → Services)
-- ---------------------------------------------------------------------
INSERT INTO services (id, category_id, name, slug, short_description, description, duration_minutes, pricing_type, price_cents, session_types, min_participants, max_participants, booking_enabled, is_featured, is_active, is_placeholder, instructions, preparation, sort_order) VALUES
 (1, 1, 'Private Yoga', 'private-yoga',
  'A one-to-one session shaped entirely around your body, goals and energy on the day.',
  '<p>[Placeholder] Private sessions are fully personalised. We begin with a short conversation, then move through a practice designed for you — whether that''s building strength, easing stiffness, or simply finding an hour of calm.</p><p>Suitable for complete beginners and experienced practitioners alike.</p>',
  60, 'fixed', 9500, 'individual,couples', 1, 2, 1, 1, 1, 1,
  'Please let me know about any injuries or recent surgeries before your first session.',
  'Wear comfortable clothing you can move in. Avoid a heavy meal for two hours beforehand.', 1),
 (2, 1, 'Gentle & Restorative Yoga', 'restorative-yoga',
  'Slow, supported postures and deep rest. Ideal for unwinding or easing back into movement.',
  '<p>[Placeholder] A quiet, slow-paced practice using bolsters, blankets and blocks so the body can fully let go. Expect long holds, gentle stretches and guided relaxation.</p>',
  75, 'fixed', 11000, 'individual,couples,small_group', 1, 4, 1, 0, 1, 1,
  NULL, 'Bring warm layers and socks — the body cools down during rest.', 2),
 (3, 1, 'Beginner Yoga Foundations', 'beginner-yoga',
  'Learn the essentials safely: alignment, breath and simple sequences you can practise at home.',
  '<p>[Placeholder] A clear, encouraging introduction to yoga. We cover foundational postures, how to use props and how to link movement with breath.</p>',
  60, 'starting', 8500, 'individual,couples,small_group', 1, 4, 1, 0, 1, 1,
  NULL, 'No experience or equipment needed.', 3),
 (4, 2, 'Guided Breathwork Session', 'guided-breathwork',
  'A calm, guided breathwork practice to help you slow down and reconnect with your breath.',
  '<p>[Placeholder] Breathwork sessions combine breath awareness with gentle, guided breathing patterns. Practices are always offered at your pace, and you can return to natural breathing at any time.</p><p>Breathwork is a relaxation and self-awareness practice, not a medical treatment.</p>',
  60, 'fixed', 9000, 'individual,couples', 1, 2, 1, 1, 1, 1,
  'Some breathing techniques are not suitable during pregnancy or with certain health conditions. If you are unsure, please consult your healthcare provider before booking and mention it in your message.',
  'Wear loose clothing. Avoid eating a large meal for two hours before. A blanket and eye pillow are provided.', 4),
 (5, 2, 'Group Breathwork', 'group-breathwork',
  'Shared breathwork for friends, families or small groups — in your home or outdoors.',
  '<p>[Placeholder] A guided group practice with breath awareness, gentle breathing patterns and quiet rest.</p>',
  60, 'per_person', 4000, 'small_group,group', 3, 12, 1, 0, 1, 1,
  NULL, 'Each participant should bring a water bottle. Mats are provided for up to 12 people.', 5),
 (6, 3, 'Yoga, Breath & Meditation', 'yoga-breath-meditation',
  'An unhurried session weaving gentle movement, guided breathing and meditation.',
  '<p>[Placeholder] Our most complete session: we begin with breath, move through a gentle flow, and close with a guided meditation and rest.</p>',
  90, 'fixed', 13500, 'individual,couples', 1, 2, 1, 1, 1, 1,
  NULL, 'Wear comfortable layers. Avoid a heavy meal for two hours beforehand.', 6),
 (7, 4, 'Corporate Wellness Session', 'corporate-wellness',
  'On-site or outdoor yoga and breathwork for teams — chair-friendly options available.',
  '<p>[Placeholder] Practical, accessible sessions for workplaces: short breathing practices for busy days, desk-friendly stretches and guided relaxation. Sessions can be adapted for meeting rooms, offices or outdoor spaces.</p>',
  60, 'quote', NULL, 'corporate,group,custom', 5, 40, 1, 0, 1, 1,
  'Tell me about your team size, space and goals in the message and I''ll send a tailored proposal.', NULL, 7),
 (8, 4, 'Free Introductory Call', 'introductory-call',
  'A relaxed 20-minute conversation to talk about what you''re looking for — no commitment.',
  '<p>[Placeholder] Not sure where to start? Book a short call and we''ll talk through your goals and which session might suit you.</p>',
  20, 'free', 0, 'individual,custom', 1, 1, 1, 0, 1, 1,
  NULL, NULL, 8);

-- Delivery formats per service (location_id NULL = any active location of that type)
INSERT INTO service_location_options (service_id, location_type, location_id) VALUES
 (1,'in_home',NULL),(1,'studio',NULL),(1,'outdoor',NULL),
 (2,'in_home',NULL),(2,'studio',NULL),
 (3,'in_home',NULL),(3,'studio',NULL),(3,'outdoor',NULL),
 (4,'in_home',NULL),(4,'studio',NULL),
 (5,'in_home',NULL),(5,'outdoor',NULL),
 (6,'in_home',NULL),(6,'studio',NULL),
 (7,'in_home',NULL),(7,'outdoor',NULL),
 (8,'studio',NULL);

-- ---------------------------------------------------------------------
-- Weekly availability (placeholder hours — edit in Admin → Availability)
-- weekday: 1 = Monday ... 7 = Sunday
-- ---------------------------------------------------------------------
INSERT INTO availability_rules (weekday, start_time, end_time) VALUES
 (1,'09:00:00','12:00:00'),(1,'14:00:00','19:00:00'),
 (2,'09:00:00','12:00:00'),(2,'14:00:00','19:00:00'),
 (3,'09:00:00','12:00:00'),(3,'14:00:00','19:00:00'),
 (4,'09:00:00','12:00:00'),(4,'14:00:00','19:00:00'),
 (5,'09:00:00','15:00:00'),
 (6,'09:00:00','13:00:00');

-- ---------------------------------------------------------------------
-- FAQs
-- ---------------------------------------------------------------------
INSERT INTO faqs (question, answer, topic, show_on_home, sort_order) VALUES
 ('I''ve never done yoga or breathwork. Is that okay?', 'Absolutely. Many clients are complete beginners. Every session is adapted to you, with options for every posture and the freedom to rest whenever you need.', 'Getting started', 1, 1),
 ('What should I wear and bring?', 'Comfortable clothing you can move and breathe in. For in-home and outdoor sessions, mats and props are provided. A water bottle is always a good idea.', 'Getting started', 1, 2),
 ('How does booking work?', 'Choose a service, format and preferred time, then send a request. I review each request personally and email you to confirm — your session is booked once you receive that confirmation.', 'Booking', 1, 3),
 ('How much space do I need for an in-home session?', 'About the length and width of two yoga mats per person, somewhere reasonably quiet. A living room or bedroom usually works well.', 'Locations', 1, 4),
 ('What happens if it rains on an outdoor session?', 'If the forecast looks unsuitable, I''ll contact you before the session to move indoors or reschedule at no charge.', 'Locations', 0, 5),
 ('Can I cancel or reschedule?', 'Yes. Use the "manage booking" link in your emails, or get in touch. Please see the cancellation policy for notice periods.', 'Booking', 1, 6),
 ('Is breathwork safe for everyone?', 'Breathwork is offered gently and at your own pace, but some techniques are not suitable during pregnancy or with certain health conditions. If you have any medical concerns, please speak with a qualified healthcare professional before booking and let me know in your message so the session can be adapted.', 'Wellbeing', 0, 7),
 ('Do you offer sessions for workplaces and groups?', 'Yes — corporate wellness sessions, private group classes and workshops are available. Use the contact form or choose a group service to request a quote.', 'Groups', 0, 8);

-- ---------------------------------------------------------------------
-- Testimonials — PLACEHOLDERS ONLY. Not real client feedback.
-- They display with a visible "placeholder" marker. Delete them and add real,
-- client-approved testimonials before launch.
-- ---------------------------------------------------------------------
INSERT INTO testimonials (display_name, content, category_id, testimonial_date, status, is_published, is_featured, is_placeholder, sort_order) VALUES
 ('Placeholder client A', '[Placeholder testimonial] Replace this with a real testimonial, shared with the client''s written permission.', 1, NULL, 'approved', 1, 1, 1, 1),
 ('Placeholder client B', '[Placeholder testimonial] Real client words about their experience will appear here.', 2, NULL, 'approved', 1, 1, 1, 2),
 ('Placeholder client C', '[Placeholder testimonial] Ask clients whether they would like their first name, initials or a display name used.', 3, NULL, 'approved', 1, 1, 1, 3);

-- ---------------------------------------------------------------------
-- Pages: legal & policy pages (placeholder text — must be reviewed before launch)
-- ---------------------------------------------------------------------
INSERT INTO pages (slug, title, page_type, is_published, show_in_footer, is_placeholder, sort_order, meta_description, content) VALUES
('privacy-policy', 'Privacy Policy', 'legal', 1, 1, 1, 1, 'How personal information is collected, used and protected.',
'<p><strong>[Placeholder] This template must be reviewed and customised by the business owner (ideally with legal advice) before launch.</strong></p>
<h2>Who we are</h2><p>This website is operated by [Business name], an independent yoga and breathwork practice based in [City, Province], Canada. We are responsible for personal information under our control and follow the principles of Canada''s <em>Personal Information Protection and Electronic Documents Act</em> (PIPEDA) and applicable provincial privacy laws.</p>
<h2>What we collect</h2><p>We collect only what we need to provide our services:</p><ul><li><strong>Booking requests:</strong> name, email, phone number, preferred session details and, for in-home sessions, the session address.</li><li><strong>Contact and event forms:</strong> name, email, optional phone number and your message.</li><li><strong>Newsletter (optional):</strong> email address and first name, with your consent.</li><li><strong>Technical data:</strong> a hashed (non-reversible) version of your IP address for spam and abuse prevention, and — only if you accept — analytics cookies.</li></ul><p>We do not ask for detailed health information through this website. Please share only what you are comfortable sharing in free-text messages.</p>
<h2>How we use it</h2><p>To respond to enquiries, schedule and manage sessions, send booking confirmations and reminders, and — only with your separate consent — send occasional newsletters.</p>
<h2>Consent</h2><p>By submitting a form you consent to the collection and use described above. You may withdraw consent at any time by contacting us; this may limit our ability to provide services.</p>
<h2>Sharing</h2><p>We do not sell personal information. We use a small number of service providers (website hosting, email delivery and, if enabled, analytics) who process data on our behalf. Some providers may store data outside Canada, where it may be subject to the laws of that jurisdiction.</p>
<h2>Retention</h2><p>[Placeholder] Booking records are kept for [X] years for business and tax purposes, then deleted. Contact enquiries are deleted after [X] months unless they become a booking.</p>
<h2>Security</h2><p>We use encrypted connections (HTTPS), restricted administrative access, hashed passwords and regular backups to protect your information.</p>
<h2>Your rights</h2><p>You may request access to or correction of your personal information, or ask questions about our practices, by contacting [email]. If you are not satisfied with our response, you may contact the Office of the Privacy Commissioner of Canada.</p>
<h2>Cookies & analytics</h2><p>Essential cookies keep forms secure. Analytics cookies are only set if you accept them in the cookie banner.</p>
<h2>Updates</h2><p>Last updated: [date].</p>'),

('terms-of-service', 'Terms of Service', 'legal', 1, 1, 1, 2, 'Terms for using this website and booking sessions.',
'<p><strong>[Placeholder] Review and customise these terms before launch.</strong></p>
<h2>Using this website</h2><p>Content on this website is provided for general information and is not medical advice.</p>
<h2>Booking requests</h2><p>Submitting a booking request does not guarantee an appointment. A session is confirmed only when you receive a confirmation email.</p>
<h2>Participation</h2><p>You participate in sessions voluntarily and are responsible for working within your own limits, resting when needed, and letting the practitioner know about any injuries or health conditions that may be relevant. See the Wellness Disclaimer.</p>
<h2>Payments</h2><p>[Placeholder] Describe how and when payment is taken (e.g. e-transfer, card in person) and any deposits.</p>
<h2>Liability</h2><p>[Placeholder] Liability wording should be prepared with legal advice for your province.</p>
<h2>Governing law</h2><p>These terms are governed by the laws of [Province] and the federal laws of Canada applicable there.</p>'),

('booking-policy', 'Booking Policy', 'legal', 1, 1, 1, 3, 'How booking requests, confirmations and payments work.',
'<p><strong>[Placeholder] Review and customise this policy.</strong></p>
<h2>Requests and confirmation</h2><p>All online bookings are requests. I review each one personally and confirm by email, usually within one business day. If your preferred time is not available, I may suggest an alternative.</p>
<h2>In-home sessions</h2><p>Please make sure there is a clear, quiet space available, pets are settled elsewhere, and parking or building access instructions are included in your message.</p>
<h2>Outdoor sessions</h2><p>Outdoor sessions depend on the weather. If conditions are unsuitable, I will contact you to move indoors or reschedule at no charge.</p>
<h2>Arrival</h2><p>Please arrive (or be ready) five minutes before your session. Late starts may need to finish at the scheduled time.</p>
<h2>Payment</h2><p>[Placeholder] Payment terms.</p>'),

('cancellation-policy', 'Cancellation Policy', 'legal', 1, 1, 1, 4, 'Notice periods for cancelling or rescheduling.',
'<p><strong>[Placeholder] Review and customise this policy.</strong></p>
<p>Life happens — if you need to cancel or reschedule, please give at least <strong>24 hours'' notice</strong> using the link in your booking emails or by contacting me directly.</p>
<ul><li>More than 24 hours'' notice: no charge.</li><li>Less than 24 hours'' notice: [Placeholder — e.g. 50% of the session fee].</li><li>No-show: [Placeholder — e.g. full session fee].</li></ul>
<p>If I need to cancel (for illness or weather, for example), you will be offered a new time or a full refund of anything paid.</p>'),

('wellness-disclaimer', 'Wellness Disclaimer', 'legal', 1, 1, 1, 5, 'Yoga and breathwork are wellness practices, not medical treatment.',
'<p><strong>[Placeholder] Review this disclaimer with a qualified advisor.</strong></p>
<p>Yoga, breathwork and meditation sessions offered through this website are <strong>wellness practices</strong>. They are not a substitute for professional medical advice, diagnosis or treatment, and no claim is made that they cure, treat or prevent any disease or condition.</p>
<p>The practitioner is not a medical professional and does not provide medical, psychological or physiotherapy services.</p>
<p>If you have a medical condition, injury or mental-health concern, are pregnant or postpartum, or have any doubt about whether an activity is suitable for you, please consult a qualified healthcare professional before participating.</p>
<p>Certain breathing techniques can cause light-headedness or tingling. Always practise within your comfort, return to natural breathing whenever you wish, and tell the practitioner straight away if you feel unwell.</p>
<p>By booking a session you acknowledge that you participate voluntarily and are responsible for working within your own limits.</p>');

-- ---------------------------------------------------------------------
-- Per-page SEO (override titles/descriptions in Admin → SEO)
-- ---------------------------------------------------------------------
INSERT INTO seo_settings (route_key, label, seo_title, meta_description) VALUES
 ('home', 'Homepage', NULL, NULL),
 ('about', 'About', 'About', 'Meet your yoga and breathwork practitioner — background, training and approach.'),
 ('services', 'Services', 'Yoga & Breathwork Services', 'Private yoga, breathwork, combined sessions, group classes and corporate wellness.'),
 ('locations', 'Session locations', 'Session Locations — In-home, Studio & Outdoor', 'Practise at home, in a calm studio, or outdoors.'),
 ('book', 'Book a session', 'Book a Session', 'Request a private or small-group yoga or breathwork session.'),
 ('events', 'Workshops & events', 'Workshops & Events', 'Upcoming group classes, breathwork workshops and community events.'),
 ('journal', 'Journal', 'Journal', 'Notes on breath, movement and everyday practice.'),
 ('faq', 'FAQ', 'Frequently Asked Questions', 'Answers to common questions about sessions, booking and locations.'),
 ('testimonials', 'Testimonials', 'Testimonials', 'What clients say about their sessions.'),
 ('contact', 'Contact', 'Contact', 'Get in touch about private sessions, groups, workshops or corporate wellness.');

-- ---------------------------------------------------------------------
-- Journal
-- ---------------------------------------------------------------------
INSERT INTO blog_categories (id, name, slug) VALUES (1, 'Breath', 'breath'), (2, 'Practice', 'practice');
INSERT INTO blog_posts (category_id, title, slug, excerpt, content, author_name, status, published_at) VALUES
 (1, '[Placeholder] A three-minute breathing practice for busy days', 'three-minute-breathing-practice',
  'A simple practice you can do at your desk, on the bus, or before bed.',
  '<p>[Placeholder] This is an example journal post. Replace it with your own writing, or delete it.</p><h2>How to practise</h2><ol><li>Sit comfortably and let your shoulders soften.</li><li>Breathe in gently through the nose for a count of four.</li><li>Breathe out slowly for a count of six.</li><li>Repeat for three minutes, returning to natural breathing whenever you like.</li></ol><p>Practise within your comfort. If you feel light-headed, return to natural breathing.</p>',
  NULL, 'published', NOW());

-- ---------------------------------------------------------------------
-- Email templates. Placeholders: {{client_first_name}} {{client_name}} {{reference}} {{service_name}}
-- {{date}} {{time}} {{duration}} {{location}} {{proposed_time}} {{message}} {{preparation}}
-- {{manage_url}} {{business_name}} {{practitioner_name}} {{contact_email}} {{contact_phone}}
-- {{event_title}} {{registration_status}} {{cancellation_info}} {{booking_details}} (details table)
-- ---------------------------------------------------------------------
INSERT INTO email_templates (template_key, name, recipient, subject, body, cta_label) VALUES
('booking_received', 'Booking request received', 'client', 'We received your request — {{reference}}',
'Hi {{client_first_name}},

Thank you for your booking request. Here are the details you sent:

{{booking_details}}

Please note: this is a request, not yet a confirmed appointment. I''ll review it and email you to confirm, usually within one business day.

Warmly,
{{practitioner_name}}', 'View or manage your request'),

('booking_confirmed', 'Booking confirmed', 'client', 'Your session is confirmed — {{date}}',
'Hi {{client_first_name}},

Wonderful — your session is confirmed.

{{booking_details}}

How to prepare: {{preparation}}

{{message}}

If you need to cancel or reschedule, please use the link below or reply to this email.

See you soon,
{{practitioner_name}}', 'Manage your booking'),

('booking_declined', 'Booking declined', 'client', 'About your booking request {{reference}}',
'Hi {{client_first_name}},

Thank you for your request for {{service_name}} on {{date}} at {{time}}. Unfortunately I''m not able to accept it.

{{message}}

You''re very welcome to send a new request for another time, or reply to this email and we can find something that works.

Warmly,
{{practitioner_name}}', NULL),

('booking_reschedule_proposed', 'New time proposed', 'client', 'A new time for your session — {{reference}}',
'Hi {{client_first_name}},

Thank you for your request for {{service_name}}. Would {{proposed_time}} work for you instead?

{{message}}

Use the button below to accept the new time, or reply to this email to suggest another.

Warmly,
{{practitioner_name}}', 'Accept or respond'),

('booking_rescheduled', 'Booking rescheduled', 'client', 'Your session has been rescheduled — {{date}}',
'Hi {{client_first_name}},

Your session has been moved. Here are the updated details:

{{booking_details}}

{{message}}

See you then,
{{practitioner_name}}', 'Manage your booking'),

('booking_cancelled', 'Booking cancelled', 'client', 'Your booking {{reference}} has been cancelled',
'Hi {{client_first_name}},

This email confirms that your booking for {{service_name}} on {{date}} at {{time}} has been cancelled.

{{message}}

You''re welcome to book again anytime.

Warmly,
{{practitioner_name}}', NULL),

('booking_reminder', 'Appointment reminder', 'client', 'Reminder: your session on {{date}}',
'Hi {{client_first_name}},

A gentle reminder about your upcoming session:

{{booking_details}}

How to prepare: {{preparation}}

Looking forward to it,
{{practitioner_name}}', 'Manage your booking'),

('booking_info_requested', 'More information requested', 'client', 'A quick question about your booking {{reference}}',
'Hi {{client_first_name}},

Thank you for your request for {{service_name}} on {{date}} at {{time}}. Before I confirm, could you help with the following?

{{message}}

Just reply to this email. Thank you!

{{practitioner_name}}', NULL),

('event_registration_received', 'Event registration received', 'client', 'You''re registered: {{event_title}}',
'Hi {{client_first_name}},

Thank you for registering — your place is reserved.

{{booking_details}}

{{cancellation_info}}

See you there,
{{practitioner_name}}', NULL),

('event_waitlisted', 'Event waiting list', 'client', 'You''re on the waiting list: {{event_title}}',
'Hi {{client_first_name}},

This event is currently full, so you''ve been added to the waiting list. I''ll email you if a place becomes available.

{{booking_details}}

Warmly,
{{practitioner_name}}', NULL),

('inquiry_reply', 'Reply to a contact inquiry', 'client', 'Re: {{subject}}',
'Hi {{client_first_name}},

{{message}}

Warmly,
{{practitioner_name}}', NULL),

('admin_new_booking', 'Admin: new booking request', 'admin', 'New booking request {{reference}} — {{service_name}}, {{date}}',
'A new booking request is waiting for your review.

{{booking_details}}', 'Review the request'),

('admin_new_inquiry', 'Admin: new contact inquiry', 'admin', 'New inquiry: {{subject}}',
'You have a new message from {{client_name}} ({{client_email}}).

Type: {{inquiry_type}}

{{message}}', 'Open the inquiry'),

('admin_booking_cancelled', 'Admin: client cancelled', 'admin', 'Cancelled by client: {{reference}} — {{date}}',
'{{client_name}} cancelled their booking.

Reason given: {{message}}

{{booking_details}}', 'Open the booking'),

('admin_reschedule_requested', 'Admin: reschedule request / response', 'admin', 'Reschedule: {{reference}} — {{client_name}}',
'{{client_name}} has responded about rescheduling.

{{message}}

{{booking_details}}', 'Open the booking'),

('admin_event_registration', 'Admin: event registration', 'admin', 'New registration: {{event_title}} ({{registration_status}})',
'{{client_name}} ({{client_email}}) registered for {{event_title}}.

{{booking_details}}', 'View registrations');

-- ---------------------------------------------------------------------
-- A placeholder workshop three weeks out (draft — publish it from the admin to show it)
-- ---------------------------------------------------------------------
INSERT INTO events (title, slug, event_type, summary, description, starts_at, ends_at, location_id, pricing_type, price_cents, capacity, registration_open, waitlist_enabled, status, is_featured, cancellation_info) VALUES
('[Placeholder] Breath & Stillness Workshop', 'breath-and-stillness-workshop', 'workshop',
 'A two-hour introduction to breath awareness, gentle movement and guided rest.',
 '<p>[Placeholder] Describe the workshop: who it''s for, what you''ll explore, and what to bring.</p>',
 TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 21 DAY), '13:00:00'), TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 21 DAY), '15:00:00'),
 1, 'per_person', 4500, 16, 1, 1, 'draft', 1,
 'Full refund with 48 hours'' notice. Places can be transferred to a friend anytime.');
