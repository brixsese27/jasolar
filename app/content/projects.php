<?php
declare(strict_types=1);

/**
 * Centralized project portfolio definitions.
 * - `verified`: Populate ONLY with authentic, client-approved JASOLAR installation records and photos.
 * - `preview_samples`: Shown ONLY in Preview Mode (`environment === 'preview'`), clearly labeled as
 *   illustrative layout previews and never misrepresented as completed JASOLAR projects.
 */

return [
    'verified' => [
        // Example schema for future verified installations (Phase 1 & future Phase 2 DB migration):
        // [
        //     'id' => 'proj-001',
        //     'title' => 'Verified Project Title',
        //     'category' => 'Commercial', // Residential | Commercial
        //     'project_type' => 'Grid-Tied Rooftop PV',
        //     'location' => 'Confirmed Municipality/City, Bicol Region',
        //     'capacity' => 'Confirmed kWp',
        //     'completion_date' => 'Confirmed Month Year',
        //     'description' => 'Verified description of installation scope.',
        //     'image_key' => 'commercial-solar',
        //     'image_alt' => 'Descriptive alt text',
        //     'layout' => 'wide', // wide | panoramic
        // ],
    ],

    'preview_samples' => [
        [
            'id' => 'preview-commercial',
            'title' => 'Commercial Facility Rooftop Array Concept',
            'category' => 'Commercial',
            'project_type' => 'Commercial Solar EPC Layout',
            'location' => 'Bicol Region (Illustrative Preview)',
            'capacity' => null,
            'completion_date' => null,
            'description' => 'Illustrative portfolio entry demonstrating how verified commercial rooftop photovoltaic installations will be presented once client project photography and technical details are confirmed.',
            'image_key' => 'solar-project-commercial',
            'image_alt' => 'Illustrative commercial warehouse building with rooftop solar photovoltaic panels against a tropical volcanic horizon',
            'layout' => 'panoramic',
            'is_illustrative' => true,
        ],
        [
            'id' => 'preview-residential',
            'title' => 'Residential Rooftop Solar Concept',
            'category' => 'Residential',
            'project_type' => 'Residential Solar PV Layout',
            'location' => 'Bicol Region (Illustrative Preview)',
            'capacity' => null,
            'completion_date' => null,
            'description' => 'Illustrative portfolio entry demonstrating how verified residential solar installations will appear in the JASOLAR project showcase upon client approval.',
            'image_key' => 'solar-project-residential',
            'image_alt' => 'Illustrative modern two-story tropical residence fitted with a rooftop solar panel array',
            'layout' => 'wide',
            'is_illustrative' => true,
        ],
    ],
];
