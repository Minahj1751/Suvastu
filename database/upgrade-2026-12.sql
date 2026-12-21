-- ======================================================================
-- Suvastu Real Estate — additive upgrade (2026-12)
-- Safe to run on existing installs: CREATE TABLE IF NOT EXISTS only,
-- ALTERs are applied by tools/migrate.php which skips "already exists"
-- errors. NEVER drops or modifies existing data.
-- ======================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- projects: extra CMS columns ----------
ALTER TABLE projects ADD COLUMN tagline VARCHAR(300) NULL AFTER short_description;
ALTER TABLE projects ADD COLUMN unit_sizes VARCHAR(300) NULL;
ALTER TABLE projects ADD COLUMN storeys SMALLINT UNSIGNED NULL;
ALTER TABLE projects ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE projects ADD COLUMN meta_title VARCHAR(190) NULL;
ALTER TABLE projects ADD COLUMN meta_description VARCHAR(300) NULL;
ALTER TABLE projects ADD COLUMN map_embed VARCHAR(500) NULL;
ALTER TABLE projects ADD COLUMN brochure_path VARCHAR(255) NULL;
ALTER TABLE projects ADD COLUMN sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0;

-- ---------- units ----------
CREATE TABLE IF NOT EXISTS units (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id      INT UNSIGNED NOT NULL,
    unit_number     VARCHAR(60) NOT NULL,
    floor           VARCHAR(20) NULL,
    unit_type       VARCHAR(60) NULL,
    area            VARCHAR(60) NULL,
    bedrooms        TINYINT UNSIGNED NULL,
    bathrooms       TINYINT UNSIGNED NULL,
    facing          VARCHAR(60) NULL,
    status          ENUM('available','booked','sold') NOT NULL DEFAULT 'available',
    price           VARCHAR(80) NULL,
    extra           TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_units_project (project_id),
    CONSTRAINT fk_units_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- leads (CRM) ----------
CREATE TABLE IF NOT EXISTS leads (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(120) NOT NULL,
    phone           VARCHAR(40) NOT NULL,
    email           VARCHAR(190) NULL,
    interest        VARCHAR(60) NULL,          -- buy | office | landowner | other | project | unit | career
    project_id      INT UNSIGNED NULL,
    project_slug    VARCHAR(220) NULL,
    unit_id         INT UNSIGNED NULL,
    message         TEXT NULL,
    source          VARCHAR(60) NOT NULL DEFAULT 'website', -- website|contact|project_inquiry|unit_inquiry|career|whatsapp|manual|campaign|landowner
    lead_status     ENUM('new','contacted','interested','follow_up','site_visit','negotiation','converted','lost','on_hold') NOT NULL DEFAULT 'new',
    assigned_to     INT UNSIGNED NULL,
    utm_source      VARCHAR(120) NULL,
    utm_medium      VARCHAR(120) NULL,
    utm_campaign    VARCHAR(120) NULL,
    utm_term        VARCHAR(120) NULL,
    utm_content     VARCHAR(120) NULL,
    landing_page    VARCHAR(500) NULL,
    ip_hash         CHAR(64) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_leads_status (lead_status, created_at),
    KEY idx_leads_source (source),
    KEY idx_leads_project (project_id),
    KEY idx_leads_assigned (assigned_to),
    KEY idx_leads_created (created_at),
    CONSTRAINT fk_leads_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE SET NULL,
    CONSTRAINT fk_leads_unit FOREIGN KEY (unit_id)
        REFERENCES units (id) ON DELETE SET NULL,
    CONSTRAINT fk_leads_assignee FOREIGN KEY (assigned_to)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_notes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lead_id     INT UNSIGNED NOT NULL,
    admin_id    INT UNSIGNED NULL,
    note        TEXT NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ln_lead (lead_id),
    CONSTRAINT fk_ln_lead FOREIGN KEY (lead_id)
        REFERENCES leads (id) ON DELETE CASCADE,
    CONSTRAINT fk_ln_admin FOREIGN KEY (admin_id)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_followups (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lead_id     INT UNSIGNED NOT NULL,
    admin_id    INT UNSIGNED NULL,
    note        TEXT NULL,
    followup_at DATETIME NULL,
    done_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_lf_lead (lead_id),
    KEY idx_lf_due (followup_at, done_at),
    CONSTRAINT fk_lf_lead FOREIGN KEY (lead_id)
        REFERENCES leads (id) ON DELETE CASCADE,
    CONSTRAINT fk_lf_admin FOREIGN KEY (admin_id)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- services ----------
CREATE TABLE IF NOT EXISTS services (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(160) NOT NULL,
    slug            VARCHAR(190) NOT NULL,
    description     TEXT NULL,
    image_path      VARCHAR(255) NULL,
    is_published    TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    meta_title      VARCHAR(190) NULL,
    meta_description VARCHAR(300) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_services_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- landmarks ----------
CREATE TABLE IF NOT EXISTS landmarks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(160) NOT NULL,
    slug            VARCHAR(190) NOT NULL,
    location        VARCHAR(160) NULL,
    tagline         VARCHAR(300) NULL,
    description     TEXT NULL,
    floors          SMALLINT UNSIGNED NULL,
    hero_image      VARCHAR(255) NULL,
    hero_video      VARCHAR(255) NULL,
    cta_project_slug VARCHAR(220) NULL,
    is_featured     TINYINT(1) NOT NULL DEFAULT 0,
    is_published    TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_landmarks_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- reviews ----------
CREATE TABLE IF NOT EXISTS reviews (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name   VARCHAR(120) NOT NULL,
    role            VARCHAR(120) NULL,
    review_text     TEXT NOT NULL,
    rating          TINYINT UNSIGNED NULL,
    photo_path      VARCHAR(255) NULL,
    project_id      INT UNSIGNED NULL,
    is_featured     TINYINT(1) NOT NULL DEFAULT 0,
    is_published    TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_reviews_pub (is_published, sort_order),
    CONSTRAINT fk_reviews_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- content modules: news / events / blog ----------
CREATE TABLE IF NOT EXISTS news (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    slug            VARCHAR(220) NOT NULL,
    excerpt         VARCHAR(500) NULL,
    content         MEDIUMTEXT NULL,
    image_path      VARCHAR(255) NULL,
    event_date      DATE NULL,
    author          VARCHAR(120) NULL,
    meta_title      VARCHAR(190) NULL,
    meta_description VARCHAR(300) NULL,
    is_published    TINYINT(1) NOT NULL DEFAULT 0,
    published_at    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_news_slug (slug),
    KEY idx_news_pub (is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    slug            VARCHAR(220) NOT NULL,
    excerpt         VARCHAR(500) NULL,
    content         MEDIUMTEXT NULL,
    image_path      VARCHAR(255) NULL,
    event_date      DATETIME NULL,
    venue           VARCHAR(200) NULL,
    author          VARCHAR(120) NULL,
    meta_title      VARCHAR(190) NULL,
    meta_description VARCHAR(300) NULL,
    is_published    TINYINT(1) NOT NULL DEFAULT 0,
    published_at    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_events_slug (slug),
    KEY idx_events_pub (is_published, event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    slug            VARCHAR(220) NOT NULL,
    excerpt         VARCHAR(500) NULL,
    content         MEDIUMTEXT NULL,
    image_path      VARCHAR(255) NULL,
    author          VARCHAR(120) NULL,
    meta_title      VARCHAR(190) NULL,
    meta_description VARCHAR(300) NULL,
    is_published    TINYINT(1) NOT NULL DEFAULT 0,
    published_at    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blog_slug (slug),
    KEY idx_blog_pub (is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- careers ----------
CREATE TABLE IF NOT EXISTS careers (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(160) NOT NULL,
    department      VARCHAR(120) NULL,
    location        VARCHAR(120) NULL,
    employment_type VARCHAR(60) NULL,
    description     TEXT NULL,
    requirements    TEXT NULL,
    deadline        DATE NULL,
    is_published    TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_careers_pub (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_applications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    career_id       INT UNSIGNED NULL,
    full_name       VARCHAR(120) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    phone           VARCHAR(40) NULL,
    cover_letter    TEXT NULL,
    cv_path         VARCHAR(255) NULL,
    status          ENUM('new','reviewed','shortlisted','rejected','hired') NOT NULL DEFAULT 'new',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ja_career (career_id),
    KEY idx_ja_status (status),
    CONSTRAINT fk_ja_career FOREIGN KEY (career_id)
        REFERENCES careers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- media library ----------
CREATE TABLE IF NOT EXISTS media (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_path   VARCHAR(255) NOT NULL,
    file_name   VARCHAR(190) NULL,
    mime_type   VARCHAR(100) NULL,
    file_size   INT UNSIGNED NULL,
    alt_text    VARCHAR(190) NULL,
    uploaded_by INT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_media_created (created_at),
    CONSTRAINT fk_media_admin FOREIGN KEY (uploaded_by)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
