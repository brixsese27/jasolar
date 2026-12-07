<?php
declare(strict_types=1);

function dev_pin_file_path(): string
{
    $override = $_SERVER['JASOLAR_DEV_PIN_FILE'] ?? getenv('JASOLAR_DEV_PIN_FILE');
    if (is_string($override) && trim($override) !== '') {
        return trim($override);
    }
    $baseDir = function_exists('db_storage_dir') ? db_storage_dir() : (APP_PATH . '/storage');
    return rtrim($baseDir, '/\\') . '/dev-pin.php';
}

function dev_load_pin_data(): ?array
{
    $path = dev_pin_file_path();
    if (!is_file($path)) {
        return null;
    }
    $data = require $path;
    if (!is_array($data) || empty($data['pin_hash']) || !is_string($data['pin_hash'])) {
        return null;
    }
    return $data;
}

function dev_is_pin_configured(): bool
{
    return dev_load_pin_data() !== null;
}

function dev_validate_pin_format(string $pin): bool
{
    return preg_match('/^\d{6,12}$/', $pin) === 1;
}

function dev_save_pin(string $pin, bool $allowOverwrite = false): bool
{
    if (!dev_validate_pin_format($pin)) {
        return false;
    }
    if (function_exists('db_ensure_storage_protection')) {
        db_ensure_storage_protection();
    }
    $path = dev_pin_file_path();
    if (!$allowOverwrite && is_file($path)) {
        return false;
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $existing = dev_load_pin_data();
    $payload = [
        'pin_hash' => password_hash($pin, PASSWORD_DEFAULT),
        'created_at' => (string) ($existing['created_at'] ?? gmdate('Y-m-d H:i:s')),
        'updated_at' => gmdate('Y-m-d H:i:s'),
    ];
    $export = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($payload, true) . ";\n";
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $export, LOCK_EX) === false) {
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

function dev_pin_signature(string $pinHash): string
{
    return hash('sha256', 'jasolar-dev-pin|' . $pinHash);
}

function dev_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() === 'JASOLAR_DEV_SID') {
            $now = time();
            if (!empty($_SESSION['dev_auth'])) {
                $lastActive = (int) ($_SESSION['dev_last_active'] ?? 0);
                if ($lastActive > 0 && ($now - $lastActive) > 3600) {
                    dev_logout();
                    return;
                }
                $_SESSION['dev_last_active'] = $now;
            }
            return;
        }
        session_write_close();
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $secure = is_https_request();
    session_name('JASOLAR_DEV_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() === '' ? '/' : base_path() . '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (!empty($_SESSION['dev_auth'])) {
        $lastActive = (int) ($_SESSION['dev_last_active'] ?? 0);
        if ($lastActive > 0 && ($now - $lastActive) > 3600) {
            dev_logout();
            return;
        }
        $_SESSION['dev_last_active'] = $now;
    }
}

function dev_csrf_token(): string
{
    dev_start_session();
    if (empty($_SESSION['dev_csrf']) || !is_string($_SESSION['dev_csrf'])) {
        $_SESSION['dev_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['dev_csrf'];
}

function dev_verify_csrf(?string $submitted = null): bool
{
    dev_start_session();
    $token = $submitted ?? (string) ($_POST['_csrf'] ?? '');
    $expected = (string) ($_SESSION['dev_csrf'] ?? '');
    return $token !== '' && $expected !== '' && hash_equals($expected, $token);
}

function dev_login(string $pinHash): void
{
    dev_start_session();
    session_regenerate_id(true);
    $_SESSION['dev_auth'] = true;
    $_SESSION['dev_pin_sig'] = dev_pin_signature($pinHash);
    $_SESSION['dev_last_active'] = time();
    $_SESSION['dev_csrf'] = bin2hex(random_bytes(32));
}

function dev_is_authenticated(): bool
{
    dev_start_session();
    if (empty($_SESSION['dev_auth'])) {
        return false;
    }
    $data = dev_load_pin_data();
    if ($data === null) {
        return false;
    }
    $currentSig = dev_pin_signature($data['pin_hash']);
    $sessionSig = (string) ($_SESSION['dev_pin_sig'] ?? '');
    if ($sessionSig === '' || !hash_equals($currentSig, $sessionSig)) {
        dev_logout();
        return false;
    }
    return true;
}

function dev_logout(): void
{
    if (session_status() === PHP_SESSION_ACTIVE && session_name() === 'JASOLAR_DEV_SID') {
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'] ?? '/',
            'domain' => $params['domain'] ?? '',
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => (bool) ($params['httponly'] ?? true),
            'samesite' => (string) ($params['samesite'] ?? 'Lax'),
        ]);
        session_destroy();
    }
}

function dev_rate_limit_dir(): string
{
    if (function_exists('db_ensure_storage_protection')) {
        db_ensure_storage_protection();
    }
    $base = function_exists('db_storage_dir') ? db_storage_dir() : (APP_PATH . '/storage');
    $dir = rtrim($base, '/\\') . DIRECTORY_SEPARATOR . 'rate-limit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function dev_read_attempts(string $file, int $windowSec): array
{
    if (!is_file($file)) {
        return [];
    }
    $now = time();
    $raw = @file_get_contents($file);
    $decoded = json_decode($raw ?: '[]', true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_values(array_filter(
        $decoded,
        static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < $windowSec
    ));
}

function dev_append_attempt(string $file, int $windowSec): void
{
    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return;
    }
    if (@flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $decoded = json_decode($raw ?: '[]', true);
        if (!is_array($decoded)) {
            $decoded = [];
        }
        $now = time();
        $list = array_values(array_filter(
            $decoded,
            static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < $windowSec
        ));
        $list[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($list));
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
}

function dev_client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 64);
}

function dev_is_rate_limited(): bool
{
    $dir = dev_rate_limit_dir();
    $ipFile = $dir . DIRECTORY_SEPARATOR . 'dev-pin-ip-' . hash('sha256', dev_client_ip()) . '.json';
    $globalFile = $dir . DIRECTORY_SEPARATOR . 'dev-pin-global.json';

    if (count(dev_read_attempts($ipFile, 900)) >= 5) {
        return true;
    }
    if (count(dev_read_attempts($globalFile, 1800)) >= 15) {
        return true;
    }
    return false;
}

function dev_record_failed_attempt(): void
{
    $dir = dev_rate_limit_dir();
    $ipFile = $dir . DIRECTORY_SEPARATOR . 'dev-pin-ip-' . hash('sha256', dev_client_ip()) . '.json';
    $globalFile = $dir . DIRECTORY_SEPARATOR . 'dev-pin-global.json';
    dev_append_attempt($ipFile, 900);
    dev_append_attempt($globalFile, 1800);
}

function dev_clear_ip_attempts(): void
{
    $dir = dev_rate_limit_dir();
    $ipFile = $dir . DIRECTORY_SEPARATOR . 'dev-pin-ip-' . hash('sha256', dev_client_ip()) . '.json';
    if (is_file($ipFile)) {
        @unlink($ipFile);
    }
}

function dev_flash(string $type, string $message): void
{
    dev_start_session();
    $_SESSION['dev_flash'] = ['type' => $type, 'message' => $message];
}

function dev_consume_flash(): ?array
{
    dev_start_session();
    $flash = $_SESSION['dev_flash'] ?? null;
    unset($_SESSION['dev_flash']);
    return is_array($flash) ? $flash : null;
}

function dev_redirect(): never
{
    header('Location: ' . url('/brix/secret'), true, 302);
    exit;
}
