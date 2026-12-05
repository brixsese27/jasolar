<?php
declare(strict_types=1);

/**
 * Router script for PHP's built-in development server (`php -S 127.0.0.1:8123 -t public public/router.php`).
 * Mirrors Apache security restrictions and clean routing behavior locally.
 */

$uriPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

// Reject path traversal or hidden/private file access
if (
    str_contains($uriPath, '..')
    || preg_match('#(^|/)\.#', $uriPath) === 1
    || preg_match('#^/(app|scripts|tests|docs|reference-assets|node_modules|dist)(/|$)#i', $uriPath) === 1
    || $uriPath === '/router.php'
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit;
}

// Route sitemap.xml and robots.txt dynamically through index.php
if ($uriPath === '/sitemap.xml' || $uriPath === '/robots.txt') {
    require __DIR__ . '/index.php';
    return true;
}

// Serve static asset files directly when they exist inside public/
$publicRoot = realpath(__DIR__);
$targetFile = realpath(__DIR__ . $uriPath);
if (
    $publicRoot !== false
    && $targetFile !== false
    && str_starts_with($targetFile, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($targetFile)
) {
    return false;
}

require __DIR__ . '/index.php';
return true;
