<?php
declare(strict_types=1);

function site_config(?string $dotPath = null, mixed $default = null): mixed
{
    $site = $GLOBALS['jasolar_site'] ?? [];
    if ($dotPath === null || $dotPath === '') {
        return $site;
    }

    $segments = explode('.', $dotPath);
    $cursor = $site;
    foreach ($segments as $segment) {
        if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
            return $default;
        }
        $cursor = $cursor[$segment];
    }
    return $cursor;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_preview(): bool
{
    return site_config('environment', 'production') !== 'production';
}

function is_production(): bool
{
    return site_config('environment', 'production') === 'production';
}

function is_staging_host(): bool
{
    $rawHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if ($rawHost === '') {
        return false;
    }

    $hostOnly = (string) preg_replace('/:\d+$/', '', $rawHost);
    if (str_starts_with($rawHost, '[')) {
        $endBracket = strpos($rawHost, ']');
        if ($endBracket !== false) {
            $hostOnly = substr($rawHost, 0, $endBracket + 1);
        }
    }

    if (in_array($hostOnly, ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
        return false;
    }

    $prodHost = strtolower((string) (parse_url((string) site_config('urls.production', 'https://jasolarph.com'), PHP_URL_HOST) ?: 'jasolarph.com'));
    if ($prodHost === '') {
        return false;
    }

    return $hostOnly !== $prodHost && $hostOnly !== ('www.' . $prodHost);
}

function is_indexing_allowed(): bool
{
    return is_production()
        && !empty(site_config('seo.indexing_enabled', false))
        && !is_staging_host();
}

function base_path(): string
{
    return rtrim((string) site_config('base_path', ''), '/');
}

function url(string $path = '/'): string
{
    $bp = base_path();
    if ($path === '' || $path === '/') {
        return $bp === '' ? '/' : $bp . '/';
    }

    $hashPos = strpos($path, '#');
    $fragment = '';
    if ($hashPos !== false) {
        $fragment = substr($path, $hashPos);
        $path = substr($path, 0, $hashPos);
    }

    $qPos = strpos($path, '?');
    $query = '';
    if ($qPos !== false) {
        $query = substr($path, $qPos);
        $path = substr($path, 0, $qPos);
    }

    $cleanPath = '/' . ltrim($path, '/');
    return ($bp === '' ? '' : $bp) . $cleanPath . $query . $fragment;
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        return true;
    }
    $cfVisitor = (string) ($_SERVER['HTTP_CF_VISITOR'] ?? '');
    return $cfVisitor !== '' && str_contains($cfVisitor, '"https"');
}

function request_origin(): string
{
    if (is_production()) {
        return rtrim((string) site_config('urls.production', 'https://jasolarph.com'), '/');
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '' && preg_match('/^[a-zA-Z0-9.\-:]+$/', $host) === 1) {
        $scheme = is_https_request() ? 'https' : 'http';
        return $scheme . '://' . $host;
    }

    return rtrim((string) site_config('urls.local', 'http://127.0.0.1:8123'), '/');
}

function active_origin(): string
{
    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
    if (
        $host !== ''
        && preg_match('/^[a-z0-9.\-:]+$/', $host) === 1
        && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/i', $host) !== 1
    ) {
        // Security (SEC-07): Restrict production Host header reflection to configured site domains.
        if (is_production()) {
            $hostNoPort = (string) preg_replace('/:\d+$/', '', $host);
            $allowedHosts = array_map('strtolower', (array) site_config('urls.allowed_hosts', ['jasolarph.com', 'www.jasolarph.com', 'jasolarph.smartkeepsake.com']));
            if (!in_array($hostNoPort, $allowedHosts, true)) {
                return request_origin();
            }
            return 'https://' . $hostNoPort;
        }
        $scheme = is_https_request() ? 'https' : 'http';
        return $scheme . '://' . $host;
    }

    return request_origin();
}

function jasolar_allowed_map_embed_url(?string $rawUrl): ?string
{
    // Security (SEC-04): Allow only clean HTTPS Google Maps embed URLs to prevent CSP/iframe injection.
    $clean = trim((string) $rawUrl);
    if ($clean === '' || filter_var($clean, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    $parts = parse_url($clean);
    if (!is_array($parts)) {
        return null;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    $path = (string) ($parts['path'] ?? '');
    if (
        $scheme !== 'https'
        || !empty($parts['user'])
        || !empty($parts['pass'])
        || preg_match('/^[a-z0-9.-]+$/', $host) !== 1
        || !in_array($host, ['www.google.com', 'maps.google.com', 'www.google.com.ph'], true)
        || !str_starts_with($path, '/maps/')
    ) {
        return null;
    }
    return $clean;
}

function jasolar_safe_cta_href(?string $rawHref, string $fallback = '/request-quote'): string
{
    $clean = trim((string) $rawHref);
    if ($clean === '') {
        return $fallback;
    }
    if (str_starts_with($clean, 'https://') && filter_var($clean, FILTER_VALIDATE_URL) !== false) {
        return $clean;
    }
    if (str_starts_with($clean, '/') && !str_starts_with($clean, '//') && preg_match('/[\r\n\0]/', $clean) !== 1) {
        return $clean;
    }
    return $fallback;
}

function absolute_url(string $path = '/'): string
{
    return request_origin() . url($path);
}

function asset_url(string $relativePath): string
{
    static $versions = [];
    $clean = ltrim($relativePath, '/');
    if (!array_key_exists($clean, $versions)) {
        $fullPath = dirname(APP_PATH) . '/public/' . $clean;
        $mtime = is_file($fullPath) ? @filemtime($fullPath) : false;
        $versions[$clean] = $mtime !== false
            ? (string) $mtime
            : (string) site_config('assets.version', '1.0.0');
    }

    $bp = base_path();
    return ($bp === '' ? '' : $bp) . '/' . $clean . '?v=' . rawurlencode($versions[$clean]);
}

function load_content(string $name): array
{
    static $cache = [];
    if (!empty($GLOBALS['jasolar_cms_cache_bust'])) {
        $cache = [];
        $GLOBALS['jasolar_cms_cache_bust'] = false;
    }
    if (isset($cache[$name])) {
        return $cache[$name];
    }

    $allowed = ['company', 'services', 'packages', 'projects', 'faq', 'testimonials', 'team', 'careers'];
    if (!in_array($name, $allowed, true)) {
        return [];
    }

    $path = APP_PATH . '/content/' . $name . '.php';
    if (!is_file($path)) {
        return [];
    }

    $data = require $path;
    $resolved = is_array($data) ? $data : [];

    if (function_exists('db_connect')) {
        $resolved = match ($name) {
            'projects' => cms_load_projects($resolved),
            'packages' => cms_load_packages($resolved),
            'testimonials' => cms_load_testimonials($resolved),
            'faq' => cms_load_home_faqs($resolved),
            'team' => cms_load_team($resolved),
            'careers' => cms_load_careers($resolved),
            default => $resolved,
        };
    }

    $cache[$name] = $resolved;
    return $cache[$name];
}

function media_info(string $key): ?array
{
    $manifest = $GLOBALS['jasolar_media'] ?? [];
    return isset($manifest[$key]) && is_array($manifest[$key]) ? $manifest[$key] : null;
}

function render_picture(string $key, string $alt, array $options = []): string
{
    $info = media_info($key);
    $class = trim((string) ($options['class'] ?? ''));
    $imgClass = trim((string) ($options['img_class'] ?? ''));
    $sizes = (string) ($options['sizes'] ?? '(max-width: 767px) 100vw, (max-width: 1200px) 50vw, 720px');
    $priority = !empty($options['priority']);
    $loading = $priority ? 'eager' : (string) ($options['loading'] ?? 'lazy');
    $decoding = $priority ? 'sync' : 'async';

    if ($info === null) {
        $classes = trim('media-fallback ' . $class);
        return '<div class="' . e($classes) . '" role="img" aria-label="' . e($alt) . '">'
            . icon('sun', 'media-fallback__icon')
            . '<span class="media-fallback__label">' . e($alt) . '</span>'
            . '</div>';
    }

    $posClass = (string) ($options['object_position'] ?? ($info['object_position'] ?? 'object-pos-center'));
    $combinedImgClass = trim($imgClass . ' ' . $posClass);

    $srcsetParts = [];
    if (!empty($info['variants']) && is_array($info['variants'])) {
        foreach ($info['variants'] as $width => $relPath) {
            $srcsetParts[] = asset_url($relPath) . ' ' . (int) $width . 'w';
        }
    }

    $pictureAttr = $class !== '' ? ' class="' . e($class) . '"' : '';
    $html = '<picture' . $pictureAttr . '>';

    if (!empty($srcsetParts)) {
        $html .= '<source type="image/webp" srcset="' . e(implode(', ', $srcsetParts)) . '" sizes="' . e($sizes) . '">';
    }

    $imgAttrs = [
        'src="' . e(asset_url($info['src'])) . '"',
        'alt="' . e($alt) . '"',
        'width="' . (int) $info['width'] . '"',
        'height="' . (int) $info['height'] . '"',
        'loading="' . e($loading) . '"',
        'decoding="' . e($decoding) . '"',
    ];
    if ($priority) {
        $imgAttrs[] = 'fetchpriority="high"';
    }
    if ($combinedImgClass !== '') {
        $imgAttrs[] = 'class="' . e($combinedImgClass) . '"';
    }

    $html .= '<img ' . implode(' ', $imgAttrs) . '>';
    $html .= '</picture>';

    return $html;
}

function render_media_image(string $key, ?string $uploadedPath, string $alt, array $options = []): string
{
    $cleanPath = ltrim(trim((string) $uploadedPath), '/');
    if ($cleanPath !== '' && (str_starts_with($cleanPath, 'uploads/') || ($key === '' && str_starts_with($cleanPath, 'assets/images/')))) {
        $class = trim((string) ($options['class'] ?? ''));
        $imgClass = trim((string) ($options['img_class'] ?? 'media-cover'));
        $priority = !empty($options['priority']);
        $loading = $priority ? 'eager' : (string) ($options['loading'] ?? 'lazy');
        $decoding = $priority ? 'sync' : 'async';
        $pictureAttr = $class !== '' ? ' class="' . e($class) . '"' : '';
        $imgAttrs = [
            'src="' . e(asset_url($cleanPath)) . '"',
            'alt="' . e($alt) . '"',
            'loading="' . e($loading) . '"',
            'decoding="' . e($decoding) . '"',
        ];
        if ($priority) {
            $imgAttrs[] = 'fetchpriority="high"';
        }
        if ($imgClass !== '') {
            $imgAttrs[] = 'class="' . e($imgClass) . '"';
        }
        return '<picture' . $pictureAttr . '><img ' . implode(' ', $imgAttrs) . '></picture>';
    }

    return render_picture($key, $alt, $options);
}

function resolve_allowed_package(?string $rawPackage, ?string $legacyService = null): string
{
    $packagesData = load_content('packages');
    $options = $packagesData['quote_package_options'] ?? [];

    if ($rawPackage !== null && $rawPackage !== '') {
        $clean = strtolower(trim($rawPackage));
        if (array_key_exists($clean, $options)) {
            return $clean;
        }
    }

    if ($legacyService !== null && $legacyService !== '') {
        $legacyMap = [
            'residential-solar' => 'hybrid-6kw',
            'commercial-solar' => 'commercial-epc',
            'energy-storage' => 'energy-storage',
            'general-consultation' => 'general-consultation',
        ];
        $cleanLegacy = strtolower(trim($legacyService));
        if (isset($legacyMap[$cleanLegacy]) && array_key_exists($legacyMap[$cleanLegacy], $options)) {
            return $legacyMap[$cleanLegacy];
        }
    }

    return '';
}

function resolve_allowed_service(?string $raw): string
{
    return resolve_allowed_package(null, $raw);
}

function get_form_config(string $formType): array
{
    $mail = function_exists('jasolar_mail_config') ? jasolar_mail_config() : site_config('mail', []);
    $override = $mail['test_mode_override'] ?? null;
    $subjects = $mail['subjects'] ?? [];
    $defaultSubjects = [
        'contact' => 'New Website Inquiry — JASOLAR',
        'quote' => 'New Solar Quotation Request — JASOLAR',
        'careers' => 'New Career Application — JASOLAR',
    ];
    $subject = (string) ($subjects[$formType] ?? $defaultSubjects[$formType] ?? 'New Website Inquiry — JASOLAR');
    $timeoutMs = (int) ($mail['timeout_ms'] ?? 20000);

    $email = trim((string) ($mail['inquiry_email'] ?? ''));
    if ($formType === 'careers') {
        $careersEmail = trim((string) site_config('careers.application_email', ''));
        if ($careersEmail !== '' && filter_var($careersEmail, FILTER_VALIDATE_EMAIL) !== false) {
            $email = $careersEmail;
        }
        $subject = 'New Career Application — JASOLAR';
    }

    $transport = strtolower(trim((string) ($_SERVER['JASOLAR_MAIL_TRANSPORT'] ?? getenv('JASOLAR_MAIL_TRANSPORT') ?: 'smtp')));
    $mailerReady = $transport === 'mock'
        || (function_exists('jasolar_is_mailer_configured') && jasolar_is_mailer_configured(array_merge($mail, ['inquiry_email' => $email])));

    $endpointUrl = url('/api/submit-inquiry');

    if ($override === 'active-test') {
        $mode = 'active';
        $endpoint = $endpointUrl;
        $action = $endpointUrl;
    } elseif ($override === 'unconfigured') {
        $mode = 'unconfigured';
        $endpoint = '';
        $action = '';
    } elseif ($override === 'preview-disabled') {
        $mode = 'preview-disabled';
        $endpoint = '';
        $action = '';
    } elseif (is_preview() && empty($mail['allow_preview_submission'])) {
        $mode = 'preview-disabled';
        $endpoint = '';
        $action = '';
    } elseif (empty($mail['enabled']) || filter_var($email, FILTER_VALIDATE_EMAIL) === false || !$mailerReady) {
        $mode = 'unconfigured';
        $endpoint = '';
        $action = '';
    } else {
        $mode = 'active';
        $endpoint = $endpointUrl;
        $action = $endpointUrl;
    }

    return [
        'mode' => $mode,
        'endpoint' => $endpoint,
        'action' => $action,
        'subject' => $subject,
        'timeout_ms' => $timeoutMs,
    ];
}

function get_active_social_links(): array
{
    $labels = [
        'facebook' => 'Facebook',
        'messenger' => 'Messenger',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
    ];
    $configured = site_config('social', []);
    $active = [];
    foreach ($labels as $key => $label) {
        $rawUrl = trim((string) ($configured[$key] ?? ''));
        if ($rawUrl !== '' && filter_var($rawUrl, FILTER_VALIDATE_URL) !== false && str_starts_with($rawUrl, 'https://')) {
            $active[$key] = [
                'key' => $key,
                'label' => $label,
                'url' => $rawUrl,
            ];
        }
    }
    return $active;
}

function get_display_testimonials(): array
{
    $data = load_content('testimonials');
    $section = is_array($data['section'] ?? null) ? $data['section'] : [];
    $items = array_values(array_filter(
        is_array($data['items'] ?? null) ? $data['items'] : [],
        static fn(mixed $item): bool => is_array($item) && !empty($item['review_text'])
    ));

    $enabled = is_production()
        ? !empty(site_config('features.show_testimonials_in_production', false))
        : !empty(site_config('features.show_preview_testimonials', false));

    if (!$enabled) {
        return [
            'enabled' => false,
            'section' => $section,
            'featured' => [],
            'remaining' => [],
            'about' => [],
            'all' => [],
        ];
    }

    if (is_production()) {
        $items = array_values(array_filter(
            $items,
            static fn(array $item): bool => !empty($item['publication_approved'])
        ));
    }

    if (empty($items)) {
        return [
            'enabled' => false,
            'section' => $section,
            'featured' => [],
            'remaining' => [],
            'about' => [],
            'all' => [],
        ];
    }

    $featured = array_values(array_filter($items, static fn(array $item): bool => !empty($item['featured'])));
    usort($featured, static function (array $a, array $b): int {
        $orderCmp = ((int) ($a['featured_order'] ?? 999)) <=> ((int) ($b['featured_order'] ?? 999));
        return $orderCmp !== 0 ? $orderCmp : ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
    });

    $remaining = array_values(array_filter($items, static fn(array $item): bool => empty($item['featured'])));
    usort($remaining, static fn(array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));

    $about = array_values(array_filter($items, static fn(array $item): bool => !empty($item['about_featured'])));
    usort($about, static function (array $a, array $b): int {
        $orderCmp = ((int) ($a['featured_order'] ?? 999)) <=> ((int) ($b['featured_order'] ?? 999));
        return $orderCmp !== 0 ? $orderCmp : ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
    });

    return [
        'enabled' => true,
        'section' => $section,
        'featured' => $featured,
        'remaining' => $remaining,
        'about' => $about,
        'all' => array_merge($featured, $remaining),
    ];
}

function render_testimonial_card(array $item, array $attrs = []): string
{
    $id = (int) ($item['id'] ?? 0);
    $name = trim((string) ($item['reviewer_name'] ?? ''));
    $attribution = $name !== '' ? $name : trim((string) ($item['attribution_label'] ?? 'Customer Feedback'));
    $isPreInstall = !empty($item['is_pre_installation']);
    $theme = trim((string) ($item['theme'] ?? ''));
    $systemType = trim((string) ($item['system_type'] ?? ''));
    $highlightBadge = trim((string) ($item['highlight_badge'] ?? ''));
    $avatarIcon = trim((string) ($item['avatar_icon'] ?? ($isPreInstall ? 'clipboard-check' : 'home')));
    $category = trim((string) ($item['category'] ?? 'general'));
    $rating = $item['rating'] ?? null;
    $ratingMax = $item['rating_max'] ?? null;
    $ratingLabel = trim((string) ($item['rating_label'] ?? ''));
    $photo = trim((string) ($item['photo'] ?? ''));
    $reviewText = (string) ($item['review_text'] ?? '');

    $attrParts = [];
    foreach ($attrs as $k => $v) {
        if ($v === true) {
            $attrParts[] = $k;
        } elseif (is_string($v) && $v !== '') {
            $attrParts[] = $k . '="' . e($v) . '"';
        }
    }
    $attrString = !empty($attrParts) ? ' ' . implode(' ', $attrParts) : '';

    ob_start();
    ?>
                        <article class="testimonial-card" data-testimonial-id="<?= e((string) $id) ?>" data-testimonial-category="<?= e($category) ?>"<?= $attrString ?>>
                            <div class="testimonial-card__top">
                                <span class="testimonial-card__quote-mark" aria-hidden="true"><?= icon('quote') ?></span>
<?php if ($rating !== null && $ratingMax === 5): ?>
                                <div class="testimonial-card__stars" role="img" aria-label="<?= e($ratingLabel !== '' ? $ratingLabel : ((int) $rating . ' out of 5 stars')) ?>">
<?php for ($_s = 0; $_s < (int) $rating; $_s++): ?>
                                    <?= icon('star', 'testimonial-card__star') ?>
<?php endfor; ?>
                                </div>
<?php elseif ($rating !== null && $ratingMax === 10): ?>
                                <span class="testimonial-card__score tabular-nums" aria-label="<?= e($ratingLabel !== '' ? $ratingLabel : ((int) $rating . '/10 rating')) ?>"><?= e((string) (int) $rating) ?> / 10</span>
<?php elseif ($highlightBadge !== ''): ?>
                                <span class="testimonial-card__highlight"><?= e($highlightBadge) ?></span>
<?php endif; ?>
                            </div>

                            <blockquote class="testimonial-card__quote">
                                <p>&ldquo;<?= e($reviewText) ?>&rdquo;</p>
                            </blockquote>

                            <footer class="testimonial-card__footer">
                                <div class="testimonial-card__meta">
<?php if ($photo !== ''): ?>
                                    <img class="testimonial-card__avatar" src="<?= e(asset_url($photo)) ?>" alt="<?= e($attribution) ?>" width="40" height="40" loading="lazy">
<?php else: ?>
                                    <span class="testimonial-card__avatar-badge" aria-hidden="true"><?= icon($avatarIcon) ?></span>
<?php endif; ?>
                                    <div class="testimonial-card__identity">
                                        <strong class="testimonial-card__author"><?= e($attribution) ?></strong>
<?php if ($isPreInstall): ?>
                                        <span class="testimonial-card__status">Pre-Installation Inquiry</span>
<?php elseif ($theme !== ''): ?>
                                        <span class="testimonial-card__theme"><?= e($theme) ?></span>
<?php endif; ?>
                                    </div>
                                </div>
<?php if ($systemType !== ''): ?>
                                <span class="testimonial-card__system"><?= e($systemType) ?></span>
<?php endif; ?>
                            </footer>
                        </article>
    <?php
    return trim((string) ob_get_clean());
}
