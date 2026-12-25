# Item Masters

**Menu:** Setup / Masters → Item Masters  
**Who:** Admin and Warehouse Manager (`inventory.masters.items.manage` or `inventory.masters.manage`)  
**Title:** Item Masters — “Manage your item catalogue, categories, units and import settings.”

Operators can see item data where a stock screen needs it. They do not get this menu. Viewers can see master data through stock and lookup. They do not edit it.

Tabs: **Items**, **Categories**, **Units**, **Import / Export**.

Header actions follow the tab: Sample Template, Export, Import, Reload, and Add Item, Add Category, Add Unit, or Choose File.

Attributes, templates, and product families are not part of this screen. Older routes for them still exist and are not the catalogue you maintain.

## Before the first item

1. Add at least one **category**.
2. Add at least one **unit** (pieces, kg, litre).
3. Then add items, or import them.

A save refuses an item that has no category or no stock unit. Every item is quantity-based.

## Categories

**Add Category.** Name is required. Code, parent category, description, and status (Active or Inactive) are optional. Parent is how you group a category under another one. Inactive categories should not be used for new items.

## Units

**Add Unit.** Unit name and short name are required. Quantity type is **Decimal** or **Whole number**. Status is Active or Inactive. A conversion count shows units that point at a base unit. Stock posts in the item’s stock unit. Do not rely on a hidden conversion to fix a receipt that was counted in the wrong unit. Receive in the stock unit.

## Items

Search by name, code, or SKU. Filter by category and by Active, Inactive, or Draft. Shortcuts: Draft Items, Low Stock, Missing Category Mapping, Recently Updated.

Cards: Total Items, Active Items, Manufactured, Available Quantity.

### Create or edit

**Create Item** opens the drawer.

| Field | Rule |
|---|---|
| Item name | Required |
| Item type | Raw Material, Finished Goods, or Packaging Material |
| Supply method | Purchased, Manufactured, or Purchased or Manufactured |
| Category | Required |
| Stock unit | Required |
| Status | Active or Inactive. New items default to Active |
| Description, item code, SKU | Code is generated if you leave it blank |
| Standard cost, selling price | Used by valuation and reports |
| HSN / SAC, tax category | Reference for tax documents |

**Save Item.** Inactive items cannot be used for stock posting. The message is “Item is not active.”

Finished goods can also open **Codes & Labels**. Barcode and QR are optional and only for finished goods. Raw materials and packaging do not need a code.

**Draft** is a list filter and a shortcut. The create form itself offers Active or Inactive, not a Draft status you pick at save time.

### The item record

**Back to List**, **Edit Item**, **Manage Codes**.

Tabs: Overview, Identification, Stock, BOM, Suppliers, Activity.

Identification repeats the rule: raw materials and packaging do not need a barcode or QR. Stock shows balances. BOM links to the recipe when the item is manufactured. Activity is the change trail.

## Import and export

**Import / Export** runs in four steps: **1 Upload**, **2 Check Data**, **3 Preview**, **4 Import**.

Choose the file. Set:

- Default item type: Finished Goods, Raw Materials, or Packaging Materials
- Existing items: **Skip existing** or **Update existing**
- Default unit
- **Post opening stock:** No — items only, or Yes — post opening quantity

If you post opening stock, you also set the opening date, warehouse, and stock location. That writes a real balance. Leave it on No when you only want the catalogue.

**Sample Template** downloads `Inventory_Items_Import_Template.xlsx`.

Required columns: **ITEM NAME**, **CATEGORY**, **UNIT**.  
Optional: ITEM CODE, ITEM TYPE, SUPPLY METHOD, COST, OPENING QTY, STATUS, SKU, DESCRIPTION, HSN / SAC, SELLING PRICE, REORDER LEVEL.

STATUS blank saves as Active. OPENING QTY is ignored unless Post opening stock is Yes. Barcode, QR, and old batch or serial columns are ignored.

Export downloads the current catalogue. Use it as a backup before a large update.

## What this screen does not do

Saving an item does not receive goods. A reorder level on the import is a number on the item. Warehouse reorder rules, which drive Low Stock and purchase suggestions, are maintained under Planning / Reorder.
