<?php
// Small helper functions used across all pages.

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function money(float $n): string {
    return e(setting('currency', 'KSh') . ' ' . number_format($n, 2));
}

function redirect(string $url): void { header("Location: $url"); exit; }

function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'][] = [$type, $msg];
}

function flashes(): array {
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}

function setting(string $key, string $default = ''): string {
    static $s = null;
    if ($s === null) {
        $s = [];
        foreach (db()->query('SELECT key, value FROM settings') as $r) $s[$r['key']] = $r['value'];
    }
    return $s[$key] ?? $default;
}

function set_setting(string $key, string $value): void {
    db()->prepare('INSERT INTO settings(key,value) VALUES(?,?)
                   ON CONFLICT(key) DO UPDATE SET value = excluded.value')
        ->execute([$key, $value]);
}

function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $key, $default = '') { return $_POST[$key] ?? $default; }
function getp(string $key, $default = '') { return $_GET[$key] ?? $default; }

function num($v): float { return is_numeric($v) ? (float)$v : 0.0; }

// Turn a sold_at timestamp into a period label for reports.
function period_expr(string $period): string {
    return match($period) {
        'day'     => "date(s.sold_at)",
        'week'    => "strftime('%Y', s.sold_at) || '-W' || strftime('%W', s.sold_at)",
        'month'   => "strftime('%Y-%m', s.sold_at)",
        'quarter' => "strftime('%Y', s.sold_at) || '-Q' || ((cast(strftime('%m', s.sold_at) as integer) + 2) / 3)",
        default   => "strftime('%Y', s.sold_at)",
    };
}
