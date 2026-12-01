# Architecture & implementation plan

## 1. Implementation plan (phases)

| Phase | Scope | Status |
|---|---|---|
| 1 Foundation | Directory structure, config, bootstrap/autoloader, router, middleware, sessions, CSRF, validation, error handling, logging, schema & migrations, layout + design system | Done |
| 2 Public website | Home, About, Services, Service detail, Locations, Location detail, FAQ, Testimonials, Contact, Journal, policy pages, SEO (meta, OG, sitemap, robots, JSON-LD) | Done |
| 3 Administration | Login, password reset, roles, dashboard, generic CRUD (services, categories, locations, events, testimonials, FAQs, posts, pages, SEO), website content, media library, inquiries | Done |
| 4 Booking system | Wizard + JSON API, availability engine, conflict prevention, status workflow, calendar, reschedule/cancel, client manage link, booking emails | Done |
| 5 Clients & events | Client profiles/notes/history/export, events, registrations, capacity, waiting list | Done |
| 6 Email & automation | SMTP, templates, notification log, reminders & housekeeping cron | Done |
| 7 Launch | Tests, deployment docs, checklists | Done — owner content & hosting remain |
| 8 Payments | Stripe Checkout + PayPal Orders v2 (hosted pages), deposits, manual payments, refunds, signed webhooks, admin Payments page | Done — needs live keys |
| Future | Consent-based wellness intake form, calendar sync (ICS), 2FA for admins | Not started |

## 2. Directory structure

```
wellness/
├── app/
│   ├── bootstrap.php            autoloader, config, error handling
│   ├── Core/                    Router, Request, Controller, View, Database (PDO), Session, Csrf, Auth,
│   │                            Validator, HtmlSanitizer, RateLimiter, Paginator, Logger, ErrorHandler
│   ├── Controllers/             public controllers
│   │   └── Admin/               admin controllers (ResourceController = generic CRUD)
│   ├── Services/                business logic: AvailabilityService, BookingService, EventService, Notifier,
│   │                            Mailer (SMTP), UploadService, Seo, Settings(+Schema), Resources, Migrator,
│   │                            Payments/ (PaymentService, StripeGateway, PayPalGateway, HttpClient)
│   ├── Helpers/                 functions.php (escaping, formatting, URLs), Icons (inline SVG)
│   └── Views/                   layouts/, partials/, public/, admin/, emails/, errors/
├── config/                      config.example.php → config.php (secrets; git-ignored)
├── database/
│   ├── migrations/              001_initial_schema.sql, 002_default_content.sql (source of truth)
│   ├── install.sql              generated: all migrations in one file for phpMyAdmin
│   └── optional/payments.sql    future payments module
├── routes/web.php               every URL in one place
├── public/                      ← the ONLY web-accessible folder (index.php, .htaccess, assets/, uploads/)
├── storage/                     logs/, cache/, sessions/ (private)
├── cli/                         migrate, create-admin, cron, build-install-sql, dev-router
├── tests/run.php                test suite
└── docs/
```

Every private folder also contains an `.htaccess` with `Require all denied` as a second layer of protection.

## 3. Request lifecycle

`public/index.php` → `app/bootstrap.php` (autoload, config, error handlers) → HTTPS redirect + security headers
→ session start → `routes/web.php` → `Router::dispatch` (CSRF check on every POST, then middleware:
`auth`, `role:editor|admin|owner`, `guest`) → controller → `View::render(template, data, layout)`.

## 4. Database (ERD)

```mermaid
erDiagram
    admin_users ||--o{ password_reset_tokens : has
    admin_users ||--o{ booking_notes : writes
    admin_users ||--o{ client_notes : writes
    service_categories ||--o{ services : groups
    services ||--o{ service_location_options : "bookable at"
    locations ||--o{ service_location_options : offers
    clients ||--o{ bookings : makes
    services ||--o{ bookings : "booked as"
    locations ||--o{ bookings : "held at"
    bookings ||--o{ booking_notes : has
    bookings ||--o{ booking_status_history : logs
    clients ||--o{ client_notes : has
    locations ||--o{ availability_rules : "studio hours"
    locations ||--o{ availability_exceptions : "per-location"
    events ||--o{ event_registrations : has
    clients ||--o{ event_registrations : makes
    locations ||--o{ events : hosts
    media ||--o{ services : image
    media ||--o{ events : image
    media ||--o{ blog_posts : image
    blog_categories ||--o{ blog_posts : groups
    service_categories ||--o{ testimonials : about
    services ||--o{ testimonials : about
```

Payments: `payments` (one row per checkout attempt or manual payment; belongs to a booking or an event registration), `refunds`, `payment_transactions` (processed webhook events, for idempotency). `bookings.amount_due_cents` overrides the estimate; `bookings.payment_status` and `event_registrations.payment_status` are always recomputed from `payments`.

Standalone tables: `settings` (key/value grouped: business, home, about, locations, booking, policies,
notifications, seo), `seo_settings` (per fixed page), `pages`, `faqs`, `contact_inquiries`,
`newsletter_subscribers`, `email_templates`, `notification_logs`, `rate_limits`, `schema_migrations`.

Design notes
- **Settings** use one `settings` table with a `setting_group` column rather than four separate settings
  tables; defaults live in `SettingsSchema` so a fresh install works without seed rows.
- **Availability** uses `availability_rules` (weekly) and `availability_exceptions` (dated; covers days off,
  vacations, holidays, blocked times and extra hours) — the "blocked_dates/blocked_times" concepts.
- **Bookings snapshot** the service name, pricing type and price so history stays accurate when services change.
- **Money** is stored in integer cents. **Times** are stored in the business time zone (`app.timezone`).
- **No health data** is stored. Messages are free text; forms advise not to send medical details.

## 5. Booking workflow & business rules

```
pending ──confirm──▶ confirmed ──complete──▶ completed
   │                   │  ▲
   │ decline           │  │ reschedule (practitioner sets new time) / client accepts proposed time
   ▼                   ▼  │
declined     reschedule_requested   (client asked to move it, or practitioner proposed a new time)
pending / confirmed / reschedule_requested ──cancel──▶ cancelled   (by practitioner or client)
```

- Clients **request**; the practitioner always confirms. Submission shows a reference and clearly says it is not
  yet confirmed.
- **Offered start times** = working windows (weekly rules, or the studio's own rules if it has any) + extra hours
  − unavailable exceptions; session must fit fully; respects minimum notice and maximum days ahead; aligned to the
  start-time interval.
- **Busy time** = confirmed + reschedule-requested bookings, published events, and pending requests if
  *"Pending requests hold their time slot"* is on. Each is padded by the session buffer, or the larger travel
  buffer when either session is in-home.
- **Daily maximum** counts the same bookings.
- **Conflict prevention:** creation is serialised with a MySQL named lock and re-checks the slot; confirming,
  rescheduling and accepting a proposal re-check against firm commitments and refuse overlaps (buffers included).
- **Participants:** individual = 1, couples = 2, other types within the service's min/max. Per-person pricing
  multiplies; in-home adds the travel fee; quotes show "to be confirmed".
- **In-home:** address required; 4-digit NZ postcode; optional postcode prefix allow-list; optional minimum session length.
- **Client self-service** through a private link (HMAC token; only its hash is stored): cancel until the
  configured cut-off, request a reschedule, accept a proposed time.
- **Events** are separate from private bookings: capacity checked under a row lock, optional waiting list,
  duplicate registration prevented, moving someone off the waitlist emails them.

## 6. Design system

- **Brand:** "Something About Breath — Vulnerability & power through conscious connected breathwork".
  Logo files in `public/assets/images/brand/` were generated from the owner's logo: `logo.png` / `logo-light.png`
  (full circular logo, transparent, for light/dark backgrounds), `wordmark.png` / `wordmark-light.png` (compact
  header lockup without the circle and curved tagline, which are illegible at header size), favicons and
  `og-default.jpg` (social sharing fallback). An uploaded "Replacement header logo" in Settings overrides the wordmark.
- **Palette:** taken from the logo — ink `#1c191c` (text, primary buttons), logo magenta `#f10bf4` (decoration,
  accents on dark backgrounds, 5.1:1 on ink), accent magenta `#b0109f` (eyebrows, links, icons on light — 5.8:1 on
  ivory; white text on it 6.1:1), deep `#8f1180` (hover), blush tints `#fdf6fb` `#fbecf7` `#f6d9ef` `#eaa9dc`, warm
  neutrals ivory `#fbf8f2`, cream `#f6f0e8`, sand `#ece3d6`, muted text `#5f565c` (6.7:1). The vivid pink is used
  sparingly so the site stays calm.
- **New Zealand landscape accents** (secondary to the logo colours): pounamu green `#2f6b57` (deep `#1d4a3c`, tint
  `#eaf3ee`), harbour blue `#1f5a78` (tint `#e9f1f6`), kōwhai gold `#e3a917` (decoration only; `#8a6200` for text,
  tint `#fcf4dc`), pōhutukawa red `#b42531` (tint `#fbecec`). Used for feature icons, location tiles (in-home kōwhai,
  studio harbour, outdoor pounamu), the "How sessions work" band, the workshops band, glows in the hero and CTA,
  placeholder art, admin calendar chips, and a four-colour landscape stripe on the footer and admin sidebar.
  Buttons, links and labels stay ink/magenta.
- **Type:** no web fonts (no Google Fonts or other font downloads). Headings use a built-in classical serif stack (Iowan Old Style on Apple devices, Palatino on Windows, P052/URW Palladio on Linux, Georgia as fallback); body text uses each device's system font. Lining numerals; fluid sizes with `clamp()`.
- **Shape & depth:** radii 10/18/28px, soft layered shadows, generous section spacing (`--space-section`).
- **Components:** pill buttons, eyebrow labels, service/location/event cards, feature tiles, numbered steps,
  framed images, testimonials, accordion FAQ, CTA band, choice cards, calendar, slot grid, notice cards.
- **Imagery:** media library images with responsive `srcset`; until photos are uploaded, tasteful CSS
  placeholders (labelled "Image placeholder") keep the layout intact.
- **Motion:** subtle reveal on scroll and hero zoom; all disabled under `prefers-reduced-motion`.

## 7. Security model

| Threat | Control |
|---|---|
| SQL injection | PDO prepared statements everywhere; identifiers only from code |
| XSS | `e()` on all output; rich text through an allow-list sanitiser (DOMDocument); CSP without inline scripts |
| CSRF | Per-session token required on every POST (forms and `X-CSRF-Token` for fetch) |
| Session attacks | Strict mode, HttpOnly, SameSite=Lax, Secure on HTTPS, ID regeneration on login/logout, idle timeout, sessions stored in `storage/sessions`, sign-out on password change or deactivation |
| Brute force | Per email+IP and per-IP login limits; rate limits on booking, contact, newsletter, events, manage links, password reset |
| Account enumeration | Identical login and reset responses; constant-time password check |
| Privilege escalation | Role middleware per route + per resource; at least one active owner enforced |
| Uploads | Size limit, finfo MIME + getimagesize, GD re-encode (strips EXIF/GPS and payloads), random names, no script execution in `uploads/` |
| Secrets | `config/config.php` outside web root; SMTP password never in DB; `.htaccess` denies config/storage |
| Error leakage | Generic error pages; details only with `app.debug`; logs in `storage/logs` |
| CSV injection | Exports neutralise leading `= + - @` |
| Spam | Honeypot fields, minimum time-on-form, rate limiting |
| Payments | Hosted checkouts (no card data on this server), server-side amounts, signed return links, webhook signature verification + event idempotency, keys only in config, CSP form-action limited to Stripe/PayPal |

## 8. Privacy (New Zealand)

The business operates in New Zealand: prices in NZD, time zone `Pacific/Auckland` (daylight saving handled
automatically), 4-digit NZ postcodes, NZ date style ("Monday 7 December 2026"), `en-NZ` language tags.
Following the Privacy Act 2020 information privacy principles: collect only what is needed (booking/contact details,
optional address for in-home sessions), explicit consent checkboxes (policies, contact, newsletter), analytics only
after opt-in, hashed IPs only, CSV exports exclude private notes. Newsletter exports include unsubscribe links, as the
Unsolicited Electronic Messages Act 2007 requires. A future intake form for wellness information should be a separate,
consent-based module with restricted access and a retention policy.
