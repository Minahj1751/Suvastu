-- ======================================================================
-- Suvastu Real Estate — Client Reviews & Testimonials upgrade
-- Safe to run on existing installs: CREATE TABLE IF NOT EXISTS only.
-- NEVER drops or modifies existing data.
-- ======================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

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

SET FOREIGN_KEY_CHECKS = 1;
