# Codes and labels

**Menu:** Codes & Labels  
**Who can open it:** anyone with `inventory.identifier.view` or `inventory.identifier.manage`  
**Who can change codes:** Admin, Warehouse Manager, and Operator (`inventory.identifier.manage`)  
**Title:** Codes & Labels — “Assign, verify, print and scan Barcode or QR identifiers without creating a separate stock system.”

Viewers can open identifiers in lookup. They do not manage codes unless that permission is added, and the viewer role does not include manage.

A code does not create stock and does not change on-hand quantity. It identifies a finished good, a warehouse, or a location so a scanner can find the record.

## What you can assign

Code types on the screen: **Barcode** and **QR Code**. RFID is not a choice here. Older RFID pages redirect away.

Targets:

- **Item (shared quantity code)** — scan once, then type the quantity
- **Serial unit** — a unique code for one unit
- **Batch / lot**
- **Warehouse**
- **Location**

New item codes can be assigned to finished goods. Raw materials and packaging do not get a barcode or QR from the item form. A second active barcode or QR on the same finished good is rejected. The save tells you to retire or replace the existing one. The live page does not include a Replace button. Replacement exists on the API. On the screen you deactivate the old code and assign a new one.

## The page

Buttons: **Reload**, **Assign Code**.

Cards: Total Codes, Operational (“Active and verified”), Needs Verification, Print Events.

Shortcuts: Shared Item Codes, Unique Unit Codes, Labels, Scan & Lookup.

Tabs: **Code Registry**, **Assign / Generate**, **Labels**, **Scan & Lookup**.

### Code Registry

Filter by Barcode or QR, by target, by status (Active, Inactive, Retired, Lost, Damaged), and by verification (Verified or Unverified).

Row actions that are actually on the screen:

- **Verify** or **Mark unverified**
- **Record print**
- **Activate** or **Deactivate**

Deactivate sets the code Inactive. There is no Lost, Damaged, Retired, or Replace button on the row, even though those statuses can appear in the filter if a code was stored that way.

### Assign / Generate

1. Choose Barcode or QR.
2. Choose the target type and search the item, unit, batch, warehouse, or location.
3. Leave the value blank and use **Generate**, or paste a value you already printed.
4. Pick a label template: Item Standard, Batch Standard, Serial Compact, Warehouse Standard, or Location Compact.
5. Set verification to **Verified / ready to scan** or **Unverified**.
6. Tick **Primary code for this target** when this should be the one scanners prefer.
7. **Save Assignment**.

### Labels

**Record Print** writes a print event for one copy and increases the print count. It does not open a printer dialog. Print from your own label tool, then record that you printed, so the registry shows the event.

### Scan and lookup

“USB/Bluetooth scanners work here as keyboard input.” Scan or type the exact code and choose **Lookup**. The match is exact.

## Daily use

1. Create the finished good in Item Masters.
2. Assign one primary barcode or QR and mark it verified when the printed label matches.
3. Record the print.
4. On the floor, scan into Scan & Lookup before you argue with a balance. The code finds the item. Current Stock shows the quantity.

Do not create a second active code for the same finished good because a label was damaged. Deactivate the old one, then assign the replacement.
