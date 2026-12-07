-- JASOLAR CMS MySQL 5.7+ / 8.0 / MariaDB Schema (Z.com cPanel Compatible)
-- Engine: InnoDB, Charset: utf8mb4

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(160) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    sec_q1 VARCHAR(255) NOT NULL,
    sec_a1_hash VARCHAR(255) NOT NULL,
    sec_q2 VARCHAR(255) NOT NULL,
    sec_a2_hash VARCHAR(255) NOT NULL,
    sec_q3 VARCHAR(255) NOT NULL,
    sec_a3_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cms_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value LONGTEXT NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(80) NOT NULL DEFAULT 'Residential',
    project_type VARCHAR(120) NOT NULL DEFAULT 'Hybrid Solar',
    location VARCHAR(140) NOT NULL DEFAULT '',
    capacity VARCHAR(80) NOT NULL DEFAULT '',
    completion_date VARCHAR(60) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT '',
    image_alt VARCHAR(255) NOT NULL DEFAULT '',
    gallery_json LONGTEXT NULL,
    layout VARCHAR(30) NOT NULL DEFAULT 'wide',
    featured TINYINT(1) NOT NULL DEFAULT 1,
    published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS packages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    group_key VARCHAR(40) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    ideal_bill VARCHAR(120) NOT NULL DEFAULT '',
    price_display VARCHAR(120) NOT NULL DEFAULT '',
    promo_label VARCHAR(80) NOT NULL DEFAULT '',
    powers TEXT NOT NULL,
    panels_spec VARCHAR(160) NOT NULL DEFAULT '',
    inverter_spec VARCHAR(160) NOT NULL DEFAULT '',
    battery_spec VARCHAR(160) NOT NULL DEFAULT '',
    capacity_range VARCHAR(120) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    detail TEXT NOT NULL,
    image_key VARCHAR(120) NOT NULL DEFAULT '',
    image_path VARCHAR(255) NOT NULL DEFAULT '',
    image_alt VARCHAR(255) NOT NULL DEFAULT '',
    cta_label VARCHAR(120) NOT NULL DEFAULT 'Get a Free Custom Quote',
    popular TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS package_inclusions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    icon VARCHAR(50) NOT NULL DEFAULT 'check-circle',
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS team_members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(140) NOT NULL,
    role_title VARCHAR(160) NOT NULL,
    credential_badge VARCHAR(100) NOT NULL DEFAULT '',
    team_group VARCHAR(40) NOT NULL DEFAULT 'engineers',
    bio TEXT NOT NULL,
    photo_path VARCHAR(255) NOT NULL DEFAULT '',
    published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS careers_jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title VARCHAR(160) NOT NULL,
    department VARCHAR(100) NOT NULL DEFAULT 'Engineering & Installation',
    location VARCHAR(140) NOT NULL DEFAULT 'Naga City & Camarines Sur',
    employment_type VARCHAR(60) NOT NULL DEFAULT 'Full-Time',
    salary_range VARCHAR(120) NOT NULL DEFAULT '',
    summary TEXT NOT NULL,
    qualifications TEXT NOT NULL,
    responsibilities TEXT NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reviewer_name VARCHAR(140) NULL,
    attribution_label VARCHAR(140) NOT NULL DEFAULT 'Solar Installation Client',
    avatar_icon VARCHAR(40) NOT NULL DEFAULT 'home',
    category VARCHAR(40) NOT NULL DEFAULT 'satisfaction',
    highlight_badge VARCHAR(80) NULL,
    is_pre_installation TINYINT(1) NOT NULL DEFAULT 0,
    theme VARCHAR(100) NOT NULL DEFAULT 'Customer Satisfaction',
    review_text TEXT NOT NULL,
    original_source_text TEXT NULL,
    system_type VARCHAR(100) NULL,
    rating INT NULL,
    rating_max INT NULL,
    rating_label VARCHAR(80) NULL,
    photo_path VARCHAR(255) NULL,
    publication_approved TINYINT(1) NOT NULL DEFAULT 1,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    about_featured TINYINT(1) NOT NULL DEFAULT 0,
    featured_order INT NOT NULL DEFAULT 100,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scope VARCHAR(40) NOT NULL DEFAULT 'home',
    slug VARCHAR(120) NOT NULL,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uniq_scope_slug (scope, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(64) NOT NULL,
    action_type VARCHAR(30) NOT NULL DEFAULT 'login',
    attempted_at INT UNSIGNED NOT NULL,
    INDEX idx_ip_action_time (ip_address, action_type, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
