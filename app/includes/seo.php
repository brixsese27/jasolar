<?php
declare(strict_types=1);

function seo_route_defaults(string $routeKey): array
{
    $routes = [
        'home' => [
            'path' => '/',
            'title' => 'Solar Installation in Naga City | JASOLAR Camarines Sur',
            'description' => 'Trusted solar panel installer in Naga City and Camarines Sur since 2018. Turnkey residential and commercial solar installation, hybrid, and grid-tie EPC.',
            'crumb' => 'Home',
            'indexable' => true,
        ],
        'about' => [
            'path' => '/about',
            'title' => 'About JASOLAR | Solar Panel Installer in Camarines Sur',
            'description' => 'Established in 2018, JASOLAR is a government-registered solar panel installer in Naga City and Camarines Sur with PRC/PEE engineers and TESDA crews.',
            'crumb' => 'About Us',
            'indexable' => true,
        ],
        'services' => [
            'path' => '/services',
            'title' => 'Solar Energy Services & Solutions | JASOLAR Naga City',
            'description' => 'Solar energy solutions in Naga City and Bicol: residential and commercial solar installation (15 kW–500 kW+), grid-tie, hybrid, and LiFePO4 battery EPC.',
            'crumb' => 'Services',
            'indexable' => true,
        ],
        'packages' => [
            'path' => '/packages',
            'title' => 'Hybrid & Grid-Tie Solar Packages in Naga City | JASOLAR',
            'description' => 'Compare hybrid solar systems in Bicol (3.7 kW–10 kW+) and grid-tie solar installation packages plus custom commercial and farm EPC in Camarines Sur.',
            'crumb' => 'Solar Packages',
            'indexable' => true,
        ],
        'projects' => [
            'path' => '/projects',
            'title' => 'Solar Project Portfolio in Camarines Sur & Bicol | JASOLAR',
            'description' => 'Completed residential and commercial solar installations in Camarines Sur, including our 6 kW hybrid solar setup in Planza, San Fernando, and Bicol EPC.',
            'crumb' => 'Projects',
            'indexable' => true,
        ],
        'testimonials' => [
            'path' => '/testimonials',
            'title' => 'Client Testimonials & Solar Reviews | JASOLAR Naga City',
            'description' => 'Read real customer feedback from Naga City and Camarines Sur homeowners on JASOLAR safety-first solar engineering, drone audits, and upfront pricing.',
            'crumb' => 'Testimonials',
            'indexable' => true,
        ],
        'contact' => [
            'path' => '/contact',
            'title' => 'Contact JASOLAR | Naga City & Sipocot Solar Installer',
            'description' => 'Contact JASOLAR in Naga City (17 Dayangdang) or Sipocot, Camarines Sur (26 Malubago) by phone, email, or inquiry form for solar panel installation.',
            'crumb' => 'Contact Us',
            'indexable' => true,
        ],
        'request-quote' => [
            'path' => '/request-quote',
            'title' => 'Get a Free Custom Solar Quote | JASOLAR Naga City',
            'description' => 'Request a free custom solar quote and on-site load audit in Naga City and Camarines Sur for hybrid, grid-tie, commercial, farm, or off-grid solar EPC.',
            'crumb' => 'Get a Quote',
            'indexable' => true,
        ],
        'privacy-policy' => [
            'path' => '/privacy-policy',
            'title' => 'Privacy Policy | JASOLAR',
            'description' => 'Understand how JASOLAR collects, processes, and protects customer inquiry information in accordance with Philippine data privacy principles.',
            'crumb' => 'Privacy Policy',
            'indexable' => true,
        ],
        'careers' => [
            'path' => '/careers',
            'title' => 'Careers & Hiring in Naga City | JASOLAR',
            'description' => 'Explore solar engineering, TESDA-certified installer, and technical career openings with JASOLAR in Naga City and Camarines Sur.',
            'crumb' => 'Careers',
            'indexable' => true,
        ],
        '404' => [
            'path' => '/404',
            'title' => 'Page Not Found | JASOLAR',
            'description' => 'The requested page could not be found on the JASOLAR website.',
            'crumb' => 'Page Not Found',
            'indexable' => false,
        ],
    ];

    return $routes[$routeKey] ?? $routes['404'];
}

function build_base_schemas(array $pageMeta): array
{
    $company = site_config('company', []);
    $contact = site_config('contact', []);
    $branding = site_config('branding', []);
    $orgId = absolute_url('/') . '#organization';
    $siteId = absolute_url('/') . '#website';

    $socialSameAs = [];
    foreach (get_active_social_links() as $item) {
        $socialSameAs[] = $item['url'];
    }

    $areaServed = [
        ['@type' => 'City', 'name' => 'Naga City'],
        ['@type' => 'AdministrativeArea', 'name' => 'Sipocot, Camarines Sur'],
        ['@type' => 'AdministrativeArea', 'name' => 'Camarines Sur'],
        ['@type' => 'AdministrativeArea', 'name' => 'Bicol Region, Philippines'],
    ];

    $globeTel = preg_replace('/^tel:/i', '', (string) ($contact['globe_href'] ?? '+639278888881')) ?: '+639278888881';
    $smartTel = preg_replace('/^tel:/i', '', (string) ($contact['smart_href'] ?? '+639187777776')) ?: '+639187777776';
    $landlineTel = preg_replace('/^tel:/i', '', (string) ($contact['landline_href'] ?? '+63548849421')) ?: '+63548849421';

    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $orgId,
        'name' => (string) ($company['name'] ?? 'JASOLAR'),
        'alternateName' => 'JASOLAR Philippines',
        'slogan' => (string) ($company['tagline'] ?? 'Powering a Brighter, Sustainable Future.'),
        'foundingDate' => (string) ($company['established'] ?? '2018'),
        'url' => absolute_url('/'),
        'description' => (string) ($company['short_description'] ?? ''),
        'email' => (string) ($contact['email'] ?? ''),
        'telephone' => $globeTel,
        'areaServed' => $areaServed,
        'knowsAbout' => [
            'Turnkey Solar EPC',
            'PRC and PEE Licensed Solar Electrical Engineering',
            'TESDA-Certified Solar PV Installation',
            'Residential Hybrid Solar Systems',
            'Residential Grid-Tie Solar Systems',
            'Commercial and Industrial Solar EPC (15 kW to 500 kW+)',
            'Agricultural and Farm Solar Systems',
            'Off-Grid Solar Installations',
            'LiFePO4 Battery Energy Storage',
            'Net Metering (CASURECO, CANORECO, ALECO)',
            'Typhoon-Rated Solar Mounting Systems',
        ],
        'contactPoint' => [
            [
                '@type' => 'ContactPoint',
                'telephone' => $smartTel,
                'contactType' => 'customer service',
                'areaServed' => 'PH',
                'availableLanguage' => ['English', 'Filipino'],
            ],
            [
                '@type' => 'ContactPoint',
                'telephone' => $globeTel,
                'contactType' => 'customer service',
                'areaServed' => 'PH',
                'availableLanguage' => ['English', 'Filipino'],
            ],
            [
                '@type' => 'ContactPoint',
                'telephone' => $landlineTel,
                'contactType' => 'customer service',
                'areaServed' => 'PH',
                'availableLanguage' => ['English', 'Filipino'],
            ],
        ],
    ];

    if (!empty($contact['addresses']) && is_array($contact['addresses'])) {
        $orgSchema['location'] = [];
        foreach ($contact['addresses'] as $idx => $addr) {
            $postalAddr = [
                '@type' => 'PostalAddress',
                'streetAddress' => (string) $addr['street'],
                'addressLocality' => (string) $addr['locality'],
                'addressRegion' => 'Camarines Sur',
                'postalCode' => (string) $addr['postal'],
                'addressCountry' => 'PH',
            ];
            if ($idx === 0) {
                $orgSchema['address'] = $postalAddr;
            }
            $orgSchema['location'][] = [
                '@type' => 'Place',
                'address' => $postalAddr,
            ];
        }
    }

    if (!empty($branding['logo_full_fallback'])) {
        $orgSchema['logo'] = [
            '@type' => 'ImageObject',
            'url' => request_origin() . asset_url((string) $branding['logo_full_fallback']),
            'width' => 640,
            'height' => 490,
        ];
    }
    if (!empty($socialSameAs)) {
        $orgSchema['sameAs'] = $socialSameAs;
    }

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $siteId,
        'url' => absolute_url('/'),
        'name' => (string) ($company['name'] ?? 'JASOLAR'),
        'description' => (string) ($company['tagline'] ?? ''),
        'publisher' => ['@id' => $orgId],
    ];

    $pageUrl = absolute_url((string) ($pageMeta['path'] ?? '/'));
    $webPageSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        '@id' => $pageUrl . '#webpage',
        'url' => $pageUrl,
        'name' => (string) ($pageMeta['title'] ?? 'JASOLAR'),
        'description' => (string) ($pageMeta['description'] ?? ''),
        'inLanguage' => 'en-PH',
        'isPartOf' => ['@id' => $siteId],
        'about' => ['@id' => $orgId],
        'speakable' => [
            '@type' => 'SpeakableSpecification',
            'cssSelector' => ['h1', '.hero__lead', '.page-hero__lead', '.section-lead', '.accordion__body'],
        ],
    ];

    $schemas = [$orgSchema, $websiteSchema, $webPageSchema];

    if (($pageMeta['path'] ?? '/') !== '/' && !empty($pageMeta['indexable'])) {
        $schemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => absolute_url('/'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => (string) ($pageMeta['crumb'] ?? ''),
                    'item' => $pageUrl,
                ],
            ],
        ];
    }

    return $schemas;
}

function build_faq_schema(array $faqItems): ?array
{
    $entities = [];
    foreach ($faqItems as $item) {
        $q = trim((string) ($item['question'] ?? ''));
        $a = trim((string) ($item['answer'] ?? ''));
        if ($q === '' || $a === '') {
            continue;
        }
        $entities[] = [
            '@type' => 'Question',
            'name' => $q,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $a,
            ],
        ];
    }

    if (empty($entities)) {
        return null;
    }

    return [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $entities,
    ];
}

function build_packages_catalog_schema(array $packagesContent): array
{
    $orgId = absolute_url('/') . '#organization';
    $catalogItems = [];

    $hybridOffers = [];
    foreach ($packagesContent['hybrid']['items'] ?? [] as $pkg) {
        $hybridOffers[] = [
            '@type' => 'Offer',
            'itemOffered' => [
                '@type' => 'Service',
                'name' => (string) $pkg['name'],
                'description' => (string) $pkg['setup'] . ' · Ideal monthly electricity bill: ' . (string) $pkg['ideal_bill'] . ' · Powers: ' . (string) $pkg['powers'],
            ],
        ];
    }
    if (!empty($hybridOffers)) {
        $catalogItems[] = [
            '@type' => 'OfferCatalog',
            'name' => 'Hybrid Solar Packages (3.7 kW–10 kW+ with LiFePO4 Battery Backup)',
            'itemListElement' => $hybridOffers,
        ];
    }

    $gridTieOffers = [];
    foreach ($packagesContent['grid_tie']['items'] ?? [] as $pkg) {
        $gridTieOffers[] = [
            '@type' => 'Offer',
            'itemOffered' => [
                '@type' => 'Service',
                'name' => (string) $pkg['name'],
                'description' => (string) $pkg['setup'] . ' · Ideal monthly electricity bill: ' . (string) $pkg['ideal_bill'],
            ],
        ];
    }
    if (!empty($gridTieOffers)) {
        $catalogItems[] = [
            '@type' => 'OfferCatalog',
            'name' => 'Grid-Tie Solar Packages (3.7 kW–10 kW with Net-Metering Support)',
            'itemListElement' => $gridTieOffers,
        ];
    }

    $epcOffers = [];
    foreach ($packagesContent['custom_epc']['items'] ?? [] as $epc) {
        $epcOffers[] = [
            '@type' => 'Offer',
            'itemOffered' => [
                '@type' => 'Service',
                'name' => (string) $epc['title'] . ' (' . (string) $epc['capacity_range'] . ')',
                'description' => (string) $epc['description'] . ' ' . (string) $epc['detail'],
            ],
        ];
    }
    if (!empty($epcOffers)) {
        $catalogItems[] = [
            '@type' => 'OfferCatalog',
            'name' => 'Custom Commercial, Agricultural Farm & Off-Grid Solar EPC (15 kW–500 kW+)',
            'itemListElement' => $epcOffers,
        ];
    }

    return [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'serviceType' => 'Turnkey Solar EPC & Solar Packages',
        'url' => absolute_url('/packages'),
        'provider' => ['@id' => $orgId],
        'areaServed' => [
            ['@type' => 'City', 'name' => 'Naga City'],
            ['@type' => 'AdministrativeArea', 'name' => 'Sipocot, Camarines Sur'],
            ['@type' => 'AdministrativeArea', 'name' => 'Camarines Sur'],
            ['@type' => 'AdministrativeArea', 'name' => 'Bicol Region, Philippines'],
        ],
        'hasOfferCatalog' => [
            '@type' => 'OfferCatalog',
            'name' => 'JASOLAR Turnkey Solar Packages',
            'itemListElement' => $catalogItems,
        ],
    ];
}

function build_careers_schemas(array $jobs): array
{
    $orgId = absolute_url('/') . '#organization';
    $schemas = [];
    foreach ($jobs as $job) {
        $title = trim((string) ($job['title'] ?? ''));
        if ($title === '') {
            continue;
        }
        $empType = strtoupper(str_replace([' ', '-'], '_', (string) ($job['employment_type'] ?? 'FULL_TIME')));
        $datePosted = substr((string) ($job['created_at'] ?? gmdate('Y-m-d')), 0, 10);
        $descParts = array_filter([
            trim((string) ($job['summary'] ?? '')),
            trim((string) ($job['qualifications'] ?? '')),
            trim((string) ($job['responsibilities'] ?? '')),
        ]);
        $schemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $title,
            'description' => implode("\n\n", $descParts),
            'datePosted' => $datePosted,
            'employmentType' => $empType,
            'hiringOrganization' => [
                '@type' => 'Organization',
                '@id' => $orgId,
                'name' => (string) site_config('company.name', 'JASOLAR'),
                'sameAs' => absolute_url('/'),
            ],
            'jobLocation' => [
                '@type' => 'Place',
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => (string) ($job['location'] ?? 'Naga City, Camarines Sur'),
                    'addressRegion' => 'Camarines Sur',
                    'addressCountry' => 'PH',
                ],
            ],
        ];
    }
    return $schemas;
}

function build_local_business_schemas(): array
{
    $company = site_config('company', []);
    $contact = site_config('contact', []);
    $branding = site_config('branding', []);
    $addresses = $contact['addresses'] ?? [];
    if (empty($addresses) || !is_array($addresses)) {
        return [];
    }

    $orgId = absolute_url('/') . '#organization';
    $contactUrl = absolute_url('/contact');
    $globeTel = preg_replace('/^tel:/i', '', (string) ($contact['globe_href'] ?? '+639278888881')) ?: '+639278888881';
    $imageUrl = request_origin() . asset_url((string) ($branding['og_image'] ?? 'assets/images/brand/og-jasolar.jpg'));
    $operatingHours = trim((string) ($contact['operating_hours'] ?? ''));
    $mapsUrl = trim((string) ($contact['google_maps_url'] ?? ''));

    $socialSameAs = [];
    foreach (get_active_social_links() as $item) {
        $socialSameAs[] = $item['url'];
    }

    $areaServed = [
        ['@type' => 'City', 'name' => 'Naga City'],
        ['@type' => 'AdministrativeArea', 'name' => 'Sipocot, Camarines Sur'],
        ['@type' => 'AdministrativeArea', 'name' => 'Camarines Sur'],
        ['@type' => 'AdministrativeArea', 'name' => 'Bicol Region, Philippines'],
    ];

    $schemas = [];
    foreach (array_values($addresses) as $idx => $addr) {
        $locality = trim((string) ($addr['locality'] ?? ''));
        $street = trim((string) ($addr['street'] ?? ''));
        $postal = trim((string) ($addr['postal'] ?? ''));
        if ($street === '' && $locality === '') {
            continue;
        }

        $lowerLoc = strtolower($locality);
        if (str_contains($lowerLoc, 'naga')) {
            $branchId = 'naga';
            $branchTitle = 'Naga City Office';
        } elseif (str_contains($lowerLoc, 'sipocot')) {
            $branchId = 'sipocot';
            $branchTitle = 'Sipocot Office';
        } else {
            $branchId = 'office-' . ($idx + 1);
            $branchTitle = $locality !== '' ? ($locality . ' Office') : ('Office ' . ($idx + 1));
        }

        $lb = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => $contactUrl . '#localbusiness-' . $branchId,
            'name' => (string) ($company['name'] ?? 'JASOLAR') . ' — ' . $branchTitle,
            'url' => $contactUrl,
            'image' => $imageUrl,
            'telephone' => $globeTel,
            'email' => (string) ($contact['email'] ?? ''),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $street,
                'addressLocality' => $locality,
                'addressRegion' => 'Camarines Sur',
                'postalCode' => $postal,
                'addressCountry' => 'PH',
            ],
            'areaServed' => $areaServed,
            'parentOrganization' => ['@id' => $orgId],
        ];

        if ($operatingHours !== '') {
            $lb['openingHours'] = $operatingHours;
        }
        if ($mapsUrl !== '' && str_starts_with($mapsUrl, 'https://') && filter_var($mapsUrl, FILTER_VALIDATE_URL) !== false) {
            $lb['hasMap'] = $mapsUrl;
        }
        if (!empty($socialSameAs)) {
            $lb['sameAs'] = $socialSameAs;
        }

        $schemas[] = $lb;
    }

    return $schemas;
}

function render_seo_head(array $pageMeta, array $extraSchemas = []): string
{
    $title = (string) ($pageMeta['title'] ?? 'JASOLAR');
    $description = (string) ($pageMeta['description'] ?? '');
    $canonicalPath = (string) ($pageMeta['path'] ?? '/');
    $canonicalUrl = absolute_url($canonicalPath);
    $indexingAllowed = is_indexing_allowed();
    $indexable = !empty($pageMeta['indexable']) && $indexingAllowed;

    if ($indexable) {
        $robotsContent = 'index, follow';
    } elseif (!$indexingAllowed) {
        $robotsContent = 'noindex, nofollow, noarchive';
    } else {
        $robotsContent = ($canonicalPath === '/404') ? 'noindex, nofollow, noarchive' : 'noindex, follow';
    }

    $socialOrigin = active_origin();
    $ogUrl = $indexingAllowed ? $canonicalUrl : ($socialOrigin . url($canonicalPath));
    $ogImage = $socialOrigin . asset_url((string) site_config('branding.og_image', 'assets/images/brand/og-jasolar.jpg'));
    $locale = (string) site_config('seo.default_locale', 'en_PH');
    $gscToken = trim((string) site_config('seo.google_site_verification', ''));

    $lines = [];
    $lines[] = '<title>' . e($title) . '</title>';
    $lines[] = '<meta name="description" content="' . e($description) . '">';
    $lines[] = '<meta name="robots" content="' . e($robotsContent) . '">';
    if ($gscToken !== '' && $indexingAllowed) {
        $lines[] = '<meta name="google-site-verification" content="' . e($gscToken) . '">';
    }
    if (!empty($pageMeta['indexable'])) {
        $lines[] = '<link rel="canonical" href="' . e($canonicalUrl) . '">';
    }

    $lines[] = '<meta property="og:type" content="website">';
    $lines[] = '<meta property="og:site_name" content="' . e((string) site_config('company.name', 'JASOLAR')) . '">';
    $lines[] = '<meta property="og:locale" content="' . e($locale) . '">';
    $lines[] = '<meta property="og:title" content="' . e($title) . '">';
    $lines[] = '<meta property="og:description" content="' . e($description) . '">';
    if (!empty($pageMeta['indexable'])) {
        $lines[] = '<meta property="og:url" content="' . e($ogUrl) . '">';
    }
    $lines[] = '<meta property="og:image" content="' . e($ogImage) . '">';
    if (str_starts_with($ogImage, 'https://')) {
        $lines[] = '<meta property="og:image:secure_url" content="' . e($ogImage) . '">';
    }
    $lines[] = '<meta property="og:image:type" content="image/jpeg">';
    $lines[] = '<meta property="og:image:width" content="1200">';
    $lines[] = '<meta property="og:image:height" content="630">';
    $lines[] = '<meta property="og:image:alt" content="JASOLAR — Turnkey Solar EPC and Solar Energy Solutions">';
    $lines[] = '<meta name="twitter:card" content="summary_large_image">';
    $lines[] = '<meta name="twitter:title" content="' . e($title) . '">';
    $lines[] = '<meta name="twitter:description" content="' . e($description) . '">';
    $lines[] = '<meta name="twitter:image" content="' . e($ogImage) . '">';
    $lines[] = '<meta name="twitter:image:alt" content="JASOLAR — Turnkey Solar EPC and Solar Energy Solutions">';

    $lines[] = '<link rel="icon" href="' . e(url('/' . ltrim((string) site_config('branding.favicon_ico', 'favicon.ico'), '/'))) . '" sizes="any">';
    $lines[] = '<link rel="icon" type="image/png" sizes="32x32" href="' . e(asset_url((string) site_config('branding.favicon_32'))) . '">';
    $lines[] = '<link rel="icon" type="image/png" sizes="16x16" href="' . e(asset_url((string) site_config('branding.favicon_16'))) . '">';
    $lines[] = '<link rel="apple-touch-icon" sizes="180x180" href="' . e(asset_url((string) site_config('branding.apple_touch_icon'))) . '">';
    $lines[] = '<link rel="manifest" href="' . e(url('/' . ltrim((string) site_config('branding.webmanifest', 'site.webmanifest'), '/'))) . '">';
    $lines[] = '<meta name="theme-color" content="#0B192C">';

    if (!empty($pageMeta['indexable'])) {
        $allSchemas = array_merge(build_base_schemas($pageMeta), $extraSchemas);
        foreach ($allSchemas as $schema) {
            // Security (SEC-03): Encode <, >, &, ', " so CMS text containing </script> cannot break out of JSON-LD.
            $json = json_encode(
                $schema,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            if ($json !== false) {
                $lines[] = '<script type="application/ld+json">' . $json . '</script>';
            }
        }
    }

    return implode("\n    ", $lines);
}
