<?php
$store = setting('store_name', 'My SuperStore');
$nav = [
    'dashboard'  => ['📊','Dashboard'],
    'sales'      => ['🛒','New Sale'],
    'purchases'  => ['📦','Purchases / Stock In'],
    'items'      => ['🏷️','Items & Stock'],
    'units'      => ['📏','Units of Measure'],
    'categories' => ['🗂️','Categories'],
    'reports'    => ['📈','Reports & Analytics'],
    'settings'   => ['⚙️','Settings & Customisation'],
];
$cur = (string)getp('page','dashboard');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($store) ?> — SuperStore Manager</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <div class="brand"><?= e($store) ?></div>
    <nav>
      <?php foreach ($nav as $p => [$icon,$label]): ?>
        <a class="<?= $p===$cur?'active':'' ?>" href="index.php?page=<?= $p ?>"><?= $icon ?> <?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">SuperStore Manager v1.0</div>
  </aside>
  <main class="main">
    <?php foreach (flashes() as [$type,$msg]): ?>
      <div class="flash <?= e($type) ?>"><?= e($msg) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
</body>
</html>
