<?php
declare(strict_types=1);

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

if ($routePath === '/index.php') {
    $target = url('/') . ($parsedQuery !== '' ? '?' . $parsedQuery : '');
    header('Location: ' . $target, true, 301);
    exit;
}

if ($routePath !== '/' && str_ends_with($routePath, '/')) {
    $normalized = rtrim($routePath, '/');
    $target = url($normalized) . ($parsedQuery !== '' ? '?' . $parsedQuery : '');
    header('Location: ' . $target, true, 301);
    exit;
}

if ($routePath === '/robots.txt') {
    jasolar_send_security_headers($site, false);
    header('Content-Type: text/plain; charset=utf-8');

    $allowedAgents = [
        'Googlebot',
        'Google-Extended',
        'GPTBot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'ClaudeBot',
        'PerplexityBot',
        'Bingbot',
        'Applebot-Extended',
        '*',
    ];
    foreach ($allowedAgents as $agent) {
        echo "User-agent: {$agent}\n";
        echo "Allow: /\n";
        echo "Disallow: /admin/\n\n";
    }
    if (is_indexing_allowed()) {
        echo 'Sitemap: ' . absolute_url('/sitemap.xml') . "\n";
    }
    exit;
}

if ($routePath === '/sitemap.xml') {
    jasolar_send_security_headers($site, false);
    header('Content-Type: application/xml; charset=utf-8');
    $routeSources = [
        '/' => ['views/home.php', 'content/company.php', 'content/services.php', 'content/packages.php', 'content/projects.php', 'content/faq.php', 'content/testimonials.php'],
        '/about' => ['views/about.php', 'content/company.php', 'content/team.php', 'content/testimonials.php'],
        '/services' => ['views/services.php', 'content/services.php'],
        '/packages' => ['views/packages.php', 'content/packages.php'],
        '/projects' => ['views/projects.php', 'content/projects.php'],
        '/testimonials' => ['views/testimonials.php', 'content/testimonials.php'],
        '/contact' => ['views/contact.php', 'config/site.php'],
        '/request-quote' => ['views/request-quote.php', 'content/packages.php', 'content/services.php'],
        '/privacy-policy' => ['views/privacy-policy.php'],
    ];
    if (function_exists('cms_is_hiring_live') && cms_is_hiring_live()) {
        $routeSources['/careers'] = ['views/careers.php', 'content/careers.php'];
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($routeSources as $r => $files) {
        $maxMtime = 0;
        foreach ($files as $rel) {
            $fp = APP_PATH . '/' . $rel;
            if (is_file($fp)) {
                $mt = @filemtime($fp);
                if ($mt !== false && $mt > $maxMtime) {
                    $maxMtime = $mt;
                }
            }
        }
        $lastMod = $maxMtime > 0 ? gmdate('Y-m-d', $maxMtime) : gmdate('Y-m-d');
        echo "  <url>\n";
        echo '    <loc>' . e(absolute_url($r)) . "</loc>\n";
        echo '    <lastmod>' . e($lastMod) . "</lastmod>\n";
        echo "  </url>\n";
    }
    echo "</urlset>\n";
    exit;
}

if ($routePath === '/llms.txt') {
    jasolar_send_security_headers($site, false);
    header('Content-Type: text/plain; charset=utf-8');
    require_once APP_PATH . '/includes/llms.php';
    echo render_llms_txt($site);
    exit;
}

if ($routePath === '/llms-full.txt') {
    jasolar_send_security_headers($site, false);
    header('Content-Type: text/plain; charset=utf-8');
    require_once APP_PATH . '/includes/llms.php';
    echo render_llms_full_txt($site);
    exit;
}

if ($routePath === '/api/submit-inquiry') {
    jasolar_send_security_headers($site, false);
    require APP_PATH . '/includes/submit-inquiry.php';
    exit;
}

if ($routePath === '/admin' || str_starts_with($routePath, '/admin/')) {
    jasolar_send_security_headers($site, true, true);
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    require APP_PATH . '/admin/router.php';
    exit;
}

if ($routePath === '/brix/secret') {
    jasolar_send_security_headers($site, true, true);
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    require APP_PATH . '/dev/router.php';
    exit;
}

$routes = [
    '/' => 'home',
    '/about' => 'about',
    '/services' => 'services',
    '/packages' => 'packages',
    '/projects' => 'projects',
    '/testimonials' => 'testimonials',
    '/careers' => 'careers',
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
