<?php
declare(strict_types=1);

/**
 * Front Controller for JASOLAR multi-page corporate website.
 * Supports root deployment and subdirectory XAMPP setups, clean URL routing,
 * dynamic robots.txt & sitemap.xml, and custom 404 responses.
 */

$candidatePaths = [
    dirname(__DIR__) . '/app',
    __DIR__ . '/app',
];

$resolvedAppPath = null;
foreach ($candidatePaths as $candidate) {
    if (is_dir($candidate) && is_file($candidate . '/includes/bootstrap.php')) {
        $resolvedAppPath = $candidate;
        break;
    }
}

if ($resolvedAppPath === null) {
    http_response_code(500);
    echo 'Application configuration error.';
    exit;
}

define('APP_PATH', $resolvedAppPath);
require_once APP_PATH . '/includes/bootstrap.php';

$site = site_config();
$rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$parsedPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: '/');
$parsedQuery = (string) (parse_url($rawUri, PHP_URL_QUERY) ?? '');

$bp = base_path();
$routePath = $parsedPath;
if ($bp !== '' && str_starts_with($routePath, $bp)) {
    $routePath = substr($routePath, strlen($bp));
    if ($routePath === '') {
        $routePath = '/';
    }
}

// Redirect /index.php to canonical root
if ($routePath === '/index.php') {
    $target = url('/') . ($parsedQuery !== '' ? '?' . $parsedQuery : '');
    header('Location: ' . $target, true, 301);
    exit;
}

// Enforce trailing-slash consistency (strip trailing slash on non-root paths)
if ($routePath !== '/' && str_ends_with($routePath, '/')) {
    $normalized = rtrim($routePath, '/');
    $target = url($normalized) . ($parsedQuery !== '' ? '?' . $parsedQuery : '');
    header('Location: ' . $target, true, 301);
    exit;
}

// Dynamic robots.txt
if ($routePath === '/robots.txt') {
    jasolar_send_security_headers($site, false);
    header('Content-Type: text/plain; charset=utf-8');
    // Do not block crawling in preview mode so search engines can read meta noindex directives.
    echo "User-agent: *\n";
    echo "Allow: /\n";
    if (is_production() && !empty($site['seo']['indexing_enabled'])) {
        echo 'Sitemap: ' . absolute_url('/sitemap.xml') . "\n";
    }
    exit;
}

// Dynamic XML sitemap
if ($routePath === '/sitemap.xml') {
    jasolar_send_security_headers($site, false);
    header('Content-Type: application/xml; charset=utf-8');
    $publicRoutes = ['/', '/about', '/services', '/packages', '/projects', '/contact', '/request-quote', '/privacy-policy'];
    $lastMod = gmdate('Y-m-d');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($publicRoutes as $r) {
        echo "  <url>\n";
        echo '    <loc>' . e(absolute_url($r)) . "</loc>\n";
        echo '    <lastmod>' . e($lastMod) . "</lastmod>\n";
        echo "  </url>\n";
    }
    echo "</urlset>\n";
    exit;
}

// Allowlisted route map
$routes = [
    '/' => 'home',
    '/about' => 'about',
    '/services' => 'services',
    '/packages' => 'packages',
    '/projects' => 'projects',
    '/contact' => 'contact',
    '/request-quote' => 'request-quote',
    '/privacy-policy' => 'privacy-policy',
];

jasolar_send_security_headers($site, true);

if (isset($routes[$routePath])) {
    $routeKey = $routes[$routePath];
    $viewFile = APP_PATH . '/views/' . $routeKey . '.php';
} else {
    http_response_code(404);
    $routeKey = '404';
    $viewFile = APP_PATH . '/views/404.php';
}

$pageMeta = seo_route_defaults($routeKey);

if (!is_file($viewFile)) {
    http_response_code(500);
    echo 'View template missing.';
    exit;
}

require $viewFile;
