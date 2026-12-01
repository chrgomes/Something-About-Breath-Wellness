# Something About Breath — Website and Booking Platform

*Vulnerability & power through conscious connected breathwork.*

A professional marketing website, request-to-book system and admin dashboard for an independent New Zealand yoga and
breathwork practitioner offering in-home, studio and outdoor sessions, groups, workshops and corporate wellness.

**Stack:** PHP 8.1+ (8.2+ recommended) · MySQL 5.7+/8 or MariaDB 10.4+ · PDO · Bootstrap 5 (vendored) · vanilla JS.
No Composer, Node or Docker needed in production — built for GoDaddy shared hosting (cPanel, Apache).

> The brand (name, tagline, logo, colours) is in place. Everything else business-specific (services, prices, hours, locations, credentials, testimonials, policies)
> is **placeholder content**, clearly marked, and editable in the admin dashboard. No credentials,
> testimonials or prices in this project are real.

## What's included

| Area | Highlights |
|---|---|
| Public site | Home (hero, philosophy, featured services, experience, how it works, locations, about preview, testimonials, events, FAQ, CTA, newsletter), About, Services + service pages, Locations (+ studio/outdoor pages), Workshops & events with registration, Journal, FAQ, Testimonials, Contact, policy pages |
| Booking | 6-step mobile-first wizard (service → session type → location → date/time → details → review), live availability, booking reference, private "manage my booking" link (cancel / request reschedule / accept proposed time) |
| Availability engine | Weekly hours, per-studio hours, days off / vacations / holidays / blocked times, extra hours, minimum notice, booking window, session buffer, travel buffer around in-home sessions, daily maximum, events block time, pending-holds-slot option, conflict prevention on confirm |
| Admin | Dashboard, calendar, bookings (filter/search/export, confirm/decline/propose/reschedule/request info/cancel/complete, notes, history, email log), clients (profiles, history, notes, export), services, categories, availability, locations, events + registrations/waitlist, website content, pages & policies, testimonials (approval), FAQs, journal, media library, SEO, inquiries (reply by email), newsletter, email templates (+ test send), notification log, reports, admin users with roles |
| Payments | Stripe Checkout (main) and PayPal (second option) for confirmed bookings and workshop places, optional deposits, custom amounts, cash/bank-transfer recording, refunds, signed webhooks — see [docs/PAYMENTS.md](docs/PAYMENTS.md) |
| Email | Dependency-free SMTP client (SSL/STARTTLS), branded HTML + plain-text emails, 16 editable templates, reminders via cron, everything logged |
| SEO | Clean URLs, per-page titles/descriptions/canonical/robots, Open Graph, sitemap.xml, robots.txt, JSON-LD (ProfessionalService, Service, Event, FAQPage, BlogPosting, BreadcrumbList) built only from data the owner entered |
| Security | Prepared statements, password_hash, CSRF on every POST, session hardening + idle timeout, login rate limiting, role-based access, allow-list HTML sanitiser, output escaping, re-encoded image uploads, CSP & security headers, no secrets in DB or code, private folders outside the web root |

## Quick start (local development)

```bash
cd wellness
cp config/config.example.php config/config.php     # set db credentials; driver 'log' for email, debug true
mysql -e "CREATE DATABASE wellness CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php cli/migrate.php                                 # schema + default content
php cli/create-admin.php you@example.com "Your Name" owner
php -S localhost:8080 -t public cli/dev-router.php  # http://localhost:8080 and /admin
```

Emails in development are written to `storage/logs/mail.log`.

## Tests

```bash
php tests/run.php     # 39 tests against a separate "<db>_test" database (wiped each run)
```

## Screenshots

See [screenshots/](screenshots/README.md) for the public website, mobile views, client pages and emails, and the admin dashboard.

![Homepage](screenshots/public/01-home-hero.png)

## Documentation

- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — implementation plan, directory structure, ERD, booking rules, design system, security model
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — GoDaddy deployment, database setup, configuration, admin account, cron, SMTP, backups & maintenance
- [docs/PAYMENTS.md](docs/PAYMENTS.md) — Stripe and PayPal setup, testing and going live
- [docs/CHECKLISTS.md](docs/CHECKLISTS.md) — testing checklist, production launch checklist, business information still needed
