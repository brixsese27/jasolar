<?php
declare(strict_types=1);

$uriPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

if (
    str_contains($uriPath, '..')
    || preg_match('#(^|/)\.#', $uriPath) === 1
    || preg_match('#^/(app|database|scripts|tests|docs|reference-assets|node_modules|dist)(/|$)#i', $uriPath) === 1
    || preg_match('#^/uploads/.*\.(php|phtml|phar)$#i', $uriPath) === 1
    || $uriPath === '/router.php'
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo '403 Forbidden';
    exit;
}

if (in_array($uriPath, ['/sitemap.xml', '/robots.txt', '/llms.txt', '/llms-full.txt'], true)) {
    require __DIR__ . '/index.php';
    return true;
}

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
