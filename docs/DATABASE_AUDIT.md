# DATABASE AUDIT — Suvastu Real Estate

Date: 2026-12-20

## Existing schema (`database/schema.sql`, MySQL 5.7+/MariaDB 10.3+, InnoDB, utf8mb4)

| Table | Purpose | Key columns |
|---|---|---|
| `admins` | Admin + super_admin accounts | role ENUM(admin,super_admin), status, last_login_at |
| `projects` | Project CMS | category ENUM(residential,commercial,residential_commercial), status ENUM(ongoing,upcoming,completed), is_published, slug UNIQUE, cover_image, created_by FK→admins |
| `project_images` | Gallery | project_id FK CASCADE, image_path, alt_text, sort_order |
| `landowner_queries` | Land enquiries | status ENUM(new,contacted,in_progress,closed), land_size/unit, map_location, ip_hash |
| `password_reset_otps` / `password_reset_tokens` / `session_versions` | Auth support | FK→admins CASCADE |
| `audit_logs` | Activity trail | actor FK SET NULL, action, target, metadata JSON |
| `site_settings` | Key/value settings | updated_by FK SET NULL |

Constraints: FKs present, unique slugs/emails, composite indexes on list filters. No soft-delete. Timestamps on all content tables.

## Gaps vs. requirements
Missing entirely: `units`, `project_floor_plans`, `project_brochures` (can fold into media), `services`, `landmarks`, `reviews`, `news`, `events`, `blog_posts`, `careers`, `job_applications`, `leads`, `lead_notes`, `lead_followups`, `contact_submissions`, `media`, `website_settings` (covered by `site_settings`), `roles`/`permissions` (RBAC is hardcoded 2-role — acceptable, document it).

`projects` lacks: tagline, unit_sizes, storeys, is_featured, meta_title/meta_description, map_embed URL, brochure_path, sort_order.

## Migration policy
- **Additive only.** New tables via `database/upgrade-2026-12.sql` (CREATE TABLE IF NOT EXISTS). New `projects` columns via `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` guarded by information_schema checks in `tools/migrate.php` (MySQL 8 / MariaDB 10.x support; fallback: plain ALTERs documented for older MariaDB).
- No existing records are modified or deleted. `landowner_queries` is kept and folded into the new `leads` view (source = landowner) rather than migrated destructively — a compatibility view/union is used in admin.
- Enum extensions (`completed` already exists in projects.status; leads get their own status ENUM).

## New tables (planned)
`leads` (CRM pipeline), `lead_notes`, `lead_followups`, `contact_submissions` (or merge into leads with source=contact), `units`, `services`, `landmarks`, `reviews`, `news`, `events`, `blog_posts`, `careers`, `job_applications`, `media`. See `upgrade-2026-12.sql`.
