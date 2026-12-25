# Users and access

**Menu:** Users & Access → User Directory, and Roles & Permissions  
**Who:** Admin (`inventory.access_control.manage`)  
Warehouse Manager does not get this menu. They cannot grant themselves Admin from the warehouse screens.

Identity is Factor. Inventory stores the operational role and whether Inventory access is enabled. A directory row does not bypass Factor. An unlinked person cannot be assigned a working login.

## User Directory

Actions: **Add User**, **Manage** on a row, **Reload**, **Sync GRID IDs**.

Search, and filter Factor linked or not linked, and access enabled or no login. **Not yet linked** means there is no Factor identity yet.

### Add a user

1. Name, work email, and optional mobile. Brand and branch are read-only. They are the company context you are signed into.
2. Tick the local operational roles. Viewer starts ticked. Clear it if this person should not have a read role as well.
3. Digital access:
   - **No Inventory Login Yet** — the person exists for assignment later.
   - **Link Existing eFactor Account** — verify by email, GRID ID, Factor user ID, or mobile. You can enable access now.
4. Save.

Give one clear role. Combinations are allowed, and the highest Factor level among them wins for access level. A person who is both Operator and Warehouse Manager is treated as a manager and will see the supervisor queues. Do not add Operator on top of Manager to “let them count.” Managers post the audit. Operators count. Those buttons are split on purpose.

### Manage a user

See GRID ID and Factor user ID, link a verified identity, turn access on or off, and change role ticks. The helper says the role sets Inventory permissions, and enabling access stores the matching access level.

Change a person’s name, email, or company membership in Factor, then reload this directory. Inventory will not edit those fields.

**Sync GRID IDs** when Factor identities were updated and the directory still shows the old grid id.

## Roles and permissions

“These are the roles Inventory enforces. Assigning a role stores it on the user and sets the matching access level.”

Tabs: **Roles**, **Permissions**, **Users**. **Reload**. A link jumps to User Directory.

### Roles

The list is the ten labels. Aliases are not shown.

| Label | What they are for | Access level |
|---|---|---|
| Admin | Full control, including settings and user access | admin |
| Warehouse Manager | Masters, planning, reorder, reports, and the warehouse floor confirmation | manager |
| Operator | Receiving, picking, stock in and out, and counting | operator |
| Recovery Operator | Repair tasks only | viewer |
| QC Inspector | QC result, reject, and quarantine release | viewer |
| Logistics Coordinator | Challans, passes, and good-quantity returns. No approve, cancel, or gate exit | viewer |
| Gate Verifier | Confirm physical exit on an approved pass | viewer |
| Planner | Read dashboard, stock, and requests. Does not open Planning / Reorder | viewer |
| Viewer | Read dashboard, stock, and requests | viewer |
| Requester | Create and follow requests only | viewer |

You cannot rename these or add a permission the module does not already map. The Permissions tab is display-only: **Allowed** or **Not included**. The note says the policy is fixed, so the screen cannot grant a permission the module will ignore.

If the Planner description on the role card sounds broader than the menu, trust the menu. Planning stays with Warehouse Manager and Admin until the permission map itself changes.

### Users tab

One role dropdown and **Assign**. It updates this branch. The control stays disabled until the user is linked and active. Owner rows say owner access stays with that user. Unlinked rows say to link them in User Directory first.

Owner and admin can assign roles. A company owner keeps owner access even if you change their Inventory role ticks.

## A safe join

1. The person already exists in Factor for this company and branch.
2. Add or manage them in User Directory and link the identity.
3. Tick one role that matches the work.
4. Enable access.
5. Ask them to sign in and read back the sidebar before they touch stock.
6. Operator should see Inwards and Outwards tasks, not Confirm. Gate should see Gate Verification only. Requester should see Requests only.

Removing a role does not reverse stock they already posted. It only stops the next action.
