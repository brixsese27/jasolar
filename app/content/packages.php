<?php
declare(strict_types=1);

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
        'description' => 'Prepared by our group of PRC and Professional Electrical Engineer (PEE) licensed engineers, including net-metering permit assistance when required.',
    ],
    [
        'icon' => 'shield-check',
        'title' => 'Typhoon-Rated Anodized Aluminum Mounting & Grounding',
        'description' => 'Installed by TESDA-certified solar technicians using corrosion-resistant structural mounting hardware and proper earthing built for Philippine weather conditions.',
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
        'answer' => 'A JASOLAR Hybrid solar package is a grid-connected backup system combining 620W Tier-1 panels, a hybrid inverter, and modular LiFePO4 battery storage (5 kWh, 10 kWh, 15–16 kWh, or 16–20 kWh across 3.7 kW to 10 kW+ tiers) so selected essential appliances—including lights, fans, refrigerators, Wi-Fi, and inverter air conditioners—keep running overnight and during utility outages or typhoons. By contrast, a Grid-Tie solar package spans 3.7 kW (6 panels) to 10 kW (16 panels) without batteries, maximizing daytime electricity savings and utility net-metering credits with lower initial capital cost. For grid worker safety, standard grid-tie systems without compatible backup equipment automatically disconnect during utility outages. During a free on-site load audit in Naga City, Sipocot, or nearby Bicol areas, JASOLAR helps property owners weigh backup continuity priorities against pure daytime electricity savings before recommending Hybrid or Grid-Tie architecture.',
    ],
    [
        'id' => 'pkg-pricing-quote',
        'question' => 'Why do package tables show Ideal Monthly Bill instead of fixed prices?',
        'answer' => 'Ideal Monthly Bill bands are consultation sizing guides rather than fixed package selling prices because turnkey solar EPC costs depend on real property conditions verified onsite. Publishing indicative monthly bill tiers—₱4,000–₱6,500/mo for 3.7 kW, ₱7,000–₱12,000/mo for 6 kW, ₱13,000–₱18,000/mo for 8 kW, and ₱18,000+/mo for 10 kW+—helps homeowners immediately match their utility bill to a practical starter capacity. Actual project pricing varies with roof structural framing, panel count (6 to 20 × 620W Tier-1 modules), AC and DC cable run distances, main electrical panel readiness, grounding scope, LiFePO4 battery bank size, and utility permitting requirements. Instead of advertising generic base prices that climb later with hidden add-ons, JASOLAR conducts a free on-site load audit across Naga City, Sipocot, and Camarines Sur and delivers a transparent, fixed upfront engineering proposal before installation begins.',
    ],
    [
        'id' => 'pkg-net-metering',
        'question' => 'Does JASOLAR assist with net-metering applications?',
        'answer' => 'Yes, net-metering permit coordination is a standard Turnkey EPC inclusion included across JASOLAR Grid-Tie (3.7 kW to 10 kW) and eligible Hybrid solar packages serving homeowners and businesses in the Bicol Region. Under net metering, surplus daytime solar electricity exported back into local electric cooperative grids—including CASURECO, CANORECO, and ALECO—can generate utility bill credits subject to official utility inspection, bi-directional meter installation, distribution line eligibility, and applicable Energy Regulatory Commission rules. Rather than leaving property owners to handle technical submissions alone, JASOLAR prepares complete in-house engineering documentation, including applicable signed and sealed Professional Electrical Engineer (PEE) plans, AC/DC protection schematics, and permit coordination. Final inspection scheduling, interconnection approval, and billing credit timelines remain subject to each serving electric utility after on-site verification.',
    ],
    [
        'id' => 'pkg-custom-epc',
        'question' => 'Can JASOLAR engineer systems larger than 10 kW for businesses or farms?',
        'answer' => 'Yes, custom commercial, agricultural, and off-grid Turnkey Solar EPC from 15 kW to 500 kW+ is a primary engineering specialty offered by JASOLAR since 2018 across Naga City, Sipocot, Camarines Sur, and neighboring Bicol provinces. Engineered for daytime business operations, heavy agricultural loads, and remote sites without reliable grid supply, custom EPC covers schools, clinics, hotels, cold storage warehouses, retail buildings, rice mills, poultry houses, livestock facilities, solar water pumping systems, and off-grid resorts. Larger installations include three-phase distribution analysis, roof structural assessment, signed and sealed Professional Electrical Engineer (PEE) plans, typhoon-rated anodized aluminum mounting, complete protective switchgear, and scheduled construction to minimize operational interruption. Every commercial or farm engagement starts with a thorough load profile audit and delivers a fixed upfront quotation alongside an indicative ROI projection.',
    ],
    [
        'id' => 'pkg-typhoon-safety',
        'question' => 'How does JASOLAR engineer solar installations for typhoons and electrical safety in Bicol?',
        'answer' => 'Typhoon resilience and electrical safety are mandatory engineering steps in every JASOLAR government-registered Turnkey Solar EPC installation across Naga City, Sipocot, Camarines Sur, and the Bicol Region. Before mounting any equipment, our group of PRC and PEE licensed engineers conducts an on-site load audit and roof structural integrity assessment so panels are never attached blindly onto weak trusses. Field installation is executed by TESDA-certified solar installers using corrosion-resistant typhoon-rated anodized aluminum mounting rails, secure structural fasteners, dedicated equipment grounding, UV-rated photovoltaic cabling, and complete DC/AC circuit breakers and surge protection devices integrated safely into your panel. Applicable projects also include signed and sealed Professional Electrical Engineer (PEE) plans plus 24/7 app monitoring. Operating since 2018, JASOLAR backs every installation with hardware warranties and local after-sales technical support from our Naga City and Sipocot offices.',
    ],
];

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
        'lead' => 'Our most popular hybrid solar system for Bicol homes—designed to reduce monthly electricity expenses while supporting essential appliances during brownouts and typhoons.',
        'image_key' => 'hybrid-solar-system',
        'image_alt' => 'Illustrative hybrid solar inverter, protective switchgear, and LiFePO4 battery storage unit',
        'items' => $hybridPackages,
    ],
    'grid_tie' => [
        'title' => 'Grid-Tie Solar Packages — Maximum Daytime Savings',
        'lead' => 'Cost-effective grid-tie solar installation designed for maximum daytime electricity savings and strong ROI without battery storage.',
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
