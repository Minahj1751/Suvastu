-- ======================================================================
-- Suvastu Real Estate — Career & Job Application Management upgrade
-- Safe to run on existing installs: CREATE TABLE IF NOT EXISTS only,
-- ALTERs are applied by tools/migrate.php which skips "already exists"
-- errors. NEVER drops or modifies existing data.
-- ======================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- career page on/off switch ----------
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

-- ---------- job circulars ----------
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

-- ---------- job applications ----------
-- The pre-existing job_applications table (unused by any code until now)
-- keeps its legacy columns for backward compatibility; they stay NULL for
-- rows written by the career feature. New spec columns are added below.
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
