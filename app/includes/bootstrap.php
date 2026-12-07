<?php
declare(strict_types=1);

if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

$GLOBALS['jasolar_env'] = require APP_PATH . '/config/environment.php';
$GLOBALS['jasolar_site'] = require APP_PATH . '/config/site.php';
$GLOBALS['jasolar_media'] = require APP_PATH . '/config/media-manifest.php';

require_once APP_PATH . '/includes/functions.php';
require_once APP_PATH . '/includes/db.php';
require_once APP_PATH . '/includes/cms.php';
require_once APP_PATH . '/includes/mailer.php';
require_once APP_PATH . '/includes/upload.php';
require_once APP_PATH . '/includes/admin-auth.php';
require_once APP_PATH . '/includes/icons.php';
require_once APP_PATH . '/includes/seo.php';

$GLOBALS['jasolar_site'] = cms_apply_site_overrides($GLOBALS['jasolar_site']);

function jasolar_send_security_headers(array $site, bool $isHtml = true, bool $isAdmin = false): void
{
    if (headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    // Security (SEC-07): Disallow any framing on /admin/* while keeping SAMEORIGIN on public pages.
    header('X-Frame-Options: ' . ($isAdmin ? 'DENY' : 'SAMEORIGIN'));
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');

    if (!empty($site['security']['hsts_enabled']) && is_https_request() && $site['environment'] === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    if (!is_indexing_allowed()) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }

    if ($isHtml) {
        $connectSrc = ["'self'"];
        $formAction = "'self'";
        $frameAncestors = $isAdmin ? "'none'" : "'self'";
        $scriptSrc = ["'self'"];
        $imgSrc = ["'self'", 'data:'];
        $frameSrc = ["'none'"];

        if (!$isAdmin && !empty($site['analytics']['enabled']) && !empty($site['analytics']['measurement_id'])) {
            $scriptSrc[] = 'https://www.googletagmanager.com';
            $connectSrc[] = 'https://www.google-analytics.com';
            $connectSrc[] = 'https://region1.google-analytics.com';
            $imgSrc[] = 'https://www.google-analytics.com';
        }

        if (!$isAdmin && !empty($site['contact']['map_embed_url'])) {
            // Security (SEC-04): Validate map embed URL & hostname strictly before interpolating into CSP header.
            $validMapUrl = jasolar_allowed_map_embed_url((string) $site['contact']['map_embed_url']);
            $mapHost = $validMapUrl !== null ? parse_url($validMapUrl, PHP_URL_HOST) : null;
            if (is_string($mapHost) && preg_match('/^[a-z0-9.-]+$/i', $mapHost) === 1) {
                $frameSrc = ['https://' . strtolower($mapHost)];
            }
        }

        $cspDirectives = [
            "default-src 'self'",
            "base-uri 'self'",
            'form-action ' . $formAction,
            'frame-ancestors ' . $frameAncestors,
            'script-src ' . implode(' ', $scriptSrc),
            "style-src 'self'",
            "font-src 'self'",
            'img-src ' . implode(' ', $imgSrc),
            "media-src 'self'",
            'connect-src ' . implode(' ', $connectSrc),
            'frame-src ' . implode(' ', $frameSrc),
            "object-src 'none'",
        ];

        header('Content-Security-Policy: ' . implode('; ', $cspDirectives));
        header('Cache-Control: no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }
}
