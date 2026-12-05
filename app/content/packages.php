<?php
declare(strict_types=1);

/**
 * Centralized JASOLAR Turnkey Solar Packages, Custom EPC categories, Inclusions,
 * FAQs, and allowlisted quotation package slugs.
 *
 * Client note: Nominal package labels (e.g., 3.7 kW, 6 kW, 8 kW, 10 kW, 10 kW+)
 * reflect inverter/package tiers; calculated panel totals (6x620W=3.72kW, 10x620W=6.20kW,
 * 14x620W=8.68kW, 16x620W=9.92kW, 16-20x620W=9.92-12.40kW) are preserved verbatim and flagged
 * for client confirmation in LAUNCH-CHECKLIST.md.
 */

$hybridPackages = [
    [
        'slug' => 'hybrid-3-7kw',
        'name' => '3.7 kW Hybrid — Starter Home',
        'ideal_bill' => '₱4,000–₱6,500/mo',
        'powers' => 'Lights, fans, refrigerator, TV, Wi-Fi + 1 inverter aircon',
        'setup' => '6 × 620W Tier-1 panels + 3.6–5kW hybrid inverter + 5 kWh LiFePO4 battery',
        'panels_spec' => '6 × 620W Tier-1 panels',
        'inverter_spec' => '3.6–5kW hybrid inverter',
        'battery_spec' => '5 kWh LiFePO4 battery',
        'popular' => false,
    ],
    [
        'slug' => 'hybrid-6kw',
        'name' => '6 kW Hybrid — Most Popular',
        'ideal_bill' => '₱7,000–₱12,000/mo',
        'powers' => 'Whole-home baseline + 1–2 inverter aircons with overnight backup',
        'setup' => '10 × 620W Tier-1 panels + 6kW hybrid inverter + 10 kWh LiFePO4 battery',
        'panels_spec' => '10 × 620W Tier-1 panels',
        'inverter_spec' => '6kW hybrid inverter',
        'battery_spec' => '10 kWh LiFePO4 battery',
        'popular' => true,
    ],
    [
        'slug' => 'hybrid-8kw',
        'name' => '8 kW Hybrid — Large Family Home',
        'ideal_bill' => '₱13,000–₱18,000/mo',
        'powers' => '2–3 inverter aircons, multiple refrigerators, water pump and household loads',
        'setup' => '14 × 620W Tier-1 panels + 8kW hybrid inverter + 15–16 kWh LiFePO4 battery',
        'panels_spec' => '14 × 620W Tier-1 panels',
        'inverter_spec' => '8kW hybrid inverter',
        'battery_spec' => '15–16 kWh LiFePO4 battery',
        'popular' => false,
    ],
    [
        'slug' => 'hybrid-10kw-plus',
        'name' => '10 kW+ Hybrid — Executive / Villa',
        'ideal_bill' => '₱18,000+/mo',
        'powers' => '3–5 inverter aircons, heavy appliances and extended backup',
        'setup' => '16–20 × 620W Tier-1 panels + 10–12kW hybrid inverter + 16–20 kWh LiFePO4 battery',
        'panels_spec' => '16–20 × 620W Tier-1 panels',
        'inverter_spec' => '10–12kW hybrid inverter',
        'battery_spec' => '16–20 kWh LiFePO4 battery',
        'popular' => false,
    ],
];

$gridTiePackages = [
    [
        'slug' => 'grid-tie-3-7kw',
        'name' => '3.7 kW Grid-Tie',
        'ideal_bill' => '₱4,000–₱6,000/mo',
        'setup' => '6 × 620W Tier-1 panels + grid-tie inverter',
        'panels_spec' => '6 × 620W Tier-1 panels',
        'inverter_spec' => 'Grid-tie inverter',
    ],
    [
        'slug' => 'grid-tie-6kw',
        'name' => '6 kW Grid-Tie',
        'ideal_bill' => '₱7,000–₱11,000/mo',
        'setup' => '10 × 620W Tier-1 panels + grid-tie inverter',
        'panels_spec' => '10 × 620W Tier-1 panels',
        'inverter_spec' => 'Grid-tie inverter',
    ],
    [
        'slug' => 'grid-tie-8kw',
        'name' => '8 kW Grid-Tie',
        'ideal_bill' => '₱12,000–₱16,000/mo',
        'setup' => '14 × 620W Tier-1 panels + grid-tie inverter',
        'panels_spec' => '14 × 620W Tier-1 panels',
        'inverter_spec' => 'Grid-tie inverter',
    ],
    [
        'slug' => 'grid-tie-10kw',
        'name' => '10 kW Grid-Tie',
        'ideal_bill' => '₱16,000–₱22,000/mo',
        'setup' => '16 × 620W Tier-1 panels + grid-tie inverter',
        'panels_spec' => '16 × 620W Tier-1 panels',
        'inverter_spec' => 'Grid-tie inverter',
    ],
];

$customEpc = [
    [
        'slug' => 'commercial-epc',
        'title' => 'Commercial & Industrial Buildings',
        'capacity_range' => '15 kW to 500 kW+ Custom EPC',
        'description' => 'Schools, clinics, hotels, cold storage facilities, warehouses, and retail stores.',
        'detail' => 'Custom-engineered daytime load reduction and electrical integration tailored to business operating schedules, three-phase systems, and roof spans.',
        'image_key' => 'commercial-solar',
        'image_alt' => 'Commercial facility with expansive rooftop solar photovoltaic array across a tropical landscape',
        'cta_label' => 'Get a Free Custom Quote',
    ],
    [
        'slug' => 'farm-epc',
        'title' => 'Agricultural & Farm Solar',
        'capacity_range' => '15 kW to 500 kW+ Custom EPC',
        'description' => 'Poultry houses, rice mills, livestock operations, and solar water pumping systems.',
        'detail' => 'Dependable solar generation for ventilation, milling, irrigation, and farm operations designed around rural electrical conditions.',
        'image_key' => 'solar-farm-epc',
        'image_alt' => 'Illustrative agricultural poultry farm roof equipped with solar photovoltaic panels',
        'cta_label' => 'Get a Free Custom Quote',
    ],
    [
        'slug' => 'off-grid-epc',
        'title' => 'Off-Grid Properties',
        'capacity_range' => 'Standalone Solar & Storage EPC',
        'description' => 'Resorts, remote residences, and mountain or island properties requiring standalone power solutions.',
        'detail' => 'Independent solar photovoltaic and battery storage systems engineered for locations without reliable utility grid access.',
        'image_key' => 'off-grid-resort-solar',
        'image_alt' => 'Illustrative coastal resort property powered by a standalone rooftop solar installation',
        'cta_label' => 'Get a Free Custom Quote',
    ],
];

$inclusions = [
    [
        'icon' => 'compass',
        'title' => 'Free On-Site Load Audit & Roof Inspection',
        'description' => 'Practical assessment of your property electrical demand, roof condition, and shading before final engineering.',
    ],
    [
        'icon' => 'clipboard-check',
        'title' => 'Signed & Sealed Electrical Plans (PEE)',
        'description' => 'Applicable Professional Electrical Engineer (PEE) plans and net-metering permit assistance when required.',
    ],
    [
        'icon' => 'shield-check',
        'title' => 'Typhoon-Rated Anodized Aluminum Mounting & Grounding',
        'description' => 'Corrosion-resistant structural mounting hardware and proper earthing built for Philippine weather conditions.',
    ],
    [
        'icon' => 'zap',
        'title' => 'Complete Balance of System',
        'description' => 'Includes DC/AC breakers, surge protection devices, and UV-rated PV cables integrated safely into your distribution panel.',
    ],
    [
        'icon' => 'sun',
        'title' => '24/7 App Monitoring & Permit Assistance',
        'description' => 'Real-time system generation visibility via inverter monitoring apps and guidance on utility requirements where applicable.',
    ],
    [
        'icon' => 'home',
        'title' => 'Comprehensive Warranties & Local Bicol After-Sales Support',
        'description' => 'Backed by manufacturer equipment coverage and local after-sales technical support from our Naga City and Sipocot teams.',
    ],
];

$packageFaq = [
    [
        'id' => 'pkg-hybrid-vs-gridtie',
        'question' => 'What is the difference between Hybrid and Grid-Tie solar packages?',
        'answer' => 'Hybrid packages combine solar panels, a hybrid inverter, and LiFePO4 battery storage so selected appliances can continue operating during utility brownouts and at night. Grid-tie packages do not include batteries and focus on offsetting daytime electricity bills; standard grid-tie systems without compatible backup equipment generally shut down during grid outages for utility safety.',
    ],
    [
        'id' => 'pkg-pricing-quote',
        'question' => 'Why do package tables show Ideal Monthly Bill instead of fixed prices?',
        'answer' => 'The monthly bill ranges indicate which system tier typically matches a household’s electricity usage. Actual turnkey project pricing depends on roof structure, cable run distances, electrical panel readiness, permitting needs, and site conditions verified during our free on-site audit.',
    ],
    [
        'id' => 'pkg-net-metering',
        'question' => 'Does JASOLAR assist with net-metering applications?',
        'answer' => 'Yes. Our packages include net-metering application assistance for distribution utilities such as CASURECO, CANORECO, and ALECO, subject to utility inspection, technical eligibility, and applicable regulatory requirements.',
    ],
    [
        'id' => 'pkg-custom-epc',
        'question' => 'Can JASOLAR engineer systems larger than 10 kW for businesses or farms?',
        'answer' => 'Yes. For commercial buildings, industrial facilities, poultry and agricultural operations, and off-grid properties, JASOLAR custom-engineers turnkey EPC systems from 15 kW up to 500 kW+ based on detailed load profiles.',
    ],
];

// Exact allowlisted package identifiers for /request-quote?package=<slug>
$quotePackageOptions = [
    'hybrid-3-7kw' => '3.7 kW Hybrid — Starter Home',
    'hybrid-6kw' => '6 kW Hybrid — Most Popular',
    'hybrid-8kw' => '8 kW Hybrid — Large Family Home',
    'hybrid-10kw-plus' => '10 kW+ Hybrid — Executive / Villa',
    'grid-tie-3-7kw' => '3.7 kW Grid-Tie',
    'grid-tie-6kw' => '6 kW Grid-Tie',
    'grid-tie-8kw' => '8 kW Grid-Tie',
    'grid-tie-10kw' => '10 kW Grid-Tie',
    'commercial-epc' => 'Commercial & Industrial Solar EPC (15 kW–500 kW+)',
    'farm-epc' => 'Agricultural & Farm Solar EPC',
    'off-grid-epc' => 'Off-Grid Property Solar EPC',
    'energy-storage' => 'Energy Storage Solutions',
    'general-consultation' => 'General Solar Consultation',
];

return [
    'hero' => [
        'title' => 'JASOLAR Turnkey Solar Packages',
        'intro' => 'Every JASOLAR package is a complete Turnkey EPC solution—including Tier-1 solar panels, certified inverters, typhoon-rated mounting hardware, safety protection devices, applicable signed engineering plans, permit assistance, and 24/7 app monitoring.',
    ],
    'hybrid' => [
        'title' => 'Hybrid Solar Packages — Grid + Battery Backup',
        'lead' => 'Our most popular choice for Bicolano homes—designed to reduce monthly electricity expenses while supporting selected household appliances during brownouts and typhoons.',
        'image_key' => 'hybrid-solar-system',
        'image_alt' => 'Illustrative hybrid solar inverter, protective switchgear, and LiFePO4 battery storage unit',
        'items' => $hybridPackages,
    ],
    'grid_tie' => [
        'title' => 'Grid-Tie Solar Packages — Maximum Daytime Savings',
        'lead' => 'Designed for properties seeking daytime electricity savings and favorable return on investment without battery storage.',
        'net_metering_note' => 'Includes net-metering application assistance with CASURECO, CANORECO, and ALECO, subject to applicable requirements.',
        'outage_note' => 'Important grid-tie notice: Standard grid-tie solar systems without compatible battery backup equipment automatically disconnect and do not provide electricity during utility grid outages.',
        'image_key' => 'grid-tie-solar-system',
        'image_alt' => 'Illustrative grid-tie solar inverter installation with AC/DC protection panels and utility meter',
        'items' => $gridTiePackages,
    ],
    'custom_epc' => [
        'title' => 'Custom Off-Grid, Commercial & Farm Solar EPC',
        'lead' => 'Every commercial facility, farm, and off-grid property has a unique power requirement. JASOLAR custom-engineers systems from 15 kW up to 500 kW+ for:',
        'items' => $customEpc,
    ],
    'inclusions' => [
        'title' => 'Included in Every JASOLAR Package',
        'lead' => 'Delivered as a complete Turnkey EPC scope, including permit assistance and 24/7 app monitoring where applicable.',
        'items' => $inclusions,
    ],
    'disclaimer' => 'System recommendations, appliance coverage, backup duration, energy savings, and ROI are indicative and subject to site assessment, actual electrical loads, battery capacity, system configuration, and operating conditions.',
    'faq' => $packageFaq,
    'quote_package_options' => $quotePackageOptions,
];
