<?php
declare(strict_types=1);

function db_config_path(): string
{
    $override = $_SERVER['JASOLAR_DB_CONFIG'] ?? getenv('JASOLAR_DB_CONFIG');
    if (is_string($override) && trim($override) !== '') {
        return trim($override);
    }
    return APP_PATH . '/config/database.local.php';
}

function db_storage_dir(): string
{
    $override = $_SERVER['JASOLAR_STORAGE_DIR'] ?? getenv('JASOLAR_STORAGE_DIR');
    if (is_string($override) && trim($override) !== '') {
        return rtrim(trim($override), '/\\');
    }
    return APP_PATH . '/storage';
}

function db_ensure_storage_protection(): void
{
    $storageDir = db_storage_dir();
    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0755, true);
    }
    $htaccess = $storageDir . '/.htaccess';
    if (is_dir($storageDir) && !is_file($htaccess)) {
        $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
        @file_put_contents($htaccess, $rules);
    }
}

function db_is_configured(): bool
{
    return is_file(db_config_path());
}

function db_load_config(): ?array
{
    $path = db_config_path();
    if (!is_file($path)) {
        return null;
    }
    $cfg = require $path;
    return is_array($cfg) ? $cfg : null;
}

function db_save_config(array $config, bool $allowOverwrite = false): bool
{
    $path = db_config_path();
    // Security (SEC-01): Prevent unauthenticated /admin/setup from overwriting an existing DB config.
    if (!$allowOverwrite && is_file($path)) {
        return false;
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $export = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $export, LOCK_EX) === false) {
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    $GLOBALS['jasolar_pdo'] = null;
    $GLOBALS['jasolar_db_driver'] = null;
    return true;
}

function db_create_pdo(array $cfg): PDO
{
    $driver = (string) ($cfg['driver'] ?? 'mysql');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if ($driver === 'sqlite') {
        db_ensure_storage_protection();
        $sqliteFile = (string) ($cfg['sqlite_path'] ?? (db_storage_dir() . '/jasolar.sqlite'));
        $sqliteDir = dirname($sqliteFile);
        if (!is_dir($sqliteDir)) {
            @mkdir($sqliteDir, 0755, true);
        }
        $pdo = new PDO('sqlite:' . $sqliteFile, null, null, $options);
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA foreign_keys = ON;');
        return $pdo;
    }

    $host = trim((string) ($cfg['host'] ?? 'localhost'));
    $port = (int) ($cfg['port'] ?? 3306);
    $dbname = trim((string) ($cfg['database'] ?? ''));
    $username = (string) ($cfg['username'] ?? '');
    $password = (string) ($cfg['password'] ?? '');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port > 0 ? $port : 3306, $dbname);
    return new PDO($dsn, $username, $password, $options);
}

function db_connect(): ?PDO
{
    if (isset($GLOBALS['jasolar_pdo']) && $GLOBALS['jasolar_pdo'] instanceof PDO) {
        return $GLOBALS['jasolar_pdo'];
    }
    $cfg = db_load_config();
    if ($cfg === null) {
        return null;
    }
    try {
        $pdo = db_create_pdo($cfg);
        $GLOBALS['jasolar_pdo'] = $pdo;
        $GLOBALS['jasolar_db_driver'] = (string) ($cfg['driver'] ?? 'mysql');
        return $pdo;
    } catch (Throwable) {
        return null;
    }
}

function db_driver(): string
{
    if (!empty($GLOBALS['jasolar_db_driver'])) {
        return (string) $GLOBALS['jasolar_db_driver'];
    }
    $cfg = db_load_config();
    return (string) ($cfg['driver'] ?? 'none');
}

function db_is_ready(): bool
{
    $pdo = db_connect();
    if ($pdo === null) {
        return false;
    }
    try {
        $stmt = $pdo->query('SELECT COUNT(*) FROM admin_users');
        return $stmt !== false && ((int) $stmt->fetchColumn()) > 0;
    } catch (Throwable) {
        return false;
    }
}

function db_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function db_ensure_schema(PDO $pdo, string $driver): void
{
    if ($driver === 'sqlite') {
        $stmts = [
            'CREATE TABLE IF NOT EXISTS admin_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                sec_q1 TEXT NOT NULL,
                sec_a1_hash TEXT NOT NULL,
                sec_q2 TEXT NOT NULL,
                sec_a2_hash TEXT NOT NULL,
                sec_q3 TEXT NOT NULL,
                sec_a3_hash TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS cms_settings (
                setting_key TEXT NOT NULL PRIMARY KEY,
                setting_value TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                category TEXT NOT NULL DEFAULT "Residential",
                project_type TEXT NOT NULL DEFAULT "Hybrid Solar",
                location TEXT NOT NULL DEFAULT "",
                capacity TEXT NOT NULL DEFAULT "",
                completion_date TEXT NOT NULL DEFAULT "",
                description TEXT NOT NULL,
                image_path TEXT NOT NULL DEFAULT "",
                image_alt TEXT NOT NULL DEFAULT "",
                gallery_json TEXT NULL,
                layout TEXT NOT NULL DEFAULT "wide",
                featured INTEGER NOT NULL DEFAULT 1,
                published INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS packages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                group_key TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                ideal_bill TEXT NOT NULL DEFAULT "",
                price_display TEXT NOT NULL DEFAULT "",
                promo_label TEXT NOT NULL DEFAULT "",
                powers TEXT NOT NULL DEFAULT "",
                panels_spec TEXT NOT NULL DEFAULT "",
                inverter_spec TEXT NOT NULL DEFAULT "",
                battery_spec TEXT NOT NULL DEFAULT "",
                capacity_range TEXT NOT NULL DEFAULT "",
                description TEXT NOT NULL DEFAULT "",
                detail TEXT NOT NULL DEFAULT "",
                image_key TEXT NOT NULL DEFAULT "",
                image_path TEXT NOT NULL DEFAULT "",
                image_alt TEXT NOT NULL DEFAULT "",
                cta_label TEXT NOT NULL DEFAULT "Get a Free Custom Quote",
                popular INTEGER NOT NULL DEFAULT 0,
                active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS package_inclusions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                icon TEXT NOT NULL DEFAULT "check-circle",
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                sort_order INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS team_members (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                full_name TEXT NOT NULL,
                role_title TEXT NOT NULL,
                credential_badge TEXT NOT NULL DEFAULT "",
                team_group TEXT NOT NULL DEFAULT "engineers",
                bio TEXT NOT NULL DEFAULT "",
                photo_path TEXT NOT NULL DEFAULT "",
                published INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS careers_jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                department TEXT NOT NULL DEFAULT "Engineering & Installation",
                location TEXT NOT NULL DEFAULT "Naga City & Camarines Sur",
                employment_type TEXT NOT NULL DEFAULT "Full-Time",
                salary_range TEXT NOT NULL DEFAULT "",
                summary TEXT NOT NULL DEFAULT "",
                qualifications TEXT NOT NULL DEFAULT "",
                responsibilities TEXT NOT NULL DEFAULT "",
                active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS testimonials (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reviewer_name TEXT NULL,
                attribution_label TEXT NOT NULL DEFAULT "Solar Installation Client",
                avatar_icon TEXT NOT NULL DEFAULT "home",
                category TEXT NOT NULL DEFAULT "satisfaction",
                highlight_badge TEXT NULL,
                is_pre_installation INTEGER NOT NULL DEFAULT 0,
                theme TEXT NOT NULL DEFAULT "Customer Satisfaction",
                review_text TEXT NOT NULL,
                original_source_text TEXT NULL,
                system_type TEXT NULL,
                rating INTEGER NULL,
                rating_max INTEGER NULL,
                rating_label TEXT NULL,
                photo_path TEXT NULL,
                publication_approved INTEGER NOT NULL DEFAULT 1,
                featured INTEGER NOT NULL DEFAULT 0,
                about_featured INTEGER NOT NULL DEFAULT 0,
                featured_order INTEGER NOT NULL DEFAULT 100,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS faqs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                scope TEXT NOT NULL DEFAULT "home",
                slug TEXT NOT NULL,
                question TEXT NOT NULL,
                answer TEXT NOT NULL,
                active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                updated_at TEXT NOT NULL,
                UNIQUE(scope, slug)
            )',
            'CREATE TABLE IF NOT EXISTS login_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip_address TEXT NOT NULL,
                action_type TEXT NOT NULL DEFAULT "login",
                attempted_at INTEGER NOT NULL
            )',
            'CREATE INDEX IF NOT EXISTS idx_login_attempts_lookup ON login_attempts (ip_address, action_type, attempted_at)',
        ];
        foreach ($stmts as $sql) {
            $pdo->exec($sql);
        }
        return;
    }

    $schemaFile = dirname(APP_PATH) . '/database/schema.sql';
    if (is_file($schemaFile)) {
        $rawSql = (string) file_get_contents($schemaFile);
        $cleanSql = (string) preg_replace('/^\s*--.*$/m', '', $rawSql);
        $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
        foreach ($statements as $sql) {
            if ($sql !== '') {
                $pdo->exec($sql);
            }
        }
    }
}

function db_seed_projects_from_defaults(PDO $pdo, bool $forceReset = false): int
{
    $now = db_now();
    $projCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
    if (!$forceReset && $projCount > 0) {
        return 0;
    }
    if ($forceReset) {
        $pdo->exec('DELETE FROM projects');
    }

    $projDefaults = require APP_PATH . '/content/projects.php';
    $manifest = is_file(APP_PATH . '/config/media-manifest.php')
        ? (array) require APP_PATH . '/config/media-manifest.php'
        : [];
    $resolvePath = static function (string $key, string $fallbackPath = '') use ($manifest): string {
        if ($fallbackPath !== '') {
            return ltrim($fallbackPath, '/');
        }
        if ($key !== '' && isset($manifest[$key]['src'])) {
            return ltrim((string) $manifest[$key]['src'], '/');
        }
        return '';
    };

    $insProj = $pdo->prepare(
        'INSERT INTO projects (slug, title, category, project_type, location, capacity, completion_date, description, image_path, image_alt, gallery_json, layout, featured, published, sort_order, created_at, updated_at)
         VALUES (:slug, :title, :category, :project_type, :location, :capacity, :completion_date, :description, :image_path, :image_alt, :gallery_json, :layout, :featured, 1, :sort_order, :created_at, :updated_at)'
    );

    $order = 1;
    $inserted = 0;
    foreach ($projDefaults['verified'] ?? [] as $item) {
        $slug = (string) ($item['id'] ?? ('project-' . $order));
        $mainPath = $resolvePath((string) ($item['image_key'] ?? ''), (string) ($item['image_path'] ?? ''));

        $galleryPaths = [];
        if (!empty($item['gallery']) && is_array($item['gallery'])) {
            foreach ($item['gallery'] as $gIdx => $gItem) {
                $gPath = $resolvePath((string) ($gItem['image_key'] ?? ''), (string) ($gItem['image_path'] ?? ''));
                if ($gPath === '') {
                    continue;
                }
                if ($mainPath === '' && $gIdx === 0) {
                    $mainPath = $gPath;
                    continue;
                }
                if ($gPath === $mainPath) {
                    continue;
                }
                $galleryPaths[] = $gPath;
            }
        }

        $insProj->execute([
            ':slug' => $slug,
            ':title' => (string) ($item['title'] ?? 'Solar Project'),
            ':category' => (string) ($item['category'] ?? 'Hybrid Solar'),
            ':project_type' => (string) ($item['project_type'] ?? 'Hybrid Solar'),
            ':location' => (string) ($item['location'] ?? ''),
            ':capacity' => (string) ($item['capacity'] ?? ''),
            ':completion_date' => (string) ($item['completion_date'] ?? ''),
            ':description' => (string) ($item['description'] ?? ''),
            ':image_path' => $mainPath,
            ':image_alt' => (string) ($item['image_alt'] ?? ($item['title'] ?? 'Solar Project')),
            ':gallery_json' => !empty($galleryPaths) ? json_encode(array_values($galleryPaths), JSON_UNESCAPED_SLASHES) : null,
            ':layout' => (string) ($item['layout'] ?? 'case-study'),
            ':featured' => !empty($item['featured']) ? 1 : 0,
            ':sort_order' => $order++,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        $inserted++;
    }

    if ($inserted > 0 && function_exists('cms_save_setting')) {
        cms_save_setting($pdo, 'projects_starter_seeded', true);
    }

    return $inserted;
}

function db_ensure_projects_seeded(PDO $pdo): void
{
    try {
        $projCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        if ($projCount > 0) {
            return;
        }
        $st = $pdo->prepare('SELECT setting_value FROM cms_settings WHERE setting_key = :k LIMIT 1');
        $st->execute([':k' => 'projects_starter_seeded']);
        $flag = $st->fetchColumn();
        if ($flag !== false && $flag !== '' && $flag !== 'false' && $flag !== '0') {
            return;
        }
        db_seed_projects_from_defaults($pdo, false);
    } catch (Throwable) {
    }
}

function db_seed_careers_from_defaults(PDO $pdo, bool $forceReset = false): int
{
    $now = db_now();
    $jobCount = (int) $pdo->query('SELECT COUNT(*) FROM careers_jobs')->fetchColumn();
    if (!$forceReset && $jobCount > 0) {
        return 0;
    }
    if ($forceReset) {
        $pdo->exec('DELETE FROM careers_jobs');
    }

    $careersDefaults = require APP_PATH . '/content/careers.php';
    $insJob = $pdo->prepare(
        'INSERT INTO careers_jobs (slug, title, department, location, employment_type, salary_range, summary, qualifications, responsibilities, active, sort_order, created_at, updated_at)
         VALUES (:slug, :title, :department, :location, :employment_type, :salary_range, :summary, :qualifications, :responsibilities, 1, :sort_order, :created_at, :updated_at)'
    );

    $order = 1;
    $inserted = 0;
    foreach ($careersDefaults['jobs'] ?? [] as $job) {
        $insJob->execute([
            ':slug' => (string) ($job['slug'] ?? ('job-' . $order)),
            ':title' => (string) ($job['title'] ?? 'Solar Position'),
            ':department' => (string) ($job['department'] ?? 'Engineering & Installation'),
            ':location' => (string) ($job['location'] ?? 'Bicol Region'),
            ':employment_type' => (string) ($job['employment_type'] ?? 'Full-Time'),
            ':salary_range' => (string) ($job['salary_range'] ?? ''),
            ':summary' => (string) ($job['summary'] ?? ''),
            ':qualifications' => (string) ($job['qualifications'] ?? ''),
            ':responsibilities' => (string) ($job['responsibilities'] ?? ''),
            ':sort_order' => $order++,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        $inserted++;
    }

    if (function_exists('cms_save_setting')) {
        cms_save_setting($pdo, 'careers', [
            'enabled' => !empty($careersDefaults['enabled']),
            'eyebrow' => (string) ($careersDefaults['eyebrow'] ?? 'Careers at JA Solar Philippines'),
            'headline' => (string) ($careersDefaults['headline'] ?? 'Build Your Career in Renewable Energy'),
            'intro' => (string) ($careersDefaults['intro'] ?? ''),
            'banner_text' => (string) ($careersDefaults['banner_text'] ?? ''),
            'how_to_apply' => (string) ($careersDefaults['how_to_apply'] ?? ''),
            'closing_tagline' => (string) ($careersDefaults['closing_tagline'] ?? ''),
            'application_email' => (string) ($careersDefaults['application_email'] ?? 'alontok@jasolarph.com'),
            'apply_link' => (string) ($careersDefaults['apply_link'] ?? ''),
        ]);
        cms_save_setting($pdo, 'careers_starter_seeded', true);
    }

    return $inserted;
}

function db_ensure_careers_seeded(PDO $pdo): bool
{
    try {
        $jobCount = (int) $pdo->query('SELECT COUNT(*) FROM careers_jobs')->fetchColumn();
        if ($jobCount > 0) {
            return false;
        }
        $st = $pdo->prepare('SELECT setting_value FROM cms_settings WHERE setting_key = :k LIMIT 1');
        $st->execute([':k' => 'careers_starter_seeded']);
        $flag = $st->fetchColumn();
        if ($flag !== false && $flag !== '' && $flag !== 'false' && $flag !== '0') {
            return false;
        }
        return db_seed_careers_from_defaults($pdo, false) > 0;
    } catch (Throwable) {
        return false;
    }
}

function db_seed_defaults(PDO $pdo, bool $forceReset = false): void
{
    $now = db_now();

    db_seed_projects_from_defaults($pdo, $forceReset);
    db_seed_careers_from_defaults($pdo, $forceReset);

    $pkgCount = (int) $pdo->query('SELECT COUNT(*) FROM packages')->fetchColumn();
    if ($forceReset || $pkgCount === 0) {
        if ($forceReset) {
            $pdo->exec('DELETE FROM packages');
            $pdo->exec('DELETE FROM package_inclusions');
        }
        $pkgDefaults = require APP_PATH . '/content/packages.php';
        $insPkg = $pdo->prepare(
            'INSERT INTO packages (group_key, slug, name, ideal_bill, price_display, promo_label, powers, panels_spec, inverter_spec, battery_spec, capacity_range, description, detail, image_key, image_path, image_alt, cta_label, popular, active, sort_order, updated_at)
             VALUES (:group_key, :slug, :name, :ideal_bill, :price_display, :promo_label, :powers, :panels_spec, :inverter_spec, :battery_spec, :capacity_range, :description, :detail, :image_key, :image_path, :image_alt, :cta_label, :popular, 1, :sort_order, :updated_at)'
        );
        $order = 1;
        foreach ($pkgDefaults['hybrid']['items'] ?? [] as $item) {
            $insPkg->execute([
                ':group_key' => 'hybrid',
                ':slug' => (string) $item['slug'],
                ':name' => (string) $item['name'],
                ':ideal_bill' => (string) ($item['ideal_bill'] ?? ''),
                ':price_display' => '',
                ':promo_label' => !empty($item['popular']) ? 'Most Popular' : '',
                ':powers' => (string) ($item['powers'] ?? ''),
                ':panels_spec' => (string) ($item['panels_spec'] ?? ''),
                ':inverter_spec' => (string) ($item['inverter_spec'] ?? ''),
                ':battery_spec' => (string) ($item['battery_spec'] ?? ''),
                ':capacity_range' => '',
                ':description' => '',
                ':detail' => '',
                ':image_key' => '',
                ':image_path' => '',
                ':image_alt' => '',
                ':cta_label' => 'Get a Free Custom Quote',
                ':popular' => !empty($item['popular']) ? 1 : 0,
                ':sort_order' => $order++,
                ':updated_at' => $now,
            ]);
        }
        $order = 1;
        foreach ($pkgDefaults['grid_tie']['items'] ?? [] as $item) {
            $insPkg->execute([
                ':group_key' => 'grid_tie',
                ':slug' => (string) $item['slug'],
                ':name' => (string) $item['name'],
                ':ideal_bill' => (string) ($item['ideal_bill'] ?? ''),
                ':price_display' => '',
                ':promo_label' => '',
                ':powers' => '',
                ':panels_spec' => (string) ($item['panels_spec'] ?? ''),
                ':inverter_spec' => (string) ($item['inverter_spec'] ?? ''),
                ':battery_spec' => '',
                ':capacity_range' => '',
                ':description' => '',
                ':detail' => '',
                ':image_key' => '',
                ':image_path' => '',
                ':image_alt' => '',
                ':cta_label' => 'Get a Free Custom Quote',
                ':popular' => 0,
                ':sort_order' => $order++,
                ':updated_at' => $now,
            ]);
        }
        $order = 1;
        foreach ($pkgDefaults['custom_epc']['items'] ?? [] as $item) {
            $insPkg->execute([
                ':group_key' => 'custom_epc',
                ':slug' => (string) $item['slug'],
                ':name' => (string) ($item['title'] ?? ''),
                ':ideal_bill' => '',
                ':price_display' => '',
                ':promo_label' => '',
                ':powers' => '',
                ':panels_spec' => '',
                ':inverter_spec' => '',
                ':battery_spec' => '',
                ':capacity_range' => (string) ($item['capacity_range'] ?? ''),
                ':description' => (string) ($item['description'] ?? ''),
                ':detail' => (string) ($item['detail'] ?? ''),
                ':image_key' => (string) ($item['image_key'] ?? ''),
                ':image_path' => '',
                ':image_alt' => (string) ($item['image_alt'] ?? ''),
                ':cta_label' => (string) ($item['cta_label'] ?? 'Get a Free Custom Quote'),
                ':popular' => 0,
                ':sort_order' => $order++,
                ':updated_at' => $now,
            ]);
        }

        $insInc = $pdo->prepare(
            'INSERT INTO package_inclusions (icon, title, description, sort_order, updated_at)
             VALUES (:icon, :title, :description, :sort_order, :updated_at)'
        );
        $incOrder = 1;
        foreach ($pkgDefaults['inclusions']['items'] ?? [] as $inc) {
            $insInc->execute([
                ':icon' => (string) ($inc['icon'] ?? 'check-circle'),
                ':title' => (string) ($inc['title'] ?? ''),
                ':description' => (string) ($inc['description'] ?? ''),
                ':sort_order' => $incOrder++,
                ':updated_at' => $now,
            ]);
        }
    }

    $testCount = (int) $pdo->query('SELECT COUNT(*) FROM testimonials')->fetchColumn();
    if ($forceReset || $testCount === 0) {
        if ($forceReset) {
            $pdo->exec('DELETE FROM testimonials');
        }
        $tDefaults = require APP_PATH . '/content/testimonials.php';
        $insT = $pdo->prepare(
            'INSERT INTO testimonials (reviewer_name, attribution_label, avatar_icon, category, highlight_badge, is_pre_installation, theme, review_text, original_source_text, system_type, rating, rating_max, rating_label, photo_path, publication_approved, featured, about_featured, featured_order, updated_at)
             VALUES (:reviewer_name, :attribution_label, :avatar_icon, :category, :highlight_badge, :is_pre_installation, :theme, :review_text, :original_source_text, :system_type, :rating, :rating_max, :rating_label, :photo_path, :publication_approved, :featured, :about_featured, :featured_order, :updated_at)'
        );
        foreach ($tDefaults['items'] ?? [] as $item) {
            $insT->execute([
                ':reviewer_name' => $item['reviewer_name'] ?? null,
                ':attribution_label' => (string) ($item['attribution_label'] ?? 'Solar Installation Client'),
                ':avatar_icon' => (string) ($item['avatar_icon'] ?? 'home'),
                ':category' => (string) ($item['category'] ?? 'satisfaction'),
                ':highlight_badge' => $item['highlight_badge'] ?? null,
                ':is_pre_installation' => !empty($item['is_pre_installation']) ? 1 : 0,
                ':theme' => (string) ($item['theme'] ?? 'Customer Satisfaction'),
                ':review_text' => (string) ($item['review_text'] ?? ''),
                ':original_source_text' => $item['original_source_text'] ?? null,
                ':system_type' => $item['system_type'] ?? null,
                ':rating' => isset($item['rating']) ? (int) $item['rating'] : null,
                ':rating_max' => isset($item['rating_max']) ? (int) $item['rating_max'] : null,
                ':rating_label' => $item['rating_label'] ?? null,
                ':photo_path' => $item['photo'] ?? null,
                ':publication_approved' => !empty($item['publication_approved']) ? 1 : 0,
                ':featured' => !empty($item['featured']) ? 1 : 0,
                ':about_featured' => !empty($item['about_featured']) ? 1 : 0,
                ':featured_order' => (int) ($item['featured_order'] ?? 100),
                ':updated_at' => $now,
            ]);
        }
    }

    $faqCount = (int) $pdo->query('SELECT COUNT(*) FROM faqs')->fetchColumn();
    if ($forceReset || $faqCount === 0) {
        if ($forceReset) {
            $pdo->exec('DELETE FROM faqs');
        }
        $homeFaqs = require APP_PATH . '/content/faq.php';
        $pkgDefaults = require APP_PATH . '/content/packages.php';
        $insFaq = $pdo->prepare(
            'INSERT INTO faqs (scope, slug, question, answer, active, sort_order, updated_at)
             VALUES (:scope, :slug, :question, :answer, 1, :sort_order, :updated_at)'
        );
        $order = 1;
        foreach ($homeFaqs as $faq) {
            $insFaq->execute([
                ':scope' => 'home',
                ':slug' => (string) ($faq['id'] ?? ('faq-' . $order)),
                ':question' => (string) ($faq['question'] ?? ''),
                ':answer' => (string) ($faq['answer'] ?? ''),
                ':sort_order' => $order++,
                ':updated_at' => $now,
            ]);
        }
        $order = 1;
        foreach ($pkgDefaults['faq'] ?? [] as $faq) {
            $insFaq->execute([
                ':scope' => 'packages',
                ':slug' => (string) ($faq['id'] ?? ('pkg-faq-' . $order)),
                ':question' => (string) ($faq['question'] ?? ''),
                ':answer' => (string) ($faq['answer'] ?? ''),
                ':sort_order' => $order++,
                ':updated_at' => $now,
            ]);
        }
    }
}
