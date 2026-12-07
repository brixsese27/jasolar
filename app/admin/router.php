<?php
declare(strict_types=1);

admin_start_session();

$adminSub = trim(substr($routePath, strlen('/admin')), '/');
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$isConfigured = db_is_configured();
$isReady = db_is_ready();

// Security (SEC-01): If database.local.php already exists but MySQL is temporarily unreachable,
// fail closed with HTTP 503 instead of reopening unauthenticated /admin/setup.
if ($isConfigured && !$isReady) {
    http_response_code(503);
    header('Retry-After: 30');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Database temporarily unavailable. Please retry in a moment or verify your hosting MySQL service.';
    exit;
}

function admin_render_auth(string $mode, array $vars = []): never
{
    $authMode = $mode;
    $flash = admin_consume_flash();
    extract($vars, EXTR_SKIP);
    require APP_PATH . '/admin/views/auth.php';
    exit;
}

function admin_render_page(string $section, string $title, array $vars = []): never
{
    $adminSection = $section;
    $adminTitle = $title;
    $flash = admin_consume_flash();
    extract($vars, EXTR_SKIP);
    require APP_PATH . '/admin/views/layout.php';
    exit;
}

function admin_post_str(string $key, int $maxLen = 5000): string
{
    $val = trim((string) ($_POST[$key] ?? ''));
    return $maxLen > 0 ? mb_substr($val, 0, $maxLen, 'UTF-8') : $val;
}

function admin_post_security_question(int $num): string
{
    $sel = admin_post_str('sec_q' . $num . '_select', 240);
    if ($sel === '__custom__') {
        return admin_post_str('sec_q' . $num . '_custom', 240);
    }
    if ($sel !== '') {
        return $sel;
    }
    return admin_post_str('sec_q' . $num, 240);
}

function admin_format_tel_href(string $display): string
{
    $digits = (string) preg_replace('/\D+/', '', $display);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        return 'tel:+63' . substr($digits, 1);
    }
    if (str_starts_with($digits, '63')) {
        return 'tel:+' . $digits;
    }
    return 'tel:+' . $digits;
}

if ($adminSub === 'setup') {
    if ($isReady || $isConfigured) {
        admin_redirect('/admin/login');
    }

    $error = '';
    $form = [
        'driver' => 'mysql',
        'db_host' => 'localhost',
        'db_port' => '3306',
        'db_name' => '',
        'db_user' => '',
        'username' => 'admin',
        'email' => (string) site_config('contact.email', 'alontok@jasolarph.com'),
        'sec_q1' => admin_security_question_presets()[0],
        'sec_q2' => admin_security_question_presets()[1],
        'sec_q3' => admin_security_question_presets()[2],
    ];

    if ($method === 'POST') {
        if (!admin_verify_csrf()) {
            $error = 'Security token expired. Please reload and submit again.';
        } else {
            $driver = in_array(admin_post_str('driver', 16), ['mysql', 'sqlite'], true) ? admin_post_str('driver', 16) : 'mysql';
            $dbHost = admin_post_str('db_host', 160) ?: 'localhost';
            $dbPort = (int) (admin_post_str('db_port', 10) ?: '3306');
            $dbName = admin_post_str('db_name', 120);
            $dbUser = admin_post_str('db_user', 120);
            $dbPass = (string) ($_POST['db_password'] ?? '');

            $username = trim((string) preg_replace('/\s+/', ' ', admin_post_str('username', 80)));
            $email = admin_post_str('email', 160);
            $password = (string) ($_POST['password'] ?? '');
            $confirm = (string) ($_POST['password_confirm'] ?? '');

            $q1 = admin_post_security_question(1);
            $a1 = (string) ($_POST['sec_a1'] ?? '');
            $q2 = admin_post_security_question(2);
            $a2 = (string) ($_POST['sec_a2'] ?? '');
            $q3 = admin_post_security_question(3);
            $a3 = (string) ($_POST['sec_a3'] ?? '');

            $form = array_merge($form, [
                'driver' => $driver,
                'db_host' => $dbHost,
                'db_port' => (string) $dbPort,
                'db_name' => $dbName,
                'db_user' => $dbUser,
                'username' => $username,
                'email' => $email,
                'sec_q1' => $q1,
                'sec_q2' => $q2,
                'sec_q3' => $q3,
            ]);

            if ($driver === 'mysql' && ($dbName === '' || $dbUser === '')) {
                $error = 'Please enter your MySQL Database Name and Username (from Z.com cPanel).';
            } elseif (preg_match('/^[a-zA-Z0-9 ._-]{3,80}$/', $username) !== 1) {
                $error = 'Username must be 3–80 characters using letters, numbers, spaces, dots, hyphens, or underscores.';
            } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $error = 'Please enter a valid admin email address.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters long.';
            } elseif ($password !== $confirm) {
                $error = 'Password and confirmation do not match.';
            } elseif ($q1 === '' || $q2 === '' || $q3 === '' || admin_normalize_answer($a1) === '' || admin_normalize_answer($a2) === '' || admin_normalize_answer($a3) === '') {
                $error = 'Please complete all 3 security questions and answers for password recovery.';
            } elseif (count(array_unique([mb_strtolower($q1, 'UTF-8'), mb_strtolower($q2, 'UTF-8'), mb_strtolower($q3, 'UTF-8')])) < 3) {
                $error = 'Please use 3 distinct security questions.';
            } else {
                $dbConfig = $driver === 'sqlite'
                    ? ['driver' => 'sqlite', 'sqlite_path' => db_storage_dir() . '/jasolar.sqlite']
                    : ['driver' => 'mysql', 'host' => $dbHost, 'port' => $dbPort > 0 ? $dbPort : 3306, 'database' => $dbName, 'username' => $dbUser, 'password' => $dbPass];

                try {
                    $pdo = db_create_pdo($dbConfig);
                    db_ensure_schema($pdo, $driver);
                    db_seed_defaults($pdo, false);

                    $now = db_now();
                    $stmt = $pdo->prepare(
                        'INSERT INTO admin_users (username, email, password_hash, sec_q1, sec_a1_hash, sec_q2, sec_a2_hash, sec_q3, sec_a3_hash, created_at, updated_at)
                         VALUES (:u, :e, :ph, :q1, :a1, :q2, :a2, :q3, :a3, :c, :up)'
                    );
                    $stmt->execute([
                        ':u' => $username,
                        ':e' => $email,
                        ':ph' => password_hash($password, PASSWORD_DEFAULT),
                        ':q1' => $q1,
                        ':a1' => admin_hash_answer($a1),
                        ':q2' => $q2,
                        ':a2' => admin_hash_answer($a2),
                        ':q3' => $q3,
                        ':a3' => admin_hash_answer($a3),
                        ':c' => $now,
                        ':up' => $now,
                    ]);
                    // Security (SEC-01): Write database.local.php only after DB initialization succeeds, never overwriting.
                    if (!db_save_config($dbConfig, false)) {
                        throw new RuntimeException('Could not write database configuration file.');
                    }
                    $newUser = admin_find_user_by_identifier($pdo, $username);
                    if ($newUser !== null) {
                        admin_login_user($newUser);
                    }
                    admin_flash('success', 'JASOLAR Admin CMS is ready! Your database tables and default content have been initialized.');
                    admin_redirect('/admin');
                } catch (Throwable $e) {
                    // Security (SEC-07): Log raw PDO details server-side without exposing internals to unauthenticated clients.
                    error_log('JASOLAR Admin setup failed: ' . $e->getMessage());
                    $error = 'Database setup could not complete. Please verify your database host, name, username, password, and folder permissions.';
                }
            }
        }
    }

    admin_render_auth('setup', ['error' => $error, 'form' => $form, 'presets' => admin_security_question_presets()]);
}

if (!$isReady) {
    admin_redirect('/admin/setup');
}

if ($adminSub === 'login') {
    if (admin_current_user() !== null) {
        admin_redirect('/admin');
    }
    $error = '';
    $identifier = '';

    if ($method === 'POST') {
        $pdo = db_connect();
        $identifier = admin_post_str('identifier', 160);
        $password = (string) ($_POST['password'] ?? '');

        if (!admin_verify_csrf()) {
            $error = 'Security token expired. Please try logging in again.';
        } elseif ($pdo === null) {
            $error = 'Database connection unavailable.';
        } elseif (admin_is_rate_limited($pdo, 'login', 5, 900)) {
            $error = 'Too many failed login attempts. Please wait 15 minutes or use Forgot Password.';
        } else {
            $user = admin_find_user_by_identifier($pdo, $identifier);
            if ($user !== null && password_verify($password, (string) $user['password_hash'])) {
                admin_clear_attempts($pdo, 'login');
                admin_login_user($user);
                admin_flash('success', 'Welcome back, ' . (string) $user['username'] . '!');
                admin_redirect('/admin');
            }
            admin_record_failed_attempt($pdo, 'login');
            $error = 'Invalid username/email or password.';
        }
    }

    admin_render_auth('login', ['error' => $error, 'identifier' => $identifier]);
}

if ($adminSub === 'forgot-password') {
    if (admin_current_user() !== null) {
        admin_redirect('/admin/account');
    }
    $pdo = db_connect();
    $error = '';
    $step = 1;
    $identifier = '';
    $targetUser = null;

    if ($method === 'POST') {
        if (!admin_verify_csrf()) {
            $error = 'Security token expired. Please try again.';
        } elseif ($pdo === null) {
            $error = 'Database connection unavailable.';
        } elseif (admin_is_rate_limited($pdo, 'forgot', 5, 900) || admin_is_global_rate_limited($pdo, 'forgot', 10, 1800)) {
            $error = 'Too many incorrect recovery attempts. Please wait before trying again.';
        } else {
            $action = admin_post_str('recovery_step', 20);
            $identifier = admin_post_str('identifier', 160);
            $targetUser = admin_find_user_by_identifier($pdo, $identifier);

            if ($action === 'lookup') {
                if ($targetUser === null) {
                    admin_record_failed_attempt($pdo, 'forgot');
                    $error = 'No admin account matched that username or email.';
                } else {
                    $step = 2;
                }
            } elseif ($action === 'verify') {
                if ($targetUser === null) {
                    admin_record_failed_attempt($pdo, 'forgot');
                    $error = 'Admin account not found. Please start again.';
                } else {
                    $step = 2;
                    $a1 = (string) ($_POST['sec_a1'] ?? '');
                    $a2 = (string) ($_POST['sec_a2'] ?? '');
                    $a3 = (string) ($_POST['sec_a3'] ?? '');
                    $newPass = (string) ($_POST['new_password'] ?? '');
                    $confirmPass = (string) ($_POST['confirm_password'] ?? '');

                    $ok1 = admin_verify_answer($a1, (string) $targetUser['sec_a1_hash']);
                    $ok2 = admin_verify_answer($a2, (string) $targetUser['sec_a2_hash']);
                    $ok3 = admin_verify_answer($a3, (string) $targetUser['sec_a3_hash']);

                    if (!$ok1 || !$ok2 || !$ok3) {
                        admin_record_failed_attempt($pdo, 'forgot');
                        $error = 'One or more security answers did not match. Answers are not case-sensitive—check spelling and try again.';
                    } elseif (strlen($newPass) < 8) {
                        $error = 'New password must be at least 8 characters long.';
                    } elseif ($newPass !== $confirmPass) {
                        $error = 'New password and confirmation do not match.';
                    } else {
                        $stmt = $pdo->prepare('UPDATE admin_users SET password_hash = :ph, updated_at = :up WHERE id = :id');
                        $stmt->execute([
                            ':ph' => password_hash($newPass, PASSWORD_DEFAULT),
                            ':up' => db_now(),
                            ':id' => (int) $targetUser['id'],
                        ]);
                        admin_clear_attempts($pdo, 'forgot');
                        admin_clear_attempts($pdo, 'login');
                        admin_flash('success', 'Password reset successfully! You can now sign in with your new password.');
                        admin_redirect('/admin/login');
                    }
                }
            }
        }
    }

    admin_render_auth('forgot', [
        'error' => $error,
        'step' => $step,
        'identifier' => $identifier,
        'targetUser' => $targetUser,
    ]);
}

if ($adminSub === 'logout') {
    if ($method === 'POST' && admin_verify_csrf()) {
        admin_logout();
        admin_start_session();
        admin_flash('success', 'You have been signed out.');
    }
    admin_redirect('/admin/login');
}

$adminUser = admin_require_auth();
$pdo = db_connect();
if ($pdo === null) {
    http_response_code(500);
    echo 'Database unavailable.';
    exit;
}

if ($method === 'POST' && !admin_verify_csrf()) {
    admin_flash('error', 'Security token expired. Please retry your action.');
    admin_redirect('/admin' . ($adminSub !== '' ? '/' . $adminSub : ''));
}

if ($adminSub === '' || $adminSub === 'dashboard') {
    $stats = [
        'projects' => (int) $pdo->query('SELECT COUNT(*) FROM projects WHERE published = 1')->fetchColumn(),
        'projects_total' => (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
        'packages' => (int) $pdo->query('SELECT COUNT(*) FROM packages WHERE active = 1')->fetchColumn(),
        'team' => (int) $pdo->query('SELECT COUNT(*) FROM team_members WHERE published = 1')->fetchColumn(),
        'jobs' => (int) $pdo->query('SELECT COUNT(*) FROM careers_jobs WHERE active = 1')->fetchColumn(),
        'testimonials' => (int) $pdo->query('SELECT COUNT(*) FROM testimonials WHERE publication_approved = 1')->fetchColumn(),
        'faqs' => (int) $pdo->query('SELECT COUNT(*) FROM faqs WHERE active = 1')->fetchColumn(),
    ];
    cms_ensure_uploads_protection();
    $health = [
        'driver' => strtoupper(db_driver()),
        'uploads_writable' => is_dir(cms_uploads_root()) && is_writable(cms_uploads_root()),
        'gd_webp' => function_exists('imagewebp'),
    ];
    admin_render_page('dashboard', 'Dashboard', [
        'adminUser' => $adminUser,
        'stats' => $stats,
        'health' => $health,
    ]);
}

if ($adminSub === 'projects') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = admin_post_str('title', 180);
            if ($title === '') {
                admin_flash('error', 'Project title is required.');
                admin_redirect('/admin/projects');
            }
            $category = admin_post_str('category', 80) ?: 'Residential';
            $projectType = admin_post_str('project_type', 120) ?: 'Hybrid Solar';
            $location = admin_post_str('location', 140);
            $capacity = admin_post_str('capacity', 80);
            $completionDate = admin_post_str('completion_date', 60);
            $description = admin_post_str('description', 3000);
            $imageAlt = admin_post_str('image_alt', 255) ?: $title;
            $layout = in_array(admin_post_str('layout', 30), ['wide', 'panoramic', 'case-study'], true) ? admin_post_str('layout', 30) : 'wide';
            $featured = !empty($_POST['featured']) ? 1 : 0;
            $published = !empty($_POST['published']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $existing = null;
            if ($id > 0) {
                $st = $pdo->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
                $st->execute([':id' => $id]);
                $existing = $st->fetch() ?: null;
            }

            $imagePath = $existing ? (string) $existing['image_path'] : '';
            if (isset($_FILES['image_file'])) {
                $up = cms_handle_image_upload($_FILES['image_file'], 'projects', 1600);
                if (!empty($up['ok'])) {
                    if ($imagePath !== '') {
                        cms_delete_uploaded_image($imagePath);
                    }
                    $imagePath = (string) $up['path'];
                } elseif (empty($up['skipped'])) {
                    admin_flash('error', (string) ($up['error'] ?? 'Photo upload failed.'));
                    admin_redirect('/admin/projects' . ($id > 0 ? '?edit=' . $id : ''));
                }
            }

            $gallery = [];
            if ($existing && !empty($existing['gallery_json'])) {
                $decoded = json_decode((string) $existing['gallery_json'], true);
                if (is_array($decoded)) {
                    $gallery = $decoded;
                }
            }
            $removeList = isset($_POST['remove_gallery']) && is_array($_POST['remove_gallery']) ? $_POST['remove_gallery'] : [];
            if (!empty($removeList)) {
                $allowedRemovals = array_values(array_intersect($gallery, array_map('strval', $removeList)));
                foreach ($allowedRemovals as $remPath) {
                    cms_delete_uploaded_image($remPath);
                }
                $gallery = array_values(array_diff($gallery, $allowedRemovals));
            }
            if (isset($_FILES['gallery_files'])) {
                $newGallery = cms_handle_multi_image_upload($_FILES['gallery_files'], 'projects', 8);
                $gallery = array_merge($gallery, $newGallery);
            }
            $galleryJson = !empty($gallery) ? json_encode(array_values($gallery), JSON_UNESCAPED_SLASHES) : null;
            $now = db_now();

            if ($existing) {
                $stmt = $pdo->prepare(
                    'UPDATE projects SET title=:t, category=:cat, project_type=:pt, location=:loc, capacity=:cap, completion_date=:cd, description=:d, image_path=:ip, image_alt=:ia, gallery_json=:gj, layout=:ly, featured=:fe, published=:pub, sort_order=:so, updated_at=:up WHERE id=:id'
                );
                $stmt->execute([
                    ':t' => $title, ':cat' => $category, ':pt' => $projectType, ':loc' => $location, ':cap' => $capacity,
                    ':cd' => $completionDate, ':d' => $description, ':ip' => $imagePath, ':ia' => $imageAlt, ':gj' => $galleryJson,
                    ':ly' => $layout, ':fe' => $featured, ':pub' => $published, ':so' => $sortOrder, ':up' => $now, ':id' => $id,
                ]);
                admin_flash('success', 'Project updated: ' . $title);
            } else {
                $slug = cms_slugify($title, 'project') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
                $stmt = $pdo->prepare(
                    'INSERT INTO projects (slug, title, category, project_type, location, capacity, completion_date, description, image_path, image_alt, gallery_json, layout, featured, published, sort_order, created_at, updated_at)
                     VALUES (:sl, :t, :cat, :pt, :loc, :cap, :cd, :d, :ip, :ia, :gj, :ly, :fe, :pub, :so, :cr, :up)'
                );
                $stmt->execute([
                    ':sl' => $slug, ':t' => $title, ':cat' => $category, ':pt' => $projectType, ':loc' => $location, ':cap' => $capacity,
                    ':cd' => $completionDate, ':d' => $description, ':ip' => $imagePath, ':ia' => $imageAlt, ':gj' => $galleryJson,
                    ':ly' => $layout, ':fe' => $featured, ':pub' => $published, ':so' => $sortOrder, ':cr' => $now, ':up' => $now,
                ]);
                admin_flash('success', 'New completed project published: ' . $title);
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT image_path, gallery_json FROM projects WHERE id = :id LIMIT 1');
            $st->execute([':id' => $id]);
            $row = $st->fetch();
            if ($row) {
                cms_delete_uploaded_image((string) ($row['image_path'] ?? ''));
                if (!empty($row['gallery_json'])) {
                    foreach ((array) json_decode((string) $row['gallery_json'], true) as $gp) {
                        cms_delete_uploaded_image((string) $gp);
                    }
                }
                $pdo->prepare('DELETE FROM projects WHERE id = :id')->execute([':id' => $id]);
                admin_flash('success', 'Project deleted.');
            }
        }
        admin_redirect('/admin/projects');
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    $editItem = null;
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM projects WHERE id = :id LIMIT 1');
        $st->execute([':id' => $editId]);
        $editItem = $st->fetch() ?: null;
    }
    $projects = $pdo->query('SELECT * FROM projects ORDER BY sort_order ASC, id DESC')->fetchAll();
    admin_render_page('projects', 'Completed Projects & Photo Gallery', [
        'adminUser' => $adminUser,
        'projects' => $projects,
        'editItem' => $editItem,
    ]);
}

if ($adminSub === 'packages') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'save_options') {
            $settings = cms_get_settings();
            $features = is_array($settings['features'] ?? null) ? $settings['features'] : [];
            $features['show_pricing'] = !empty($_POST['show_pricing']);
            cms_save_setting($pdo, 'features', $features);
            $disclaimer = admin_post_str('disclaimer', 1200);
            if ($disclaimer !== '') {
                cms_save_setting($pdo, 'packages_disclaimer', $disclaimer);
            }
            admin_flash('success', 'Package pricing display and disclaimer settings saved.');
        } elseif ($action === 'save_package') {
            $id = (int) ($_POST['id'] ?? 0);
            $group = in_array(admin_post_str('group_key', 30), ['hybrid', 'grid_tie', 'custom_epc'], true) ? admin_post_str('group_key', 30) : 'hybrid';
            $name = admin_post_str('name', 160);
            if ($name === '') {
                admin_flash('error', 'Package name is required.');
                admin_redirect('/admin/packages');
            }
            $idealBill = admin_post_str('ideal_bill', 120);
            $priceDisplay = admin_post_str('price_display', 120);
            $promoLabel = admin_post_str('promo_label', 80);
            $powers = admin_post_str('powers', 800);
            $panelsSpec = admin_post_str('panels_spec', 160);
            $inverterSpec = admin_post_str('inverter_spec', 160);
            $batterySpec = admin_post_str('battery_spec', 160);
            $capacityRange = admin_post_str('capacity_range', 120);
            $description = admin_post_str('description', 1000);
            $detail = admin_post_str('detail', 1200);
            $ctaLabel = admin_post_str('cta_label', 120) ?: 'Get a Free Custom Quote';
            $popular = !empty($_POST['popular']) ? 1 : 0;
            $active = !empty($_POST['active']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $existing = null;
            if ($id > 0) {
                $st = $pdo->prepare('SELECT * FROM packages WHERE id = :id LIMIT 1');
                $st->execute([':id' => $id]);
                $existing = $st->fetch() ?: null;
            }
            $imagePath = $existing ? (string) $existing['image_path'] : '';
            if (isset($_FILES['image_file'])) {
                $up = cms_handle_image_upload($_FILES['image_file'], 'packages', 1280);
                if (!empty($up['ok'])) {
                    if ($imagePath !== '') {
                        cms_delete_uploaded_image($imagePath);
                    }
                    $imagePath = (string) $up['path'];
                } elseif (empty($up['skipped'])) {
                    admin_flash('error', (string) ($up['error'] ?? 'Image upload failed.'));
                    admin_redirect('/admin/packages');
                }
            }
            $now = db_now();

            if ($existing) {
                $stmt = $pdo->prepare(
                    'UPDATE packages SET group_key=:gk, name=:nm, ideal_bill=:ib, price_display=:pr, promo_label=:pl, powers=:pw, panels_spec=:ps, inverter_spec=:is, battery_spec=:bs, capacity_range=:cr, description=:ds, detail=:dt, image_path=:ip, cta_label=:cta, popular=:pop, active=:act, sort_order=:so, updated_at=:up WHERE id=:id'
                );
                $stmt->execute([
                    ':gk' => $group, ':nm' => $name, ':ib' => $idealBill, ':pr' => $priceDisplay, ':pl' => $promoLabel,
                    ':pw' => $powers, ':ps' => $panelsSpec, ':is' => $inverterSpec, ':bs' => $batterySpec,
                    ':cr' => $capacityRange, ':ds' => $description, ':dt' => $detail, ':ip' => $imagePath,
                    ':cta' => $ctaLabel, ':pop' => $popular, ':act' => $active, ':so' => $sortOrder, ':up' => $now, ':id' => $id,
                ]);
                admin_flash('success', 'Package updated: ' . $name);
            } else {
                $slug = cms_slugify($group . '-' . $name, 'pkg') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $stmt = $pdo->prepare(
                    'INSERT INTO packages (group_key, slug, name, ideal_bill, price_display, promo_label, powers, panels_spec, inverter_spec, battery_spec, capacity_range, description, detail, image_key, image_path, image_alt, cta_label, popular, active, sort_order, updated_at)
                     VALUES (:gk, :sl, :nm, :ib, :pr, :pl, :pw, :ps, :is, :bs, :cr, :ds, :dt, :ik, :ip, :ia, :cta, :pop, :act, :so, :up)'
                );
                $stmt->execute([
                    ':gk' => $group, ':sl' => $slug, ':nm' => $name, ':ib' => $idealBill, ':pr' => $priceDisplay, ':pl' => $promoLabel,
                    ':pw' => $powers, ':ps' => $panelsSpec, ':is' => $inverterSpec, ':bs' => $batterySpec,
                    ':cr' => $capacityRange, ':ds' => $description, ':dt' => $detail, ':ik' => 'commercial-solar', ':ip' => $imagePath,
                    ':ia' => $name, ':cta' => $ctaLabel, ':pop' => $popular, ':act' => $active, ':so' => $sortOrder, ':up' => $now,
                ]);
                admin_flash('success', 'Package added: ' . $name);
            }
        } elseif ($action === 'delete_package') {
            $id = (int) ($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT image_path FROM packages WHERE id = :id LIMIT 1');
            $st->execute([':id' => $id]);
            $row = $st->fetch();
            if ($row) {
                cms_delete_uploaded_image((string) ($row['image_path'] ?? ''));
                $pdo->prepare('DELETE FROM packages WHERE id = :id')->execute([':id' => $id]);
                admin_flash('success', 'Package deleted.');
            }
        } elseif ($action === 'save_inclusion') {
            $id = (int) ($_POST['id'] ?? 0);
            $icon = admin_post_str('icon', 40) ?: 'check-circle';
            $title = admin_post_str('title', 180);
            $desc = admin_post_str('description', 800);
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            if ($title !== '') {
                if ($id > 0) {
                    $pdo->prepare('UPDATE package_inclusions SET icon=:ic, title=:ti, description=:ds, sort_order=:so, updated_at=:up WHERE id=:id')
                        ->execute([':ic' => $icon, ':ti' => $title, ':ds' => $desc, ':so' => $sortOrder, ':up' => db_now(), ':id' => $id]);
                    admin_flash('success', 'Inclusion updated.');
                } else {
                    $pdo->prepare('INSERT INTO package_inclusions (icon, title, description, sort_order, updated_at) VALUES (:ic, :ti, :ds, :so, :up)')
                        ->execute([':ic' => $icon, ':ti' => $title, ':ds' => $desc, ':so' => $sortOrder, ':up' => db_now()]);
                    admin_flash('success', 'Inclusion added.');
                }
            }
        } elseif ($action === 'delete_inclusion') {
            $pdo->prepare('DELETE FROM package_inclusions WHERE id = :id')->execute([':id' => (int) ($_POST['id'] ?? 0)]);
            admin_flash('success', 'Inclusion deleted.');
        }
        admin_redirect('/admin/packages');
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    $editPkg = null;
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM packages WHERE id = :id LIMIT 1');
        $st->execute([':id' => $editId]);
        $editPkg = $st->fetch() ?: null;
    }
    $packages = $pdo->query('SELECT * FROM packages ORDER BY group_key ASC, sort_order ASC, id ASC')->fetchAll();
    $inclusions = $pdo->query('SELECT * FROM package_inclusions ORDER BY sort_order ASC, id ASC')->fetchAll();
    $pkgContent = load_content('packages');
    admin_render_page('packages', 'Solar Packages & Pricing', [
        'adminUser' => $adminUser,
        'packages' => $packages,
        'inclusions' => $inclusions,
        'editPkg' => $editPkg,
        'showPricing' => !empty(site_config('features.show_pricing', false)),
        'disclaimer' => (string) ($pkgContent['disclaimer'] ?? ''),
    ]);
}

if ($adminSub === 'team') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $fullName = admin_post_str('full_name', 140);
            $roleTitle = admin_post_str('role_title', 160);
            if ($fullName === '' || $roleTitle === '') {
                admin_flash('error', 'Name and Role/Title are required.');
                admin_redirect('/admin/team');
            }
            $badge = admin_post_str('credential_badge', 100);
            $group = in_array(admin_post_str('team_group', 40), ['engineers', 'installers', 'leadership'], true) ? admin_post_str('team_group', 40) : 'engineers';
            $bio = admin_post_str('bio', 1000);
            $published = !empty($_POST['published']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            $existing = null;
            if ($id > 0) {
                $st = $pdo->prepare('SELECT * FROM team_members WHERE id = :id LIMIT 1');
                $st->execute([':id' => $id]);
                $existing = $st->fetch() ?: null;
            }
            $photoPath = $existing ? (string) $existing['photo_path'] : '';
            if (isset($_FILES['photo_file'])) {
                $up = cms_handle_image_upload($_FILES['photo_file'], 'team', 1000);
                if (!empty($up['ok'])) {
                    if ($photoPath !== '') {
                        cms_delete_uploaded_image($photoPath);
                    }
                    $photoPath = (string) $up['path'];
                } elseif (empty($up['skipped'])) {
                    admin_flash('error', (string) ($up['error'] ?? 'Photo upload failed.'));
                    admin_redirect('/admin/team' . ($id > 0 ? '?edit=' . $id : ''));
                }
            }
            $now = db_now();

            if ($existing) {
                $pdo->prepare('UPDATE team_members SET full_name=:fn, role_title=:rt, credential_badge=:cb, team_group=:tg, bio=:bio, photo_path=:pp, published=:pub, sort_order=:so, updated_at=:up WHERE id=:id')
                    ->execute([':fn' => $fullName, ':rt' => $roleTitle, ':cb' => $badge, ':tg' => $group, ':bio' => $bio, ':pp' => $photoPath, ':pub' => $published, ':so' => $sortOrder, ':up' => $now, ':id' => $id]);
                admin_flash('success', 'Team profile updated: ' . $fullName);
            } else {
                $pdo->prepare('INSERT INTO team_members (full_name, role_title, credential_badge, team_group, bio, photo_path, published, sort_order, created_at, updated_at) VALUES (:fn, :rt, :cb, :tg, :bio, :pp, :pub, :so, :cr, :up)')
                    ->execute([':fn' => $fullName, ':rt' => $roleTitle, ':cb' => $badge, ':tg' => $group, ':bio' => $bio, ':pp' => $photoPath, ':pub' => $published, ':so' => $sortOrder, ':cr' => $now, ':up' => $now]);
                admin_flash('success', 'Team member added: ' . $fullName);
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT photo_path FROM team_members WHERE id = :id LIMIT 1');
            $st->execute([':id' => $id]);
            $row = $st->fetch();
            if ($row) {
                cms_delete_uploaded_image((string) ($row['photo_path'] ?? ''));
                $pdo->prepare('DELETE FROM team_members WHERE id = :id')->execute([':id' => $id]);
                admin_flash('success', 'Team member removed.');
            }
        }
        admin_redirect('/admin/team');
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    $editItem = null;
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM team_members WHERE id = :id LIMIT 1');
        $st->execute([':id' => $editId]);
        $editItem = $st->fetch() ?: null;
    }
    $members = $pdo->query('SELECT * FROM team_members ORDER BY sort_order ASC, id ASC')->fetchAll();
    admin_render_page('team', 'Engineers & Installers Team', [
        'adminUser' => $adminUser,
        'members' => $members,
        'editItem' => $editItem,
    ]);
}

if ($adminSub === 'careers') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'save_settings') {
            $appEmail = admin_post_str('application_email', 160);
            if ($appEmail !== '' && filter_var($appEmail, FILTER_VALIDATE_EMAIL) === false) {
                admin_flash('error', 'Please enter a valid HR/Careers email address (or leave blank to use default inquiry email).');
                admin_redirect('/admin/careers');
            }
            $applyLink = admin_post_str('apply_link', 300);
            if ($applyLink !== '' && !str_starts_with($applyLink, 'https://')) {
                admin_flash('error', 'External Apply Link must start with https://');
                admin_redirect('/admin/careers');
            }
            cms_save_setting($pdo, 'careers', [
                'enabled' => !empty($_POST['hiring_enabled']),
                'application_email' => $appEmail,
                'apply_link' => $applyLink,
                'headline' => admin_post_str('headline', 180) ?: 'Build Clean Energy Careers in Bicol.',
                'intro' => admin_post_str('intro', 600),
            ]);
            admin_flash('success', 'Hiring & Careers settings updated.');
        } elseif ($action === 'save_job') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = admin_post_str('title', 160);
            if ($title === '') {
                admin_flash('error', 'Job title is required.');
                admin_redirect('/admin/careers');
            }
            $dept = admin_post_str('department', 100) ?: 'Engineering & Installation';
            $loc = admin_post_str('location', 140) ?: 'Naga City & Camarines Sur';
            $empType = admin_post_str('employment_type', 60) ?: 'Full-Time';
            $salary = admin_post_str('salary_range', 120);
            $summary = admin_post_str('summary', 1500);
            $quals = admin_post_str('qualifications', 2500);
            $resp = admin_post_str('responsibilities', 2500);
            $active = !empty($_POST['active']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            $now = db_now();

            if ($id > 0) {
                $pdo->prepare('UPDATE careers_jobs SET title=:t, department=:dp, location=:loc, employment_type=:et, salary_range=:sr, summary=:sm, qualifications=:ql, responsibilities=:rs, active=:ac, sort_order=:so, updated_at=:up WHERE id=:id')
                    ->execute([':t' => $title, ':dp' => $dept, ':loc' => $loc, ':et' => $empType, ':sr' => $salary, ':sm' => $summary, ':ql' => $quals, ':rs' => $resp, ':ac' => $active, ':so' => $sortOrder, ':up' => $now, ':id' => $id]);
                admin_flash('success', 'Job opening updated: ' . $title);
            } else {
                $slug = cms_slugify($title, 'job') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $pdo->prepare('INSERT INTO careers_jobs (slug, title, department, location, employment_type, salary_range, summary, qualifications, responsibilities, active, sort_order, created_at, updated_at) VALUES (:sl, :t, :dp, :loc, :et, :sr, :sm, :ql, :rs, :ac, :so, :cr, :up)')
                    ->execute([':sl' => $slug, ':t' => $title, ':dp' => $dept, ':loc' => $loc, ':et' => $empType, ':sr' => $salary, ':sm' => $summary, ':ql' => $quals, ':rs' => $resp, ':ac' => $active, ':so' => $sortOrder, ':cr' => $now, ':up' => $now]);
                admin_flash('success', 'Job opening posted: ' . $title);
            }
        } elseif ($action === 'delete_job') {
            $pdo->prepare('DELETE FROM careers_jobs WHERE id = :id')->execute([':id' => (int) ($_POST['id'] ?? 0)]);
            admin_flash('success', 'Job opening deleted.');
        }
        admin_redirect('/admin/careers');
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    $editJob = null;
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM careers_jobs WHERE id = :id LIMIT 1');
        $st->execute([':id' => $editId]);
        $editJob = $st->fetch() ?: null;
    }
    $jobs = $pdo->query('SELECT * FROM careers_jobs ORDER BY sort_order ASC, id DESC')->fetchAll();
    $careersData = load_content('careers');
    admin_render_page('careers', 'Hiring & Careers', [
        'adminUser' => $adminUser,
        'jobs' => $jobs,
        'editJob' => $editJob,
        'careersData' => $careersData,
    ]);
}

if ($adminSub === 'testimonials') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $reviewText = admin_post_str('review_text', 2000);
            if ($reviewText === '') {
                admin_flash('error', 'Testimonial text is required.');
                admin_redirect('/admin/testimonials');
            }
            $reviewerName = admin_post_str('reviewer_name', 140);
            $attributionLabel = admin_post_str('attribution_label', 140) ?: 'Solar Installation Client';
            $avatarIcon = in_array(admin_post_str('avatar_icon', 40), ['home', 'sun', 'zap', 'shield-check', 'clipboard-check', 'award'], true) ? admin_post_str('avatar_icon', 40) : 'home';
            $category = in_array(admin_post_str('category', 40), ['engineering', 'pricing', 'support', 'satisfaction'], true) ? admin_post_str('category', 40) : 'satisfaction';
            $highlightBadge = admin_post_str('highlight_badge', 80);
            $isPreInstall = !empty($_POST['is_pre_installation']) ? 1 : 0;
            $theme = admin_post_str('theme', 100) ?: 'Customer Satisfaction';
            $systemType = admin_post_str('system_type', 100);
            $ratingChoice = admin_post_str('rating_choice', 20);
            [$rating, $ratingMax, $ratingLabel] = match ($ratingChoice) {
                '5-of-5' => [5, 5, '5 out of 5 stars'],
                '4-of-5' => [4, 5, '4 out of 5 stars'],
                '10-of-10' => [10, 10, '10/10 rating'],
                default => [null, null, null],
            };
            $approved = !empty($_POST['publication_approved']) ? 1 : 0;
            $featured = !empty($_POST['featured']) ? 1 : 0;
            $aboutFeatured = !empty($_POST['about_featured']) ? 1 : 0;
            $featuredOrder = (int) ($_POST['featured_order'] ?? 100);

            $existing = null;
            if ($id > 0) {
                $st = $pdo->prepare('SELECT * FROM testimonials WHERE id = :id LIMIT 1');
                $st->execute([':id' => $id]);
                $existing = $st->fetch() ?: null;
            }
            $photoPath = $existing ? ($existing['photo_path'] ?? null) : null;
            if (!empty($_POST['remove_photo']) && $photoPath) {
                cms_delete_uploaded_image((string) $photoPath);
                $photoPath = null;
            }
            if (isset($_FILES['photo_file'])) {
                $up = cms_handle_image_upload($_FILES['photo_file'], 'testimonials', 600);
                if (!empty($up['ok'])) {
                    if ($photoPath) {
                        cms_delete_uploaded_image((string) $photoPath);
                    }
                    $photoPath = (string) $up['path'];
                } elseif (empty($up['skipped'])) {
                    admin_flash('error', (string) ($up['error'] ?? 'Photo upload failed.'));
                    admin_redirect('/admin/testimonials' . ($id > 0 ? '?edit=' . $id : ''));
                }
            }
            $now = db_now();

            if ($existing) {
                $pdo->prepare(
                    'UPDATE testimonials SET reviewer_name=:rn, attribution_label=:al, avatar_icon=:ai, category=:cat, highlight_badge=:hb, is_pre_installation=:pre, theme=:th, review_text=:rt, system_type=:st, rating=:rg, rating_max=:rm, rating_label=:rl, photo_path=:pp, publication_approved=:pa, featured=:fe, about_featured=:af, featured_order=:fo, updated_at=:up WHERE id=:id'
                )->execute([
                    ':rn' => $reviewerName !== '' ? $reviewerName : null, ':al' => $attributionLabel, ':ai' => $avatarIcon,
                    ':cat' => $category, ':hb' => $highlightBadge !== '' ? $highlightBadge : null, ':pre' => $isPreInstall,
                    ':th' => $theme, ':rt' => $reviewText, ':st' => $systemType !== '' ? $systemType : null,
                    ':rg' => $rating, ':rm' => $ratingMax, ':rl' => $ratingLabel, ':pp' => $photoPath,
                    ':pa' => $approved, ':fe' => $featured, ':af' => $aboutFeatured, ':fo' => $featuredOrder,
                    ':up' => $now, ':id' => $id,
                ]);
                admin_flash('success', 'Testimonial updated.');
            } else {
                $pdo->prepare(
                    'INSERT INTO testimonials (reviewer_name, attribution_label, avatar_icon, category, highlight_badge, is_pre_installation, theme, review_text, original_source_text, system_type, rating, rating_max, rating_label, photo_path, publication_approved, featured, about_featured, featured_order, updated_at)
                     VALUES (:rn, :al, :ai, :cat, :hb, :pre, :th, :rt, :os, :st, :rg, :rm, :rl, :pp, :pa, :fe, :af, :fo, :up)'
                )->execute([
                    ':rn' => $reviewerName !== '' ? $reviewerName : null, ':al' => $attributionLabel, ':ai' => $avatarIcon,
                    ':cat' => $category, ':hb' => $highlightBadge !== '' ? $highlightBadge : null, ':pre' => $isPreInstall,
                    ':th' => $theme, ':rt' => $reviewText, ':os' => $reviewText, ':st' => $systemType !== '' ? $systemType : null,
                    ':rg' => $rating, ':rm' => $ratingMax, ':rl' => $ratingLabel, ':pp' => $photoPath,
                    ':pa' => $approved, ':fe' => $featured, ':af' => $aboutFeatured, ':fo' => $featuredOrder, ':up' => $now,
                ]);
                admin_flash('success', 'New testimonial added.');
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $st = $pdo->prepare('SELECT photo_path FROM testimonials WHERE id = :id LIMIT 1');
            $st->execute([':id' => $id]);
            $row = $st->fetch();
            if ($row) {
                cms_delete_uploaded_image((string) ($row['photo_path'] ?? ''));
                $pdo->prepare('DELETE FROM testimonials WHERE id = :id')->execute([':id' => $id]);
                admin_flash('success', 'Testimonial deleted.');
            }
        }
        admin_redirect('/admin/testimonials');
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    $editItem = null;
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM testimonials WHERE id = :id LIMIT 1');
        $st->execute([':id' => $editId]);
        $editItem = $st->fetch() ?: null;
    }
    $testimonials = $pdo->query('SELECT * FROM testimonials ORDER BY featured DESC, featured_order ASC, id ASC')->fetchAll();
    admin_render_page('testimonials', 'Customer Testimonials', [
        'adminUser' => $adminUser,
        'testimonials' => $testimonials,
        'editItem' => $editItem,
    ]);
}

if ($adminSub === 'faqs') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'save') {
            $id = (int) ($_POST['id'] ?? 0);
            $scope = in_array(admin_post_str('scope', 20), ['home', 'packages'], true) ? admin_post_str('scope', 20) : 'home';
            $question = admin_post_str('question', 255);
            $answer = admin_post_str('answer', 3000);
            $active = !empty($_POST['active']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);
            if ($question === '' || $answer === '') {
                admin_flash('error', 'Question and Answer are required.');
                admin_redirect('/admin/faqs');
            }
            $now = db_now();
            if ($id > 0) {
                $pdo->prepare('UPDATE faqs SET scope=:sc, question=:q, answer=:a, active=:ac, sort_order=:so, updated_at=:up WHERE id=:id')
                    ->execute([':sc' => $scope, ':q' => $question, ':a' => $answer, ':ac' => $active, ':so' => $sortOrder, ':up' => $now, ':id' => $id]);
                admin_flash('success', 'FAQ updated.');
            } else {
                $slug = cms_slugify($question, 'faq') . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $pdo->prepare('INSERT INTO faqs (scope, slug, question, answer, active, sort_order, updated_at) VALUES (:sc, :sl, :q, :a, :ac, :so, :up)')
                    ->execute([':sc' => $scope, ':sl' => $slug, ':q' => $question, ':a' => $answer, ':ac' => $active, ':so' => $sortOrder, ':up' => $now]);
                admin_flash('success', 'FAQ added.');
            }
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM faqs WHERE id = :id')->execute([':id' => (int) ($_POST['id'] ?? 0)]);
            admin_flash('success', 'FAQ deleted.');
        }
        admin_redirect('/admin/faqs');
    }

    $editId = (int) ($_GET['edit'] ?? 0);
    $editFaq = null;
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM faqs WHERE id = :id LIMIT 1');
        $st->execute([':id' => $editId]);
        $editFaq = $st->fetch() ?: null;
    }
    $faqs = $pdo->query('SELECT * FROM faqs ORDER BY scope ASC, sort_order ASC, id ASC')->fetchAll();
    admin_render_page('faqs', 'FAQs Manager', [
        'adminUser' => $adminUser,
        'faqs' => $faqs,
        'editFaq' => $editFaq,
    ]);
}

if ($adminSub === 'settings') {
    if ($method === 'POST') {
        $postAction = admin_post_str('action', 40);
        if ($postAction === 'test_smtp') {
            $mailCfg = jasolar_mail_config();
            $toEmail = trim((string) ($mailCfg['inquiry_email'] ?? ''));
            if (!jasolar_is_mailer_configured($mailCfg)) {
                admin_flash('error', 'SMTP credentials are incomplete. Save your SMTP Host, Username, App Password, and Recipient Email first.');
                admin_redirect('/admin/settings');
            }
            $compiled = jasolar_build_inquiry_email('contact', [
                'Full Name' => 'JASOLAR Admin Test',
                'Email Address' => $mailCfg['smtp_username'],
                'Contact Number' => '09278888881',
                'Subject' => 'PHPMailer SMTP Verification Test',
                'Message' => 'This is an automated verification email from JASOLAR Admin Settings confirming PHPMailer SMTP delivery is working.',
            ], [
                'subject' => 'JASOLAR SMTP Test Email',
                'source_page' => '/admin/settings',
                'submitted_at' => gmdate('Y-m-d H:i:s') . ' UTC',
            ]);
            $res = jasolar_send_smtp_email([
                'config' => $mailCfg,
                'to_email' => $toEmail,
                'cc_emails' => '',
                'reply_to_email' => $mailCfg['smtp_username'],
                'reply_to_name' => 'JASOLAR Admin',
                'subject' => $compiled['subject'],
                'html' => $compiled['html'],
                'text' => $compiled['text'],
            ]);
            if (!empty($res['ok'])) {
                admin_flash('success', 'Test email sent successfully to ' . $toEmail . '!');
            } else {
                admin_flash('error', 'SMTP test failed: ' . (string) ($res['error'] ?? 'Unknown error'));
            }
            admin_redirect('/admin/settings');
        }

        $contactEmail = admin_post_str('contact_email', 160);
        $mailInquiryEmail = admin_post_str('mail_inquiry_email', 160);
        if (filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false || filter_var($mailInquiryEmail, FILTER_VALIDATE_EMAIL) === false) {
            admin_flash('error', 'Both Public Contact Email and Admin Recipient Email must be valid email addresses.');
            admin_redirect('/admin/settings');
        }

        $smtpHost = admin_post_str('smtp_host', 160);
        $smtpPort = (int) ($_POST['smtp_port'] ?? 587);
        $smtpEnc = admin_post_str('smtp_encryption', 10);
        $smtpUser = admin_post_str('smtp_username', 160);
        $smtpPassInput = preg_replace('/\s+/', '', (string) ($_POST['smtp_password'] ?? '')) ?? '';
        $smtpFromName = admin_post_str('smtp_from_name', 120) ?: 'JASOLAR Website Inquiries';

        if ($smtpHost === '' || $smtpPort < 1 || $smtpPort > 65535) {
            admin_flash('error', 'Please enter a valid SMTP host and port (1–65535).');
            admin_redirect('/admin/settings');
        }
        if (!in_array($smtpEnc, ['tls', 'ssl'], true)) {
            $smtpEnc = 'tls';
        }
        if (filter_var($smtpUser, FILTER_VALIDATE_EMAIL) === false) {
            admin_flash('error', 'SMTP Sender Email must be a valid email address.');
            admin_redirect('/admin/settings');
        }

        $globeDisplay = admin_post_str('globe_display', 40) ?: '0927 888 8881';
        $smartDisplay = admin_post_str('smart_display', 40) ?: '0918 777 7776';
        $landlineDisplay = admin_post_str('landline_display', 40) ?: '(054) 884 9421';
        $operatingHours = admin_post_str('operating_hours', 160);
        $mapEmbed = admin_post_str('map_embed_url', 500);
        if ($mapEmbed !== '') {
            $validatedMap = jasolar_allowed_map_embed_url($mapEmbed);
            if ($validatedMap === null) {
                admin_flash('error', 'Map Embed URL must be a valid https:// Google Maps embed link (e.g. https://www.google.com/maps/embed?...).');
                admin_redirect('/admin/settings');
            }
            $mapEmbed = $validatedMap;
        }
        $googleMapsUrl = admin_post_str('google_maps_url', 500);
        if ($googleMapsUrl !== '' && (!str_starts_with($googleMapsUrl, 'https://') || filter_var($googleMapsUrl, FILTER_VALIDATE_URL) === false)) {
            admin_flash('error', 'Google Maps / Business Profile URL must be a valid https:// URL.');
            admin_redirect('/admin/settings');
        }

        $streets = isset($_POST['addr_street']) && is_array($_POST['addr_street']) ? $_POST['addr_street'] : [];
        $localities = isset($_POST['addr_locality']) && is_array($_POST['addr_locality']) ? $_POST['addr_locality'] : [];
        $postals = isset($_POST['addr_postal']) && is_array($_POST['addr_postal']) ? $_POST['addr_postal'] : [];
        $addresses = [];
        for ($i = 0; $i < count($streets); $i++) {
            $st = trim((string) ($streets[$i] ?? ''));
            $loc = trim((string) ($localities[$i] ?? ''));
            $pos = trim((string) ($postals[$i] ?? ''));
            if ($st === '' && $loc === '') {
                continue;
            }
            $addresses[] = [
                'street' => $st,
                'locality' => $loc,
                'postal' => $pos,
                'full' => trim($st . ($st !== '' && $loc !== '' ? ', ' : '') . $loc . ($pos !== '' ? ' ' . $pos : '')),
            ];
        }

        cms_save_setting($pdo, 'contact', [
            'email' => $contactEmail,
            'globe_display' => $globeDisplay,
            'globe_href' => admin_format_tel_href($globeDisplay),
            'smart_display' => $smartDisplay,
            'smart_href' => admin_format_tel_href($smartDisplay),
            'landline_display' => $landlineDisplay,
            'landline_href' => admin_format_tel_href($landlineDisplay),
            'operating_hours' => $operatingHours !== '' ? $operatingHours : null,
            'map_embed_url' => $mapEmbed !== '' ? $mapEmbed : null,
            'google_maps_url' => $googleMapsUrl !== '' ? $googleMapsUrl : null,
            'addresses' => $addresses,
        ]);

        $ccRaw = admin_post_str('mail_cc_emails', 300);
        $ccValid = [];
        foreach (explode(',', $ccRaw) as $part) {
            $c = trim($part);
            if ($c !== '' && filter_var($c, FILTER_VALIDATE_EMAIL) !== false) {
                $ccValid[] = $c;
            }
        }
        $existingMailCfg = jasolar_mail_config();
        $effectivePassword = $smtpPassInput !== '' ? $smtpPassInput : (string) ($existingMailCfg['smtp_password'] ?? '');
        cms_save_setting($pdo, 'mail', [
            'inquiry_email' => $mailInquiryEmail,
            'cc_emails' => implode(',', $ccValid),
            'smtp_host' => $smtpHost,
            'smtp_port' => $smtpPort,
            'smtp_encryption' => $smtpEnc,
            'smtp_username' => $smtpUser,
            'smtp_password' => $effectivePassword,
            'from_email' => $smtpUser,
            'from_name' => $smtpFromName,
        ]);

        $social = [];
        foreach (['facebook', 'messenger', 'instagram', 'linkedin'] as $net) {
            $u = admin_post_str('social_' . $net, 300);
            $social[$net] = ($u !== '' && str_starts_with($u, 'https://')) ? $u : '';
        }
        cms_save_setting($pdo, 'social', $social);

        $promoHrefRaw = admin_post_str('promo_cta_href', 240);
        $promoHref = jasolar_safe_cta_href($promoHrefRaw, '/request-quote');
        cms_save_setting($pdo, 'promo_banner', [
            'enabled' => !empty($_POST['promo_enabled']),
            'text' => admin_post_str('promo_text', 240),
            'cta_label' => admin_post_str('promo_cta_label', 60),
            'cta_href' => $promoHref,
        ]);

        $gscRaw = admin_post_str('gsc_verification', 300);
        if ($gscRaw !== '' && preg_match('/content=["\']([^"\']+)["\']/i', $gscRaw, $gscMatch) === 1) {
            $gscRaw = trim($gscMatch[1]);
        }
        $gscToken = preg_replace('/[^a-zA-Z0-9._\-]/', '', $gscRaw) ?? '';
        cms_save_setting($pdo, 'seo', [
            'google_site_verification' => $gscToken,
        ]);

        admin_flash('success', 'Site settings, PHPMailer SMTP configuration, social links, and promo banner saved!');
        admin_redirect('/admin/settings');
    }

    admin_render_page('settings', 'Site Settings, PHPMailer SMTP & Promo Banner', [
        'adminUser' => $adminUser,
        'siteCfg' => site_config(),
    ]);
}

if ($adminSub === 'account') {
    if ($method === 'POST') {
        $action = admin_post_str('action', 40);
        if ($action === 'change_password') {
            $current = (string) ($_POST['current_password'] ?? '');
            $newPass = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            $newUsername = trim((string) preg_replace('/\s+/', ' ', admin_post_str('username', 80)));
            $newEmail = admin_post_str('email', 160);

            $st = $pdo->prepare('SELECT * FROM admin_users WHERE id = :id LIMIT 1');
            $st->execute([':id' => (int) $adminUser['id']]);
            $fullUser = $st->fetch();

            if (!$fullUser || !password_verify($current, (string) $fullUser['password_hash'])) {
                admin_flash('error', 'Current password is incorrect.');
            } elseif ($newUsername !== '' && preg_match('/^[a-zA-Z0-9 ._-]{3,80}$/', $newUsername) !== 1) {
                admin_flash('error', 'Username must be 3–80 characters (letters, numbers, spaces, dots, hyphens, underscores).');
            } elseif ($newEmail !== '' && filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
                admin_flash('error', 'Please enter a valid email address.');
            } elseif ($newPass !== '' && strlen($newPass) < 8) {
                admin_flash('error', 'New password must be at least 8 characters long.');
            } elseif ($newPass !== '' && $newPass !== $confirm) {
                admin_flash('error', 'New password and confirmation do not match.');
            } else {
                $finalUser = $newUsername !== '' ? $newUsername : (string) $fullUser['username'];
                $finalEmail = $newEmail !== '' ? $newEmail : (string) $fullUser['email'];
                $finalHash = $newPass !== '' ? password_hash($newPass, PASSWORD_DEFAULT) : (string) $fullUser['password_hash'];
                $pdo->prepare('UPDATE admin_users SET username=:u, email=:e, password_hash=:ph, updated_at=:up WHERE id=:id')
                    ->execute([':u' => $finalUser, ':e' => $finalEmail, ':ph' => $finalHash, ':up' => db_now(), ':id' => (int) $adminUser['id']]);
                $_SESSION['admin_username'] = $finalUser;
                if ($newPass !== '') {
                    // Security (SEC-02): Rotate session ID, CSRF token, and password signature so other sessions are invalidated.
                    session_regenerate_id(true);
                    $_SESSION['admin_pw_sig'] = admin_password_signature($finalHash);
                    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
                }
                admin_flash('success', $newPass !== '' ? 'Password and account details updated immediately!' : 'Account profile updated.');
            }
        } elseif ($action === 'update_security_questions') {
            $current = (string) ($_POST['current_password_sq'] ?? '');
            $q1 = admin_post_security_question(1);
            $a1 = (string) ($_POST['sec_a1'] ?? '');
            $q2 = admin_post_security_question(2);
            $a2 = (string) ($_POST['sec_a2'] ?? '');
            $q3 = admin_post_security_question(3);
            $a3 = (string) ($_POST['sec_a3'] ?? '');

            $st = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = :id LIMIT 1');
            $st->execute([':id' => (int) $adminUser['id']]);
            $hash = (string) $st->fetchColumn();

            if (!password_verify($current, $hash)) {
                admin_flash('error', 'Current password is required to update security questions.');
            } elseif ($q1 === '' || $q2 === '' || $q3 === '' || admin_normalize_answer($a1) === '' || admin_normalize_answer($a2) === '' || admin_normalize_answer($a3) === '') {
                admin_flash('error', 'Please fill in all 3 security questions and answers.');
            } elseif (count(array_unique([mb_strtolower($q1, 'UTF-8'), mb_strtolower($q2, 'UTF-8'), mb_strtolower($q3, 'UTF-8')])) < 3) {
                admin_flash('error', 'All 3 security questions must be unique.');
            } else {
                $pdo->prepare('UPDATE admin_users SET sec_q1=:q1, sec_a1_hash=:a1, sec_q2=:q2, sec_a2_hash=:a2, sec_q3=:q3, sec_a3_hash=:a3, updated_at=:up WHERE id=:id')
                    ->execute([
                        ':q1' => $q1, ':a1' => admin_hash_answer($a1),
                        ':q2' => $q2, ':a2' => admin_hash_answer($a2),
                        ':q3' => $q3, ':a3' => admin_hash_answer($a3),
                        ':up' => db_now(), ':id' => (int) $adminUser['id'],
                    ]);
                admin_flash('success', 'All 3 security questions and recovery answers updated!');
            }
        } elseif ($action === 'export_backup') {
            $dump = cms_export_backup($pdo);
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="jasolar-cms-backup-' . gmdate('Ymd-His') . '.json"');
            echo json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;
        } elseif ($action === 'import_backup') {
            $backupTmp = (string) ($_FILES['backup_file']['tmp_name'] ?? '');
            $backupSize = (int) ($_FILES['backup_file']['size'] ?? 0);
            if (
                !isset($_FILES['backup_file'])
                || (int) ($_FILES['backup_file']['error'] ?? 1) !== UPLOAD_ERR_OK
                || $backupTmp === ''
                || !is_uploaded_file($backupTmp)
            ) {
                admin_flash('error', 'Please select a valid .json backup file.');
            } elseif ($backupSize <= 0 || $backupSize > 5 * 1024 * 1024) {
                admin_flash('error', 'Backup file must be smaller than 5 MB.');
            } else {
                $raw = (string) file_get_contents($backupTmp);
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    admin_flash('error', 'Backup file is not valid JSON.');
                } else {
                    $res = cms_import_backup($pdo, $decoded);
                    admin_flash(!empty($res['ok']) ? 'success' : 'error', !empty($res['ok']) ? 'Backup restored successfully!' : (string) ($res['error'] ?? 'Restore failed.'));
                }
            }
        } elseif ($action === 'reset_defaults') {
            db_seed_defaults($pdo, true);
            admin_flash('success', 'Default packages, testimonials, and FAQs restored.');
        }
        admin_redirect('/admin/account');
    }

    admin_render_page('account', 'Account, Security Questions & Backup', [
        'adminUser' => $adminUser,
        'presets' => admin_security_question_presets(),
        'dbDriver' => strtoupper(db_driver()),
    ]);
}

admin_redirect('/admin');
