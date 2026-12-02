# SuperStore Manager

A complete wholesale/retail superstore system that tracks buying prices, selling prices and
stock, then **automatically calculates profit per day, week, month, quarter and year**,
ranks your fastest-moving and most profitable products, and alerts you when stock runs low.

Built with **plain PHP 8 + SQLite** — no frameworks, no composer, no database server to install.
It runs on any cheap web hosting (cPanel/Apache), XAMPP/WAMP, or even the built-in PHP server.
(If you prefer Laravel later, every concept here — items, units, purchases, sales, profit
snapshots — maps 1-to-1 onto Eloquent models and migrations.)

---

## 1. Requirements
- PHP 8.0 or newer (with `pdo_sqlite` enabled — it is enabled by default).
- That's it. No MySQL, no Node, no build step.

## 2. Installation
**Option A — local demo (fastest):**
```bash
cd superstore
php -S localhost:8000
```
Open http://localhost:8000 in your browser.

**Option B — XAMPP/WAMP:** copy the `superstore` folder into `htdocs`, then open
`http://localhost/superstore`.

**Option C — live hosting (cPanel/Apache):** upload the folder to `public_html` and visit your
domain. The `.htaccess` included protects the database file.

On first load the system creates `data/store.sqlite` and seeds default units
(Litre, Kg, Dozen, Carton, Sack, Piece, …) and categories.

## 3. Quick start (5 steps)
1. **Settings** → set store name and currency.
2. **Units of Measure** → add any custom unit you sell in (crate, bale, jerrican, gallon, bundle…).
3. **Items & Stock** → add items (cooking oil, tissue, bar soap, milk, books, pens…) with buying price,
   selling price, opening stock and reorder level.
4. **Purchases / Stock In** → record each supplier delivery; average cost is recalculated automatically.
5. **Point of Sale** → sell retail or wholesale, in full/half/quarter portions, with an editable price per line; profit is recorded instantly and all reports update automatically.

## 4. Full functionality
See **[docs/FUNCTIONALITY.md](docs/FUNCTIONALITY.md)** for a complete explanation of every
feature and how profit is calculated.

## 5. Folder structure
```
superstore/
├── index.php            # Front controller (routes every page)
├── bootstrap.php        # Session + database bootstrap
├── db.php               # SQLite connection, schema & first-run seeding
├── helpers.php          # Money formatting, settings, period expressions
├── config.php           # Timezone, db path, page size
├── layout.php           # Sidebar layout shared by all pages
├── .htaccess            # Apache hardening (protects the DB file)
├── data/                # store.sqlite lives here (auto-created)
├── pages/
│   ├── dashboard.php    # Profit cards, trend chart, rankings, low stock
│   ├── items.php        # Items CRUD + search
│   ├── units.php        # Custom units of measure CRUD
│   ├── categories.php   # Categories CRUD + per-category profit
│   ├── purchases.php    # Stock-in, weighted-average costing
│   ├── sales.php        # POS: retail/wholesale, full/half/quarter portions, editable prices
│   ├── reports.php      # Profit per day/week/month/quarter/year + rankings + CSV
│   └── settings.php     # Store name, currency, dashboard customisation
└── assets/style.css
```

## 6. Backups
Copy the file `data/store.sqlite` anywhere. To restore, put it back. Done.
