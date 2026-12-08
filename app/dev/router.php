<?php
declare(strict_types=1);

require_once APP_PATH . '/dev/auth.php';
dev_start_session();

$requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$pinData = dev_load_pin_data();
$pinConfigured = $pinData !== null;

if (!$pinConfigured) {
    $error = '';
    if ($requestMethod === 'POST') {
        if (!dev_verify_csrf()) {
            $error = 'Invalid security token. Please refresh and try again.';
        } else {
            $action = trim((string) ($_POST['action'] ?? ''));
            if ($action !== 'setup_pin') {
                $error = 'Complete first-time developer PIN setup first.';
            } else {
                $pin = trim((string) ($_POST['pin'] ?? ''));
                $confirmPin = trim((string) ($_POST['confirm_pin'] ?? ''));
                if (!dev_validate_pin_format($pin)) {
                    $error = 'PIN must be 6 to 12 numeric digits.';
                } elseif (!hash_equals($pin, $confirmPin)) {
                    $error = 'PIN confirmation does not match.';
                } elseif (!dev_save_pin($pin, false)) {
                    $error = 'Unable to save developer PIN. Ensure app/storage is writable.';
                } else {
                    $savedData = dev_load_pin_data();
                    if ($savedData !== null) {
                        dev_login($savedData['pin_hash']);
                    }
                    dev_flash('success', 'Developer PIN configured and console unlocked.');
                    dev_redirect();
                }
            }
        }
    }

    $mode = 'setup';
    $flash = dev_consume_flash();
    require APP_PATH . '/dev/views/auth.php';
    exit;
}

if (!dev_is_authenticated()) {
    $error = '';
    if ($requestMethod === 'POST') {
        if (!dev_verify_csrf()) {
            $error = 'Invalid security token. Please refresh and try again.';
        } elseif (dev_is_rate_limited()) {
            http_response_code(429);
            $error = 'Too many incorrect PIN attempts. Please wait 15 minutes before trying again.';
        } else {
            $action = trim((string) ($_POST['action'] ?? ''));
            $pin = trim((string) ($_POST['pin'] ?? ''));
            if ($action === 'unlock' && $pin !== '' && password_verify($pin, $pinData['pin_hash'])) {
                dev_clear_ip_attempts();
                dev_login($pinData['pin_hash']);
                dev_flash('success', 'Developer console unlocked.');
                dev_redirect();
            } else {
                dev_record_failed_attempt();
                $error = 'Invalid developer PIN.';
            }
        }
    }

    $mode = 'unlock';
    $flash = dev_consume_flash();
    require APP_PATH . '/dev/views/auth.php';
    exit;
}

$pdo = db_connect();
$dbReady = db_is_ready();

if ($requestMethod === 'POST') {
    if (!dev_verify_csrf()) {
        dev_flash('error', 'Security verification failed. Please retry.');
        dev_redirect();
    }

    $action = trim((string) ($_POST['action'] ?? ''));

    if ($action === 'logout') {
        dev_logout();
        dev_flash('success', 'Developer console locked.');
        dev_redirect();
    }

    if ($action === 'save_smtp') {
        $existingCfg = jasolar_mail_config();
        $transportMode = jasolar_normalize_transport_mode((string) ($_POST['transport_mode'] ?? 'smtp'));
        $rawApiKey = trim((string) ($_POST['api_key'] ?? ''));
        $apiKey = $rawApiKey !== '' ? $rawApiKey : (string) ($existingCfg['api_key'] ?? '');
        $smtpHost = trim((string) ($_POST['smtp_host'] ?? ''));
        if ($smtpHost === '') {
            $smtpHost = (string) ($existingCfg['smtp_host'] ?? 'smtp.gmail.com');
        }
        $smtpPort = (int) ($_POST['smtp_port'] ?? ($existingCfg['smtp_port'] ?? 587));
        if ($smtpPort <= 0) {
            $smtpPort = (int) ($existingCfg['smtp_port'] ?? 587);
        }
        $smtpEncryption = jasolar_normalize_encryption((string) ($_POST['smtp_encryption'] ?? ($existingCfg['smtp_encryption'] ?? 'tls')));
        $smtpUsername = trim((string) ($_POST['smtp_username'] ?? ''));
        $rawPassword = preg_replace('/\s+/', '', (string) ($_POST['smtp_password'] ?? '')) ?? '';
        $smtpPassword = $rawPassword !== '' ? $rawPassword : (string) ($existingCfg['smtp_password'] ?? '');
        $fromEmail = trim((string) ($_POST['from_email'] ?? '')) ?: $smtpUsername;
        $fromName = trim((string) ($_POST['from_name'] ?? 'JASOLAR Website Inquiries')) ?: 'JASOLAR Website Inquiries';
        $inquiryEmail = trim((string) ($_POST['inquiry_email'] ?? ''));
        $ccRaw = trim((string) ($_POST['cc_emails'] ?? ''));

        $ccValid = [];
        foreach (explode(',', $ccRaw) as $part) {
            $c = trim($part);
            if ($c !== '' && filter_var($c, FILTER_VALIDATE_EMAIL) !== false) {
                $ccValid[] = $c;
            }
        }

        $isLocalRelay = in_array(strtolower($smtpHost), ['localhost', '127.0.0.1'], true) && $smtpEncryption === 'none';

        if (filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
            dev_flash('error', 'Please enter a valid From email address (e.g. alontok@jasolarph.com or noreply@jasolarph.com).');
        } elseif (filter_var($inquiryEmail, FILTER_VALIDATE_EMAIL) === false) {
            dev_flash('error', 'Please enter a valid Inquiry Recipient email address.');
        } elseif ($transportMode === 'brevo_api' && $apiKey === '') {
            dev_flash('error', 'Please enter your Brevo HTTPS API key.');
        } elseif ($transportMode === 'smtp' && ($smtpHost === '' || preg_match('/^[a-z0-9.-]+$/i', $smtpHost) !== 1)) {
            dev_flash('error', 'Please enter a valid SMTP host (e.g. mail.jasolarph.com or smtp.gmail.com).');
        } elseif ($transportMode === 'smtp' && ($smtpPort < 1 || $smtpPort > 65535)) {
            dev_flash('error', 'SMTP port must be between 1 and 65535.');
        } elseif ($transportMode === 'smtp' && !$isLocalRelay && filter_var($smtpUsername, FILTER_VALIDATE_EMAIL) === false) {
            dev_flash('error', 'Please enter a valid SMTP username email.');
        } elseif (!jasolar_save_mail_local([
            'transport_mode' => $transportMode,
            'api_key' => $apiKey,
            'smtp_host' => $smtpHost,
            'smtp_port' => $smtpPort,
            'smtp_encryption' => $smtpEncryption,
            'smtp_username' => $smtpUsername,
            'smtp_password' => $smtpPassword,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
        ])) {
            dev_flash('error', 'Failed to write mail.local.php. Check app/config directory permissions.');
        } else {
            if ($pdo !== null && $dbReady) {
                $dbSettings = cms_get_settings();
                $dbMail = isset($dbSettings['mail']) && is_array($dbSettings['mail']) ? $dbSettings['mail'] : [];
                cms_save_setting($pdo, 'mail', array_merge($dbMail, [
                    'inquiry_email' => $inquiryEmail,
                    'cc_emails' => implode(',', $ccValid),
                ]));
            }
            dev_flash('success', 'Mail delivery settings (' . $transportMode . ') saved to mail.local.php.');
        }
        dev_redirect();
    }

    if ($action === 'test_smtp') {
        $result = jasolar_test_smtp_connection();
        if (!empty($result['ok'])) {
            $modeNote = !empty($result['mocked']) ? ' (mock transport)' : '';
            $testedMode = (string) ($result['mode'] ?? 'smtp');
            if ($testedMode === 'cpanel_mail') {
                dev_flash('success', 'Z.com / cPanel Local Mail is ready' . $modeNote . ' — click Send Test Email to verify inbox delivery.');
            } elseif ($testedMode === 'brevo_api') {
                dev_flash('success', 'Brevo HTTPS API authentication succeeded (port 443)' . $modeNote . '.');
            } else {
                dev_flash('success', sprintf('SMTP connection & authentication succeeded on port %d (%s)%s.', (int) $result['port'], strtoupper((string) $result['encryption']), $modeNote));
            }
        } else {
            dev_flash('error', 'Mail connection test failed: ' . (string) ($result['error'] ?? 'Unknown error.'));
        }
        dev_redirect();
    }

    if ($action === 'send_test_email') {
        $cfg = jasolar_mail_config();
        $recipient = trim((string) ($_POST['test_recipient'] ?? '')) ?: (string) ($cfg['inquiry_email'] ?? '');
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            dev_flash('error', 'Please enter a valid test recipient email address.');
        } else {
            $body = '<p>This is a live SMTP diagnostic email triggered from the JASOLAR Developer Console at <strong>/brix/secret</strong>.</p>'
                . '<p>Timestamp: ' . htmlspecialchars(gmdate('Y-m-d H:i:s') . ' UTC', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '<br>'
                . 'SMTP Host: ' . htmlspecialchars((string) $cfg['smtp_host'] . ':' . (int) $cfg['smtp_port'] . ' (' . strtoupper((string) $cfg['smtp_encryption']) . ')', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
            $res = jasolar_send_smtp_email([
                'config' => $cfg,
                'to_email' => $recipient,
                'cc_emails' => '',
                'subject' => 'JASOLAR SMTP Diagnostic Test Email',
                'html' => $body,
                'text' => "JASOLAR SMTP Diagnostic Test Email\nTimestamp: " . gmdate('Y-m-d H:i:s') . ' UTC',
            ]);
            if (!empty($res['ok'])) {
                $mockTag = !empty($res['mocked']) ? ' (mock transport)' : '';
                dev_flash('success', 'Test email dispatched to ' . $recipient . $mockTag . '.');
            } else {
                dev_flash('error', 'Failed to send test email: ' . (string) ($res['error'] ?? 'Unknown error.'));
            }
        }
        dev_redirect();
    }

    if ($action === 'clear_mail_log') {
        $logFile = jasolar_mail_error_log_path();
        if (is_file($logFile)) {
            @unlink($logFile);
        }
        dev_flash('success', 'SMTP error log cleared.');
        dev_redirect();
    }

    if ($action === 'save_seo_analytics') {
        if ($pdo === null || !$dbReady) {
            dev_flash('error', 'CMS database is not initialized yet. Complete /admin/setup first.');
            dev_redirect();
        }

        $gscToken = trim((string) ($_POST['gsc_verification'] ?? ''));
        $gaEnabled = !empty($_POST['analytics_enabled']);
        $gaConsent = !empty($_POST['analytics_require_consent']);
        $gaId = strtoupper(trim((string) ($_POST['analytics_measurement_id'] ?? '')));
        $googleMapsUrl = trim((string) ($_POST['google_maps_url'] ?? ''));
        $mapEmbedUrl = trim((string) ($_POST['map_embed_url'] ?? ''));

        if ($gscToken !== '' && preg_match('/^[A-Za-z0-9_-]{10,120}$/', $gscToken) !== 1) {
            dev_flash('error', 'Google Search Console verification token format is invalid.');
            dev_redirect();
        }
        if ($gaId !== '' && preg_match('/^G-[A-Z0-9]{4,20}$/', $gaId) !== 1) {
            dev_flash('error', 'GA4 Measurement ID must look like G-XXXXXXXXXX.');
            dev_redirect();
        }
        if ($gaEnabled && $gaId === '') {
            dev_flash('error', 'Enter a valid GA4 Measurement ID before enabling Google Analytics.');
            dev_redirect();
        }
        if ($googleMapsUrl !== '' && (!str_starts_with($googleMapsUrl, 'https://') || filter_var($googleMapsUrl, FILTER_VALIDATE_URL) === false)) {
            dev_flash('error', 'Google Maps / Business Profile URL must be a valid https:// URL.');
            dev_redirect();
        }
        if ($mapEmbedUrl !== '' && jasolar_allowed_map_embed_url($mapEmbedUrl) === null) {
            dev_flash('error', 'Google Maps Embed URL must use a valid https://google.com/maps/embed URL.');
            dev_redirect();
        }

        cms_save_setting($pdo, 'seo', [
            'google_site_verification' => $gscToken,
        ]);
        cms_save_setting($pdo, 'analytics', [
            'enabled' => $gaEnabled,
            'measurement_id' => $gaId,
            'require_consent' => $gaConsent,
        ]);

        $dbSettings = cms_get_settings();
        $contactCfg = site_config('contact', []);
        $dbContact = isset($dbSettings['contact']) && is_array($dbSettings['contact']) ? $dbSettings['contact'] : $contactCfg;
        $dbContact['google_maps_url'] = $googleMapsUrl !== '' ? $googleMapsUrl : null;
        $dbContact['map_embed_url'] = $mapEmbedUrl !== '' ? $mapEmbedUrl : null;
        cms_save_setting($pdo, 'contact', $dbContact);

        dev_flash('success', 'SEO, Analytics, and Google Maps technical settings saved.');
        dev_redirect();
    }

    if ($action === 'export_backup') {
        if ($pdo === null || !$dbReady) {
            dev_flash('error', 'CMS database is not initialized yet.');
            dev_redirect();
        }
        $dump = cms_export_backup($pdo);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="jasolar-cms-backup-' . gmdate('Ymd-His') . '.json"');
        echo json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'import_backup') {
        if ($pdo === null || !$dbReady) {
            dev_flash('error', 'CMS database is not initialized yet.');
            dev_redirect();
        }
        $backupTmp = (string) ($_FILES['backup_file']['tmp_name'] ?? '');
        $backupSize = (int) ($_FILES['backup_file']['size'] ?? 0);
        if (
            !isset($_FILES['backup_file'])
            || (int) ($_FILES['backup_file']['error'] ?? 1) !== UPLOAD_ERR_OK
            || $backupTmp === ''
            || !is_uploaded_file($backupTmp)
        ) {
            dev_flash('error', 'Please select a valid .json backup file.');
        } elseif ($backupSize <= 0 || $backupSize > 5 * 1024 * 1024) {
            dev_flash('error', 'Backup file must be smaller than 5 MB.');
        } else {
            $raw = (string) file_get_contents($backupTmp);
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                dev_flash('error', 'Backup file is not valid JSON.');
            } else {
                $res = cms_import_backup($pdo, $decoded);
                dev_flash(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? 'Backup restored successfully.' : (string) ($res['error'] ?? 'Restore failed.'));
            }
        }
        dev_redirect();
    }

    if ($action === 'reset_defaults') {
        if ($pdo === null || !$dbReady) {
            dev_flash('error', 'CMS database is not initialized yet.');
            dev_redirect();
        }
        db_seed_defaults($pdo, true);
        dev_flash('success', 'Starter packages, testimonials, and FAQs restored.');
        dev_redirect();
    }

    if ($action === 'change_pin') {
        $currentPin = trim((string) ($_POST['current_pin'] ?? ''));
        $newPin = trim((string) ($_POST['new_pin'] ?? ''));
        $confirmPin = trim((string) ($_POST['confirm_pin'] ?? ''));
        if (!password_verify($currentPin, $pinData['pin_hash'])) {
            dev_flash('error', 'Current PIN is incorrect.');
        } elseif (!dev_validate_pin_format($newPin)) {
            dev_flash('error', 'New PIN must be 6 to 12 numeric digits.');
        } elseif (!hash_equals($newPin, $confirmPin)) {
            dev_flash('error', 'New PIN confirmation does not match.');
        } elseif (!dev_save_pin($newPin, true)) {
            dev_flash('error', 'Unable to update developer PIN.');
        } else {
            $updated = dev_load_pin_data();
            if ($updated !== null) {
                dev_login($updated['pin_hash']);
            }
            dev_flash('success', 'Developer PIN updated successfully.');
        }
        dev_redirect();
    }

    dev_flash('error', 'Unknown developer action.');
    dev_redirect();
}

$mailCfg = jasolar_mail_config();
$mailLocalFile = jasolar_mail_local_path();
$mailLocalExists = is_file($mailLocalFile);
$passwordLen = strlen((string) ($mailCfg['smtp_password'] ?? ''));
$hasPassword = $passwordLen > 0;
$apiKeyLen = strlen((string) ($mailCfg['api_key'] ?? ''));
$hasApiKey = $apiKeyLen > 0;

$logFile = jasolar_mail_error_log_path();
$recentMailLogs = [];
if (is_file($logFile)) {
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        $recentMailLogs = array_slice($lines, -20);
    }
}

$siteCfg = cms_apply_site_overrides(site_config());
$storageDir = db_storage_dir();
$uploadsDir = dirname(APP_PATH) . '/public/uploads';
$systemInfo = [
    'php_version' => PHP_VERSION,
    'environment' => (string) ($siteCfg['environment'] ?? 'production'),
    'db_ready' => $dbReady,
    'db_driver' => strtoupper(db_driver()),
    'host' => (string) ($_SERVER['HTTP_HOST'] ?? 'unknown'),
    'https' => is_https_request(),
    'indexing_allowed' => is_indexing_allowed(),
    'extensions' => [
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'pdo_sqlite' => extension_loaded('pdo_sqlite'),
        'gd' => extension_loaded('gd'),
        'openssl' => extension_loaded('openssl'),
        'mbstring' => extension_loaded('mbstring'),
    ],
    'writable' => [
        'app/config' => is_writable(APP_PATH . '/config'),
        'app/storage' => is_writable($storageDir),
        'public/uploads' => is_writable($uploadsDir),
    ],
];

$flash = dev_consume_flash();
require APP_PATH . '/dev/views/console.php';
