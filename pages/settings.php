<?php
$pdo = db();
if (is_post()) {
    set_setting('store_name', trim((string)post('store_name')) ?: 'My SuperStore');
    set_setting('currency', trim((string)post('currency')) ?: 'KSh');
    set_setting('default_reorder', (string)num(post('default_reorder')));
    set_setting('dash_cards', implode(',', post('dash_cards') ?: []));
    set_setting('dash_sections', implode(',', post('dash_sections') ?: []));
    flash('Settings saved. The dashboard and labels now reflect your choices.');
    redirect('index.php?page=settings');
}
$cards     = array_filter(explode(',', setting('dash_cards', 'today,week,month,quarter,year')));
$sections  = array_filter(explode(',', setting('dash_sections', 'trend,fast_moving,profitable,low_stock')));
?>
<h1>⚙️ Settings &amp; Customisation <span class="muted" style="font-size:14px">— no code editing needed</span></h1>

<div class="card">
  <h2 style="margin-top:0">General</h2>
  <form method="post" class="form-grid">
    <div><label>Store name (shown in header &amp; page title)</label><input name="store_name" value="<?= e(setting('store_name')) ?>"></div>
    <div><label>Currency label (e.g. KSh, UGX, TZS, $)</label><input name="currency" value="<?= e(setting('currency')) ?>"></div>
    <div><label>Default reorder level for new items</label><input type="number" step="0.01" min="0" name="default_reorder" value="<?= e(setting('default_reorder','5')) ?>"></div>
  </div>
  <h2>Dashboard — which profit cards to show</h2>
  <div class="toolbar">
    <?php foreach (['today'=>'Today','week'=>'This week','month'=>'This month','quarter'=>'This quarter','year'=>'This year'] as $k=>$lbl): ?>
    <label style="display:flex;gap:6px;align-items:center;margin:0"><input style="width:auto" type="checkbox" name="dash_cards[]" value="<?= $k ?>" <?= in_array($k,$cards,true)?'checked':'' ?>> <?= $lbl ?></label>
    <?php endforeach; ?>
  </div>
  <h2>Dashboard — which sections to show</h2>
  <div class="toolbar">
    <?php foreach (['trend'=>'14-day trend chart','fast_moving'=>'Fastest-moving products','profitable'=>'Most profitable items','low_stock'=>'Low-stock alerts'] as $k=>$lbl): ?>
    <label style="display:flex;gap:6px;align-items:center;margin:0"><input style="width:auto" type="checkbox" name="dash_sections[]" value="<?= $k ?>" <?= in_array($k,$sections,true)?'checked':'' ?>> <?= $lbl ?></label>
    <?php endforeach; ?>
  </div>
  <div style="margin-top:16px"><button>💾 Save settings</button></div>
  </form>
</div>

<div class="card">
  <h2 style="margin-top:0">Data</h2>
  <p class="muted">Your data lives in a single file: <code>data/store.sqlite</code>. Back it up by copying that file.
  Keep regular copies on a flash drive or cloud storage.</p>
  <?php
  $counts = [
    'Items'     => $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn(),
    'Units'     => $pdo->query('SELECT COUNT(*) FROM units')->fetchColumn(),
    'Categories'=> $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'Purchases' => $pdo->query('SELECT COUNT(*) FROM purchases')->fetchColumn(),
    'Sales'     => $pdo->query('SELECT COUNT(*) FROM sales')->fetchColumn(),
    'Sale lines'=> $pdo->query('SELECT COUNT(*) FROM sale_items')->fetchColumn(),
  ];
  foreach ($counts as $k=>$v) echo "<span class='badge blue' style='margin-right:6px'>$k: " . (int)$v . "</span>";
  ?>
</div>
