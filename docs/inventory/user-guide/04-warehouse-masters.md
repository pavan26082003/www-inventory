# Warehouse Masters

**Menu:** Setup / Masters → Warehouse Masters  
**Who:** Admin and Warehouse Manager  
**Title:** Warehouse Masters

Direct addresses for “warehouses” or “locations” open this same page. Operators do not see the menu.

Buttons: **Refresh**, and **Add Warehouse** (the button becomes **Add Location** on the Locations tab).

Cards: Total Warehouses, Operational, Storage Locations, Available Stock.  
Shortcuts: Operational Warehouses, Needs Setup, Default Warehouses, Storage Locations.  
Tabs: **Warehouses**, **Locations**. Filter: Active or Inactive.

## Add a warehouse

**Add Warehouse** is “basic facility details only.”

| Field | Rule |
|---|---|
| Name | Required |
| Code | Short code used on documents |
| Branch | Required. The Factor branch this warehouse belongs to |
| Purpose | Standard warehouse, Production store, or Returns store |
| Address | Optional |

**Save Warehouse.** Status is kept on the record. The form does not ask you to pick it.

A warehouse is **operational** only when it is Active and it has both receiving staging and outbound staging. Until then the shortcut calls it **Needs Setup** and the label is “System staging required.”

Those staging locations are created for the system. You do not edit them as normal bins. People put stock in Floor, Zone, Rack, Shelf, Bin, or Pallet locations. Receiving and shipping pass through staging automatically.

## Add a location

On the Locations tab, **Add Location**. Copy: “Normal stock location; staging is automatic.”

| Field | Rule |
|---|---|
| Warehouse | Required |
| Name | Required |
| Code | Optional |
| Type | Floor Position, Zone, Rack, Shelf, Bin, or Pallet Position |

**Save Location.** List statuses are Active and Inactive.

Put accepted receipts into an active stock-holding location. Inwards will refuse quarantine, QC-hold, receiving staging, and outbound staging as the destination for accepted goods. Those special locations are for damage, QC, and the system’s own staging.

## Warehouse and location detail

Warehouse tabs: Overview, Locations, Stock, Activity.  
Location tabs: Overview, Stock, Activity.

Use Stock on the warehouse when you want the balances in that building. Use Current Stock under Stock Control when you want the branch-wide picture.

## Opening stock

Opening stock is not a tab on this page and it is not in the sidebar. The page title is **Opening Stock** (shell title **Opening Balances**). People who can maintain masters can open it.

**Post Opening Stock** asks for opening date, warehouse, location, item, quantity, unit cost, an internal batch number, expiry, serial numbers, and remarks. It posts immediately into a voucher, the ledger, and the balance. The row is marked **posted** and cannot be edited. Later corrections use an adjustment, not a second edit of the opening line.

You can also post opening quantity from Item Masters → Import when you choose **Post opening stock = Yes**. Do one or the other for a given item and location. Doing both doubles the balance.

## Suggested setup

1. Create the warehouse on the correct branch and set its purpose.
2. Wait until it shows operational, which means staging exists.
3. Add the bins people will actually count.
4. Post opening stock once, or import it once.
5. Then start Inwards and Requests against those locations.
