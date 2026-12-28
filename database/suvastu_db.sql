-- Suvastu Real Estate — complete EMPTY database (structure only) for a fresh install.
-- Complete current schema, including applied upgrades. Import into an EMPTY database via phpMyAdmin.
-- To move your existing projects, leads and settings, import an export of your local database instead.

-- ======================================================================
-- Suvastu Real Estate - MySQL schema (MySQL 5.7+ / MariaDB 10.3+)
-- Import via phpMyAdmin or: mysql -u USER -p DB_NAME < schema.sql
-- ======================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS admins (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('admin','super_admin') NOT NULL DEFAULT 'admin',
    status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
    last_login_at   DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admins_email (email),
    KEY idx_admins_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(190) NOT NULL,
    slug                VARCHAR(220) NOT NULL,
    category            ENUM('residential','commercial','residential_commercial') NOT NULL,
    status              ENUM('ongoing','upcoming','completed') NOT NULL DEFAULT 'ongoing',
    location_name       VARCHAR(190) NOT NULL,
    short_description   VARCHAR(500) NOT NULL,
    description         TEXT NULL,
    cover_image         VARCHAR(255) NULL,
    is_published        TINYINT(1) NOT NULL DEFAULT 0,
    created_by          INT UNSIGNED NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_projects_slug (slug),
    KEY idx_projects_cat_status_pub (category, status, is_published),
    KEY idx_projects_location (location_name),
    CONSTRAINT fk_projects_created_by FOREIGN KEY (created_by)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id  INT UNSIGNED NOT NULL,
    image_path  VARCHAR(255) NOT NULL,
    alt_text    VARCHAR(190) NULL,
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pi_project (project_id),
    CONSTRAINT fk_pi_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_floor_plan_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id  INT UNSIGNED NOT NULL,
    image_path  VARCHAR(255) NOT NULL,
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pfpi_project (project_id),
    CONSTRAINT fk_pfpi_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS landowner_queries (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    phone           VARCHAR(40) NOT NULL,
    email           VARCHAR(190) NULL,
    location_name   VARCHAR(190) NOT NULL,
    land_size       DECIMAL(12,2) NOT NULL,
    land_unit       ENUM('katha','bigha','square_feet') NOT NULL,
    map_location    VARCHAR(500) NULL,
    ownership_type  ENUM('owner','on_behalf') NOT NULL DEFAULT 'owner',
    message         TEXT NULL,
    query_status    ENUM('new','contacted','in_progress','closed') NOT NULL DEFAULT 'new',
    ip_hash         CHAR(64) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_lq_status_created (query_status, created_at),
    KEY idx_lq_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_otps (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    otp_hash    CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    used_at     DATETIME NULL,
    active_admin_id INT UNSIGNED GENERATED ALWAYS AS (
        CASE WHEN used_at IS NULL THEN admin_id ELSE NULL END
    ) STORED,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_otp_active_admin (active_admin_id),
    KEY idx_otp_admin (admin_id),
    CONSTRAINT fk_otp_admin FOREIGN KEY (admin_id)
        REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    jti_hash    CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_prt_jti (jti_hash),
    KEY idx_prt_admin (admin_id),
    CONSTRAINT fk_prt_admin FOREIGN KEY (admin_id)
        REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Session version per admin: bumping it invalidates all existing sessions.
CREATE TABLE IF NOT EXISTS session_versions (
    admin_id    INT UNSIGNED PRIMARY KEY,
    version     INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sv_admin FOREIGN KEY (admin_id)
        REFERENCES admins (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_admin_id  INT UNSIGNED NULL,
    action          VARCHAR(80) NOT NULL,
    target_type     VARCHAR(40) NULL,
    target_id       VARCHAR(60) NULL,
    metadata        JSON NULL,
    ip_address      VARCHAR(45) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_actor (actor_admin_id),
    KEY idx_audit_created (created_at),
    KEY idx_audit_action (action),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_admin_id)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key     VARCHAR(80) PRIMARY KEY,
    setting_value   TEXT NULL,
    updated_by      INT UNSIGNED NULL,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_settings_admin FOREIGN KEY (updated_by)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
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

CREATE TABLE IF NOT EXISTS blog_categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(140) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blog_cat_slug (slug),
    KEY idx_blog_cat_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    slug            VARCHAR(220) NOT NULL,
    category_id     INT UNSIGNED NULL,
    excerpt         VARCHAR(500) NULL,
    content         MEDIUMTEXT NULL,
    image_path      VARCHAR(255) NULL,
    gallery         MEDIUMTEXT NULL,
    author          VARCHAR(120) NULL,
    meta_title      VARCHAR(190) NULL,
    meta_description VARCHAR(300) NULL,
    is_published    TINYINT(1) NOT NULL DEFAULT 0,
    status          VARCHAR(20) NOT NULL DEFAULT 'draft',
    is_featured     TINYINT(1) NOT NULL DEFAULT 0,
    published_at    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blog_slug (slug),
    KEY idx_blog_pub (is_published, published_at),
    KEY idx_blog_cat (category_id),
    KEY idx_blog_status (status, published_at),
    KEY idx_blog_feat (is_featured, status)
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

-- ======================================================================
-- Suvastu Real Estate � Career & Job Application Management
-- ======================================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS career_settings (
    id          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    is_enabled  TINYINT(1) NOT NULL DEFAULT 1,
    updated_by  INT UNSIGNED NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_career_settings_admin FOREIGN KEY (updated_by)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO career_settings (id, is_enabled) VALUES (1, 1);

CREATE TABLE IF NOT EXISTS career_posts (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_title               VARCHAR(160) NOT NULL,
    department              VARCHAR(120) NULL,
    employment_type         VARCHAR(60) NULL,
    location                VARCHAR(120) NULL,
    vacancies               SMALLINT UNSIGNED NULL,
    short_description       VARCHAR(500) NULL,
    full_description        MEDIUMTEXT NULL,
    responsibilities        MEDIUMTEXT NULL,
    education_requirements  MEDIUMTEXT NULL,
    experience_requirements MEDIUMTEXT NULL,
    additional_requirements MEDIUMTEXT NULL,
    salary                  VARCHAR(190) NULL,
    benefits                MEDIUMTEXT NULL,
    application_email       VARCHAR(190) NOT NULL,
    application_deadline    DATE NOT NULL,
    publication_status      ENUM('draft','published','expired') NOT NULL DEFAULT 'draft',
    is_active               TINYINT(1) NOT NULL DEFAULT 1,
    created_by              INT UNSIGNED NULL,
    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_cp_status (publication_status, is_active),
    KEY idx_cp_deadline (application_deadline),
    KEY idx_cp_created (created_at),
    CONSTRAINT fk_cp_admin FOREIGN KEY (created_by)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE job_applications
    ADD COLUMN career_post_id       INT UNSIGNED NULL AFTER id,
    ADD COLUMN candidate_name       VARCHAR(120) NULL,
    ADD COLUMN candidate_email      VARCHAR(190) NULL,
    ADD COLUMN cv_file_name         VARCHAR(255) NULL,
    ADD COLUMN cv_storage_path      VARCHAR(255) NULL,
    ADD COLUMN application_status   ENUM('new','under_review','shortlisted','rejected','hired') NOT NULL DEFAULT 'new',
    ADD COLUMN email_delivery_status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
    ADD COLUMN email_sent_at        DATETIME NULL,
    ADD COLUMN email_last_error     VARCHAR(500) NULL;

ALTER TABLE job_applications
    MODIFY full_name    VARCHAR(120) NULL,
    MODIFY email        VARCHAR(190) NULL,
    MODIFY status       ENUM('new','reviewed','under_review','shortlisted','rejected','hired') NOT NULL DEFAULT 'new';

ALTER TABLE job_applications
    ADD KEY idx_ja_post (career_post_id),
    ADD KEY idx_ja_app_status (application_status),
    ADD KEY idx_ja_email_status (email_delivery_status),
    ADD CONSTRAINT fk_ja_post FOREIGN KEY (career_post_id)
        REFERENCES career_posts (id) ON DELETE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- client reviews & testimonials ----------
CREATE TABLE IF NOT EXISTS testimonials (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_name          VARCHAR(120) NOT NULL,
    client_designation   VARCHAR(160) NULL,
    client_photo         VARCHAR(255) NULL,
    project_id           INT UNSIGNED NULL,
    review_text          TEXT NOT NULL,
    rating               TINYINT UNSIGNED NOT NULL DEFAULT 5,
    review_date          DATE NULL,
    display_order        INT NOT NULL DEFAULT 0,
    status               ENUM('draft','published') NOT NULL DEFAULT 'draft',
    is_active            TINYINT(1) NOT NULL DEFAULT 1,
    created_by           INT UNSIGNED NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_t_status (status, is_active),
    KEY idx_t_order (display_order, id),
    KEY idx_t_project (project_id),
    CONSTRAINT fk_t_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE SET NULL,
    CONSTRAINT fk_t_admin FOREIGN KEY (created_by)
        REFERENCES admins (id) ON DELETE SET NULL,
    CONSTRAINT chk_t_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
