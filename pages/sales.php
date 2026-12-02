<?php
$pdo = db();
$_SESSION['cart'] ??= [];
$PORTIONS = ['1' => 'Full (×1)', '0.5' => 'Half (×½)', '0.25' => 'Quarter (×¼)'];

if (is_post()) {
    $action = post('action');
    if ($action === 'add') {
        $item_id   = (int)post('item_id');
        $qty       = num(post('qty'));
        $portion   = in_array(post('portion'), ['1','0.5','0.25'], true) ? (float)post('portion') : 1.0;
        $type      = post('sale_type') === 'wholesale' ? 'wholesale' : 'retail';
        $price_in  = trim((string)post('unit_price'));
        $st = $pdo->prepare('SELECT * FROM items WHERE id=?'); $st->execute([$item_id]); $item = $st->fetch();
        if (!$item) flash('Choose an item.', 'error');
        elseif ($qty <= 0) flash('Quantity must be greater than zero.', 'error');
        else {
            // Editable price: blank = use the item's current selling price; otherwise use what was typed
            $price = $price_in !== '' ? num($price_in) : (float)$item['sell_price'];
            $merged = false;
            foreach ($_SESSION['cart'] as &$line) {
                if ($line['item_id'] === $item_id && $line['sale_type'] === $type
                    && abs($line['portion'] - $portion) < 0.001 && abs($line['unit_price'] - $price) < 0.0001) {
                    $line['qty'] += $qty; $merged = true; break;
                }
            }
            unset($line);
            if (!$merged) $_SESSION['cart'][] = [
                'item_id' => $item_id, 'qty' => $qty, 'portion' => $portion,
                'unit_price' => $price, 'sale_type' => $type];
        }
        redirect('index.php?page=sales');
    }
    if ($action === 'remove') { $i = (int)post('idx'); unset($_SESSION['cart'][$i]); $_SESSION['cart'] = array_values($_SESSION['cart']); redirect('index.php?page=sales'); }
    if ($action === 'clear')  { $_SESSION['cart'] = []; redirect('index.php?page=sales'); }
    if ($action === 'checkout' && $_SESSION['cart']) {
        try {
            $pdo->beginTransaction();
            $saleId = (int)$pdo->query("INSERT INTO sales DEFAULT VALUES RETURNING id")->fetchColumn();
            $totProfit = $totRevenue = 0; $n = 0;
            foreach ($_SESSION['cart'] as $line) {
                $effQty = $line['qty'] * $line['portion'];   // e.g. 1 dozen × ½ = 6 pieces
                $st = $pdo->prepare('SELECT * FROM items WHERE id=?'); $st->execute([$line['item_id']]); $item = $st->fetch();
                if (!$item || $item['current_stock'] < $effQty) throw new RuntimeException('Insufficient stock for "' . ($item['name'] ?? 'item') . '".');
                $cost   = (float)$item['buy_price'];
                $profit = ($line['unit_price'] - $cost) * $effQty;
                $pdo->prepare('INSERT INTO sale_items(sale_id,item_id,qty,unit_price,unit_cost,total,profit,sale_type) VALUES(?,?,?,?,?,?,?,?)')
                    ->execute([$saleId, $item['id'], $effQty, $line['unit_price'], $cost, $effQty * $line['unit_price'], $profit, $line['sale_type']]);
                $pdo->prepare('UPDATE items SET current_stock = current_stock - ? WHERE id=?')->execute([$effQty, $item['id']]);
                $totProfit += $profit; $totRevenue += $effQty * $line['unit_price']; $n++;
            }
            $pdo->commit();
            $_SESSION['cart'] = [];
            flash("✅ Sale #$saleId completed ($n lines): " . money($totRevenue) . " revenue, " . money($totProfit) . " profit.");
        } catch (Throwable $t) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash($t->getMessage(), 'error');
        }
        redirect('index.php?page=sales');
    }
    redirect('index.php?page=sales');
}

$items = $pdo->query("SELECT i.*, u.symbol FROM items i LEFT JOIN units u ON u.id=i.unit_id
                      WHERE i.active=1 ORDER BY i.name")->fetchAll();
$itemById = []; foreach ($items as $it) $itemById[$it['id']] = $it;
$cartTotal = 0; $cartProfit = 0;
foreach ($_SESSION['cart'] as $l) {
    $eff = $l['qty'] * $l['portion'];
    $cartTotal  += $eff * $l['unit_price'];
    $cost = (float)($itemById[$l['item_id']]['buy_price'] ?? 0);
    $cartProfit += ($l['unit_price'] - $cost) * $eff;
}
$recent = $pdo->query("SELECT s.id, s.sold_at, COUNT(*) lines, SUM(si.total) total, SUM(si.profit) profit,
                       SUM(CASE WHEN si.sale_type='wholesale' THEN si.total ELSE 0 END) wholesale
                       FROM sales s JOIN sale_items si ON si.sale_id=s.id
                       GROUP BY s.id ORDER BY s.id DESC LIMIT 15")->fetchAll();
?>
<h1>🛒 Point of Sale <span class="muted" style="font-size:14px">— retail &amp; wholesale, full/half/quarter portions, editable prices</span></h1>

<div class="grid" style="grid-template-columns:1fr 1fr;align-items:start">
<div class="card">
  <h2 style="margin-top:0">➕ Add item to sale</h2>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="add">
    <div><label>Item *</label>
      <select name="item_id" id="pos-item" required><option value="">— choose item —</option>
      <?php foreach ($items as $it): ?>
      <option value="<?= $it['id'] ?>" data-price="<?= e((string)$it['sell_price']) ?>" data-stock="<?= e((string)$it['current_stock']) ?>" data-symbol="<?= e($it['symbol'] ?? '') ?>">
        <?= e($it['name']) ?> — <?= money((float)$it['sell_price']) ?> (stock <?= e(rtrim(rtrim(number_format($it['current_stock'],2),'0'),'.')) ?> <?= e($it['symbol'] ?? '') ?>)</option>
      <?php endforeach; ?></select></div>
    <div><label>Quantity * <span id="pos-hint" class="muted"></span></label><input type="number" step="0.01" min="0.01" name="qty" id="pos-qty" required></div>
    <div><label>Portion (of each quantity unit)</label>
      <select name="portion"><?php foreach ($PORTIONS as $v => $lbl): ?><option value="<?= $v ?>"><?= $lbl ?></option><?php endforeach; ?></select></div>
    <div><label>Sale type</label>
      <select name="sale_type"><option value="retail">Retail</option><option value="wholesale">Wholesale</option></select></div>
    <div><label>Unit price <?= e(setting('currency')) ?> (auto-filled — change freely for market moves/discounts)</label>
      <input type="number" step="0.01" min="0" name="unit_price" id="pos-price" placeholder="defaults to set selling price"></div>
    <div style="align-self:end"><button>Add to sale</button></div>
  </form>
  <p class="muted" style="margin-bottom:0">💡 Portions: sell a <strong>full dozen</strong> (Qty 1 × Full), a <strong>half dozen</strong> (Qty 1 × Half),
  or <strong>three pieces</strong> (Qty 1 × Quarter). Works with any unit — dozen, carton, sack, kg. Stock always counts the effective amount.</p>
</div>

<div class="card">
  <h2 style="margin-top:0">🧾 Current sale</h2>
  <table><tr><th>Item</th><th class="right">Qty</th><th>Portion</th><th>Type</th><th class="right">Price</th><th class="right">Total</th><th></th></tr>
  <?php foreach ($_SESSION['cart'] as $i => $l): $it = $itemById[$l['item_id']] ?? null; $eff = $l['qty'] * $l['portion']; ?>
    <tr><td><?= e($it['name'] ?? 'item') ?></td>
        <td class="right"><?= e(rtrim(rtrim(number_format($l['qty'],2),'0'),'.')) ?></td>
        <td class="muted"><?= e($PORTIONS[(string)$l['portion']] ?? 'Full') ?></td>
        <td><span class="badge <?= $l['sale_type']==='wholesale'?'blue':'green' ?>"><?= e($l['sale_type']) ?></span></td>
        <td class="right"><?= money((float)$l['unit_price']) ?></td>
        <td class="right"><?= money($eff * $l['unit_price']) ?>
          <div class="muted" style="font-size:11px">= <?= e(rtrim(rtrim(number_format($eff,2),'0'),'.')) ?> <?= e($it['symbol'] ?? '') ?></div></td>
        <td><form class="inline" method="post"><input type="hidden" name="action" value="remove"><input type="hidden" name="idx" value="<?= $i ?>">
            <button class="btn small danger">✕</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$_SESSION['cart']): ?><tr><td colspan="7" class="muted">Cart is empty — add items on the left.</td></tr><?php endif; ?>
  <tr><th colspan="4">Estimated profit</th><th colspan="2" class="right pos"><?= money($cartProfit) ?></th><th></th></tr>
  <tr><th colspan="4">TOTAL</th><th colspan="2" class="right"><?= money($cartTotal) ?></th><th></th></tr>
  </table>
  <?php if ($_SESSION['cart']): ?>
  <div style="margin-top:12px;display:flex;gap:10px">
    <form method="post"><input type="hidden" name="action" value="checkout">
      <button onclick="return confirm('Complete this sale?')">✅ Complete sale</button></form>
    <form method="post"><input type="hidden" name="action" value="clear"><button class="btn secondary">Clear cart</button></form>
  </div>
  <?php endif; ?>
</div>
</div>

<div class="card" style="padding:0;overflow:auto">
<h2 style="padding:14px 14px 0">🕒 Recent sales</h2>
<table><tr><th>Sale #</th><th>Date &amp; time</th><th class="right">Lines</th><th class="right">Retail</th><th class="right">Wholesale</th><th class="right">Revenue</th><th class="right">Profit</th></tr>
<?php foreach ($recent as $r): ?>
<tr><td><?= (int)$r['id'] ?></td><td class="muted"><?= e($r['sold_at']) ?></td>
<td class="right"><?= (int)$r['lines'] ?></td>
<td class="right"><?= money((float)$r['total'] - (float)$r['wholesale']) ?></td>
<td class="right"><?= money((float)$r['wholesale']) ?></td>
<td class="right"><?= money((float)$r['total']) ?></td>
<td class="right pos"><?= money((float)$r['profit']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$recent): ?><tr><td colspan="7" class="muted">No sales yet.</td></tr><?php endif; ?>
</table>
</div>

<script>
// Auto-fill the selling price & show stock hint when an item is picked.
document.getElementById('pos-item').addEventListener('change', function () {
    var o = this.options[this.selectedIndex];
    var p = document.getElementById('pos-price');
    var h = document.getElementById('pos-hint');
    if (this.value) {
        p.value = o.dataset.price || '';
        h.textContent = 'in stock: ' + parseFloat(o.dataset.stock).toString() + ' ' + (o.dataset.symbol || '');
    } else { p.value = ''; h.textContent = ''; }
});
</script>
