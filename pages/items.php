<?php
$pdo = db();

if (is_post()) {
    $action = post('action');
    if ($action === 'save') {
        $id        = (int)post('id');
        $name      = trim((string)post('name'));
        $category  = (int)post('category_id') ?: null;
        $unit      = (int)post('unit_id') ?: null;
        $buy       = num(post('buy_price'));
        $sell      = num(post('sell_price'));
        $stock     = num(post('opening_stock'));
        $reorder   = num(post('reorder_level'));
        if ($name === '') { flash('Item name is required.', 'error'); redirect('index.php?page=items'); }
        if ($id) {
            $pdo->prepare('UPDATE items SET name=?, category_id=?, unit_id=?, buy_price=?, sell_price=?, reorder_level=? WHERE id=?')
                ->execute([$name, $category, $unit, $buy, $sell, $reorder, $id]);
            flash("Item \"$name\" updated.");
        } else {
            $pdo->prepare('INSERT INTO items(name,category_id,unit_id,buy_price,sell_price,opening_stock,current_stock,reorder_level)
                                          VALUES(?,?,?,?,?,?,?,?)')
                ->execute([$name, $category, $unit, $buy, $sell, $stock, $stock, $reorder ?: num(setting('default_reorder','5'))]);
            flash("Item \"$name\" added with opening stock " . rtrim(rtrim(number_format($stock,2),'0'),'.') . ".");
        }
        redirect('index.php?page=items');
    }
    if ($action === 'toggle') {
        $pdo->prepare('UPDATE items SET active = 1 - active WHERE id=?')->execute([(int)post('id')]);
        redirect('index.php?page=items');
    }
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM items WHERE id=?')->execute([(int)post('id')]);
            flash('Item deleted.');
        } catch (PDOException $ex) {
            flash('Cannot delete: this item already has sales or purchases. Deactivate it instead.', 'error');
        }
        redirect('index.php?page=items');
    }
}

$edit  = null;
if (getp('edit')) {
    $st = $pdo->prepare('SELECT * FROM items WHERE id=?');
    $st->execute([(int)getp('edit')]);
    $edit = $st->fetch();
}
$units      = $pdo->query('SELECT * FROM units ORDER BY name')->fetchAll();
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$q = trim((string)getp('q'));
$sql = "SELECT i.*, c.name cat, u.symbol FROM items i
        LEFT JOIN categories c ON c.id=i.category_id LEFT JOIN units u ON u.id=i.unit_id";
$params = [];
if ($q !== '') { $sql .= " WHERE i.name LIKE ? OR c.name LIKE ?"; $params = ["%$q%", "%$q%"]; }
$sql .= " ORDER BY i.name";
$st = $pdo->prepare($sql); $st->execute($params);
$items = $st->fetchAll();
?>
<h1>🏷️ Items &amp; Stock</h1>

<div class="card">
  <h2 style="margin-top:0"><?= $edit ? '✏️ Edit item' : '➕ Add a new item' ?></h2>
  <form method="post">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div class="form-grid">
      <div><label>Item name *</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Cooking Oil 1L, Tissue, Bar Soap, Milk, Books, Pens"></div>
      <div><label>Category</label><select name="category_id"><option value="">— none —</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= ($edit['category_id'] ?? '')==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div><label>Unit of measure</label><select name="unit_id"><option value="">— none —</option>
        <?php foreach ($units as $u): ?><option value="<?= $u['id'] ?>" <?= ($edit['unit_id'] ?? '')==$u['id']?'selected':'' ?>><?= e($u['name']) ?> (<?= e($u['symbol']) ?>)</option><?php endforeach; ?></select></div>
      <div><label>Buying price (per unit) <?= e(setting('currency')) ?></label><input type="number" step="0.01" min="0" name="buy_price" value="<?= e((string)($edit['buy_price'] ?? '')) ?>"></div>
      <div><label>Selling price (per unit) <?= e(setting('currency')) ?></label><input type="number" step="0.01" min="0" name="sell_price" value="<?= e((string)($edit['sell_price'] ?? '')) ?>"></div>
      <div><label>Opening stock (<?= $edit ? 'locked — use Purchases to add stock' : 'current quantity' ?>)</label><input type="number" step="0.01" min="0" name="opening_stock" value="<?= e((string)($edit['current_stock'] ?? '')) ?>" <?= $edit?'disabled':'' ?>></div>
      <div><label>Reorder level (alert when stock ≤ this)</label><input type="number" step="0.01" min="0" name="reorder_level" value="<?= e((string)($edit['reorder_level'] ?? setting('default_reorder','5'))) ?>"></div>
    </div>
    <div style="margin-top:14px">
      <button><?= $edit ? '💾 Save changes' : '➕ Add item' ?></button>
      <?php if ($edit): ?><a class="btn secondary" href="index.php?page=items">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>

<form class="toolbar" method="get">
  <input type="hidden" name="page" value="items">
  <div><label>Search items / categories</label><input name="q" value="<?= e($q) ?>" placeholder="cooking oil, stationery…"></div>
  <div><button class="btn secondary">🔍 Search</button></div>
</form>

<div class="card" style="padding:0;overflow:auto">
<table>
  <tr><th>Item</th><th>Category</th><th class="right">Buy</th><th class="right">Sell</th><th class="right">Stock</th><th class="right">Reorder at</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($items as $it):
    $low = $it['current_stock'] <= $it['reorder_level']; ?>
  <tr>
    <td><?= e($it['name']) ?></td>
    <td class="muted"><?= e($it['cat'] ?? '—') ?></td>
    <td class="right"><?= money((float)$it['buy_price']) ?></td>
    <td class="right"><?= money((float)$it['sell_price']) ?></td>
    <td class="right"><?= e(rtrim(rtrim(number_format($it['current_stock'],2),'0'),'.')) ?> <?= e($it['symbol'] ?? '') ?>
        <?php if ($low): ?><span class="badge red">low</span><?php endif; ?></td>
    <td class="right"><?= e(rtrim(rtrim(number_format($it['reorder_level'],2),'0'),'.')) ?></td>
    <td><?= $it['active'] ? '<span class="badge green">active</span>' : '<span class="badge">inactive</span>' ?></td>
    <td style="white-space:nowrap">
      <a class="btn small" href="index.php?page=items&edit=<?= $it['id'] ?>">Edit</a>
      <form class="inline" method="post"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $it['id'] ?>">
        <button class="btn small secondary"><?= $it['active'] ? 'Deactivate' : 'Activate' ?></button></form>
      <form class="inline" method="post" onsubmit="return confirm('Delete this item? Only possible if it has no sales/purchases.')">
        <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $it['id'] ?>">
        <button class="btn small danger">Delete</button></form>
    </td>
  </tr>
<?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="8" class="muted">No items found. Add your first item above.</td></tr><?php endif; ?>
</table>
</div>
