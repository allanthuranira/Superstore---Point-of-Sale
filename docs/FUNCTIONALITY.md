# Functionality Explained

## 1. Items & stock — the foundation
Every product you sell is an **item** with these editable fields:

| Field | What it does |
|---|---|
| Name | e.g. "Cooking Oil 1L", "Tissue", "Bar Soap", "Milk 500ml", "Books", "Pens" |
| Category | Groups items (Groceries, Toiletries, Dairy, Stationery…) — fully editable |
| Unit of measure | ltr, kg, dzn, ctn, sack, pcs — **or any custom unit you add yourself** |
| Buying price | What you pay per unit — updated automatically by Purchases |
| Selling price | What you charge per unit — pre-filled at sale time, overridable per sale |
| Opening stock | Quantity you start with when the item is created |
| Reorder level | When stock falls to this level the item appears on the low-stock alert list |

Items can be **edited, deactivated, or deleted** (deletion is only allowed when the item has no
sales/purchase history, to protect your records).

## 2. Fully customisable units of measure
The system ships with common units (Litre, Kg, Dozen, Carton, Sack, Piece, Pack, Bottle, Tin,
Box, Bag, Tray), but **you can add, rename or delete any unit** from the
**Units of Measure** page — crates, bales, jerricans, gallons, bundles, whatever you trade in.
No code changes, ever. A unit that is still in use by items is protected from deletion.

## 3. Purchases / Stock In — how buying prices stay accurate
When stock arrives from a supplier you record: item, quantity received, buying price per unit.

The system recalculates the item's **weighted-average cost**:
```
new average cost = (old stock × old avg cost + new qty × new cost) ÷ (old stock + new qty)
```
This means if cooking oil cost 180 last month and 200 this month, the profit on every sale
reflects the *real blended* cost — not a stale price. You can also update the selling price
during restocking.

## 4. Sales (Point of Sale) — retail & wholesale with portions
The **Point of Sale** screen works like a flexible till built for both retail and wholesale trade:

1. **Pick an item** — the selling price auto-fills and current stock is shown, but the price field
   is **fully editable per sale**: if market supply drops and you must sell above the set price,
   or you want to discount below it, just type the price. Leave it blank to use the standard price.
2. **Choose quantity and portion** — sell a **Full** unit (×1), a **Half** (×½) or a **Quarter** (×¼)
   of it. Example with an item stocked in dozens: Qty 1 × Full = 1 dozen, Qty 1 × Half = 6 pieces
   (half dozen), Qty 1 × Quarter = 3 pieces (quarter dozen). Works with any unit — dozen, carton,
   sack, kg, crate.
3. **Tag the sale type** — every line is marked **Retail** or **Wholesale**, so you can see exactly
   how much of your business is bulk trade.
4. **Cart & checkout** — lines accumulate in a cart showing effective quantity, type badge,
   line total, and **estimated profit before you commit**. Checking out records everything
   atomically: each line stores the price you actually charged, the cost at that moment, the
   portion-adjusted quantity, the sale type, and the profit = `(price − cost) × effective qty`.
   Stock is decremented by the effective amount. If stock is insufficient, the whole sale is
   rejected — no partial or negative stock.

Because cost is **snapshotted at sale time**, later price changes never corrupt past reports,
and the Reports page splits every period's revenue into **Retail vs Wholesale** (also in the CSV export).

## 5. Automatic profit reports — day, week, month, quarter, year
The **Reports** page shows one row per period with: number of sales, items sold, revenue,
cost of goods sold, **profit**, and **margin %**. Switch instantly between:
- **Per Day** — each trading day
- **Per Week** — ISO weeks (e.g. 2026-W33)
- **Per Month** — e.g. 2026-01
- **Per Quarter** — e.g. 2026-Q1 … Q4
- **Per Year** — annual totals

An **ALL-TIME TOTAL** row summarises everything. Every report can be **exported to CSV**
and opened directly in Excel.

The **Dashboard** shows the same profit numbers as live cards (Today / This Week / This Month /
This Quarter / This Year) plus a 14-day revenue-vs-profit bar trend.

## 6. Growth-driving analytics
- **Fastest-moving products** — ranked by frequency of sales (how often they appear on sales),
  with quantity moved and profit per product.
- **Best sellers by quantity** — ranked by units moved.
- **Most profitable items** — ranked by total profit earned.
- **Best margin items** — ranked by profit as a % of revenue (spot items worth pushing).
- **Low-stock alerts** — anything at/below its reorder level, so you never run dry.
- **Category profitability** — lifetime profit per category (on the Categories page).
All rankings can be filtered by a custom date range (e.g. "this month only").

## 7. Customisation without touching code
From **Settings** you can change:
- Store name (shown in the header and page title)
- Currency label (KSh, UGX, TZS, $, €…)
- Default reorder level for new items
- Which profit cards appear on the dashboard
- Which analytics sections appear on the dashboard

Units, categories, items, prices and reorder levels are all editable in the UI at any time.

## 8. Data integrity & safety
- **SQLite transactions**: a sale either fully succeeds or fully rolls back.
- **Cost snapshots** keep historical profit accurate forever.
- **Foreign-key protection**: units/categories/items in use can't be accidentally deleted.
- **Deactivate instead of delete** keeps old sales intact while hiding items you no longer stock.
- **Backups** = copy one file (`data/store.sqlite`).
- `.htaccess` blocks web access to the database file on Apache.

## 9. Suggested workflow each day
1. Open **Dashboard** → check today's profit and low-stock alerts.
2. Receive goods? Record in **Purchases**.
3. Sell at the till using **New Sale**.
4. End of day/week: open **Reports**, export CSV for your records.
