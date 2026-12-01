# Screenshots — Something About Breath

Screenshots of the website build, taken on 1 December 2026 from a local copy of this repository.

- **Content is placeholder.** Wording, prices, testimonials and images are placeholders (marked with yellow
  *Placeholder* tags and *Image placeholder* boxes) until the business owner adds real content in the admin.
- **People and bookings are demo data** created for these screenshots (`@example.org` addresses).
- **Payments are shown in test mode** with placeholder keys; no real Stripe or PayPal payment is shown.
- Desktop: 1440px wide. Mobile: 390px wide (a typical phone). Long pages are captured as one full-page image.

This folder is documentation only — it is not part of the website and does not need to be uploaded to the server.

## Public website

![Homepage](public/01-home-hero.png)

| | |
|---|---|
| [Homepage — first screen](public/01-home-hero.png) | [Homepage — full page](public/02-home-full-page.jpg) |
| [About](public/03-about.jpg) | [Services](public/04-services.jpg) |
| [Service detail](public/05-service-detail.jpg) | [Session locations](public/06-locations.jpg) |
| [Studio location](public/07-studio-location.jpg) | [Workshops & events](public/08-workshops.jpg) |
| [Workshop detail & registration](public/09-workshop-detail.jpg) | [Journal](public/10-journal.jpg) |
| [FAQ](public/11-faq.jpg) | [Testimonials](public/12-testimonials.jpg) |
| [Contact](public/13-contact.jpg) | [Privacy policy (NZ template)](public/14-privacy-policy.jpg) |

### Booking a session (request to book)

![Choose a date and time](public/18-booking-4-date-and-time.png)

1. [Choose a service](public/15-booking-1-choose-service.png)
2. [Who will be practising](public/16-booking-2-session-type.png)
3. [Where — in-home, studio or outdoors](public/17-booking-3-location.png)
4. [Date and time (live availability)](public/18-booking-4-date-and-time.png)
5. [Your details](public/19-booking-5-your-details.png)
6. [Review, policies and consent](public/20-booking-6-review.jpg)
7. [Request received, with reference number](public/21-booking-7-request-received.jpg)

## Mobile

<p>
<img src="mobile/01-home.png" width="200" alt="Mobile homepage">
<img src="mobile/02-menu.png" width="200" alt="Mobile menu">
<img src="mobile/05-your-booking.jpg" width="200" alt="Your booking on mobile">
</p>

[Homepage](mobile/01-home.png) · [Menu](mobile/02-menu.png) · [Services](mobile/03-services.jpg) ·
[Booking calendar](mobile/04-booking-calendar.jpg) · [Your booking](mobile/05-your-booking.jpg)

## Client side

What a client sees after booking: a private page (linked from their emails) to view, pay for, reschedule or cancel
their booking, and the branded emails they receive.

![Your booking and payment](client/01-your-booking-and-payment.jpg)

| | |
|---|---|
| [Your booking — pay by card or PayPal](client/01-your-booking-and-payment.jpg) | [Workshop registration — pay for places](client/02-workshop-registration-and-payment.jpg) |
| [Email: booking confirmed (with amount due)](client/03-email-booking-confirmed.jpg) | [Email: payment request](client/04-email-payment-request.jpg) |

## Admin dashboard

![Admin dashboard](admin/02-dashboard.jpg)

| Bookings & clients | Offerings | Website | Business |
|---|---|---|---|
| [Sign in](admin/01-sign-in.png) | [Services](admin/08-services.jpg) | [Website content](admin/14-website-content.jpg) | [Payments](admin/21-payments.jpg) |
| [Dashboard](admin/02-dashboard.jpg) | [Service editor](admin/09-service-editor.jpg) | [Homepage editor](admin/15-homepage-editor.jpg) | [Payment settings](admin/22-payment-settings.jpg) |
| [Calendar](admin/03-calendar.jpg) | [Availability](admin/10-availability.jpg) | [Pages & policies](admin/16-pages-and-policies.jpg) | [Booking rules](admin/23-booking-rules.jpg) |
| [Bookings](admin/04-bookings.jpg) | [Locations](admin/11-locations.jpg) | [Testimonials](admin/17-testimonials.jpg) | [Reports](admin/24-reports.jpg) |
| [Booking detail & payment](admin/05-booking-detail.jpg) | [Workshops & events](admin/12-workshops.jpg) | [Media library](admin/18-media-library.jpg) | [Admin users](admin/25-admin-users.jpg) |
| [Clients](admin/06-clients.jpg) | [Workshop registrations](admin/13-workshop-registrations.jpg) | [Contact inquiries](admin/19-contact-inquiries.jpg) | |
| [Client profile](admin/07-client-profile.jpg) | | [Email templates](admin/20-email-templates.jpg) | |

## Updating these screenshots

They were captured with Playwright (Chromium) against the local development server
(`php -S localhost:8080 -t public cli/dev-router.php`). Re-take them after visual changes so they stay current.
