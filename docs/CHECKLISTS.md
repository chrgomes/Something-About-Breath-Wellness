# Checklists

## A. Business information still needed (owner)

Everything below is currently placeholder content and is editable in the admin — nothing needs code changes.

- [x] Business name, tagline and logo (Something About Breath — supplied)
- [ ] Practitioner name, contact email/phone, city, service areas, social links — *Settings → Business details*
- [ ] Homepage headlines and text, hero and portrait photos — *Website content → Homepage*
- [ ] Biography, background, philosophy, approach — *Website content → About page*
- [ ] **Verified** yoga/breathwork training and certifications (leave empty until verified) — *About page*
- [ ] Real services: names, descriptions, durations, prices, session types, capacities, images, where bookable; untick "placeholder" — *Services*
- [ ] Studio and outdoor locations (address, directions, parking, accessibility, photos) — *Locations*
- [ ] In-home service area, postcode prefixes, travel fee, outdoor weather policy — *Website content → Session locations*
- [ ] Weekly hours, holidays, vacations and NZ public holidays (incl. Waitangi Day, ANZAC Day, Matariki, regional anniversary day) — *Availability*; booking rules (notice, buffers, daily max) — *Settings → Booking rules*
- [ ] Privacy policy (Privacy Act 2020), terms (Consumer Guarantees Act / Fair Trading Act), booking & cancellation policies, wellness disclaimer **reviewed (ideally by a NZ lawyer)**; confirm whether prices include GST; untick "placeholder" — *Pages & policies*
- [ ] Delete placeholder testimonials; add real ones only with written client permission — *Testimonials*
- [ ] FAQs, first journal post, workshops — *FAQs, Journal, Workshops & events*
- [ ] Photos: natural-light images of practice, spaces, outdoors (≥1600px wide for hero), with alt text — *Media library*
- [ ] SMTP account and DNS (SPF/DKIM/DMARC), domain, hosting credentials
- [ ] Stripe account (NZ) and PayPal Business account; decide deposit %, whether prices include GST, bank transfer details — see docs/PAYMENTS.md
- [ ] Optional: GA4 ID, Search Console code, price range — *Settings → SEO & analytics*

## B. Testing checklist

Automated: `php tests/run.php` (validation, sanitiser, SQL splitter, rate limiting, availability rules, buffers,
events blocking time, double-booking prevention, confirm conflicts, in-home rules, pricing, manage-link tokens,
propose/accept, client cancellation cut-off, invalid transitions, reminders, event capacity/waitlist).

Manual (repeat on desktop Chrome/Safari/Firefox, iPhone Safari, Android Chrome, a tablet):

**Frontend**
- [ ] Navigation, mobile menu (open/close, focus), footer links, all pages load, no broken images
- [ ] Forms show inline errors and keep input; success messages show
- [ ] Keyboard only: skip link, visible focus, accordion, booking wizard, calendar days, time slots
- [ ] Screen reader spot-check (VoiceOver/NVDA): headings order, form labels, live announcements in the wizard
- [ ] Zoom to 200%: no horizontal scrolling; reduced-motion setting disables animations

**Booking**
- [ ] Successful request for each format (in-home, studio, outdoor) and session type
- [ ] Missing/invalid fields; address required for in-home; non-NZ postcode and postcode-prefix rejection
- [ ] Two browsers requesting the same time: second is refused (pending holds) or cannot be confirmed (not holding)
- [ ] Days off / vacation / blocked hours hide times; extra hours add times; notice and window respected
- [ ] Travel buffer around in-home bookings; published event blocks its time
- [ ] Confirm, decline, propose (client accepts via link), reschedule, request info, cancel, complete — emails arrive with correct details
- [ ] Client cancels via link (inside/outside cut-off); requests reschedule
- [ ] Group capacity min/max; per-person price; event full → waiting list; promoting from waitlist emails client
- [ ] Reminder arrives after cron runs

**Payments** (test keys first)
- [ ] Stripe test card 4242 4242 4242 4242: booking shows Paid, receipt + admin emails arrive, webhook delivery is 200 in Stripe
- [ ] PayPal sandbox payment: same checks
- [ ] Deposit: first payment is the deposit, balance payable afterwards
- [ ] Cancel on the Stripe/PayPal page returns to the booking with "not charged"
- [ ] Partial and full refund from Admin → Payments; refund appears in Stripe/PayPal
- [ ] Record a bank transfer; workshop place payment; quote booking needs an amount before it can be paid

**Admin**
- [ ] Login, logout, idle timeout, forgot/reset password, lockout after repeated failures
- [ ] Editor cannot open bookings/clients/settings (403); admin cannot open settings/users
- [ ] CRUD for every section; search, filters, sorting, pagination; validation messages; delete confirmations
- [ ] Image upload (valid, too large, non-image), alt text, image picker in forms
- [ ] CSV exports open correctly in Excel (accents)

**Security**
- [ ] POST without CSRF token → 419; tampered booking manage token → 404
- [ ] `<script>` in contact/booking fields shows as text in admin
- [ ] `/config/config.php`, `/storage/`, `/app/` not reachable; uploads folder won't execute `.php`
- [ ] HTTPS enforced; cookies Secure/HttpOnly (browser devtools)

## C. Production launch checklist

- [ ] Section A complete; no "[Placeholder]" badges anywhere (dashboard "Before launch" card is empty)
- [ ] `config.php`: `env=production`, `debug=false`, correct `url`, `force_https=true`, strong unique `secret`, `setup_key` blank
- [ ] SMTP working (test email), SPF/DKIM/DMARC set
- [ ] Payments switched to LIVE keys and live webhooks (Settings → Payments shows mode live); one small real payment + refund
- [ ] Cron job created and verified (check `storage/logs/app-*.log` for "cron:")
- [ ] SEO: *Hide site from search engines* **off**; titles/descriptions reviewed; sitemap submitted to Search Console; Google Business Profile links to the site
- [ ] Analytics only after consent (banner appears when GA4 ID is set)
- [ ] Backups scheduled and one restore tested
- [ ] Remove test bookings/clients/inquiries created during testing
- [ ] Admin accounts: only real people, strong passwords, roles correct
- [ ] Run Lighthouse (Performance, Accessibility, SEO ≥ 90 target) on Home, Services, Book
- [ ] Final walkthrough of Section B booking tests on the live domain
