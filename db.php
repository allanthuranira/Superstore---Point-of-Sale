<?php
// Database connection + schema creation + first-run seeding (SQLite).

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;

    $cfg = require __DIR__ . '/config.php';
    date_default_timezone_set($cfg['timezone'] ?? 'UTC');

    if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0775, true);

    $pdo = new PDO('sqlite:' . $cfg['db_path']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS settings (
        key   TEXT PRIMARY KEY,
        value TEXT
    );
    CREATE TABLE IF NOT EXISTS units (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        name       TEXT NOT NULL UNIQUE,
        symbol     TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE IF NOT EXISTS categories (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        name       TEXT NOT NULL UNIQUE,
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE IF NOT EXISTS items (
        id             INTEGER PRIMARY KEY AUTOINCREMENT,
        name           TEXT NOT NULL,
        category_id    INTEGER REFERENCES categories(id),
        unit_id        INTEGER REFERENCES units(id),
        buy_price      REAL NOT NULL DEFAULT 0,   -- current AVERAGE buying price per unit
        sell_price     REAL NOT NULL DEFAULT 0,   -- current selling price per unit
        opening_stock  REAL NOT NULL DEFAULT 0,
        current_stock  REAL NOT NULL DEFAULT 0,
        reorder_level  REAL NOT NULL DEFAULT 0,
        active         INTEGER NOT NULL DEFAULT 1,
        created_at     TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE IF NOT EXISTS purchases (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        item_id      INTEGER NOT NULL REFERENCES items(id),
        qty          REAL NOT NULL,
        unit_cost    REAL NOT NULL,
        total        REAL NOT NULL,
        purchased_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE IF NOT EXISTS sales (
        id      INTEGER PRIMARY KEY AUTOINCREMENT,
        sold_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
    );
    CREATE TABLE IF NOT EXISTS sale_items (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        sale_id    INTEGER NOT NULL REFERENCES sales(id) ON DELETE CASCADE,
        item_id    INTEGER NOT NULL REFERENCES items(id),
        qty        REAL NOT NULL,
        unit_price REAL NOT NULL,
        unit_cost  REAL NOT NULL,          -- cost snapshot at time of sale
        total      REAL NOT NULL,
        profit     REAL NOT NULL
    );
    CREATE INDEX IF NOT EXISTS idx_sale_items_item ON sale_items(item_id);
    CREATE INDEX IF NOT EXISTS idx_sales_sold_at  ON sales(sold_at);
    ");

    // ---- Lightweight migration: sale_type (retail / wholesale) on existing databases ----
    $cols = array_column($pdo->query('PRAGMA table_info(sale_items)')->fetchAll(), 'name');
    if (!in_array('sale_type', $cols, true)) {
        $pdo->exec("ALTER TABLE sale_items ADD COLUMN sale_type TEXT NOT NULL DEFAULT 'retail'");
    }

    // ---- First-run seeding: default units, categories and settings ----
    if ((int)$pdo->query('SELECT COUNT(*) FROM units')->fetchColumn() === 0) {
        $units = [
            ['Litre','ltr'],['Kilogram','kg'],['Millilitre','ml'],['Gram','g'],
            ['Dozen','dzn'],['Carton (ctn)','ctn'],['Sack','sack'],['Piece','pcs'],
            ['Pack','pk'],['Bottle','btl'],['Tin','tin'],['Box','bx'],['Bag','bag'],['Tray','tray'],
        ];
        $st = $pdo->prepare('INSERT INTO units(name,symbol) VALUES(?,?)');
        foreach ($units as $u) $st->execute($u);
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
        $cats = ['Groceries','Toiletries & Personal Care','Dairy','Stationery','Household','Beverages','Other'];
        $st = $pdo->prepare('INSERT INTO categories(name) VALUES(?)');
        foreach ($cats as $c) $st->execute([$c]);
    }
    $defaults = [
        'store_name'      => 'My SuperStore',
        'currency'        => 'KSh',
        'default_reorder' => '5',
        'dash_cards'      => 'today,week,month,quarter,year',
        'dash_sections'   => 'trend,fast_moving,profitable,low_stock',
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings(key,value) VALUES(?,?)');
    foreach ($defaults as $k => $v) $st->execute([$k, $v]);

    return $pdo;
}
