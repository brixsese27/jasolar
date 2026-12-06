<?php
declare(strict_types=1);

/**
 * Centralized JASOLAR business, contact, branding, SEO, security, and feature configuration.
 */

$env = $GLOBALS['jasolar_env'] ?? require __DIR__ . '/environment.php';
$isProduction = ($env['mode'] === 'production');

$config = [
    'environment' => $env['mode'],
    'base_path' => $env['base_path'],

    'company' => [
        'name' => 'JASOLAR',
        'legal_name' => 'JASOLAR',
        'established' => 2018,
        'tagline' => 'Powering a Brighter, Sustainable Future.',
        'industry' => 'Solar Energy Solutions and Turnkey EPC',
        'epc_expansion' => 'Engineering, Procurement, and Construction',
        'country' => 'Philippines',
        'service_area' => 'Naga City and nearby areas',
        'service_region' => 'Bicol',
        'short_description' => 'Established in 2018, JASOLAR delivers Turnkey Solar EPC solutions, hybrid and grid-tie solar packages, and energy storage systems serving Naga City and nearby areas.',
    ],

    'contact' => [
        'email' => 'alontok@jasolarph.com',
        'smart_display' => '0918 777 7776',
        'smart_href' => 'tel:+639187777776',
        'globe_display' => '0927 888 8881',
        'globe_href' => 'tel:+639278888881',
        'landline_display' => '(054) 884 9421',
        'landline_href' => 'tel:+63548849421',
        'addresses' => [
            [
                'street' => '17 Dayangdang',
                'locality' => 'Naga City',
                'postal' => '4400',
                'full' => '17 Dayangdang, Naga City 4400',
            ],
            [
                'street' => '26 Malubago',
                'locality' => 'Sipocot, Camarines Sur',
                'postal' => '4408',
                'full' => '26 Malubago, Sipocot, Camarines Sur 4408',
            ],
        ],
        'address' => null, // Kept null unless single primary customer-facing office is designated
        'operating_hours' => null,
        'map_embed_url' => null,
        'confirmed_service_areas' => ['Naga City and nearby areas'],
    ],

    'urls' => [
        'production' => 'https://jasolarph.com',
        'production_confirmed' => true,
        'local' => 'http://127.0.0.1:8123',
    ],

    'branding' => [
        'logo_mark' => 'assets/images/brand/jasolar-logo-mark.webp',
        'logo_mark_fallback' => 'assets/images/brand/jasolar-logo-mark.png',
        'logo_full' => 'assets/images/brand/jasolar-logo-full.webp',
        'logo_full_fallback' => 'assets/images/brand/jasolar-logo-full.png',
        'og_image' => 'assets/images/brand/og-jasolar.jpg',
        'favicon_ico' => 'favicon.ico',
        'favicon_16' => 'assets/images/brand/favicon-16x16.png',
        'favicon_32' => 'assets/images/brand/favicon-32x32.png',
        'apple_touch_icon' => 'assets/images/brand/apple-touch-icon.png',
        'webmanifest' => 'site.webmanifest',
    ],

    'social' => [
        // Populate with full https:// URLs only when official pages are confirmed.
        'facebook' => null,
        'messenger' => null,
        'instagram' => null,
        'linkedin' => null,
    ],

    'formsubmit' => [
        'inquiry_email' => 'alontok@jasolarph.com',
        'endpoint_token' => null,
        'activated' => true,
        'allow_preview_submission' => true,
        'test_mode_override' => $env['formsubmit_test_mode'] ?? null,
        'timeout_ms' => 15000,
        'subjects' => [
            'contact' => 'New Website Inquiry — JASOLAR',
            'quote' => 'New Solar Quotation Request — JASOLAR',
        ],
    ],

    'analytics' => [
        'enabled' => false,
        'measurement_id' => '',
        'require_consent' => true,
    ],

    'seo' => [
        // Automatically enabled in production; explicit preview mode stays noindex.
        'indexing_enabled' => $isProduction,
        'default_locale' => 'en_PH',
    ],

    'security' => [
        'hsts_enabled' => false,
    ],

    'features' => [
        'show_preview_projects' => !$isProduction,
        'show_testimonials' => false,
        'show_pricing' => false,
        'content_approved' => $isProduction,
    ],

    'assets' => [
        'version' => '2.0.1',
    ],

    'media' => [
        'hero_video' => [
            'desktop_src' => 'assets/videos/solar-corporate-showcase-720p.mp4',
            'mobile_src' => 'assets/videos/solar-corporate-showcase-480p.mp4',
            'poster_key' => 'hero-solar-drone',
            'duration_seconds' => 30,
        ],
    ],
];

if (!empty($env['overrides']['site']) && is_array($env['overrides']['site'])) {
    $config = array_replace_recursive($config, $env['overrides']['site']);
}

if ($isProduction) {
    $config['features']['show_preview_projects'] = false;
    $config['formsubmit']['test_mode_override'] = null;
}

return $config;
