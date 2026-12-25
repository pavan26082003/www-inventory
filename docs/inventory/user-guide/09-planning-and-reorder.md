# Planning and reorder

**Menu:** Planning / Reorder  
**Who:** Admin and Warehouse Manager

The Planner role’s description says they review demand and replenishment. The permission map does not include `inventory.planning.view`, `inventory.planning.manage_rules`, or `inventory.planning.send_suggestion`. The Planning menu needs one of those. In the current module, Planner does not open these screens. The dashboard tells them that planning changes stay with the manager.

| Screen | Permission |
|---|---|
| Low Stock | `inventory.planning.view` |
| No Movement | `inventory.planning.view` |
| Reorder Rules | `inventory.planning.manage_rules` |
| Purchase Suggestions | `inventory.planning.send_suggestion` or manage rules |

Admin and Warehouse Manager have all three.

## Reorder rules first

**Reorder Rules** — “Define item and warehouse reorder levels before low-stock alerts and purchase suggestions are generated.”

**New Rule.** A save requires:

- reorder level at least the minimum quantity
- maximum quantity at least the reorder level, when you set a maximum

Cards: total rules and active rules. Toggle a rule off when the item is seasonal and you do not want alerts.

Without a rule, Low Stock can still use the reorder level stored on the item. A warehouse rule wins over the item level when both exist. A row with no rule is labelled **Rule Missing**. Set the rule before you trust the suggestion quantity.

## Low Stock

“Monitor items below reorder point and convert shortages into purchase suggestions.”

Cards: Low Stock Items, Critical / Out, Shortage Qty, Reorder Value.

A row is low when available quantity is at or below the reorder level. Status labels: Healthy, Rule Missing, Out of Stock, Critical, Low.

Suggested quantity uses maximum stock when that is set, otherwise the minimum order quantity, otherwise the shortage itself. The method label is **Fixed Qty** when a minimum order quantity is set, and **Max Stock** otherwise.

**Create Suggestions** turns the shortage rows into purchase suggestions. It does not order anything and it does not change stock.

## No Movement

“Stock that still has quantity on hand and has not moved for a long time.”

Idle means no stock in, stock out, transfer, adjustment, or issue in the window. Windows: 30, 60, 90 (the default), 180, or 365 days.

Bands: Watch, Slow (90–179 days), Dormant (180 or more), No movement (365 or more), or “No recorded movement.”

Cards: Idle Items, Slow, Dormant, Idle Value. **Export** downloads the list.

Use this to find stock that should be written down, relocated, or stopped from repurchase. It does not post an adjustment. A manager who decides the stock is obsolete uses Stock Adjustment with reason Obsolete, after reading the ledger.

## Purchase suggestions

“Review computed buy plans, approve suggested quantities, and create ERP requests for Procurement.”

Buttons: **Generate**, **Send Ready**, and in the drawer **Send to Procurement**.

Status labels: Draft, Approved (stored as open), Sent to Procurement, Closed, Cancelled. The “Approved” card means “ready for handoff.”

1. **Generate** builds suggestions from the current rules and balances.
2. Review the quantity. Change it if the suggestion over-buys.
3. **Send Ready** or **Send to Procurement** creates an ERP request of type reorder purchase request and marks the suggestion sent to procurement.

Sending does not receive the goods. When the purchase arrives, use Inwards. Procurement’s own statuses (waiting, accepted, rejected, in progress) show on the request bridge, not as stock.

## A weekly planning pass

1. Open Reorder Rules and fix anything marked missing on Low Stock.
2. Open Low Stock and create suggestions for what you intend to buy.
3. Open Purchase Suggestions, trim quantities, and send the ready ones.
4. Open No Movement before the next buy, so you do not repurchase dormant stock.
5. Leave the Planner role as a reader unless an admin later extends that permission map. Today, do not assign Planner and expect this menu.
