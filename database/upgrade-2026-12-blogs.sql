-- Blogs module: categories + publishing fields on the existing blog_posts table.
-- Safe to run on existing installs: CREATE TABLE IF NOT EXISTS only, duplicate
-- columns/keys are skipped by tools/migrate.php. Never deletes data.

-- ---------- blog categories ----------
CREATE TABLE IF NOT EXISTS blog_categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    slug        VARCHAR(140) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_blog_cat_slug (slug),
    KEY idx_blog_cat_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- blog_posts additions (one per statement so partial progress is kept) ----------
ALTER TABLE blog_posts ADD COLUMN category_id INT UNSIGNED NULL AFTER slug;
ALTER TABLE blog_posts ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'draft' AFTER is_published;
ALTER TABLE blog_posts ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER is_published;
ALTER TABLE blog_posts ADD KEY idx_blog_cat (category_id);
ALTER TABLE blog_posts ADD KEY idx_blog_status (status, published_at);
ALTER TABLE blog_posts ADD KEY idx_blog_feat (is_featured, status);

-- Backfill status from the legacy is_published flag (idempotent).
UPDATE blog_posts SET status = 'published' WHERE is_published = 1 AND status = 'draft';
UPDATE blog_posts SET status = 'unpublished' WHERE is_published = 0 AND status = 'published';
