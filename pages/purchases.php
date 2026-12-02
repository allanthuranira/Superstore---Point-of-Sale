<?php
$pdo = db();
if (is_post() && post('action') === 'add') {
    $item_id = (int)post('item_id');
    $qty     = num(post('qty'));
    $cost    = num(post('unit_cost'));
    $newSell = trim((string)post('new_sell_price'));
    if ($item_id && $qty > 0) {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM items WHERE id=?'); $st->execute([$item_id]); $item = $st->fetch();
        if ($item) {
            // Weighted-average costing: new average buy price blends old and new stock.
            $oldStock = (float)$item['current_stock']; $oldAvg = (float)$item['buy_price'];
            $newStock = $oldStock + $qty;
            $newAvg   = $newStock > 0 ? ($oldStock * $oldAvg + $qty * $cost) / $newStock : $cost;
            $pdo->prepare('INSERT INTO purchases(item_id,qty,unit_cost,total) VALUES(?,?,?,?)')
                ->execute([$item_id, $qty, $cost, $qty * $cost]);
            $pdo->prepare('UPDATE items SET current_stock=?, buy_price=?, sell_price=? WHERE id=?')
                ->execute([$newStock, $newAvg, $newSell !== '' ? num($newSell) : $item['sell_price'], $item_id]);
            $pdo->commit();
            flash('Restocked: +' . rtrim(rtrim(number_format($qty,2),'0'),'.') . ' of "' . $item['name'] .
                  '". New average cost ' . money($newAvg) . '.');
        } else { $pdo->rollBack(); flash('Item not found.', 'error'); }
    } else flash('Choose an item and enter a quantity greater than zero.', 'error');
    redirect('index.php?page=purchases');
}
$items = $pdo->query("SELECT i.*, u.symbol FROM items i LEFT JOIN units u ON u.id=i.unit_id
                      WHERE i.active=1 ORDER BY i.name")->fetchAll();
$recent = $pdo->query("SELECT p.*, i.name item, u.symbol FROM purchases p
                       JOIN items i ON i.id=p.item_id LEFT JOIN units u ON u.id=i.unit_id
                       ORDER BY p.id DESC LIMIT 30")->fetchAll();
?>
<h1>📦 Purchases / Stock In</h1>
<p class="muted">Record stock you buy from suppliers. The system automatically recalculates each item's
<strong>average buying price</strong> (weighted average) so profit is always accurate.</p>
<div class="card">
  <h2 style="margin-top:0">➕ Record a purchase</h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="add">
    <div><label>Item *</label>
      <select name="item_id" required><option value="">— choose item —</option>
      <?php foreach ($items as $it): ?><option value="<?= $it['id'] ?>">
        <?= e($it['name']) ?> (stock: <?= e(rtrim(rtrim(number_format($it['current_stock'],2),'0'),'.')) ?> <?= e($it['symbol'] ?? '') ?>)</option><?php endforeach; ?>
      </select></div>
    <div><label>Quantity received *</label><input type="number" step="0.01" min="0.01" name="qty" required></div>
    <div><label>Buying price per unit <?= e(setting('currency')) ?> *</label><input type="number" step="0.01" min="0" name="unit_cost" required></div>
    <div><label>New selling price (optional — leave blank to keep current)</label><input type="number" step="0.01" min="0" name="new_sell_price"></div>
    <div style="align-self:end"><button>💾 Save purchase</button></div>
  </form>
</div>
<div class="card" style="padding:0;overflow:auto">
<h2 style="padding:14px 14px 0">🕒 Recent purchases</h2>
<table><tr><th>Date</th><th>Item</th><th class="right">Qty</th><th class="right">Unit cost</th><th class="right">Total</th></tr>
<?php foreach ($recent as $r): ?>
<tr><td class="muted"><?= e($r['purchased_at']) ?></td><td><?= e($r['item']) ?></td>
<td class="right"><?= e(rtrim(rtrim(number_format($r['qty'],2),'0'),'.')) ?> <?= e($r['symbol'] ?? '') ?></td>
<td class="right"><?= money((float)$r['unit_cost']) ?></td><td class="right"><?= money((float)$r['total']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$recent): ?><tr><td colspan="5" class="muted">No purchases recorded yet.</td></tr><?php endif; ?>
</table>
</div>
