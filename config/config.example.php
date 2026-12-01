<?php
/**
 * Application configuration.
 *
 * Copy this file to config/config.php and fill in real values.
 * config/config.php is git-ignored and must NEVER be placed inside the public web root.
 *
 * Secrets (database password, SMTP password, setup key) live only here — never in the database
 * and never in source code.
 */
return [
    'app' => [
        'env'      => 'production',          // 'production' or 'development'
        'debug'    => false,                 // never true in production: shows stack traces
        'url'      => 'https://www.example.com', // canonical base URL, no trailing slash
        'timezone' => 'Pacific/Auckland',    // business time zone (NZST/NZDT); all booking times use it
        'force_https' => true,               // redirect HTTP to HTTPS (needs SSL on the host)
        // One-time key required by /setup to create the first admin account.
        // Generate with:  php -r "echo bin2hex(random_bytes(24));"
        // Remove or blank it after setup.
        'setup_key' => '',
        // Secret used to sign client "manage my booking" links and hash IPs. 64 random hex chars.
        'secret'   => 'CHANGE-ME-64-hex-characters',
    ],

    'paths' => [
        // Absolute path of the public web root (where index.php lives).
        // Default: the "public" folder next to "app". On GoDaddy, often /home/USER/public_html
        'public' => null,
    ],

    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'wellness',
        'user'     => 'wellness',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    'mail' => [
        // 'smtp' sends through the SMTP server below.
        // 'mail' uses PHP mail() (GoDaddy's local relay); use only if SMTP is unavailable.
        // 'log'  writes emails to storage/logs/mail.log instead of sending (development).
        'driver'     => 'smtp',
        'host'       => 'smtpout.secureserver.net', // GoDaddy Workspace / Microsoft 365: smtp.office365.com
        'port'       => 465,                        // 465 = implicit TLS, 587 = STARTTLS
        'encryption' => 'ssl',                      // 'ssl' (465), 'tls' (587) or '' (not recommended)
        'username'   => '',
        'password'   => '',
        'from_email' => 'hello@example.com',
        'from_name'  => 'Something About Breath',
        'timeout'    => 15,
    ],

    // Online payments. Turn them on in Admin → Settings → Payments once keys are set here.
    // Use TEST keys until everything is checked, then swap in LIVE keys. Never commit real keys.
    'payments' => [
        'stripe' => [
            // Dashboard → Developers → API keys. sk_test_... (test) or sk_live_... (live).
            // A restricted key with write access to Checkout Sessions and Refunds is recommended.
            'secret_key'     => '',
            // Dashboard → Developers → Webhooks → your endpoint → Signing secret (whsec_...).
            'webhook_secret' => '',
        ],
        'paypal' => [
            // developer.paypal.com → Apps & Credentials → your REST app.
            'mode'          => 'sandbox',   // 'sandbox' or 'live'
            'client_id'     => '',
            'client_secret' => '',
            // The ID PayPal shows for the webhook you create for this site (used to verify notifications).
            'webhook_id'    => '',
        ],
    ],

    'security' => [
        'session_name'        => 'wellness_sid',
        'session_idle_minutes'=> 60,     // admin is signed out after this much inactivity
        'login_max_attempts'  => 5,      // per email+IP within the window below
        'login_window_minutes'=> 15,
        'upload_max_mb'       => 8,
    ],
];
