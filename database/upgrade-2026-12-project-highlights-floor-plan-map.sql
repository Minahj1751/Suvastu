-- Adds optional project highlight, floor plan and Google Maps fields.
-- Each column is checked first so this migration is safe to rerun.
SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'building_type');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN building_type VARCHAR(255) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'facing');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN facing VARCHAR(255) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'land_size');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN land_size VARCHAR(255) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'apartment_size');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN apartment_size VARCHAR(255) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'bedrooms');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN bedrooms VARCHAR(100) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'bathrooms');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN bathrooms VARCHAR(100) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'balconies');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN balconies VARCHAR(100) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'available_floors');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN available_floors TEXT NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'expected_handover');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN expected_handover VARCHAR(100) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'floor_plan_image');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN floor_plan_image VARCHAR(255) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;

SET @suvastu_column_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'projects' AND column_name = 'google_map_embed_url');
SET @suvastu_migration_sql = IF(@suvastu_column_exists = 0, 'ALTER TABLE projects ADD COLUMN google_map_embed_url VARCHAR(2000) NULL', 'SET @suvastu_migration_noop = 1');
PREPARE suvastu_migration FROM @suvastu_migration_sql;
EXECUTE suvastu_migration;
DEALLOCATE PREPARE suvastu_migration;
