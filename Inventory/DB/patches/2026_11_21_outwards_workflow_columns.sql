-- Outwards V2 workflow columns. Existing issue rows keep their stock state.
-- Database: inventory_db only.

USE inventory_db;

ALTER TABLE inventory_outward_issues
  ADD COLUMN work_state varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available' AFTER status,
  ADD COLUMN claimed_at datetime DEFAULT NULL AFTER assigned_user_id,
  ADD COLUMN submitted_by_user_id bigint unsigned DEFAULT NULL AFTER claimed_at,
  ADD COLUMN submitted_at datetime DEFAULT NULL AFTER submitted_by_user_id,
  ADD COLUMN reviewed_by_user_id bigint unsigned DEFAULT NULL AFTER submitted_at,
  ADD COLUMN reviewed_at datetime DEFAULT NULL AFTER reviewed_by_user_id,
  ADD COLUMN review_note varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER reviewed_at;

UPDATE inventory_outward_issues
SET work_state = CASE
  WHEN status = 'posted' THEN 'posted'
  WHEN status = 'cancelled' THEN 'cancelled'
  WHEN assigned_user_id IS NOT NULL AND status IN ('draft','picking') THEN 'in_progress'
  ELSE 'available'
END;

CREATE TABLE IF NOT EXISTS inventory_outward_task_events (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  brand_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  branch_id varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  outward_id bigint unsigned NOT NULL,
  action varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  from_state varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  to_state varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  from_user_id bigint unsigned DEFAULT NULL,
  to_user_id bigint unsigned DEFAULT NULL,
  actor_user_id bigint unsigned DEFAULT NULL,
  reason varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY idx_outward_task_events (outward_id, brand_id, branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
