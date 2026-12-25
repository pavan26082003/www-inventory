# UI_TEST_NOTES.md — Phase 6 (code + structure review; browser screenshots not captured in this pass)

| Page | Sidebar | API wired | Notes |
|------|---------|-----------|-------|
| Item Masters | Yes | Yes | v2 sectioned workspace |
| BOMs | Yes (Production) | Yes | Draft FG-MOTOR BOM still in UI until fixed/approved |
| Request Center | Yes | Yes | Supply-plan actions present |
| Inbound Deliveries | Yes | Yes | Receiving validation preserved; help text still says “locked” while rows editable (**UI-only**) |
| Purchase Returns / PRN | **Missing nav** | Yes | Reach via `?page=purchase-returns` |
| Outbound Deliveries | Yes | Yes | Outbound Ops Phase 2 |
| Gate Pass | Yes | Yes | No stock movement alone |
| Proof of Delivery | Yes | Yes | |
| Live Tracking | Yes | Uses outbound list | Status UI only; no GPS; Config demo Leaflet unused |
| Stock Transfer | Stock Control nav | Yes | Scenario 10 |

Design tokens (inventory shell): Outfit + accent `#3742FA` in module CSS variables — full visual regression needs browser pass in Agent mode with screenshots.
