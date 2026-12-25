# Attendance Settings V1 retired (2026-12-09)

## Decision

**Yes — V1 is retired from the product surface.**

Canonical route: `#attendance-settings` → V2 workspace (`attendance/settings-v2/index.php`).

Legacy hash `#attendance-settings-v2` remains as a bookmark alias to the same page.

## What was done

- `attendance_settings()` now renders the V2 workspace (no longer `attendance/settings.php`).
- Sidebar shows a single **Attendance Settings** entry.
- V2 banner no longer links to legacy UI.
- `settings.php` retained on disk only for emergency rollback; not routed.

## Still deferred (product gaps, not V1 UI gaps)

- Configurable multi-stage approval engine
- Payroll-connected custom deductions/bonuses
- Full arbitrary `weekly_offs` pattern editor

## Rollback

Point `attendance_settings()` back to `$this->page('attendance-settings')` and restore the Legacy nav link if needed. The V1 view file was not deleted.
