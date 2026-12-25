# BOM Masters

**Menu:** Setup / Masters → BOM Masters  
**Who:** Admin and Warehouse Manager  
**Title:** BOM Masters — “Create and maintain production and packaging material requirements.”

Operators do not see this menu. Viewers and planners can be granted a readiness view. They do not get the New BOM button unless they can manage items.

Tabs: **Production BOM** and **Packaging BOM**. **Refresh**, then **New Production BOM** or **New Packaging BOM**.

Saving a BOM does not move stock. The screen says so on both editors. Components are consumed later, when a production issue or a confirmed outward posts them. This module does not deduct the recipe at save time.

## Production BOM

Catalogue: **Production BOM Catalogue**.

Cards: Manufactured Items, BOM Ready, Need BOM, BOM Coverage.  
Shortcuts include Needs BOM (manufactured items that still need a recipe) and BOM Ready (items with an approved recipe).  
Filter: all manufactured items, BOM ready, or need BOM.

Columns: finished item, BOM reference, category, unit, components, readiness, actions. A missing recipe shows **Not created**. Ready means the BOM is active and has an approved version.

### Create one

1. **New Production BOM**. The badge starts as **Draft**.
2. Pick a manufactured item. Set output quantity, BOM code, and BOM name.
3. **Add Component** or **Blank row**. Each row has component, unit, quantity, and wastage percent.
4. **Save as Draft** if the recipe is not finished.
5. **Save & Activate** when it is. That saves, submits the draft, and approves the version that is under review. There is no separate Submit or Approve button.

Version words the editor uses: **draft**, **under_review**, and approved or active.

If you edit a version that is not a draft, Inventory either returns an under-review version to draft or creates a new version. Do that when the recipe changes. Do not expect the old approved version to keep matching the edit.

Costing on the editor is read-only and shows “Not available for this draft.” Notes and attachments say no attachment workflow is configured. Keep the recipe in the component lines.

## Packaging BOM

Catalogue: **Packaging BOM Catalogue**.

Cards: Packaging BOMs, Active, Draft, Inactive.  
Filter: Active, Draft, Inactive.  
Columns: packaging BOM, product, version, materials, status, actions.

1. **New Packaging BOM**. Badge **Draft**.
2. Select packaging materials from Item Masters. Those items must already exist as Packaging Material.
3. **Save as Draft** or **Save & Activate**.

The route states that packaging recipes do not post stock. Activating the recipe only makes it the current packaging definition.

## Who maintains this

Warehouse Manager and Admin. A planner can see readiness where that view permission exists. They cannot activate a recipe with the current planner permission set.

Create the finished item and the components in Item Masters first. A BOM cannot invent an item.
