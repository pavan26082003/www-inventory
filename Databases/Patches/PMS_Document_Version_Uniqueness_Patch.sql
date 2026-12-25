-- =====================================================================
-- PMS Document Version Uniqueness Patch (Prompt 3 — Collaboration & Content)
--
-- Database : project_management_db
-- Table    : pm_documents
-- Purpose  : Guarantee that a document version chain can never allocate the
--            same version number twice.
--
-- WHY THIS IS REQUIRED
--   Document versions are rows in pm_documents chained by root_document_id +
--   version_no. Prompt 3 moved the version-number allocation inside the write
--   transaction under `SELECT MAX(version_no) ... FOR UPDATE`
--   (ProjectManagementModel::createDocumentVersion), which serialises normal
--   concurrent uploads. The existing index idx_pm_documents_root_current
--   (brand_id, root_document_id, is_current, version_no) is NON-UNIQUE, so the
--   database itself still accepts a duplicate (document, version) pair if any
--   future code path, import, or manual INSERT bypasses that lock. This patch
--   adds the missing constraint so the invariant is enforced by the schema.
--
-- SCOPE     : One index. No data is modified. No table is dropped or recreated.
-- ROLLBACK  : ALTER TABLE pm_documents DROP INDEX uq_pm_document_version;
-- COMPAT    : MySQL 5.7+ / MariaDB 10.2+. Safe on an empty or populated table
--             provided the preflight below returns zero rows.
-- =====================================================================

-- ---------------------------------------------------------------------
-- STEP 1 — PREFLIGHT (run first, must return ZERO rows)
--
-- If this returns rows, DO NOT apply STEP 3. Resolve the duplicates first:
-- decide which row is the real version, then renumber or archive the other.
-- ---------------------------------------------------------------------
SELECT brand_id,
       root_document_id,
       version_no,
       COUNT(*) AS duplicate_rows,
       GROUP_CONCAT(id ORDER BY id) AS document_ids
FROM pm_documents
WHERE root_document_id IS NOT NULL
GROUP BY brand_id, root_document_id, version_no
HAVING COUNT(*) > 1;

-- ---------------------------------------------------------------------
-- STEP 2 — PREFLIGHT (informational; rows here indicate a broken chain)
--
-- A NULL root_document_id means the v1 backfill never landed. Such a row can
-- never be superseded, because `WHERE root_document_id = ?` never matches NULL.
-- Prompt 3 added a verification + retry for this in createDocument(), but any
-- pre-existing rows must be repaired manually with:
--     UPDATE pm_documents SET root_document_id = id
--      WHERE root_document_id IS NULL AND id = <id>;
-- ---------------------------------------------------------------------
SELECT id, brand_id, project_id, document_title, version_no, is_current
FROM pm_documents
WHERE root_document_id IS NULL;

-- ---------------------------------------------------------------------
-- STEP 3 — APPLY (only when STEP 1 returned zero rows)
--
-- Idempotent: the index is created only when it does not already exist, so
-- re-running this patch is harmless.
-- ---------------------------------------------------------------------
SET @index_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'pm_documents'
      AND INDEX_NAME = 'uq_pm_document_version'
);

SET @ddl := IF(
    @index_exists = 0,
    'ALTER TABLE pm_documents ADD UNIQUE INDEX uq_pm_document_version (brand_id, root_document_id, version_no)',
    'SELECT ''uq_pm_document_version already exists; nothing to do.'' AS patch_status'
);

PREPARE apply_patch FROM @ddl;
EXECUTE apply_patch;
DEALLOCATE PREPARE apply_patch;

-- ---------------------------------------------------------------------
-- STEP 4 — VERIFY
-- ---------------------------------------------------------------------
SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'pm_documents'
  AND INDEX_NAME = 'uq_pm_document_version'
ORDER BY SEQ_IN_INDEX;
