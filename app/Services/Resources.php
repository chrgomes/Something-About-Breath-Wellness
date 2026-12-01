<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Declarative definitions for admin CRUD screens handled by Admin\ResourceController.
 *
 * Field options:
 *   label, type, rules (Validator), help, options (array) | options_sql, default, list (show in table),
 *   width (Bootstrap col class), section (form section heading)
 * Types: text, textarea, html, number, money, select, checkbox, date, datetime, time, image, email, url,
 *        slug, set (multi-checkbox for MySQL SET), location_options (services only)
 */
final class Resources
{
    private static ?array $cache = null;

    public static function all(): array
    {
        return self::$cache ??= self::define();
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    private static function define(): array
    {
        $pricing = ['fixed' => 'Fixed price', 'starting' => 'Starting price ("From $…")', 'per_person' => 'Per person', 'quote' => 'Custom quote', 'free' => 'Free / complimentary'];
        $seoFields = [
            'seo_title' => ['label' => 'SEO title', 'type' => 'text', 'rules' => 'nullable|max:190', 'section' => 'Search engines', 'help' => 'Leave empty to use the name.'],
            'meta_description' => ['label' => 'Meta description', 'type' => 'textarea', 'rules' => 'nullable|max:320', 'section' => 'Search engines', 'help' => 'About 150 characters summarising the page.'],
        ];

        return [
            'services' => [
                'title' => 'Services', 'singular' => 'service', 'table' => 'services', 'role' => 'admin', 'icon' => 'leaf',
                'order' => 'sort_order, name', 'search' => ['name', 'short_description'], 'slug_from' => 'name',
                'public_url' => '/services/{slug}', 'toggle' => 'is_active',
                'filters' => ['category_id' => ['label' => 'Category', 'options_sql' => 'SELECT id, name FROM service_categories ORDER BY sort_order, name'], 'is_active' => ['label' => 'Status', 'options' => ['1' => 'Active', '0' => 'Inactive']]],
                'list' => ['name' => 'Name', 'category_id' => 'Category', 'duration_minutes' => 'Duration', 'price_cents' => 'Price', 'is_featured' => 'Featured', 'is_active' => 'Active'],
                'fields' => [
                    'name' => ['label' => 'Service name', 'type' => 'text', 'rules' => 'required|max:150', 'width' => 'col-md-8', 'section' => 'Basics'],
                    'category_id' => ['label' => 'Category', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM service_categories ORDER BY sort_order, name', 'rules' => 'nullable|int', 'width' => 'col-md-4', 'section' => 'Basics'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:160', 'help' => 'Leave empty to generate from the name.', 'width' => 'col-md-6', 'section' => 'Basics'],
                    'sort_order' => ['label' => 'Display order', 'type' => 'number', 'rules' => 'nullable|int', 'default' => '0', 'width' => 'col-md-3', 'section' => 'Basics'],
                    'image_id' => ['label' => 'Image', 'type' => 'image', 'section' => 'Basics'],
                    'short_description' => ['label' => 'Short description', 'type' => 'textarea', 'rules' => 'nullable|max:300', 'help' => 'One or two sentences for cards and the booking page.', 'section' => 'Description'],
                    'description' => ['label' => 'Full description', 'type' => 'html', 'section' => 'Description'],
                    'instructions' => ['label' => 'Additional instructions', 'type' => 'textarea', 'rules' => 'nullable|max:2000', 'help' => 'Shown on the service page (e.g. who it is suitable for, things to mention when booking).', 'section' => 'Description'],
                    'preparation' => ['label' => 'Booking preparation information', 'type' => 'textarea', 'rules' => 'nullable|max:2000', 'help' => 'Included in confirmation and reminder emails.', 'section' => 'Description'],
                    'duration_minutes' => ['label' => 'Duration (minutes)', 'type' => 'number', 'rules' => 'required|int|minval:10|maxval:600', 'default' => '60', 'width' => 'col-md-4', 'section' => 'Pricing & capacity'],
                    'pricing_type' => ['label' => 'Pricing type', 'type' => 'select', 'options' => $pricing, 'rules' => 'required|in:fixed,starting,per_person,quote,free', 'width' => 'col-md-4', 'section' => 'Pricing & capacity'],
                    'price_cents' => ['label' => 'Price ($)', 'type' => 'money', 'rules' => 'nullable|money', 'width' => 'col-md-4', 'section' => 'Pricing & capacity', 'help' => 'Leave empty for custom quote.'],
                    'session_types' => ['label' => 'Session types offered', 'type' => 'set', 'options' => ['individual' => 'Individual', 'couples' => 'Couples', 'small_group' => 'Small group', 'group' => 'Group class', 'corporate' => 'Corporate', 'custom' => 'Custom'], 'rules' => 'required', 'section' => 'Pricing & capacity'],
                    'min_participants' => ['label' => 'Minimum participants', 'type' => 'number', 'rules' => 'required|int|minval:1|maxval:500', 'default' => '1', 'width' => 'col-md-4', 'section' => 'Pricing & capacity'],
                    'max_participants' => ['label' => 'Maximum participants (group capacity)', 'type' => 'number', 'rules' => 'required|int|minval:1|maxval:500', 'default' => '1', 'width' => 'col-md-4', 'section' => 'Pricing & capacity'],
                    'locations' => ['label' => 'Where this service can be booked', 'type' => 'location_options', 'section' => 'Locations', 'virtual' => true],
                    'booking_enabled' => ['label' => 'Can be booked online', 'type' => 'checkbox', 'default' => '1', 'section' => 'Visibility'],
                    'is_featured' => ['label' => 'Feature on homepage', 'type' => 'checkbox', 'section' => 'Visibility'],
                    'is_active' => ['label' => 'Active (visible on the website)', 'type' => 'checkbox', 'default' => '1', 'section' => 'Visibility'],
                    'is_placeholder' => ['label' => 'Contains placeholder content', 'type' => 'checkbox', 'section' => 'Visibility', 'help' => 'Untick once the text and price are final.'],
                ] + $seoFields,
            ],

            'categories' => [
                'title' => 'Service categories', 'singular' => 'category', 'table' => 'service_categories', 'role' => 'admin', 'icon' => 'tag',
                'order' => 'sort_order, name', 'search' => ['name'], 'slug_from' => 'name', 'toggle' => 'is_active',
                'list' => ['name' => 'Name', 'slug' => 'Slug', 'sort_order' => 'Order', 'is_active' => 'Active'],
                'fields' => [
                    'name' => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:120'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:130'],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|max:1000'],
                    'sort_order' => ['label' => 'Display order', 'type' => 'number', 'rules' => 'nullable|int', 'default' => '0'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => '1'],
                ],
            ],

            'locations' => [
                'title' => 'Locations', 'singular' => 'location', 'table' => 'locations', 'role' => 'admin', 'icon' => 'map-pin',
                'order' => 'type, sort_order, name', 'search' => ['name', 'address_line', 'city'], 'slug_from' => 'name',
                'public_url' => '/locations/{slug}', 'toggle' => 'is_active',
                'filters' => ['type' => ['label' => 'Type', 'options' => ['studio' => 'Studio', 'outdoor' => 'Outdoor']]],
                'list' => ['name' => 'Name', 'type' => 'Type', 'city' => 'City', 'is_active' => 'Active'],
                'help' => 'Studios and outdoor spots. In-home service area, travel fees and outdoor weather policy are under Website content → Session locations.',
                'fields' => [
                    'name' => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:150', 'width' => 'col-md-8', 'section' => 'Basics'],
                    'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['studio' => 'Studio', 'outdoor' => 'Outdoor'], 'rules' => 'required|in:studio,outdoor', 'width' => 'col-md-4', 'section' => 'Basics'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:160', 'width' => 'col-md-8', 'section' => 'Basics'],
                    'sort_order' => ['label' => 'Display order', 'type' => 'number', 'rules' => 'nullable|int', 'default' => '0', 'width' => 'col-md-4', 'section' => 'Basics'],
                    'image_id' => ['label' => 'Image', 'type' => 'image', 'section' => 'Basics'],
                    'address_line' => ['label' => 'Street address', 'type' => 'text', 'rules' => 'nullable|max:190', 'section' => 'Address', 'help' => 'Public. Never enter a private home address here.'],
                    'city' => ['label' => 'City', 'type' => 'text', 'rules' => 'nullable|max:100', 'width' => 'col-md-5', 'section' => 'Address'],
                    'region' => ['label' => 'Province', 'type' => 'text', 'rules' => 'nullable|max:100', 'width' => 'col-md-3', 'section' => 'Address'],
                    'postal_code' => ['label' => 'Postal code', 'type' => 'text', 'rules' => 'nullable|max:20', 'width' => 'col-md-4', 'section' => 'Address'],
                    'map_url' => ['label' => 'Google Maps link', 'type' => 'url', 'rules' => 'nullable|url|max:500', 'section' => 'Address'],
                    'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|max:3000', 'section' => 'Details'],
                    'directions' => ['label' => 'Directions', 'type' => 'textarea', 'rules' => 'nullable|max:2000', 'section' => 'Details'],
                    'parking' => ['label' => 'Parking', 'type' => 'textarea', 'rules' => 'nullable|max:1000', 'section' => 'Details'],
                    'amenities' => ['label' => 'Amenities', 'type' => 'textarea', 'rules' => 'nullable|max:1000', 'section' => 'Details'],
                    'accessibility' => ['label' => 'Accessibility', 'type' => 'textarea', 'rules' => 'nullable|max:1000', 'section' => 'Details'],
                    'weather_notes' => ['label' => 'Weather / seasonal notes (outdoor)', 'type' => 'textarea', 'rules' => 'nullable|max:1000', 'section' => 'Details'],
                    'is_active' => ['label' => 'Active', 'type' => 'checkbox', 'default' => '1', 'section' => 'Details'],
                ],
            ],

            'events' => [
                'title' => 'Workshops & events', 'singular' => 'event', 'table' => 'events', 'role' => 'admin', 'icon' => 'calendar',
                'order' => 'starts_at DESC', 'search' => ['title', 'summary'], 'slug_from' => 'title', 'public_url' => '/events/{slug}',
                'filters' => ['status' => ['label' => 'Status', 'options' => ['draft' => 'Draft', 'published' => 'Published', 'cancelled' => 'Cancelled', 'completed' => 'Completed']], 'event_type' => ['label' => 'Type', 'options' => ['class' => 'Group class', 'workshop' => 'Workshop', 'special' => 'Special event', 'seasonal' => 'Seasonal', 'community' => 'Community', 'retreat' => 'Retreat']]],
                'list' => ['title' => 'Title', 'starts_at' => 'Starts', 'capacity' => 'Capacity', 'status' => 'Status'],
                'row_actions' => [['label' => 'Registrations', 'url' => '/admin/events/{id}/registrations']],
                'help' => 'Published events block that time in your booking availability.',
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|max:190', 'section' => 'Basics'],
                    'event_type' => ['label' => 'Type', 'type' => 'select', 'options' => ['class' => 'Group class', 'workshop' => 'Workshop', 'special' => 'Special event', 'seasonal' => 'Seasonal event', 'community' => 'Community event', 'retreat' => 'Retreat'], 'rules' => 'required|in:class,workshop,special,seasonal,community,retreat', 'width' => 'col-md-4', 'section' => 'Basics'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published', 'cancelled' => 'Cancelled', 'completed' => 'Completed'], 'rules' => 'required|in:draft,published,cancelled,completed', 'width' => 'col-md-4', 'section' => 'Basics'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:200', 'width' => 'col-md-4', 'section' => 'Basics'],
                    'image_id' => ['label' => 'Image', 'type' => 'image', 'section' => 'Basics'],
                    'summary' => ['label' => 'Summary', 'type' => 'textarea', 'rules' => 'nullable|max:300', 'section' => 'Description'],
                    'description' => ['label' => 'Description', 'type' => 'html', 'section' => 'Description'],
                    'starts_at' => ['label' => 'Starts', 'type' => 'datetime', 'rules' => 'required|datetime', 'width' => 'col-md-6', 'section' => 'When & where'],
                    'ends_at' => ['label' => 'Ends', 'type' => 'datetime', 'rules' => 'required|datetime', 'width' => 'col-md-6', 'section' => 'When & where'],
                    'location_id' => ['label' => 'Saved location', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM locations ORDER BY name', 'rules' => 'nullable|int', 'width' => 'col-md-6', 'section' => 'When & where'],
                    'location_text' => ['label' => 'Or location text', 'type' => 'text', 'rules' => 'nullable|max:255', 'width' => 'col-md-6', 'section' => 'When & where', 'help' => 'Used when no saved location is chosen.'],
                    'pricing_type' => ['label' => 'Pricing type', 'type' => 'select', 'options' => $pricing, 'rules' => 'required|in:fixed,starting,per_person,quote,free', 'width' => 'col-md-6', 'section' => 'Registration'],
                    'price_cents' => ['label' => 'Price ($)', 'type' => 'money', 'rules' => 'nullable|money', 'width' => 'col-md-6', 'section' => 'Registration'],
                    'capacity' => ['label' => 'Capacity', 'type' => 'number', 'rules' => 'required|int|minval:1|maxval:1000', 'default' => '12', 'width' => 'col-md-4', 'section' => 'Registration'],
                    'min_participants' => ['label' => 'Minimum to run', 'type' => 'number', 'rules' => 'required|int|minval:1|maxval:1000', 'default' => '1', 'width' => 'col-md-4', 'section' => 'Registration'],
                    'max_per_registration' => ['label' => 'Max places per registration', 'type' => 'number', 'rules' => 'required|int|minval:1|maxval:50', 'default' => '4', 'width' => 'col-md-4', 'section' => 'Registration'],
                    'registration_deadline' => ['label' => 'Registration deadline', 'type' => 'datetime', 'rules' => 'nullable|datetime', 'width' => 'col-md-6', 'section' => 'Registration'],
                    'registration_open' => ['label' => 'Registration open', 'type' => 'checkbox', 'default' => '1', 'section' => 'Registration'],
                    'waitlist_enabled' => ['label' => 'Waiting list when full', 'type' => 'checkbox', 'default' => '1', 'section' => 'Registration'],
                    'is_featured' => ['label' => 'Feature on homepage', 'type' => 'checkbox', 'section' => 'Registration'],
                    'cancellation_info' => ['label' => 'Cancellation information', 'type' => 'textarea', 'rules' => 'nullable|max:2000', 'section' => 'Registration'],
                ] + $seoFields,
            ],

            'testimonials' => [
                'title' => 'Testimonials', 'singular' => 'testimonial', 'table' => 'testimonials', 'role' => 'editor', 'icon' => 'quote',
                'order' => 'sort_order, created_at DESC', 'search' => ['display_name', 'content'], 'toggle' => 'is_published',
                'filters' => ['status' => ['label' => 'Approval', 'options' => ['pending' => 'Pending', 'approved' => 'Approved']], 'is_published' => ['label' => 'Published', 'options' => ['1' => 'Published', '0' => 'Hidden']]],
                'list' => ['display_name' => 'Name', 'content' => 'Testimonial', 'status' => 'Approval', 'is_published' => 'Published', 'is_featured' => 'Featured'],
                'help' => 'Only publish testimonials you have the client’s permission to share. Never write or edit testimonials to say something the client did not.',
                'fields' => [
                    'display_name' => ['label' => 'Client name or approved display name', 'type' => 'text', 'rules' => 'required|max:120', 'help' => 'e.g. "Sarah K." or "Corporate client, Toronto"'],
                    'content' => ['label' => 'Testimonial', 'type' => 'textarea', 'rules' => 'required|max:3000'],
                    'category_id' => ['label' => 'Service category (optional)', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM service_categories ORDER BY sort_order', 'rules' => 'nullable|int', 'width' => 'col-md-6'],
                    'service_id' => ['label' => 'Service (optional)', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM services ORDER BY name', 'rules' => 'nullable|int', 'width' => 'col-md-6', 'help' => 'Shows the testimonial on that service page.'],
                    'testimonial_date' => ['label' => 'Date', 'type' => 'date', 'rules' => 'nullable|date', 'width' => 'col-md-4'],
                    'status' => ['label' => 'Approval status', 'type' => 'select', 'options' => ['pending' => 'Pending approval', 'approved' => 'Approved by client'], 'rules' => 'required|in:pending,approved', 'width' => 'col-md-4'],
                    'sort_order' => ['label' => 'Display order', 'type' => 'number', 'rules' => 'nullable|int', 'default' => '0', 'width' => 'col-md-4'],
                    'is_published' => ['label' => 'Published (only approved testimonials are shown)', 'type' => 'checkbox'],
                    'is_featured' => ['label' => 'Featured on homepage', 'type' => 'checkbox'],
                    'is_placeholder' => ['label' => 'Placeholder (not a real testimonial)', 'type' => 'checkbox'],
                ],
            ],

            'faqs' => [
                'title' => 'FAQs', 'singular' => 'FAQ', 'table' => 'faqs', 'role' => 'editor', 'icon' => 'help',
                'order' => 'sort_order, id', 'search' => ['question', 'answer'], 'toggle' => 'is_published',
                'list' => ['question' => 'Question', 'topic' => 'Topic', 'show_on_home' => 'On homepage', 'is_published' => 'Published'],
                'fields' => [
                    'question' => ['label' => 'Question', 'type' => 'text', 'rules' => 'required|max:300'],
                    'answer' => ['label' => 'Answer', 'type' => 'textarea', 'rules' => 'required|max:4000'],
                    'topic' => ['label' => 'Topic', 'type' => 'text', 'rules' => 'nullable|max:80', 'width' => 'col-md-6', 'help' => 'Groups questions on the FAQ page.'],
                    'sort_order' => ['label' => 'Display order', 'type' => 'number', 'rules' => 'nullable|int', 'default' => '0', 'width' => 'col-md-6'],
                    'show_on_home' => ['label' => 'Show on homepage', 'type' => 'checkbox'],
                    'is_published' => ['label' => 'Published', 'type' => 'checkbox', 'default' => '1'],
                ],
            ],

            'posts' => [
                'title' => 'Journal posts', 'singular' => 'post', 'table' => 'blog_posts', 'role' => 'editor', 'icon' => 'file',
                'order' => 'COALESCE(published_at, created_at) DESC', 'search' => ['title', 'excerpt'], 'slug_from' => 'title', 'public_url' => '/journal/{slug}',
                'filters' => ['status' => ['label' => 'Status', 'options' => ['draft' => 'Draft', 'published' => 'Published']]],
                'list' => ['title' => 'Title', 'category_id' => 'Category', 'status' => 'Status', 'published_at' => 'Published'],
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|max:190'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:200', 'width' => 'col-md-6'],
                    'category_id' => ['label' => 'Category', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM blog_categories ORDER BY name', 'rules' => 'nullable|int', 'width' => 'col-md-6'],
                    'image_id' => ['label' => 'Featured image', 'type' => 'image'],
                    'excerpt' => ['label' => 'Excerpt', 'type' => 'textarea', 'rules' => 'nullable|max:400'],
                    'content' => ['label' => 'Content', 'type' => 'html'],
                    'author_name' => ['label' => 'Author', 'type' => 'text', 'rules' => 'nullable|max:120', 'width' => 'col-md-4'],
                    'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published'], 'rules' => 'required|in:draft,published', 'width' => 'col-md-4'],
                    'published_at' => ['label' => 'Publish date', 'type' => 'datetime', 'rules' => 'nullable|datetime', 'width' => 'col-md-4', 'help' => 'Set automatically when first published.'],
                ] + $seoFields,
            ],

            'blog-categories' => [
                'title' => 'Journal categories', 'singular' => 'category', 'table' => 'blog_categories', 'role' => 'editor', 'icon' => 'tag',
                'order' => 'name', 'search' => ['name'], 'slug_from' => 'name',
                'list' => ['name' => 'Name', 'slug' => 'Slug'],
                'fields' => [
                    'name' => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:120'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:130'],
                ],
            ],

            'pages' => [
                'title' => 'Pages & policies', 'singular' => 'page', 'table' => 'pages', 'role' => 'editor', 'icon' => 'file',
                'order' => 'page_type DESC, sort_order, title', 'search' => ['title', 'slug'], 'slug_from' => 'title', 'public_url' => '/{slug}', 'toggle' => 'is_published',
                'list' => ['title' => 'Title', 'slug' => 'URL', 'page_type' => 'Type', 'is_placeholder' => 'Placeholder', 'is_published' => 'Published'],
                'help' => 'Privacy policy, terms, booking & cancellation policies, wellness disclaimer and any extra pages. Legal templates are placeholders: have them reviewed before launch.',
                'protected_slugs' => ['privacy-policy', 'terms-of-service', 'booking-policy', 'cancellation-policy', 'wellness-disclaimer'],
                'fields' => [
                    'title' => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|max:190', 'section' => 'Content'],
                    'slug' => ['label' => 'URL slug', 'type' => 'slug', 'rules' => 'nullable|slug|max:160', 'width' => 'col-md-6', 'section' => 'Content'],
                    'page_type' => ['label' => 'Type', 'type' => 'select', 'options' => ['standard' => 'Standard page', 'legal' => 'Legal / policy'], 'rules' => 'required|in:standard,legal', 'width' => 'col-md-3', 'section' => 'Content'],
                    'sort_order' => ['label' => 'Order', 'type' => 'number', 'rules' => 'nullable|int', 'default' => '0', 'width' => 'col-md-3', 'section' => 'Content'],
                    'content' => ['label' => 'Content', 'type' => 'html', 'section' => 'Content'],
                    'is_published' => ['label' => 'Published', 'type' => 'checkbox', 'default' => '1', 'section' => 'Content'],
                    'show_in_footer' => ['label' => 'Link in footer', 'type' => 'checkbox', 'section' => 'Content'],
                    'is_placeholder' => ['label' => 'Contains placeholder text (shows a notice)', 'type' => 'checkbox', 'section' => 'Content'],
                    'canonical_url' => ['label' => 'Canonical URL', 'type' => 'url', 'rules' => 'nullable|url|max:255', 'section' => 'Search engines'],
                    'og_image_id' => ['label' => 'Social sharing image', 'type' => 'image', 'section' => 'Search engines'],
                    'robots' => ['label' => 'Robots', 'type' => 'select', 'options' => ['' => 'Default (index, follow)', 'noindex, follow' => 'Hide from search (noindex)'], 'rules' => 'nullable|max:60', 'section' => 'Search engines'],
                ] + $seoFields,
            ],

            'seo' => [
                'title' => 'Page SEO', 'singular' => 'SEO entry', 'table' => 'seo_settings', 'role' => 'owner', 'icon' => 'search',
                'order' => 'id', 'search' => ['label'], 'no_create' => true, 'no_delete' => true,
                'list' => ['label' => 'Page', 'seo_title' => 'SEO title', 'meta_description' => 'Description'],
                'help' => 'Search titles and descriptions for the fixed pages. Services, events, posts and pages have their own SEO fields.',
                'fields' => [
                    'label' => ['label' => 'Page', 'type' => 'text', 'rules' => 'required|max:120', 'readonly' => true],
                    'seo_title' => ['label' => 'SEO title', 'type' => 'text', 'rules' => 'nullable|max:190'],
                    'meta_description' => ['label' => 'Meta description', 'type' => 'textarea', 'rules' => 'nullable|max:320'],
                    'canonical_url' => ['label' => 'Canonical URL', 'type' => 'url', 'rules' => 'nullable|url|max:255'],
                    'og_image_id' => ['label' => 'Social sharing image', 'type' => 'image'],
                    'robots' => ['label' => 'Robots', 'type' => 'select', 'options' => ['' => 'Default (index, follow)', 'noindex, follow' => 'Hide from search (noindex)'], 'rules' => 'nullable|max:60'],
                ],
            ],
        ];
    }
}
