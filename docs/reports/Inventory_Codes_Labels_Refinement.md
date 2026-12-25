# Inventory Codes & Labels refinement

Date: 2026-11-21

## 1. Current implementation

Codes & Labels is `app/Views/Inventory/Pages/Identifiers/codes-labels.php`, backed by `InventoryIdentifierModel` and `api/v1/inventory/identifiers/*`. The canonical table is `inventory_identifiers`. Inwards V2 and Outwards V2 already read an active item-level code before showing an optional scan. They do not assign finished-goods codes by themselves.

## 2. Issues corrected

- Summary totals counted every barcode row for the brand. The registry filtered to `entity_type = item`, so the cards and the table described different populations.
- The registry count query was built with a single-quoted `\n`, so MySQL could fail the count while the row query still returned data. The chip could stay at 0 while rows were visible.
- Shortcut cards repeated the same destinations as the tabs.
- The registry listed identifier rows only, so finished goods without a code were missing.
- Saving could create a second active code on the same item, and a retired value was rejected with a generic duplicate message.
- Print was recorded as soon as the user asked to print. The browser dialog is not a confirmed print.

## 3. Files modified

- `app/Models/Inventory/InventoryIdentifierModel.php`
- `app/Models/Inventory/InventoryInwardsModel.php`
- `API/V1/Inventory/InventoryIdentifierApiController.php`
- `app/Config/Inventory_Routes.php`
- `app/Views/Inventory/Pages/Identifiers/codes-labels.php`
- `Inventory_Assets/js/codes-labels.js`
- `Inventory_Assets/css/codes-labels.css`

## 4. New files

- `docs/sql/optional_identifier_classification_review_20261121.sql`
- `docs/reports/Inventory_Codes_Labels_Refinement.md`

No new identifier table was added.

## 5. Count logic

The registry starts from active, non-archived finished goods and left-joins the preferred item barcode or QR.

Summary cards, all from that same finished-goods population:

- Finished Goods
- Codes Assigned: items with an active barcode or QR
- Not Assigned: finished goods with no active barcode or QR
- Needs Verification: active item codes that are not verified
- Active Codes: active item-level barcode and QR rows

Legacy batch, serial, warehouse and location identifiers stay in the database and are excluded from these cards. The review SQL lists them. It does not delete them.

## 6. Assignment workflow

Select a finished good, choose barcode or QR, generate or type a value, review the preview, then save. The default verification state is unverified. Verify is a separate registry action.

A second active code of the same type on the same item is rejected. A value already used by another record is rejected. A retired value must be replaced with a new generated value.

Creating an item still does not assign a code.

## 7. Labels and scanning

Label sizes are 50×25 mm, 38×25 mm and 70×40 mm. Print layout opens a page at that size and does not write a print event. Confirm print records the event, copies, template and size. History reads `inventory_identifier_events`.

Scan resolves the brand-scoped code and shows the finished good, SKU, type, assignment, verification and brand. Unknown codes, retired codes, unverified codes and conflicting active codes are returned as not usable. A scan does not grant access outside the existing identifier permission check.

## 8. Inwards and Outwards

Inwards shows the optional finished-goods scan only when `itemIdentifier()` returns an active barcode or QR. Raw materials and packaging materials do not receive that prompt. Quantity receiving stays available when no code is assigned.

Outwards already limits the optional scan to an active barcode or QR on a finished good. That query was not changed.

Serial and batch traceability flags were not rewritten.

## 9. Database changes

None. No migration is required.

## 10. SQL

`docs/sql/optional_identifier_classification_review_20261121.sql` is a review script only. It was not executed.

## 11. Tests

PHP syntax checks passed for the model, inwards model, API controller, route file and view.

Not run in a browser: registry filters, generate, duplicate rejection, verify, label preview, print confirmation, scan, light/dark mode, and a live Inwards or Outwards document. A physical printer was not used.

## 12. Server deployment file list

- `app/Models/Inventory/InventoryIdentifierModel.php`
- `app/Models/Inventory/InventoryInwardsModel.php`
- `API/V1/Inventory/InventoryIdentifierApiController.php`
- `app/Config/Inventory_Routes.php`
- `app/Views/Inventory/Pages/Identifiers/codes-labels.php`
- `Inventory_Assets/js/codes-labels.js`
- `Inventory_Assets/css/codes-labels.css`

Do not deploy the review SQL as a migration.
