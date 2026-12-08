<?php
declare(strict_types=1);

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
        'service_area' => 'Camarines Sur, Camarines Norte & Albay Provinces',
        'service_cities' => 'Daet, Naga City, Iriga City & Legazpi City',
        'service_region' => 'Bicol',
        'short_description' => 'Established in 2018, JASOLAR delivers Turnkey Solar EPC solutions, hybrid and grid-tie solar packages, and energy storage systems serving Camarines Sur, Camarines Norte, and Albay Provinces (Daet, Naga City, Iriga City, and Legazpi City).',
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
        'address' => null,
        'operating_hours' => null,
        'map_embed_url' => null,
        'google_maps_url' => null,
        'confirmed_service_areas' => [
            'Camarines Sur',
            'Camarines Norte',
            'Albay',
            'Daet',
            'Naga City',
            'Iriga City',
            'Legazpi City',
        ],
    ],

    'urls' => [
        'production' => 'https://jasolarph.com',
        'production_confirmed' => true,
        'local' => 'http://127.0.0.1:8123',
        'allowed_hosts' => ['jasolarph.com', 'www.jasolarph.com', 'jasolarph.smartkeepsake.com'],
    ],

    'branding' => [
        'logo_mark' => 'assets/images/brand/jasolar-logo-mark.webp',
        'logo_mark_fallback' => 'assets/images/brand/jasolar-logo-mark.png',
        'logo_full_fallback' => 'assets/images/brand/jasolar-logo-full.png',
        'og_image' => 'assets/images/brand/og-jasolar.jpg',
        'favicon_ico' => 'favicon.ico',
        'favicon_16' => 'assets/images/brand/favicon-16x16.png',
        'favicon_32' => 'assets/images/brand/favicon-32x32.png',
        'apple_touch_icon' => 'assets/images/brand/apple-touch-icon.png',
        'webmanifest' => 'site.webmanifest',
    ],

    'social' => [

        'facebook' => null,
        'messenger' => null,
        'instagram' => null,
        'linkedin' => null,
    ],

    'mail' => [
        'enabled' => true,
        'inquiry_email' => 'alontok@jasolarph.com',
        'cc_emails' => '',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_encryption' => 'tls',
        'smtp_username' => 'adminsmartkeepsake@gmail.com',
        'smtp_password' => '',
        'from_email' => 'adminsmartkeepsake@gmail.com',
        'from_name' => 'JASOLAR Website Inquiries',
        'allow_preview_submission' => true,
        'test_mode_override' => $env['formsubmit_test_mode'] ?? null,
        'timeout_ms' => 20000,
        'subjects' => [
            'contact' => 'New Website Inquiry — JASOLAR',
            'quote' => 'New Solar Quotation Request — JASOLAR',
            'careers' => 'New Career Application — JASOLAR',
        ],
    ],

    'analytics' => [
        'enabled' => false,
        'measurement_id' => '',
        'require_consent' => true,
    ],

    'seo' => [

        'indexing_enabled' => $isProduction,
        'default_locale' => 'en_PH',
        'google_site_verification' => trim((string) ($_SERVER['JASOLAR_GSC_VERIFICATION'] ?? getenv('JASOLAR_GSC_VERIFICATION') ?: '')),
    ],

    'security' => [
        'hsts_enabled' => true,
    ],

    'features' => [
        'show_preview_projects' => !$isProduction,
        'show_preview_testimonials' => !$isProduction,
        'show_testimonials_in_production' => true,
        'show_pricing' => false,
        'content_approved' => $isProduction,
    ],

    'assets' => [
        'version' => '2.1.1',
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
    $config['features']['show_preview_testimonials'] = false;
    $config['mail']['test_mode_override'] = null;
}

return $config;
