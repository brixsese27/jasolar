<?php
declare(strict_types=1);

/**
 * Application bootstrap: loads config, helpers, icons, SEO utilities,
 * and emits security + indexing HTTP headers before any HTML is sent.
 */

if (!defined('APP_PATH')) {
    define('APP_PATH', dirname(__DIR__));
}

$GLOBALS['jasolar_env'] = require APP_PATH . '/config/environment.php';
$GLOBALS['jasolar_site'] = require APP_PATH . '/config/site.php';
$GLOBALS['jasolar_media'] = require APP_PATH . '/config/media-manifest.php';

require_once APP_PATH . '/includes/functions.php';
require_once APP_PATH . '/includes/icons.php';
require_once APP_PATH . '/includes/seo.php';

/**
 * Emit strict HTTP security headers compatible with local GSAP, local WOFF2 fonts,
 * FormSubmit.co AJAX, and optional configured GA4 / approved map embeds.
 */
function jasolar_send_security_headers(array $site, bool $isHtml = true): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');

    // HSTS only after HTTPS is confirmed in production
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (!empty($site['security']['hsts_enabled']) && $isHttps && $site['environment'] === 'production') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    // Preview protection & production indexing guard
    if ($site['environment'] !== 'production' || empty($site['seo']['indexing_enabled'])) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }

    if ($isHtml) {
        $connectSrc = ["'self'", 'https://formsubmit.co'];
        $scriptSrc = ["'self'"];
        $imgSrc = ["'self'", 'data:'];
        $frameSrc = ["'none'"];

        if (!empty($site['analytics']['enabled']) && !empty($site['analytics']['measurement_id'])) {
            $scriptSrc[] = 'https://www.googletagmanager.com';
            $connectSrc[] = 'https://www.google-analytics.com';
            $connectSrc[] = 'https://region1.google-analytics.com';
            $imgSrc[] = 'https://www.google-analytics.com';
        }

        if (!empty($site['contact']['map_embed_url'])) {
            $mapHost = parse_url((string) $site['contact']['map_embed_url'], PHP_URL_HOST);
            if (is_string($mapHost) && $mapHost !== '') {
                $frameSrc = ['https://' . $mapHost];
            }
        }

        $cspDirectives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self' https://formsubmit.co",
            "frame-ancestors 'self'",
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
    }
}
