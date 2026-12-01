<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Every editable setting: group, label, type, default and help text.
 * Values are stored in the `settings` table; until saved, the default here is used.
 *
 * Field types: text, textarea, html, email, url, tel, number, money, bool, image, select, lines
 *  - 'lines' = one item per line, "Title | Description"
 *  - 'money' is entered in dollars and stored in cents
 *
 * Text marked [Placeholder] must be replaced by the business owner before launch.
 */
final class SettingsSchema
{
    public static function groups(): array
    {
        return [
            'business' => ['title' => 'Business details', 'role' => 'owner', 'description' => 'Your name, contact details and service area. Used across the site, in emails and in search-engine data.'],
            'home' => ['title' => 'Homepage', 'role' => 'editor', 'description' => 'Headlines and text for each homepage section.'],
            'about' => ['title' => 'About page', 'role' => 'editor', 'description' => 'Your story, training and approach. Leave a field empty to hide that section. Only list credentials you actually hold.'],
            'locations' => ['title' => 'Session locations', 'role' => 'admin', 'description' => 'In-home service area, travel fees and outdoor-session information.'],
            'booking' => ['title' => 'Booking rules', 'role' => 'admin', 'description' => 'Controls which times clients can request.'],
            'policies' => ['title' => 'Policy summaries', 'role' => 'admin', 'description' => 'Short summaries shown during booking. Full policies are edited under Website Content → Pages.'],
            'payments' => ['title' => 'Payments', 'role' => 'owner', 'description' => 'Online payments by card (Stripe) and PayPal. API keys are kept in config/config.php on the server, never here.'],
            'notifications' => ['title' => 'Notifications', 'role' => 'owner', 'description' => 'Where notifications go. SMTP server credentials are kept in config/config.php on the server, not here.'],
            'seo' => ['title' => 'SEO & analytics', 'role' => 'owner', 'description' => 'Default search-engine text, social sharing image and optional analytics.'],
        ];
    }

    public static function fields(): array
    {
        return [
            // ---------------- Business ----------------
            'business_name' => ['business', 'Business name', 'text', 'Something About Breath', 'Used in page titles, emails and search results. The header shows the logo.'],
            'practitioner_name' => ['business', 'Practitioner name', 'text', '[Placeholder] Practitioner Name'],
            'tagline' => ['business', 'Tagline', 'text', 'Vulnerability & power through conscious connected breathwork'],
            'logo_id' => ['business', 'Replacement header logo (optional)', 'image', '', 'Leave empty to use the built-in Something About Breath logo. Use a wide, transparent PNG.'],
            'contact_email' => ['business', 'Public email', 'email', 'hello@example.com'],
            'contact_phone' => ['business', 'Public phone', 'tel', ''],
            'city' => ['business', 'City / town', 'text', '[Placeholder] Auckland'],
            'region' => ['business', 'Region', 'text', 'Auckland'],
            'country' => ['business', 'Country code', 'text', 'NZ'],
            'service_areas' => ['business', 'Areas served', 'textarea', '[Placeholder] Central Auckland, North Shore, Eastern Bays', 'Comma-separated neighbourhoods or cities. Used on the locations page and in search data.'],
            'business_hours_text' => ['business', 'Hours (display text)', 'text', 'By appointment'],
            'instagram_url' => ['business', 'Instagram URL', 'url', ''],
            'facebook_url' => ['business', 'Facebook URL', 'url', ''],
            'youtube_url' => ['business', 'YouTube URL', 'url', ''],
            'linkedin_url' => ['business', 'LinkedIn URL', 'url', ''],
            'tiktok_url' => ['business', 'TikTok URL', 'url', ''],
            'footer_text' => ['business', 'Footer text', 'textarea', 'Gentle, grounded yoga and breathwork sessions — at home, in the studio and outdoors.'],
            'land_acknowledgement' => ['business', 'Land acknowledgement (optional)', 'textarea', ''],

            // ---------------- Homepage ----------------
            'home_hero_eyebrow' => ['home', 'Hero: small heading', 'text', 'Conscious connected breathwork · Yoga'],
            'home_hero_title' => ['home', 'Hero: headline', 'text', 'Come back to your breath. Come home to yourself.'],
            'home_hero_subtitle' => ['home', 'Hero: supporting text', 'textarea', 'Private and small-group yoga and breathwork sessions, guided with care — in your home, in the studio, or outside under an open sky.'],
            'home_hero_image_id' => ['home', 'Hero: image', 'image', '', 'A wide, calm photograph (at least 1600px wide).'],
            'home_cta_primary' => ['home', 'Hero: main button text', 'text', 'Book a session'],
            'home_cta_secondary' => ['home', 'Hero: second button text', 'text', 'Explore services'],
            'home_intro_title' => ['home', 'Philosophy: heading', 'text', 'A practice that meets you where you are'],
            'home_intro_body' => ['home', 'Philosophy: text', 'textarea', "[Placeholder] Share your philosophy here — why you practise, what you hope clients feel, and how you hold space. Two or three short paragraphs work well.\n\nWhether you are stepping onto a mat for the first time or returning to a long-held practice, sessions are shaped around your body, your energy and your day."],
            'home_services_title' => ['home', 'Featured services: heading', 'text', 'Ways to practise together'],
            'home_benefits_title' => ['home', 'Experience: heading', 'text', 'What a session can offer'],
            'home_benefits' => ['home', 'Experience: items', 'lines', "Space to slow down | An unhurried hour set aside for you, away from the pace of the day.\nBreath awareness | Simple, guided breathing practices you can return to on your own.\nMindful movement | Gentle, adaptable yoga that honours how your body feels today.\nA calmer baseline | Many people describe feeling more relaxed and grounded after practising.", 'One per line: Title | Description. Describe experiences, not medical outcomes.'],
            'home_steps_title' => ['home', 'How it works: heading', 'text', 'How sessions work'],
            'home_steps' => ['home', 'How it works: steps', 'lines', "Choose your session | Pick a service, format and a time that suits you.\nSend a request | I review every request personally and confirm by email, usually within one business day.\nPrepare | You'll receive simple preparation notes — comfortable clothing is all most sessions need.\nPractise | Arrive as you are. We'll begin with a short conversation about how you're feeling."],
            'home_locations_title' => ['home', 'Locations: heading', 'text', 'Practise where you feel at ease'],
            'home_locations_body' => ['home', 'Locations: text', 'textarea', 'Sessions are available in your home, at a partner studio, or outdoors in carefully chosen green spaces.'],
            'home_about_title' => ['home', 'About preview: heading', 'text', 'Hello, I’m glad you’re here'],
            'home_about_body' => ['home', 'About preview: text', 'textarea', '[Placeholder] A short, warm introduction — two or three sentences about who you are and how you came to this work.'],
            'home_about_image_id' => ['home', 'About preview: photo', 'image', ''],
            'home_testimonials_title' => ['home', 'Testimonials: heading', 'text', 'Kind words'],
            'home_events_title' => ['home', 'Events: heading', 'text', 'Upcoming workshops & classes'],
            'home_faq_title' => ['home', 'FAQ: heading', 'text', 'Questions, answered'],
            'home_final_cta_title' => ['home', 'Closing: heading', 'text', 'Ready when you are'],
            'home_final_cta_body' => ['home', 'Closing: text', 'textarea', 'Send a booking request and I’ll be in touch to confirm the details.'],
            'home_newsletter_enabled' => ['home', 'Show newsletter signup', 'bool', '1'],
            'home_newsletter_title' => ['home', 'Newsletter: heading', 'text', 'Notes on breath & practice'],
            'home_newsletter_body' => ['home', 'Newsletter: text', 'text', 'Occasional updates on new classes and workshops. No spam, unsubscribe anytime.'],

            // ---------------- About ----------------
            'about_intro' => ['about', 'Introduction', 'textarea', '[Placeholder] Introduce yourself in a few sentences. This appears at the top of the About page.'],
            'about_photo_id' => ['about', 'Professional photo', 'image', ''],
            'about_biography' => ['about', 'Biography', 'html', '<p>[Placeholder] Your story — how you came to yoga and breathwork, and what keeps you practising.</p>'],
            'about_background' => ['about', 'Professional background', 'html', ''],
            'about_yoga_training' => ['about', 'Yoga training', 'lines', '', 'One per line: Training | Provider / year. Only verified training.'],
            'about_breathwork_training' => ['about', 'Breathwork training', 'lines', '', 'One per line: Training | Provider / year.'],
            'about_certifications' => ['about', 'Certifications & credentials', 'lines', '', 'One per line. Leave empty until verified.'],
            'about_experience' => ['about', 'Experience', 'html', ''],
            'about_philosophy' => ['about', 'Philosophy', 'html', '<p>[Placeholder] What you believe about practice, rest and wellbeing.</p>'],
            'about_approach' => ['about', 'Personal approach', 'html', ''],
            'about_expectations' => ['about', 'What clients can expect', 'lines', "A welcoming space | No experience or flexibility needed — every session is adapted to you.\nA short check-in | We begin by talking about how you feel and what you'd like from the session.\nClear guidance | Gentle cues, options for every pose, and permission to rest at any time.\nTake-home practice | A simple breathing or movement practice you can continue on your own."],

            // ---------------- Locations ----------------
            'in_home_enabled' => ['locations', 'Offer in-home sessions', 'bool', '1'],
            'in_home_intro' => ['locations', 'In-home: description', 'textarea', 'I bring the practice to you — mats and props included. All you need is a quiet space about the size of two yoga mats per person.'],
            'in_home_service_area' => ['locations', 'In-home: service area (display)', 'textarea', '[Placeholder] Describe the neighbourhoods or radius you travel to.'],
            'in_home_postal_prefixes' => ['locations', 'In-home: allowed postcode prefixes', 'text', '', 'Optional. Comma-separated postcodes or their first digits, e.g. "10, 11, 06" (Auckland central, inner suburbs, North Shore). Booking requests outside these are refused with a friendly message. Leave empty to accept any address.'],
            'in_home_travel_fee' => ['locations', 'In-home: travel fee', 'money', '0', 'Added to in-home booking estimates. 0 for none.'],
            'in_home_travel_note' => ['locations', 'In-home: travel fee note', 'text', 'A travel fee may apply outside the core service area.'],
            'in_home_min_minutes' => ['locations', 'In-home: minimum session length (minutes)', 'number', '60'],
            'in_home_space_requirements' => ['locations', 'In-home: space requirements', 'textarea', 'A clear floor space of about 2 m × 3 m per person, ideally somewhere quiet where you won’t be interrupted.'],
            'in_home_preparation' => ['locations', 'In-home: client preparation', 'textarea', 'Wear comfortable clothing, avoid a heavy meal in the two hours before, and keep a glass of water nearby.'],
            'studio_intro' => ['locations', 'Studio: description', 'textarea', 'Practise in a calm, dedicated space with everything you need.'],
            'outdoor_enabled' => ['locations', 'Offer outdoor sessions', 'bool', '1'],
            'outdoor_intro' => ['locations', 'Outdoor: description', 'textarea', 'When the weather is kind, there is nothing quite like breathing outside. Outdoor sessions take place in parks, gardens and quiet waterfront spaces.'],
            'outdoor_weather_policy' => ['locations', 'Outdoor: weather & rescheduling', 'textarea', 'Outdoor sessions depend on the weather. If rain, extreme heat, poor air quality or high winds are forecast, I’ll contact you at least 12 hours before to move indoors or reschedule at no charge.'],
            'outdoor_clothing' => ['locations', 'Outdoor: what to wear & bring', 'textarea', 'Dress in layers, bring water, sun protection and insect repellent in summer. Mats are provided.'],
            'outdoor_requirements' => ['locations', 'Outdoor: session requirements', 'textarea', 'The exact meeting point is confirmed by email before your session. Public spaces can have some background noise — that’s part of the practice.'],

            // ---------------- Booking ----------------
            'booking_enabled' => ['booking', 'Accept online booking requests', 'bool', '1', 'Turn off to pause new requests (the booking page will suggest contacting you instead).'],
            'booking_min_notice_hours' => ['booking', 'Minimum notice (hours)', 'number', '24', 'Earliest a session can start after the request is made.'],
            'booking_max_advance_days' => ['booking', 'Booking window (days ahead)', 'number', '60'],
            'booking_slot_interval' => ['booking', 'Start-time interval (minutes)', 'select', '30', 'How often start times are offered.', ['15' => 'Every 15 minutes', '30' => 'Every 30 minutes', '60' => 'Every hour']],
            'booking_buffer_minutes' => ['booking', 'Buffer between sessions (minutes)', 'number', '15'],
            'booking_travel_buffer_minutes' => ['booking', 'Travel buffer around in-home sessions (minutes)', 'number', '45', 'Kept free before and after any in-home session.'],
            'booking_max_per_day' => ['booking', 'Maximum sessions per day', 'number', '5', '0 for no limit.'],
            'booking_pending_holds_slot' => ['booking', 'Pending requests hold their time slot', 'bool', '1', 'When on, a time with a pending request is not offered to anyone else. When off, several people can request the same time and you choose whom to confirm.'],
            'booking_client_cancel_hours' => ['booking', 'Clients can cancel online until (hours before)', 'number', '24', 'After this, the manage-booking page asks them to contact you.'],
            'booking_reminder_hours' => ['booking', 'Send reminders (hours before)', 'number', '24', 'Needs the reminder cron job. 0 to turn reminders off.'],
            'booking_success_message' => ['booking', 'Message after submitting', 'textarea', 'Thank you — your request has been received. This is not yet a confirmed appointment: I’ll review it and email you to confirm, usually within one business day.'],

            // ---------------- Policies ----------------
            'policy_booking_summary' => ['policies', 'Booking policy summary', 'textarea', '[Placeholder] Booking requests are confirmed by email. Please arrive (or be ready) five minutes before your session.'],
            'policy_cancellation_summary' => ['policies', 'Cancellation policy summary', 'textarea', '[Placeholder] Please give at least 24 hours’ notice to cancel or reschedule. Late cancellations may be charged in full.'],
            'policy_wellness_disclaimer' => ['policies', 'Wellness disclaimer (short)', 'textarea', 'Yoga and breathwork are wellness practices. They are not a substitute for medical advice, diagnosis or treatment. If you have a medical condition, are pregnant, or have questions about whether an activity is right for you, please consult a qualified healthcare professional before booking.'],

            // ---------------- Payments ----------------
            'payments_enabled' => ['payments', 'Accept online payments', 'bool', '0', 'Clients can pay confirmed bookings and workshop places online. Needs at least one provider below with keys in config/config.php.'],
            'payments_stripe_enabled' => ['payments', 'Card payments (Stripe) — main payment option', 'bool', '1'],
            'payments_paypal_enabled' => ['payments', 'PayPal — second payment option', 'bool', '1'],
            'payments_deposit_percent' => ['payments', 'Deposit for private bookings (%)', 'number', '0', '0 = clients pay the full amount. For example 30 = a 30% deposit first, then the balance.'],
            'payments_bank_details' => ['payments', 'Bank transfer details (optional)', 'textarea', '', 'Shown in emails and on the booking page as an alternative, e.g. "Account: Something About Breath, 12-3456-7890123-00." The booking reference is added automatically.'],
            'payments_note' => ['payments', 'Note shown next to the payment buttons', 'text', '[Placeholder] Prices are in NZD.', 'For example whether prices include GST.'],

            // ---------------- Notifications ----------------
            'notify_admin_email' => ['notifications', 'Send booking & inquiry notifications to', 'email', 'hello@example.com'],
            'notify_reply_to' => ['notifications', 'Reply-to address on client emails', 'email', ''],
            'email_footer' => ['notifications', 'Email footer text', 'textarea', 'You are receiving this email because you contacted us or requested a session.'],
            'email_accent_color' => ['notifications', 'Email accent colour', 'text', '#b0109f'],

            // ---------------- SEO ----------------
            'seo_default_title' => ['seo', 'Default page title', 'text', 'Conscious Connected Breathwork & Yoga'],
            'seo_title_suffix' => ['seo', 'Title suffix', 'text', ''],
            'seo_default_description' => ['seo', 'Default meta description', 'textarea', 'Private and small-group yoga and breathwork sessions in your home, in the studio or outdoors. Beginner-friendly and personally guided.'],
            'seo_og_image_id' => ['seo', 'Default social sharing image', 'image', '', '1200 × 630 pixels works best.'],
            'seo_noindex' => ['seo', 'Hide the whole site from search engines', 'bool', '0', 'Turn on for a staging/preview site. Turn OFF at launch.'],
            'seo_price_range' => ['seo', 'Price range for search data (optional)', 'text', '', 'For example "$$". Leave empty if unsure.'],
            'analytics_ga4_id' => ['seo', 'Google Analytics 4 measurement ID', 'text', '', 'Looks like G-XXXXXXX. Loaded only after the visitor accepts analytics cookies.'],
            'search_console_verification' => ['seo', 'Google Search Console verification code', 'text', '', 'The content value of the google-site-verification meta tag.'],
        ];
    }

    /** @return array{group:string,label:string,type:string,default:string,help:?string,options:?array} */
    public static function field(string $key): ?array
    {
        $f = self::fields()[$key] ?? null;
        if ($f === null) {
            return null;
        }
        return ['group' => $f[0], 'label' => $f[1], 'type' => $f[2], 'default' => $f[3], 'help' => $f[4] ?? null, 'options' => $f[5] ?? null];
    }

    public static function forGroup(string $group): array
    {
        $out = [];
        foreach (self::fields() as $key => $_) {
            $f = self::field($key);
            if ($f['group'] === $group) {
                $out[$key] = $f;
            }
        }
        return $out;
    }
}
