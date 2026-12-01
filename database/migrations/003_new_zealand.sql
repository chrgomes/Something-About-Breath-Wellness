-- =====================================================================
-- 003 — New Zealand localisation of default placeholder content
-- Only rows still marked as placeholders are changed, so anything the owner has
-- already edited in the admin is left alone.
-- =====================================================================

SET NAMES utf8mb4;

-- Placeholder locations → Auckland
UPDATE locations SET address_line = '123 Example Street, Ponsonby', city = 'Auckland', region = 'Auckland', postal_code = '1011',
       directions = 'Replace with directions — nearest bus stop or train station, entrance, door code or buzzer.',
       parking = 'Replace with parking details (street parking, nearby car parks, time limits).'
 WHERE slug = 'partner-studio' AND name LIKE '[Placeholder]%';

UPDATE locations SET name = '[Placeholder] Waterfront Reserve', city = 'Auckland', region = 'Auckland',
       description = 'A peaceful stretch of grass beneath pōhutukawa trees, a short walk from the water. Replace with a real outdoor location.',
       parking = 'Car park at the reserve entrance.',
       amenities = 'Mats provided. Public toilets at the reserve.',
       weather_notes = 'Outdoor sessions run roughly November to April, weather permitting.'
 WHERE slug = 'riverside-park' AND name LIKE '[Placeholder]%';

-- Privacy policy → New Zealand Privacy Act 2020
UPDATE pages SET meta_description = 'How personal information is collected, used and protected under the New Zealand Privacy Act 2020.', content =
'<p><strong>[Placeholder] This template must be reviewed and customised by the business owner (ideally with legal advice) before launch.</strong></p>
<h2>Who we are</h2><p>This website is operated by Something About Breath, an independent breathwork and yoga practice based in [City], New Zealand. We are responsible for the personal information we hold and follow the information privacy principles of the <em>Privacy Act 2020</em>.</p>
<h2>What we collect</h2><p>We collect only what we need to provide our services:</p><ul><li><strong>Booking requests:</strong> name, email, phone number, preferred session details and, for in-home sessions, the session address.</li><li><strong>Contact and event forms:</strong> name, email, optional phone number and your message.</li><li><strong>Newsletter (optional):</strong> email address and first name, with your consent.</li><li><strong>Technical data:</strong> a hashed (non-reversible) version of your IP address for spam and abuse prevention, and — only if you accept — analytics cookies.</li></ul><p>We do not ask for detailed health information through this website. Please share only what you are comfortable sharing in free-text messages.</p>
<h2>How we use it</h2><p>To respond to enquiries, schedule and manage sessions, send booking confirmations and reminders, and — only with your separate consent — send occasional newsletters. We will not use your information for an unrelated purpose without your permission.</p>
<h2>Sharing and storage overseas</h2><p>We do not sell personal information. We use a small number of service providers (website hosting, email delivery and, if enabled, analytics) who process data on our behalf. Some of these providers store data outside New Zealand. Where that happens we take reasonable steps to ensure your information is protected to a standard comparable to the Privacy Act 2020.</p>
<h2>Retention</h2><p>[Placeholder] Booking records are kept for [X] years for business and tax purposes (Inland Revenue generally requires business records to be kept for seven years), then deleted. Contact enquiries are deleted after [X] months unless they become a booking.</p>
<h2>Security</h2><p>We use encrypted connections (HTTPS), restricted administrative access, hashed passwords and regular backups to protect your information. If a privacy breach causes, or is likely to cause, serious harm, we will notify you and the Office of the Privacy Commissioner as the Act requires.</p>
<h2>Your rights</h2><p>You can ask to see the personal information we hold about you and ask us to correct it. Contact us at [email]. If you are not satisfied with our response, you can contact the Office of the Privacy Commissioner at privacy.org.nz.</p>
<h2>Cookies &amp; analytics</h2><p>Essential cookies keep forms secure. Analytics cookies are only set if you accept them in the cookie banner.</p>
<h2>Updates</h2><p>Last updated: [date].</p>'
 WHERE slug = 'privacy-policy' AND is_placeholder = 1;

-- Terms of service → New Zealand law and consumer protections
UPDATE pages SET content =
'<p><strong>[Placeholder] Review and customise these terms before launch.</strong></p>
<h2>Using this website</h2><p>Content on this website is provided for general information and is not medical advice.</p>
<h2>Booking requests</h2><p>Submitting a booking request does not guarantee an appointment. A session is confirmed only when you receive a confirmation email.</p>
<h2>Participation</h2><p>You participate in sessions voluntarily and are responsible for working within your own limits, resting when needed, and letting the practitioner know about any injuries or health conditions that may be relevant. See the Wellness Disclaimer.</p>
<h2>Prices and payment</h2><p>Prices are in New Zealand dollars (NZD). [Placeholder] State whether prices include GST, and how and when payment is taken (for example bank transfer or card in person) and any deposits.</p>
<h2>Your consumer rights</h2><p>Nothing in these terms limits any rights you have under the Consumer Guarantees Act 1993 or the Fair Trading Act 1986.</p>
<h2>Liability</h2><p>[Placeholder] Liability wording should be prepared with legal advice.</p>
<h2>Governing law</h2><p>These terms are governed by the laws of New Zealand, and the New Zealand courts have jurisdiction.</p>'
 WHERE slug = 'terms-of-service' AND is_placeholder = 1;

-- Booking policy: mention the local weather and prices in NZD
UPDATE pages SET content = REPLACE(content, '<h2>Payment</h2><p>[Placeholder] Payment terms.</p>', '<h2>Payment</h2><p>Prices are in New Zealand dollars. [Placeholder] Payment terms, and whether prices include GST.</p>')
 WHERE slug = 'booking-policy' AND is_placeholder = 1;
