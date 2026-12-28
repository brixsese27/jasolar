<?php
declare(strict_types=1);

function cms_slugify(string $text, string $fallback = 'item'): string
{
    $clean = strtolower(trim($text));
    $clean = (string) preg_replace('/[^a-z0-9]+/', '-', $clean);
    $clean = trim($clean, '-');
    return $clean !== '' ? substr($clean, 0, 90) : $fallback . '-' . bin2hex(random_bytes(3));
}

function cms_get_settings(bool $refresh = false): array
{
    static $cached = null;
    if ($cached !== null && !$refresh && empty($GLOBALS['jasolar_cms_cache_bust'])) {
        return $cached;
    }
    $GLOBALS['jasolar_cms_cache_bust'] = false;

    $pdo = db_connect();
    if ($pdo === null) {
        $cached = [];
        return $cached;
    }

    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM cms_settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $decoded = json_decode((string) $row['setting_value'], true);
            $out[(string) $row['setting_key']] = json_last_error() === JSON_ERROR_NONE ? $decoded : (string) $row['setting_value'];
        }
        $cached = $out;
    } catch (Throwable) {
        $cached = [];
    }

    return $cached;
}

function cms_invalidate_cache(): void
{
    $GLOBALS['jasolar_cms_cache_bust'] = true;
}

function cms_save_setting(PDO $pdo, string $key, mixed $value): void
{
    $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $now = db_now();
    $isSqlite = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) === 'sqlite';
    if ($isSqlite) {
        $stmt = $pdo->prepare(
            'INSERT INTO cms_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at'
        );
        $stmt->execute([':k' => $key, ':v' => $encoded, ':t' => $now]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO cms_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)'
        );
        $stmt->execute([':k' => $key, ':v' => $encoded, ':t' => $now]);
    }
}

function cms_apply_site_overrides(array $site): array
{
    $settings = cms_get_settings();
    if (empty($settings)) {
        return $site;
    }

    if (isset($settings['contact']) && is_array($settings['contact'])) {
        $c = $settings['contact'];
        foreach (['email', 'smart_display', 'smart_href', 'globe_display', 'globe_href', 'landline_display', 'landline_href', 'operating_hours', 'map_embed_url', 'google_maps_url'] as $field) {
            if (array_key_exists($field, $c)) {
                $val = is_string($c[$field]) ? trim($c[$field]) : $c[$field];
                // Security (SEC-04): Validate tel:, email, and map URL schemes even when restored from JSON backups.
                if (in_array($field, ['smart_href', 'globe_href', 'landline_href'], true)) {
                    if (is_string($val) && preg_match('/^tel:\+?[0-9]+$/', $val) === 1) {
                        $site['contact'][$field] = $val;
                    }
                    continue;
                }
                if ($field === 'map_embed_url') {
                    $site['contact'][$field] = is_string($val) ? jasolar_allowed_map_embed_url($val) : null;
                    continue;
                }
                if ($field === 'google_maps_url') {
                    $site['contact'][$field] = (is_string($val) && $val !== '' && str_starts_with($val, 'https://') && filter_var($val, FILTER_VALIDATE_URL) !== false) ? $val : null;
                    continue;
                }
                if ($field === 'email') {
                    if (is_string($val) && filter_var($val, FILTER_VALIDATE_EMAIL) !== false) {
                        $site['contact'][$field] = $val;
                    }
                    continue;
                }
                if ($val === '' && $field === 'operating_hours') {
                    $site['contact'][$field] = null;
                } elseif ($val !== '' || $val === null) {
                    $site['contact'][$field] = $val;
                }
            }
        }
        if (!empty($c['addresses']) && is_array($c['addresses'])) {
            $cleanAddresses = [];
            foreach ($c['addresses'] as $addr) {
                $street = trim((string) ($addr['street'] ?? ''));
                $locality = trim((string) ($addr['locality'] ?? ''));
                $postal = trim((string) ($addr['postal'] ?? ''));
                $full = trim((string) ($addr['full'] ?? ''));
                if ($full === '' && ($street !== '' || $locality !== '')) {
                    $full = trim($street . ($street !== '' && $locality !== '' ? ', ' : '') . $locality . ($postal !== '' ? ' ' . $postal : ''));
                }
                if ($full !== '') {
                    $cleanAddresses[] = [
                        'street' => $street,
                        'locality' => $locality,
                        'postal' => $postal,
                        'full' => $full,
                    ];
                }
            }
            if (!empty($cleanAddresses)) {
                $site['contact']['addresses'] = $cleanAddresses;
            }
        }
    }

    if (isset($settings['social']) && is_array($settings['social'])) {
        foreach (['facebook', 'messenger', 'instagram', 'linkedin'] as $net) {
            if (array_key_exists($net, $settings['social'])) {
                $u = trim((string) ($settings['social'][$net] ?? ''));
                $site['social'][$net] = ($u !== '' && str_starts_with($u, 'https://') && filter_var($u, FILTER_VALIDATE_URL) !== false) ? $u : null;
            }
        }
    }

    if (isset($settings['formsubmit']) && is_array($settings['formsubmit']) && (!isset($settings['mail']) || !is_array($settings['mail']))) {
        $fs = $settings['formsubmit'];
        if (!empty($fs['inquiry_email']) && filter_var((string) $fs['inquiry_email'], FILTER_VALIDATE_EMAIL)) {
            $site['mail']['inquiry_email'] = trim((string) $fs['inquiry_email']);
        }
        if (array_key_exists('cc_emails', $fs)) {
            $site['mail']['cc_emails'] = trim((string) ($fs['cc_emails'] ?? ''));
        }
    }

    if (isset($settings['mail']) && is_array($settings['mail'])) {
        $m = $settings['mail'];
        $cmsMailKeys = [];
        if (!empty($m['inquiry_email']) && filter_var((string) $m['inquiry_email'], FILTER_VALIDATE_EMAIL)) {
            $site['mail']['inquiry_email'] = trim((string) $m['inquiry_email']);
            $cmsMailKeys[] = 'inquiry_email';
        }
        if (array_key_exists('cc_emails', $m)) {
            $site['mail']['cc_emails'] = trim((string) ($m['cc_emails'] ?? ''));
            $cmsMailKeys[] = 'cc_emails';
        }
        if (!empty($m['smtp_host'])) {
            $site['mail']['smtp_host'] = trim((string) $m['smtp_host']);
            $cmsMailKeys[] = 'smtp_host';
        }
        if (isset($m['smtp_port']) && (int) $m['smtp_port'] > 0 && (int) $m['smtp_port'] <= 65535) {
            $site['mail']['smtp_port'] = (int) $m['smtp_port'];
            $cmsMailKeys[] = 'smtp_port';
        }
        if (!empty($m['smtp_encryption']) && in_array($m['smtp_encryption'], ['tls', 'ssl'], true)) {
            $site['mail']['smtp_encryption'] = (string) $m['smtp_encryption'];
            $cmsMailKeys[] = 'smtp_encryption';
        }
        if (!empty($m['smtp_username']) && filter_var((string) $m['smtp_username'], FILTER_VALIDATE_EMAIL)) {
            $site['mail']['smtp_username'] = trim((string) $m['smtp_username']);
            $cmsMailKeys[] = 'smtp_username';
        }
        if (!empty($m['smtp_password'])) {
            $site['mail']['smtp_password'] = (string) $m['smtp_password'];
            $cmsMailKeys[] = 'smtp_password';
        }
        if (!empty($m['from_email']) && filter_var((string) $m['from_email'], FILTER_VALIDATE_EMAIL)) {
            $site['mail']['from_email'] = trim((string) $m['from_email']);
            $cmsMailKeys[] = 'from_email';
        }
        if (array_key_exists('from_name', $m) && trim((string) $m['from_name']) !== '') {
            $site['mail']['from_name'] = trim((string) $m['from_name']);
            $cmsMailKeys[] = 'from_name';
        }
        $site['mail']['_cms_keys'] = $cmsMailKeys;
    }

    if (isset($settings['features']) && is_array($settings['features'])) {
        if (array_key_exists('show_pricing', $settings['features'])) {
            $site['features']['show_pricing'] = !empty($settings['features']['show_pricing']);
        }
        if (array_key_exists('hiring_enabled', $settings['features'])) {
            $site['features']['hiring_enabled'] = !empty($settings['features']['hiring_enabled']);
        }
    }

    if (isset($settings['promo_banner']) && is_array($settings['promo_banner'])) {
        $site['promo_banner'] = [
            'enabled' => !empty($settings['promo_banner']['enabled']),
            'text' => trim((string) ($settings['promo_banner']['text'] ?? '')),
            'cta_label' => trim((string) ($settings['promo_banner']['cta_label'] ?? '')),
            'cta_href' => jasolar_safe_cta_href((string) ($settings['promo_banner']['cta_href'] ?? '/request-quote')),
        ];
    }

    if (isset($settings['seo']) && is_array($settings['seo'])) {
        if (array_key_exists('google_site_verification', $settings['seo'])) {
            $gsc = trim((string) ($settings['seo']['google_site_verification'] ?? ''));
            if ($gsc !== '') {
                $site['seo']['google_site_verification'] = $gsc;
            }
        }
    }

    if (isset($settings['analytics']) && is_array($settings['analytics'])) {
        $gaId = strtoupper(trim((string) ($settings['analytics']['measurement_id'] ?? '')));
        if ($gaId === '' || preg_match('/^G-[A-Z0-9]{4,20}$/', $gaId) === 1) {
            $site['analytics']['measurement_id'] = $gaId;
        }
        if (array_key_exists('enabled', $settings['analytics'])) {
            $site['analytics']['enabled'] = !empty($settings['analytics']['enabled']) && ($site['analytics']['measurement_id'] !== '');
        }
        if (array_key_exists('require_consent', $settings['analytics'])) {
            $site['analytics']['require_consent'] = !empty($settings['analytics']['require_consent']);
        }
    }

    if (isset($settings['careers']) && is_array($settings['careers'])) {
        $rawApplyLink = trim((string) ($settings['careers']['apply_link'] ?? ''));
        $safeApplyLink = ($rawApplyLink !== '' && str_starts_with($rawApplyLink, 'https://') && filter_var($rawApplyLink, FILTER_VALIDATE_URL) !== false) ? $rawApplyLink : '';
        $site['careers'] = [
            'enabled' => !empty($settings['careers']['enabled']),
            'eyebrow' => trim((string) ($settings['careers']['eyebrow'] ?? 'Careers at JA Solar Philippines')),
            'application_email' => trim((string) ($settings['careers']['application_email'] ?? '')),
            'apply_link' => $safeApplyLink,
            'headline' => trim((string) ($settings['careers']['headline'] ?? 'Build Your Career in Renewable Energy')),
            'intro' => trim((string) ($settings['careers']['intro'] ?? '')),
            'banner_text' => trim((string) ($settings['careers']['banner_text'] ?? '')),
            'how_to_apply' => trim((string) ($settings['careers']['how_to_apply'] ?? '')),
            'closing_tagline' => trim((string) ($settings['careers']['closing_tagline'] ?? '')),
        ];
    }

    return $site;
}

function cms_load_projects(array $defaults): array
{
    $pdo = db_connect();
    if ($pdo === null) {
        return $defaults;
    }
    try {
        $rows = $pdo->query('SELECT * FROM projects WHERE published = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();
        if (empty($rows)) {
            return $defaults;
        }

        $manifest = is_file(APP_PATH . '/config/media-manifest.php')
            ? (array) require APP_PATH . '/config/media-manifest.php'
            : [];
        $srcToKey = [];
        foreach ($manifest as $mKey => $mInfo) {
            if (!empty($mInfo['src'])) {
                $srcToKey[ltrim((string) $mInfo['src'], '/')] = (string) $mKey;
            }
        }

        $defaultsBySlug = [];
        foreach ($defaults['verified'] ?? [] as $defProj) {
            if (!empty($defProj['id'])) {
                $defaultsBySlug[(string) $defProj['id']] = $defProj;
            }
        }

        $verified = [];
        foreach ($rows as $row) {
            $slug = (string) $row['slug'];
            $baseDef = $defaultsBySlug[$slug] ?? null;
            $baseGalleryByKey = [];
            if (is_array($baseDef) && !empty($baseDef['gallery']) && is_array($baseDef['gallery'])) {
                foreach ($baseDef['gallery'] as $bg) {
                    $bgKey = (string) ($bg['image_key'] ?? '');
                    if ($bgKey !== '') {
                        $baseGalleryByKey[$bgKey] = $bg;
                    }
                }
            }

            $mainPath = ltrim(trim((string) ($row['image_path'] ?? '')), '/');
            $mainKey = $srcToKey[$mainPath] ?? '';
            $mainRenderPath = $mainKey !== '' ? '' : $mainPath;
            $alt = trim((string) ($row['image_alt'] ?? '')) !== '' ? trim((string) $row['image_alt']) : (string) $row['title'];

            $galleryItems = [];
            if ($mainPath !== '') {
                $matchedBase = $mainKey !== '' ? ($baseGalleryByKey[$mainKey] ?? null) : null;
                $galleryItems[] = [
                    'image_key' => $mainKey,
                    'image_path' => $mainRenderPath,
                    'label' => is_array($matchedBase) && !empty($matchedBase['label']) ? (string) $matchedBase['label'] : 'Project Overview',
                    'alt' => $alt,
                    'caption' => is_array($matchedBase) && !empty($matchedBase['caption']) ? (string) $matchedBase['caption'] : (string) $row['description'],
                    'orientation' => is_array($matchedBase) && !empty($matchedBase['orientation']) ? (string) $matchedBase['orientation'] : 'landscape',
                ];
            }
            if (!empty($row['gallery_json'])) {
                $decoded = json_decode((string) $row['gallery_json'], true);
                if (is_array($decoded)) {
                    $idx = 2;
                    foreach ($decoded as $gPath) {
                        $cleanG = ltrim(trim((string) $gPath), '/');
                        if ($cleanG === '') {
                            continue;
                        }
                        $gKey = $srcToKey[$cleanG] ?? '';
                        $gRenderPath = $gKey !== '' ? '' : $cleanG;
                        $matchedBase = $gKey !== '' ? ($baseGalleryByKey[$gKey] ?? null) : null;
                        $galleryItems[] = [
                            'image_key' => $gKey,
                            'image_path' => $gRenderPath,
                            'label' => is_array($matchedBase) && !empty($matchedBase['label']) ? (string) $matchedBase['label'] : ('Site Photo ' . $idx),
                            'alt' => is_array($matchedBase) && !empty($matchedBase['alt']) ? (string) $matchedBase['alt'] : ((string) $row['title'] . ' — Site Photo ' . $idx),
                            'caption' => is_array($matchedBase) && !empty($matchedBase['caption']) ? (string) $matchedBase['caption'] : (string) $row['title'],
                            'orientation' => is_array($matchedBase) && !empty($matchedBase['orientation']) ? (string) $matchedBase['orientation'] : 'landscape',
                        ];
                        $idx++;
                    }
                }
            }

            $specs = [];
            if (trim((string) $row['project_type']) !== '') {
                $specs[] = ['label' => 'System Type', 'value' => (string) $row['project_type']];
            }
            if (trim((string) $row['capacity']) !== '') {
                $specs[] = ['label' => 'Confirmed Capacity', 'value' => (string) $row['capacity']];
            }
            if (trim((string) $row['location']) !== '') {
                $specs[] = ['label' => 'Location', 'value' => (string) $row['location']];
            }
            if (trim((string) $row['completion_date']) !== '') {
                $specs[] = ['label' => 'Completed', 'value' => (string) $row['completion_date']];
            } else {
                $specs[] = ['label' => 'Status', 'value' => 'Completed Installation'];
            }

            $layout = (string) $row['layout'];
            if (count($galleryItems) >= 2) {
                $layout = 'case-study';
            } elseif (!in_array($layout, ['panoramic', 'wide', 'case-study'], true)) {
                $layout = 'wide';
            }

            $entry = [
                'id' => $slug,
                'db_id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'category' => (string) $row['category'],
                'project_type' => (string) $row['project_type'],
                'location' => (string) $row['location'],
                'capacity' => (string) $row['capacity'],
                'completion_date' => (string) $row['completion_date'],
                'description' => (string) $row['description'],
                'image_key' => $mainKey,
                'image_path' => $mainRenderPath,
                'image_alt' => $alt,
                'gallery' => ($layout === 'case-study' || count($galleryItems) >= 2) ? $galleryItems : [],
                'specs' => $specs,
                'layout' => $layout,
                'featured' => !empty($row['featured']),
                'is_illustrative' => false,
            ];

            if (is_array($baseDef)) {
                if (!empty($baseDef['highlights']) && is_array($baseDef['highlights'])) {
                    $entry['highlights'] = $baseDef['highlights'];
                }
                if (!empty($baseDef['video']) && is_array($baseDef['video'])) {
                    $entry['video'] = $baseDef['video'];
                }
                if (!empty($baseDef['quote_package'])) {
                    $entry['quote_package'] = (string) $baseDef['quote_package'];
                }
                if (!empty($baseDef['quote_cta_label'])) {
                    $entry['quote_cta_label'] = (string) $baseDef['quote_cta_label'];
                }
            }

            $verified[] = $entry;
        }
        $defaults['verified'] = $verified;
    } catch (Throwable) {
    }
    return $defaults;
}

function cms_load_packages(array $defaults): array
{
    $pdo = db_connect();
    if ($pdo === null) {
        return $defaults;
    }
    try {
        $rows = $pdo->query('SELECT * FROM packages WHERE active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        if (!empty($rows)) {
            $hybrid = [];
            $gridTie = [];
            $customEpc = [];
            $quoteOptions = [];

            foreach ($rows as $r) {
                $group = (string) $r['group_key'];
                if ($group === 'hybrid') {
                    $setupParts = array_filter([(string) $r['panels_spec'], (string) $r['inverter_spec'], (string) $r['battery_spec']]);
                    $hybrid[] = [
                        'id' => (int) $r['id'],
                        'slug' => (string) $r['slug'],
                        'name' => (string) $r['name'],
                        'ideal_bill' => (string) $r['ideal_bill'],
                        'price_display' => (string) $r['price_display'],
                        'promo_label' => (string) $r['promo_label'],
                        'powers' => (string) $r['powers'],
                        'setup' => implode(' + ', $setupParts),
                        'panels_spec' => (string) $r['panels_spec'],
                        'inverter_spec' => (string) $r['inverter_spec'],
                        'battery_spec' => (string) $r['battery_spec'],
                        'popular' => !empty($r['popular']),
                    ];
                    $quoteOptions[(string) $r['slug']] = (string) $r['name'];
                } elseif ($group === 'grid_tie') {
                    $setupParts = array_filter([(string) $r['panels_spec'], (string) $r['inverter_spec']]);
                    $gridTie[] = [
                        'id' => (int) $r['id'],
                        'slug' => (string) $r['slug'],
                        'name' => (string) $r['name'],
                        'ideal_bill' => (string) $r['ideal_bill'],
                        'price_display' => (string) $r['price_display'],
                        'promo_label' => (string) $r['promo_label'],
                        'setup' => implode(' + ', $setupParts),
                        'panels_spec' => (string) $r['panels_spec'],
                        'inverter_spec' => (string) $r['inverter_spec'],
                    ];
                    $quoteOptions[(string) $r['slug']] = (string) $r['name'];
                } elseif ($group === 'custom_epc') {
                    $customEpc[] = [
                        'id' => (int) $r['id'],
                        'slug' => (string) $r['slug'],
                        'title' => (string) $r['name'],
                        'capacity_range' => (string) $r['capacity_range'],
                        'price_display' => (string) $r['price_display'],
                        'description' => (string) $r['description'],
                        'detail' => (string) $r['detail'],
                        'image_key' => (string) ($r['image_key'] !== '' ? $r['image_key'] : 'commercial-solar'),
                        'image_path' => (string) $r['image_path'],
                        'image_alt' => (string) ($r['image_alt'] !== '' ? $r['image_alt'] : $r['name']),
                        'cta_label' => (string) ($r['cta_label'] !== '' ? $r['cta_label'] : 'Get a Free Custom Quote'),
                    ];
                    $quoteOptions[(string) $r['slug']] = (string) $r['name'] . ($r['capacity_range'] !== '' ? ' (' . (string) $r['capacity_range'] . ')' : '');
                }
            }

            if (!empty($hybrid)) {
                $defaults['hybrid']['items'] = $hybrid;
            }
            if (!empty($gridTie)) {
                $defaults['grid_tie']['items'] = $gridTie;
            }
            if (!empty($customEpc)) {
                $defaults['custom_epc']['items'] = $customEpc;
            }
            $quoteOptions['energy-storage'] = 'Energy Storage Solutions';
            $quoteOptions['general-consultation'] = 'General Solar Consultation';
            $defaults['quote_package_options'] = $quoteOptions;
        }

        $incRows = $pdo->query('SELECT * FROM package_inclusions ORDER BY sort_order ASC, id ASC')->fetchAll();
        if (!empty($incRows)) {
            $defaults['inclusions']['items'] = array_map(static fn(array $row): array => [
                'id' => (int) $row['id'],
                'icon' => (string) $row['icon'],
                'title' => (string) $row['title'],
                'description' => (string) $row['description'],
            ], $incRows);
        }

        $faqRows = $pdo->query("SELECT * FROM faqs WHERE scope = 'packages' AND active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
        if (!empty($faqRows)) {
            $defaults['faq'] = array_map(static fn(array $row): array => [
                'id' => (string) $row['slug'],
                'question' => (string) $row['question'],
                'answer' => (string) $row['answer'],
            ], $faqRows);
        }

        $settings = cms_get_settings();
        if (!empty($settings['packages_disclaimer']) && is_string($settings['packages_disclaimer'])) {
            $defaults['disclaimer'] = trim($settings['packages_disclaimer']);
        }
    } catch (Throwable) {
    }
    return $defaults;
}

function cms_load_testimonials(array $defaults): array
{
    $pdo = db_connect();
    if ($pdo === null) {
        return $defaults;
    }
    try {
        $rows = $pdo->query('SELECT * FROM testimonials ORDER BY featured_order ASC, id ASC')->fetchAll();
        if (empty($rows)) {
            return $defaults;
        }
        $defaults['items'] = array_map(static fn(array $r): array => [
            'id' => (int) $r['id'],
            'reviewer_name' => ($r['reviewer_name'] !== null && trim((string) $r['reviewer_name']) !== '') ? trim((string) $r['reviewer_name']) : null,
            'attribution_label' => (string) $r['attribution_label'],
            'avatar_icon' => (string) $r['avatar_icon'],
            'category' => (string) $r['category'],
            'highlight_badge' => ($r['highlight_badge'] !== null && trim((string) $r['highlight_badge']) !== '') ? trim((string) $r['highlight_badge']) : null,
            'is_pre_installation' => !empty($r['is_pre_installation']),
            'theme' => (string) $r['theme'],
            'review_text' => (string) $r['review_text'],
            'original_source_text' => (string) ($r['original_source_text'] ?? ''),
            'system_type' => ($r['system_type'] !== null && trim((string) $r['system_type']) !== '') ? trim((string) $r['system_type']) : null,
            'rating' => $r['rating'] !== null ? (int) $r['rating'] : null,
            'rating_max' => $r['rating_max'] !== null ? (int) $r['rating_max'] : null,
            'rating_label' => ($r['rating_label'] !== null && trim((string) $r['rating_label']) !== '') ? trim((string) $r['rating_label']) : null,
            'photo' => ($r['photo_path'] !== null && trim((string) $r['photo_path']) !== '') ? trim((string) $r['photo_path']) : null,
            'publication_approved' => !empty($r['publication_approved']),
            'featured' => !empty($r['featured']),
            'about_featured' => !empty($r['about_featured']),
            'featured_order' => (int) $r['featured_order'],
            'needs_client_confirmation' => false,
            'confirmation_flags' => [],
        ], $rows);
    } catch (Throwable) {
    }
    return $defaults;
}

function cms_load_home_faqs(array $defaults): array
{
    $pdo = db_connect();
    if ($pdo === null) {
        return $defaults;
    }
    try {
        $rows = $pdo->query("SELECT * FROM faqs WHERE scope = 'home' AND active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
        if (empty($rows)) {
            return $defaults;
        }
        return array_map(static fn(array $r): array => [
            'id' => (string) $r['slug'],
            'question' => (string) $r['question'],
            'answer' => (string) $r['answer'],
        ], $rows);
    } catch (Throwable) {
        return $defaults;
    }
}

function cms_load_team(array $defaults): array
{
    $pdo = db_connect();
    if ($pdo === null) {
        return $defaults;
    }
    try {
        $rows = $pdo->query('SELECT * FROM team_members WHERE published = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
        $defaults['members'] = array_map(static fn(array $r): array => [
            'id' => (int) $r['id'],
            'full_name' => (string) $r['full_name'],
            'role_title' => (string) $r['role_title'],
            'credential_badge' => (string) $r['credential_badge'],
            'team_group' => (string) $r['team_group'],
            'bio' => (string) $r['bio'],
            'photo_path' => (string) $r['photo_path'],
        ], $rows);
    } catch (Throwable) {
    }
    return $defaults;
}

function cms_load_careers(array $defaults): array
{
    $pdo = db_connect();
    if ($pdo !== null && function_exists('db_ensure_careers_seeded')) {
        if (db_ensure_careers_seeded($pdo)) {
            cms_get_settings(true);
        }
    }

    $settings = cms_get_settings();
    if (isset($settings['careers']) && is_array($settings['careers'])) {
        $defaults['enabled'] = !empty($settings['careers']['enabled']);
        if (!empty($settings['careers']['eyebrow'])) {
            $defaults['eyebrow'] = trim((string) $settings['careers']['eyebrow']);
        }
        if (array_key_exists('application_email', $settings['careers'])) {
            $appEmail = trim((string) ($settings['careers']['application_email'] ?? ''));
            $defaults['application_email'] = $appEmail;
        }
        if (isset($settings['careers']['apply_link'])) {
            $defaults['apply_link'] = trim((string) $settings['careers']['apply_link']);
        }
        if (!empty($settings['careers']['headline'])) {
            $defaults['headline'] = trim((string) $settings['careers']['headline']);
        }
        if (!empty($settings['careers']['intro'])) {
            $defaults['intro'] = trim((string) $settings['careers']['intro']);
        }
        if (array_key_exists('banner_text', $settings['careers'])) {
            $defaults['banner_text'] = trim((string) ($settings['careers']['banner_text'] ?? ''));
        }
        if (!empty($settings['careers']['how_to_apply'])) {
            $defaults['how_to_apply'] = trim((string) $settings['careers']['how_to_apply']);
        }
        if (!empty($settings['careers']['closing_tagline'])) {
            $defaults['closing_tagline'] = trim((string) $settings['careers']['closing_tagline']);
        }
    }

    if ($pdo === null) {
        return $defaults;
    }
    try {
        $rows = $pdo->query('SELECT * FROM careers_jobs WHERE active = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();
        $defaults['jobs'] = array_map(static fn(array $r): array => [
            'id' => (int) $r['id'],
            'slug' => (string) $r['slug'],
            'title' => (string) $r['title'],
            'department' => (string) $r['department'],
            'location' => (string) $r['location'],
            'employment_type' => (string) $r['employment_type'],
            'salary_range' => (string) $r['salary_range'],
            'summary' => (string) $r['summary'],
            'qualifications' => (string) $r['qualifications'],
            'responsibilities' => (string) $r['responsibilities'],
            'created_at' => (string) $r['created_at'],
        ], $rows);
    } catch (Throwable) {
    }
    return $defaults;
}

function cms_is_hiring_live(): bool
{
    $careers = load_content('careers');
    return !empty($careers['enabled']) && !empty($careers['jobs']);
}

function cms_export_backup(PDO $pdo): array
{
    $tables = ['cms_settings', 'projects', 'packages', 'package_inclusions', 'team_members', 'careers_jobs', 'testimonials', 'faqs'];
    $dump = [
        'app' => 'JASOLAR CMS',
        'exported_at' => gmdate('c'),
        'driver' => db_driver(),
        'tables' => [],
    ];
    foreach ($tables as $t) {
        $dump['tables'][$t] = $pdo->query("SELECT * FROM {$t}")->fetchAll();
    }
    return $dump;
}

function cms_import_backup(PDO $pdo, array $dump): array
{
    if (empty($dump['tables']) || !is_array($dump['tables'])) {
        return ['ok' => false, 'error' => 'Invalid backup file format.'];
    }
    $allowed = [
        'cms_settings' => ['setting_key', 'setting_value', 'updated_at'],
        'projects' => ['slug', 'title', 'category', 'project_type', 'location', 'capacity', 'completion_date', 'description', 'image_path', 'image_alt', 'gallery_json', 'layout', 'featured', 'published', 'sort_order', 'created_at', 'updated_at'],
        'packages' => ['group_key', 'slug', 'name', 'ideal_bill', 'price_display', 'promo_label', 'powers', 'panels_spec', 'inverter_spec', 'battery_spec', 'capacity_range', 'description', 'detail', 'image_key', 'image_path', 'image_alt', 'cta_label', 'popular', 'active', 'sort_order', 'updated_at'],
        'package_inclusions' => ['icon', 'title', 'description', 'sort_order', 'updated_at'],
        'team_members' => ['full_name', 'role_title', 'credential_badge', 'team_group', 'bio', 'photo_path', 'published', 'sort_order', 'created_at', 'updated_at'],
        'careers_jobs' => ['slug', 'title', 'department', 'location', 'employment_type', 'salary_range', 'summary', 'qualifications', 'responsibilities', 'active', 'sort_order', 'created_at', 'updated_at'],
        'testimonials' => ['reviewer_name', 'attribution_label', 'avatar_icon', 'category', 'highlight_badge', 'is_pre_installation', 'theme', 'review_text', 'original_source_text', 'system_type', 'rating', 'rating_max', 'rating_label', 'photo_path', 'publication_approved', 'featured', 'about_featured', 'featured_order', 'updated_at'],
        'faqs' => ['scope', 'slug', 'question', 'answer', 'active', 'sort_order', 'updated_at'],
    ];

    $pdo->beginTransaction();
    try {
        foreach ($allowed as $table => $cols) {
            if (!isset($dump['tables'][$table]) || !is_array($dump['tables'][$table])) {
                continue;
            }
            $pdo->exec("DELETE FROM {$table}");
            $colList = implode(', ', $cols);
            $phList = implode(', ', array_map(static fn(string $c): string => ':' . $c, $cols));
            $stmt = $pdo->prepare("INSERT INTO {$table} ({$colList}) VALUES ({$phList})");
            foreach ($dump['tables'][$table] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $params = [];
                foreach ($cols as $c) {
                    $params[':' . $c] = array_key_exists($c, $row) ? $row[$c] : (str_ends_with($c, '_at') ? db_now() : '');
                }
                $stmt->execute($params);
            }
        }
        $pdo->commit();
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Security (SEC-07): Log database details server-side without leaking schema internals to UI.
        error_log('JASOLAR CMS backup restore failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Restore failed. Please verify the backup JSON structure and try again.'];
    }
}
