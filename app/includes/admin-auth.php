<?php
declare(strict_types=1);

function admin_security_question_presets(): array
{
    return [
        // Security (SEC-02): All preset questions require private knowledge not published on the website.
        'What is the first name of your childhood best friend?',
        'What is the name of your first elementary school?',
        'What is the name of your high school or college?',
        'What is your favorite childhood street or barangay name?',
        'What is the first name of your eldest sibling or family member?',
        'What is your mother\'s maiden last name?',
        'What is your father\'s middle name?',
        'What was the brand or model of your first car or motorcycle?',
        'What is the name of your first pet?',
        'What is your favorite Bicolano dish?',
        'What is the nickname your family calls you?',
        'What city or town were you born in?',
        'What is the name of your favorite teacher?',
        'What was the name of your first business or job?',
        'What is your favorite vacation destination in the Philippines?',
    ];
}

function admin_normalize_answer(string $answer): string
{
    $collapsed = preg_replace('/\s+/u', ' ', trim($answer));
    return mb_strtolower((string) $collapsed, 'UTF-8');
}

function admin_hash_answer(string $answer): string
{
    return password_hash(admin_normalize_answer($answer), PASSWORD_DEFAULT);
}

function admin_verify_answer(string $answer, string $hash): bool
{
    $normalized = admin_normalize_answer($answer);
    if ($normalized === '' || $hash === '') {
        return false;
    }
    return password_verify($normalized, $hash);
}

function admin_password_signature(string $passwordHash): string
{
    return hash('sha256', 'jasolar-pw|' . $passwordHash);
}

function admin_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    // Security (SEC-07): Reject uninitialized attacker-supplied session IDs and disallow URL session IDs.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $secure = is_https_request();
    session_name('JASOLAR_ADMIN_SID');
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
    if (!empty($_SESSION['admin_user_id'])) {
        $lastActive = (int) ($_SESSION['admin_last_active'] ?? 0);
        if ($lastActive > 0 && ($now - $lastActive) > 7200) {
            admin_logout();
            return;
        }
        $_SESSION['admin_last_active'] = $now;
    }
}

function admin_csrf_token(): string
{
    admin_start_session();
    if (empty($_SESSION['admin_csrf']) || !is_string($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function admin_verify_csrf(?string $submitted = null): bool
{
    admin_start_session();
    $token = $submitted ?? (string) ($_POST['_csrf'] ?? '');
    $expected = (string) ($_SESSION['admin_csrf'] ?? '');
    return $token !== '' && $expected !== '' && hash_equals($expected, $token);
}

function admin_client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 64);
}

function admin_is_rate_limited(PDO $pdo, string $actionType = 'login', int $maxAttempts = 5, int $windowSec = 900): bool
{
    $cutoff = time() - $windowSec;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND action_type = :act AND attempted_at >= :cutoff');
    $stmt->execute([
        ':ip' => admin_client_ip(),
        ':act' => $actionType,
        ':cutoff' => $cutoff,
    ]);
    return ((int) $stmt->fetchColumn()) >= $maxAttempts;
}

function admin_is_global_rate_limited(PDO $pdo, string $actionType = 'forgot', int $maxAttempts = 10, int $windowSec = 1800): bool
{
    // Security (SEC-02): Bound distributed/rotating-IP guessing across all client IPs.
    $cutoff = time() - $windowSec;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE action_type = :act AND attempted_at >= :cutoff');
    $stmt->execute([
        ':act' => $actionType,
        ':cutoff' => $cutoff,
    ]);
    return ((int) $stmt->fetchColumn()) >= $maxAttempts;
}

function admin_record_failed_attempt(PDO $pdo, string $actionType = 'login'): void
{
    $now = time();
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :old')->execute([':old' => $now - 3600]);
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address, action_type, attempted_at) VALUES (:ip, :act, :ts)');
    $stmt->execute([
        ':ip' => admin_client_ip(),
        ':act' => $actionType,
        ':ts' => $now,
    ]);
}

function admin_clear_attempts(PDO $pdo, string $actionType = 'login'): void
{
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip AND action_type = :act');
    $stmt->execute([
        ':ip' => admin_client_ip(),
        ':act' => $actionType,
    ]);
}

function admin_current_user(): ?array
{
    admin_start_session();
    $uid = (int) ($_SESSION['admin_user_id'] ?? 0);
    if ($uid <= 0) {
        return null;
    }
    $pdo = db_connect();
    if ($pdo === null) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, password_hash, sec_q1, sec_q2, sec_q3, created_at, updated_at FROM admin_users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $uid]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    // Security (SEC-02): Revoke active sessions immediately after a password reset or change.
    $currentSig = admin_password_signature((string) ($row['password_hash'] ?? ''));
    $sessionSig = (string) ($_SESSION['admin_pw_sig'] ?? '');
    if ($sessionSig === '') {
        $_SESSION['admin_pw_sig'] = $currentSig;
    } elseif (!hash_equals($currentSig, $sessionSig)) {
        admin_logout();
        return null;
    }
    unset($row['password_hash']);
    return $row;
}

function admin_find_user_by_identifier(PDO $pdo, string $identifier): ?array
{
    $clean = trim($identifier);
    if ($clean === '') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM admin_users WHERE LOWER(username) = LOWER(:u) OR LOWER(email) = LOWER(:e) LIMIT 1');
    $stmt->execute([':u' => $clean, ':e' => $clean]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function admin_login_user(array $user): void
{
    admin_start_session();
    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
    $_SESSION['admin_pw_sig'] = admin_password_signature((string) ($user['password_hash'] ?? ''));
    $_SESSION['admin_last_active'] = time();
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}

function admin_logout(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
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

function admin_flash(string $type, string $message): void
{
    admin_start_session();
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_consume_flash(): ?array
{
    admin_start_session();
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return is_array($flash) ? $flash : null;
}

function admin_redirect(string $path): never
{
    header('Location: ' . url($path), true, 302);
    exit;
}

function admin_require_auth(): array
{
    if (!db_is_ready()) {
        admin_redirect('/admin/setup');
    }
    $user = admin_current_user();
    if ($user === null) {
        admin_redirect('/admin/login');
    }
    return $user;
}
