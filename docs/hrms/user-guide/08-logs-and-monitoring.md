# Logs and monitoring

**Menu:** Logs & Monitoring

This group is hidden unless the server environment variable `HRMS_SHOW_LOGS_MONITORING` is true. The product default is false, so most companies never see the menu. Turning it on is a server change, not a checkbox in Settings.

When it is on, each page still needs its own permission.

| Screen | Permission | What you use it for |
|---|---|---|
| Device Logs & Health | `device_logs.view` or `logs.device.view` | See whether attendance devices are actually delivering data. |
| Sync Runs | A sync-run permission, or the device-log permission | See each import: success, partial, or failed. |
| Face Logs | `face_logs.view` or `logs.face.view` | Review face and import match attempts. |
| Admin Activity Logs | `activity_logs.view`, `user_activity_logs.view`, or `logs.activity.view` | Audit who changed HRMS records. |

Standard roles in the current matrix do not list these log permissions. After the menu is enabled, an administrator still has to grant them.

## Device Logs & Health

“Monitor attendance devices by checking whether attendance data is actually arriving, when sync last ran, and which devices need operational review.”

- **Online** means attendance data was received.
- **Offline** means no recent attendance data.

Actions: **Refresh**, **Run Attendance Sync**.

There is no separate Devices page under Attendance. Provisioning APIs exist for integrators. Day-to-day health is this screen.

## Sync Runs

“Track every attendance import run” and whether device or API data reached HRMS.

Statuses: **Successful**, **Partial Review**, **Failed Runs**.

Actions: **Refresh**, **Run Attendance Sync**.

If Daily Attendance is empty and employees say they punched on a wall device, open Sync Runs before you enter the day manually. A failed run means the punches may still be on the device.

## Face Logs

“Review face/import attendance records, confidence score, failed matches, manual review records, and linked attendance punches.”

Counts: **Total Attempts**, **Matched**, **Low Confidence**.

Actions: **Refresh**, **Export CSV**, **Sync Face API**.

Low confidence is a review item. It is not, by itself, a failed attendance day. Open the linked punch before you change the daily row.

## Admin Activity Logs

“Audit trail for HRMS user actions, record changes, IP/device details, and sensitive activity review.”

Actions: **Refresh**, **Export CSV**.

Use this when you need to see who deactivated an employee, who changed a role, or who approved a correction. Employee-record Activity on Employee Details is the narrower trail for one person. This page is the company trail.

## How to work a device problem

1. Confirm Logs & Monitoring is enabled and you can open Device Logs.
2. See whether the device is offline.
3. Open Sync Runs for the last attempt and read the status.
4. **Run Attendance Sync** once, then refresh Daily Attendance.
5. If the run failed and people are waiting, HR enters the affected days in Manual Attendance with the reason **Device offline** or **Attendance system unavailable**.
6. Record the incident in your own operations notes. The activity log will show the manual entries.
