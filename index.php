<?php
// Front controller: every page is routed through here.
// URL pattern: index.php?page=<name>   (clean URLs via .htaccess on Apache)
require __DIR__ . '/bootstrap.php';

$page = (string)getp('page', 'dashboard');
$allowed = ['dashboard','items','units','categories','purchases','sales','reports','settings'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';

ob_start();
require __DIR__ . "/pages/$page.php";
$content = ob_get_clean();

require __DIR__ . '/layout.php';
