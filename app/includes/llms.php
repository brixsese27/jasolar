<?php
declare(strict_types=1);

function render_llms_txt(array $site): string
{
    $company = $site['company'] ?? [];
    $contact = $site['contact'] ?? [];

    $pages = [
        ['/', 'Home', 'Turnkey Solar EPC overview, residential solutions, and customer feedback in Naga City and Camarines Sur.'],
        ['/about', 'About Us', 'Company story since 2018, complete in-house EPC accountability, and Bicol engineering team.'],
        ['/services', 'Services', 'Residential solar, commercial and industrial solar EPC (15 kW–500 kW+), and LiFePO4 energy storage.'],
        ['/packages', 'Solar Packages', 'Hybrid (3.7 kW–10 kW+) and Grid-Tie (3.7 kW–10 kW) solar tiers plus custom commercial, farm, and off-grid EPC.'],
        ['/projects', 'Projects', 'Completed residential and commercial solar installations in Camarines Sur and Bicol, plus custom site assessment requests.'],
        ['/testimonials', 'Testimonials', 'Client-supplied feedback covering engineering safety, site visits, transparent pricing, and installation quality.'],
        ['/contact', 'Contact Us', 'Direct phone numbers, email, and office addresses in Naga City and Sipocot, Camarines Sur.'],
        ['/request-quote', 'Get a Quote', 'Request a free on-site load audit, roof inspection, and upfront solar quotation.'],
        ['/privacy-policy', 'Privacy Policy', 'How JASOLAR handles inquiry data in line with Philippine privacy principles.'],
    ];
    if (function_exists('cms_is_hiring_live') && cms_is_hiring_live()) {
        $pages[] = ['/careers', 'Careers & Hiring', 'Open positions for PRC/PEE electrical engineers, TESDA-certified solar installers, and technical staff.'];
    }

    $lines = [
        '# ' . (string) ($company['name'] ?? 'JASOLAR'),
        '',
        '> Turnkey Solar EPC provider established in 2018 serving Camarines Sur, Camarines Norte, and Albay Provinces (Daet, Naga City, Iriga City, and Legazpi City) in the Bicol Region, Philippines.',
        '',
        '## Core Pages',
    ];

    foreach ($pages as [$path, $label, $desc]) {
        $lines[] = '- [' . $label . '](' . absolute_url($path) . '): ' . $desc;
    }
    $lines[] = '- [Full Machine-Readable Reference](' . absolute_url('/llms-full.txt') . '): Detailed package specifications, turnkey inclusions, workflow, and FAQs.';

    $lines[] = '';
    $lines[] = '## Solar Packages & Services';
    $lines[] = '- [Hybrid Solar Packages](' . absolute_url('/packages#hybrid-packages') . '): 3.7 kW to 10 kW+ packages pairing 620W Tier-1 panels with 5 kWh to 20 kWh LiFePO4 battery backup.';
    $lines[] = '- [Grid-Tie Solar Packages](' . absolute_url('/packages#grid-tie-packages') . '): 3.7 kW to 10 kW daytime savings systems with CASURECO, CANORECO, and ALECO net-metering assistance.';
    $lines[] = '- [Custom Commercial, Farm & Off-Grid EPC](' . absolute_url('/packages#custom-epc') . '): Engineered 15 kW to 500 kW+ installations for buildings, farms, and standalone sites.';
    $lines[] = '- [Turnkey Solar Services](' . absolute_url('/services') . '): In-house load audit, roof inspection, PEE-signed electrical plans, installation, and monitoring.';
    $lines[] = '- [Loan Assistance with Comprehensive Home Insurance](' . absolute_url('/services#loan-assistance-insurance') . '): Guided solar loan assistance in Bicol and optional comprehensive home insurance coverage options (subject to eligibility, approval, and provider terms).';

    $lines[] = '';
    $lines[] = '## Key Facts';
    $lines[] = '- Established: ' . (string) ($company['established'] ?? '2018');
    $lines[] = '- Service Coverage: Camarines Sur, Camarines Norte, and Albay Provinces — including Daet, Naga City, Iriga City, and Legazpi City.';
    $lines[] = '- Credentials & Licensing: Government-registered, DOE-accredited solar EPC backed by a group of PRC and PEE licensed engineers and TESDA-certified solar installers.';
    $lines[] = '- Panel & Hardware Standards: 620W Tier-1 panels, certified inverters, typhoon-rated anodized aluminum mounting, complete DC/AC protection.';
    $lines[] = '- Engineering & Monitoring: Free on-site load audit and roof inspection, applicable Professional Electrical Engineer (PEE) plans, and 24/7 app monitoring.';
    $lines[] = '- Pricing Policy: Fixed upfront quotations issued after on-site inspection; no fixed online selling prices; savings and ROI estimates are indicative.';

    $lines[] = '';
    $lines[] = '## Contact & Offices';
    $lines[] = '- Email: ' . (string) ($contact['email'] ?? 'alontok@jasolarph.com');
    $lines[] = '- Globe: ' . (string) ($contact['globe_display'] ?? '0927 888 8881');
    $lines[] = '- Smart: ' . (string) ($contact['smart_display'] ?? '0918 777 7776');
    $lines[] = '- Landline: ' . (string) ($contact['landline_display'] ?? '(054) 884 9421');
    foreach ($contact['addresses'] ?? [] as $addr) {
        $lines[] = '- Office (' . (string) $addr['locality'] . '): ' . (string) $addr['full'];
    }

    return implode("\n", $lines) . "\n";
}

function render_llms_full_txt(array $site): string
{
    $company = $site['company'] ?? [];
    $contact = $site['contact'] ?? [];
    $companyContent = load_content('company');
    $servicesData = load_content('services');
    $packagesContent = load_content('packages');
    $projectsContent = load_content('projects');
    $homeFaqs = load_content('faq');

    $lines = [
        '# ' . (string) ($company['name'] ?? 'JASOLAR') . ' — Full Technical & Service Reference',
        '',
        '> Turnkey Solar EPC provider established in 2018 serving Camarines Sur, Camarines Norte, and Albay Provinces (Daet, Naga City, Iriga City, and Legazpi City) in the Bicol Region, Philippines.',
        '',
        'Canonical URL: ' . absolute_url('/'),
        'Concise Index: ' . absolute_url('/llms.txt'),
        '',
        '## Company Overview',
        (string) ($companyContent['about_official']['story']['title'] ?? 'From Humble Beginnings to Powering Bicol and South Luzon'),
        implode("\n\n", array_map('strval', $companyContent['about_official']['story']['paragraphs'] ?? [])),
        'Mission: ' . (string) ($companyContent['about_official']['story']['mission'] ?? 'Our mission remains the same as it was on day one: building energy independence, one rooftop at a time.'),
        'Credentials & Licensing: Government-registered, DOE-accredited Turnkey Solar EPC established in 2018, staffed by a group of PRC and PEE licensed engineers and TESDA-certified solar installers.',
        '',
        '### Turnkey EPC Phases (Engineering, Procurement, Construction)',
    ];

    foreach ($companyContent['epc_overview']['pillars'] ?? [] as $pillar) {
        $lines[] = '- ' . (string) $pillar['name'] . ': ' . (string) $pillar['description'];
    }

    $lines[] = '';
    $lines[] = '### Installation Workflow';
    foreach ($companyContent['approach']['steps'] ?? [] as $step) {
        $lines[] = '- Step ' . (string) $step['step'] . ' — ' . (string) $step['title'] . ': ' . (string) $step['description'];
    }

    $lines[] = '';
    $lines[] = '## Core Services (' . absolute_url('/services') . ')';
    foreach ($servicesData['items'] ?? [] as $svc) {
        if (empty($svc['enabled'])) {
            continue;
        }
        $lines[] = '### ' . (string) $svc['name'];
        $lines[] = (string) $svc['description'];
        foreach ($svc['highlights'] ?? [] as $highlight) {
            $lines[] = '- ' . (string) $highlight;
        }
        $lines[] = '';
    }

    $lines[] = '## Solar Packages (' . absolute_url('/packages') . ')';
    $lines[] = '### Hybrid Solar Packages (Grid + LiFePO4 Battery Backup)';
    foreach ($packagesContent['hybrid']['items'] ?? [] as $pkg) {
        $lines[] = '- ' . (string) $pkg['name']
            . ' | Ideal Monthly Bill: ' . (string) $pkg['ideal_bill']
            . ' | Setup: ' . (string) $pkg['setup']
            . ' | Powers: ' . (string) $pkg['powers'];
    }

    $lines[] = '';
    $lines[] = '### Grid-Tie Solar Packages (Daytime Savings + Net-Metering Support)';
    foreach ($packagesContent['grid_tie']['items'] ?? [] as $pkg) {
        $lines[] = '- ' . (string) $pkg['name']
            . ' | Ideal Monthly Bill: ' . (string) $pkg['ideal_bill']
            . ' | Setup: ' . (string) $pkg['setup'];
    }
    $lines[] = 'Note: ' . (string) ($packagesContent['grid_tie']['outage_note'] ?? '');

    $lines[] = '';
    $lines[] = '### Custom Commercial, Agricultural Farm & Off-Grid EPC';
    foreach ($packagesContent['custom_epc']['items'] ?? [] as $epc) {
        $lines[] = '- ' . (string) $epc['title'] . ' (' . (string) $epc['capacity_range'] . '): '
            . (string) $epc['description'] . ' ' . (string) $epc['detail'];
    }

    $lines[] = '';
    $lines[] = '### Included in Every Turnkey Package';
    foreach ($packagesContent['inclusions']['items'] ?? [] as $inc) {
        $lines[] = '- ' . (string) $inc['title'] . ': ' . (string) $inc['description'];
    }
    if (!empty($packagesContent['disclaimer'])) {
        $lines[] = '';
        $lines[] = 'Disclaimer: ' . (string) $packagesContent['disclaimer'];
    }

    if (!empty($projectsContent['verified']) && is_array($projectsContent['verified'])) {
        $lines[] = '';
        $lines[] = '## Completed Solar Installations (' . absolute_url('/projects') . ')';
        foreach ($projectsContent['verified'] as $proj) {
            $lines[] = '### ' . (string) ($proj['title'] ?? 'Solar Installation') . ' — ' . (string) ($proj['location'] ?? 'Camarines Sur');
            $lines[] = (string) ($proj['description'] ?? '');
            foreach ($proj['specs'] ?? [] as $spec) {
                $lines[] = '- ' . (string) ($spec['label'] ?? '') . ': ' . (string) ($spec['value'] ?? '');
            }
            $lines[] = '';
        }
    }

    $lines[] = '';
    $lines[] = '## Homepage Frequently Asked Questions (' . absolute_url('/') . ')';
    foreach ($homeFaqs as $faq) {
        $lines[] = '### ' . (string) $faq['question'];
        $lines[] = (string) $faq['answer'];
        $lines[] = '';
    }

    $lines[] = '## Solar Package Frequently Asked Questions (' . absolute_url('/packages#packages-faq') . ')';
    foreach ($packagesContent['faq'] ?? [] as $faq) {
        $lines[] = '### ' . (string) $faq['question'];
        $lines[] = (string) $faq['answer'];
        $lines[] = '';
    }

    $lines[] = '## Contact & Offices (' . absolute_url('/contact') . ')';
    $lines[] = '- Email: ' . (string) ($contact['email'] ?? 'alontok@jasolarph.com');
    $lines[] = '- Globe: ' . (string) ($contact['globe_display'] ?? '0927 888 8881');
    $lines[] = '- Smart: ' . (string) ($contact['smart_display'] ?? '0918 777 7776');
    $lines[] = '- Landline: ' . (string) ($contact['landline_display'] ?? '(054) 884 9421');
    foreach ($contact['addresses'] ?? [] as $addr) {
        $lines[] = '- ' . (string) $addr['locality'] . ': ' . (string) $addr['full'];
    }
    $lines[] = '- Request a Free Custom Quote: ' . absolute_url('/request-quote');

    return implode("\n", $lines) . "\n";
}
