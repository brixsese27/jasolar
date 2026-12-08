<?php
declare(strict_types=1);

$services = [
    'residential-solar' => [
        'slug' => 'residential-solar',
        'quote_package' => 'hybrid-6kw',
        'name' => 'Residential Solar Solutions',
        'short_title' => 'Residential Solar',
        'tagline' => 'Turnkey hybrid and grid-tie solar systems for homes across Camarines Sur, Camarines Norte, and Albay.',
        'summary' => 'Custom-planned residential solar systems designed around household electricity consumption, roof layout, and brownout backup goals.',
        'description' => 'JASOLAR designs and installs turnkey solar photovoltaic systems for homes across Camarines Sur, Camarines Norte, and Albay—including Daet, Naga City, Iriga City, and Legazpi City. Whether you prioritize hybrid battery backup during outages or grid-tie daytime electricity reduction, our engineers evaluate your household load and roof structure before recommending a system.',
        'highlights' => [
            'Available in Hybrid (Grid + LiFePO4 Battery Backup) and Grid-Tie tiers',
            'Typhoon-rated anodized aluminum mounting engineered for local roofing',
            'Includes net-metering permit assistance where applicable',
            'Complete in-house Turnkey EPC execution from audit to monitoring',
        ],
        'image_key' => 'residential-solar',
        'image_alt' => 'Modern tropical residential property equipped with rooftop solar photovoltaic panels',
        'cta_label' => 'Get a Free Custom Quote',
        'icon' => 'home',
        'enabled' => true,
    ],
    'commercial-solar' => [
        'slug' => 'commercial-solar',
        'quote_package' => 'commercial-epc',
        'name' => 'Commercial & Industrial Solar EPC',
        'short_title' => 'Commercial Solar',
        'tagline' => 'Custom-engineered 15 kW to 500 kW+ EPC installations for commercial buildings and farms.',
        'summary' => 'Commercial, industrial, agricultural, and off-grid solar EPC systems built around daytime operating loads and electrical infrastructure.',
        'description' => 'Schools, clinics, hotels, cold storage facilities, warehouses, retail stores, and agricultural operations experience peak electricity demand during daylight hours. Established in 2018, JASOLAR provides complete Turnkey EPC services from load audit and PEE-signed engineering plans to safe commissioning.',
        'highlights' => [
            'Custom system sizing from 15 kW up to 500 kW+',
            'Tailored for commercial buildings, agricultural farms, and off-grid properties',
            'Minimal operational disruption during scheduled construction windows',
            'Upfront pricing and indicative ROI projection prior to mobilization',
        ],
        'image_key' => 'commercial-solar',
        'image_alt' => 'Commercial facility with expansive rooftop solar photovoltaic array across a tropical landscape',
        'cta_label' => 'Get a Free Custom Quote',
        'icon' => 'building-2',
        'enabled' => true,
    ],
    'energy-storage' => [
        'slug' => 'energy-storage',
        'quote_package' => 'energy-storage',
        'name' => 'Energy Storage Solutions',
        'short_title' => 'Energy Storage',
        'tagline' => 'LiFePO4 battery storage integration for brownout resilience and overnight use.',
        'summary' => 'Battery storage and hybrid inverter systems paired with solar photovoltaics to support essential appliances during grid interruptions.',
        'description' => 'Integrating LiFePO4 battery storage lets homes and critical facilities capture daytime solar generation for evening use or outage backup during brownouts and typhoons. JASOLAR sizes hybrid inverters, battery banks, and protective switchgear around your essential circuits.',
        'highlights' => [
            'Supports essential circuits during grid outages and severe weather',
            'Modular LiFePO4 capacities from 5 kWh to 20 kWh and custom banks',
            'Extends solar energy utilization into evening hours',
            'Engineered DC/AC protection and 24/7 monitoring compatibility',
        ],
        'image_key' => 'energy-storage',
        'image_alt' => 'Solar photovoltaic array paired with a wall-mounted hybrid inverter and modular battery storage unit',
        'cta_label' => 'Get a Free Custom Quote',
        'icon' => 'battery-charging',
        'enabled' => true,
    ],
];

return [
    'items' => $services,
    'property_types' => [
        'residential' => 'Residential',
        'commercial' => 'Commercial',
        'industrial' => 'Industrial',
        'agricultural-farm' => 'Agricultural / Farm',
        'off-grid' => 'Off-Grid Property',
        'other' => 'Other / Not Sure Yet',
    ],
];
