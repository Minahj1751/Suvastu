-- Blog gallery: JSON array of additional image paths shown on the article page.
-- Safe to run on existing installs: duplicate columns are skipped by tools/migrate.php.

ALTER TABLE blog_posts ADD COLUMN gallery MEDIUMTEXT NULL AFTER image_path;
