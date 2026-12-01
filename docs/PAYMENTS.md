# Online payments — Stripe (main) and PayPal (second option)

Clients pay **after you confirm** a booking (or straight after registering for a paid workshop), on Stripe's or
PayPal's own secure checkout pages. Card details never reach this website (PCI DSS SAQ A — the simplest level).
The site stores only amounts and the providers' reference IDs. Everything is in NZD.

## How it works

1. A client requests a session → you confirm it in the admin.
2. The confirmation email includes the amount due and a link to their booking page, which shows
   **Pay by card** (Stripe) and **Pay with PayPal** buttons. You can also press **Email payment link** on any
   booking or workshop registration.
3. The client pays on Stripe/PayPal and is sent back to their booking page. The payment is confirmed with the
   provider straight away, and again by a signed webhook (so it is recorded even if they close the browser).
4. The booking shows **Paid** (or **Deposit paid**); the client gets a receipt email, you get a notification.

Other features:
- **Deposits** (Settings → Payments): e.g. 30% to secure a private booking, the balance later.
- **Custom amounts:** on a booking's Payment panel, set the amount owed (quotes, discounts, extras).
- **Cash / bank transfer / EFTPOS:** record it on the booking or registration; bank details can be shown to
  clients as an alternative.
- **Refunds:** Admin → Payments → Refund. Card and PayPal refunds go back through Stripe/PayPal automatically;
  refunds made directly in the Stripe or PayPal dashboards are picked up by webhook too.
- **Abandoned checkouts** are tidied up by the cron job after 25 hours.

## 1. Stripe setup (main payment option)

1. Create or sign in to a Stripe account at stripe.com and complete the business details for **New Zealand**
   (NZD payouts to your NZ bank account).
2. **Test first.** Turn on *Test mode* in the Stripe dashboard.
3. **API key:** Developers → API keys. Copy the *Secret key* (`sk_test_...`). Recommended: create a
   *Restricted key* instead with **Write** access to *Checkout Sessions* and *Refunds* (everything else None).
4. **Webhook:** Developers → Webhooks → *Add endpoint*
   - URL: `https://YOUR-DOMAIN/webhooks/stripe` (also shown in Admin → Settings → Payments)
   - Events: `checkout.session.completed`, `checkout.session.async_payment_succeeded`,
     `checkout.session.expired`, `charge.refunded`
   - After saving, reveal the **Signing secret** (`whsec_...`).
5. Put both in `config/config.php`:
   ```php
   'payments' => [
       'stripe' => ['secret_key' => 'sk_test_...', 'webhook_secret' => 'whsec_...'],
       ...
   ```
6. Optional: Settings → Payment methods — choose which methods Checkout shows (cards, Apple Pay, Google Pay…).
   Settings → Branding — add your logo and colours (`#1c191c`, `#b0109f`) so Checkout matches the site.

## 2. PayPal setup (second option)

1. You need a **PayPal Business** account (NZ).
2. Go to developer.paypal.com → *Apps & Credentials* → **Sandbox** → *Create App* (type: Merchant).
   Copy the **Client ID** and **Secret**.
3. In the app, *Add Webhook*:
   - URL: `https://YOUR-DOMAIN/webhooks/paypal`
   - Events: `Payment capture completed`, `Payment capture refunded`, `Payment capture denied`
   - Copy the **Webhook ID**.
4. Put them in `config/config.php`:
   ```php
       'paypal' => ['mode' => 'sandbox', 'client_id' => '...', 'client_secret' => '...', 'webhook_id' => '...'],
   ```

## 3. Turn it on and test

1. Admin → Settings → **Payments**: tick *Accept online payments*, choose providers, deposit %, optional bank
   transfer details and the note shown next to the buttons (e.g. whether prices include GST).
   The panel at the top shows whether each provider's keys and webhook are set, and test/live mode.
2. Make a test booking, confirm it, open the client's booking link and pay:
   - Stripe test card `4242 4242 4242 4242`, any future expiry, any CVC.
   - PayPal: log in with a *sandbox personal* account from developer.paypal.com → Sandbox accounts.
3. Check the booking shows **Paid**, the receipt email arrives, and the payment appears in Admin → Payments with a
   Stripe/PayPal reference. Try a partial refund.
4. Check webhooks delivered OK: Stripe → Webhooks → your endpoint → recent deliveries (200); PayPal → Webhooks events.

## 4. Going live

- Stripe: switch off Test mode, create the **live** secret key and a **live** webhook endpoint (new signing
  secret), and replace both values in `config/config.php`.
- PayPal: create a **Live** app with its own client ID/secret and webhook, and set `'mode' => 'live'`.
- Admin → Settings → Payments should then show *mode live* for both.
- Make one small real payment and refund it.

## Fees, GST and records

- Stripe and PayPal charge a fee per transaction (see their current NZ pricing). Fees are taken by the provider;
  the site records the amount the client paid.
- If you are GST registered, decide whether prices include GST and say so in the payment note and Terms.
- Admin → Payments → **Export CSV** gives a list of payments and refunds for your accountant; Stripe and PayPal
  also provide their own reports.

## Security notes

- API keys and webhook secrets live only in `config/config.php` (outside the web root, never in the database).
- Amounts are always calculated on the server; clients cannot change what they are charged.
- Webhooks are accepted only with a valid signature (Stripe HMAC with 5-minute tolerance; PayPal's
  verify-webhook-signature API), and each provider event is processed once.
- Return links are signed, and the returned session/order must match the one this site created.
- The site's Content-Security-Policy allows form redirects only to `checkout.stripe.com` and `paypal.com`.
