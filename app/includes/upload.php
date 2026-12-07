<?php
declare(strict_types=1);

function cms_uploads_root(): string
{
    $override = $_SERVER['JASOLAR_UPLOADS_DIR'] ?? getenv('JASOLAR_UPLOADS_DIR');
    if (is_string($override) && trim($override) !== '') {
        return rtrim(trim($override), '/\\');
    }
    return dirname(APP_PATH) . '/public/uploads';
}

function cms_ensure_uploads_protection(): void
{
    $root = cms_uploads_root();
    if (!is_dir($root)) {
        @mkdir($root, 0755, true);
    }
    $htaccess = $root . '/.htaccess';
    if (is_dir($root) && !is_file($htaccess)) {
        $rules = "Options -Indexes -ExecCGI\n"
            . "<IfModule mod_mime.c>\n    RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar .cgi .pl .py .sh\n    RemoveType .php .phtml .php3 .php4 .php5 .php7 .php8 .phar\n</IfModule>\n"
            . "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php8.c>\n    php_flag engine off\n</IfModule>\n"
            . "<FilesMatch \"(?i)\\.(php|phtml|php\\d|phar|cgi|pl|py|sh|exe|svg|html?)$\">\n"
            . "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n"
            . "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n"
            . "</FilesMatch>\n";
        @file_put_contents($htaccess, $rules);
    }
}

function cms_handle_image_upload(array $file, string $folder, int $maxWidth = 1600): array
{
    $allowedFolders = ['projects', 'team', 'testimonials', 'packages'];
    if (!in_array($folder, $allowedFolders, true)) {
        return ['ok' => false, 'error' => 'Invalid upload folder.'];
    }

    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'skipped' => true, 'error' => ''];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code ' . $errCode . ').'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    // Security (SEC-07): Ensure file originated from an actual PHP HTTP upload.
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Uploaded file could not be read.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > 8 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image must be smaller than 8 MB.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, and WebP images are allowed.'];
    }

    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    $srcW = (int) $imgInfo[0];
    $srcH = (int) $imgInfo[1];
    // Security (SEC-07): Cap total pixel area (~25 MP) to prevent GD decompression memory-exhaustion bombs.
    if ($srcW < 32 || $srcH < 32 || $srcW > 8000 || $srcH > 8000 || ($srcW * $srcH) > 25000000) {
        return ['ok' => false, 'error' => 'Image dimensions must be between 32px and 8000px (max 25 megapixels).'];
    }

    $srcImg = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmpPath),
        'image/png' => @imagecreatefrompng($tmpPath),
        'image/webp' => @imagecreatefromwebp($tmpPath),
        default => false,
    };
    if ($srcImg === false) {
        return ['ok' => false, 'error' => 'Could not decode image file.'];
    }

    $targetW = $srcW;
    $targetH = $srcH;
    if ($srcW > $maxWidth) {
        $targetW = $maxWidth;
        $targetH = max(1, (int) round(($srcH / $srcW) * $maxWidth));
    }

    $dstImg = imagecreatetruecolor($targetW, $targetH);
    imagealphablending($dstImg, false);
    imagesavealpha($dstImg, true);
    $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
    imagefill($dstImg, 0, 0, $transparent);
    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);
    imagedestroy($srcImg);

    cms_ensure_uploads_protection();
    $destDir = cms_uploads_root() . '/' . $folder;
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $baseName = gmdate('YmdHis') . '-' . bin2hex(random_bytes(6));
    $canWebp = function_exists('imagewebp');
    $ext = $canWebp ? 'webp' : 'jpg';
    $fileName = $baseName . '.' . $ext;
    $destPath = $destDir . '/' . $fileName;

    $saved = $canWebp
        ? @imagewebp($dstImg, $destPath, 84)
        : @imagejpeg($dstImg, $destPath, 86);
    imagedestroy($dstImg);

    if (!$saved || !is_file($destPath)) {
        return ['ok' => false, 'error' => 'Failed to save processed image. Check uploads folder permissions.'];
    }

    return [
        'ok' => true,
        'path' => 'uploads/' . $folder . '/' . $fileName,
        'width' => $targetW,
        'height' => $targetH,
    ];
}

function cms_delete_uploaded_image(?string $relPath): void
{
    $clean = ltrim(str_replace('\\', '/', trim((string) $relPath)), '/');
    if ($clean === '' || !str_starts_with($clean, 'uploads/') || str_contains($clean, '..')) {
        return;
    }
    $subPath = substr($clean, strlen('uploads/'));
    $uploadsReal = realpath(cms_uploads_root());
    $fullPath = $uploadsReal !== false ? realpath($uploadsReal . '/' . $subPath) : false;
    if (
        $uploadsReal !== false
        && $fullPath !== false
        && str_starts_with($fullPath, $uploadsReal . DIRECTORY_SEPARATOR)
        && is_file($fullPath)
    ) {
        @unlink($fullPath);
    }
}

function cms_handle_multi_image_upload(array $filesBag, string $folder, int $maxCount = 8): array
{
    $uploaded = [];
    if (!isset($filesBag['name']) || !is_array($filesBag['name'])) {
        return $uploaded;
    }
    $total = min(count($filesBag['name']), $maxCount);
    for ($i = 0; $i < $total; $i++) {
        $single = [
            'name' => $filesBag['name'][$i] ?? '',
            'type' => $filesBag['type'][$i] ?? '',
            'tmp_name' => $filesBag['tmp_name'][$i] ?? '',
            'error' => $filesBag['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $filesBag['size'][$i] ?? 0,
        ];
        $res = cms_handle_image_upload($single, $folder);
        if (!empty($res['ok']) && !empty($res['path'])) {
            $uploaded[] = $res['path'];
        }
    }
    return $uploaded;
}
