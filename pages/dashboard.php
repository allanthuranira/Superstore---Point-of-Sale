<?php
$pdo = db();
$cards = array_filter(explode(',', setting('dash_cards', 'today,week,month,quarter,year')));
$sections = array_filter(explode(',', setting('dash_sections', 'trend,fast_moving,profitable,low_stock')));

$periods = [
  'today'   => ["date(sold_at) = date('now','localtime')", 'Today'],
  'week'    => ["strftime('%Y-%W', sold_at) = strftime('%Y-%W', 'now','localtime')", 'This Week'],
  'month'   => ["strftime('%Y-%m', sold_at) = strftime('%Y-%m', 'now','localtime')", 'This Month'],
  'quarter' => ["strftime('%Y', sold_at) || '-' || ((cast(strftime('%m', sold_at) as integer)+2)/3) =
                  strftime('%Y', 'now','localtime') || '-' || ((cast(strftime('%m', 'now','localtime') as integer)+2)/3)", 'This Quarter'],
  'year'    => ["strftime('%Y', sold_at) = strftime('%Y', 'now','localtime')", 'This Year'],
];
?>
<h1>📊 Dashboard</h1>

<?php if ($cards): ?>
<div class="grid cards">
<?php foreach ($periods as $key => [$where, $label]):
        if (!in_array($key, $cards, true)) continue;
        $row = $pdo->query("SELECT COUNT(DISTINCT s.id) sales, COALESCE(SUM(si.total),0) revenue, COALESCE(SUM(si.profit),0) profit
                            FROM sales s JOIN sale_items si ON si.sale_id = s.id WHERE $where")->fetch();
        $margin = $row['revenue'] > 0 ? round($row['profit'] / $row['revenue'] * 100, 1) : 0; ?>
  <div class="stat">
    <div class="label"><?= e($label) ?></div>
    <div class="value pos"><?= money((float)$row['profit']) ?></div>
    <div class="sub">Revenue <?= money((float)$row['revenue']) ?> · <?= (int)$row['sales'] ?> sales · margin <?= $margin ?>%</div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (in_array('trend', $sections, true)):
  $trend = $pdo->query("SELECT date(sold_at) d, SUM(si.total) revenue, SUM(si.profit) profit
                        FROM sales s JOIN sale_items si ON si.sale_id=s.id
                        WHERE date(sold_at) >= date('now','localtime','-13 days')
                        GROUP BY d ORDER BY d")->fetchAll();
  $max = max(1, ...array_merge([0], array_map(fn($r) => (float)$r['revenue'], $trend))); ?>
<div class="card">
  <h2 style="margin-top:0">Last 14 days — revenue vs profit</h2>
  <div class="bars">
    <?php foreach ($trend as $r): ?>
      <div class="bar" style="height:<?= max(2, round($r['revenue'] / $max * 110)) ?>px" title="<?= e($r['d']) ?>: <?= money((float)$r['revenue']) ?> revenue / <?= money((float)$r['profit']) ?> profit">
        <span><?= e(substr($r['d'], 8)) ?></span>
      </div>
    <?php endforeach; ?>
    <?php if (!$trend): ?><p class="muted">No sales yet in the last 14 days.</p><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr))">

<?php if (in_array('fast_moving', $sections, true)):
  $fast = $pdo->query("SELECT i.name, i.unit_id, u.symbol,
                       COUNT(*) frequency, SUM(si.qty) qty, SUM(si.profit) profit
                       FROM sale_items si JOIN items i ON i.id=si.item_id
                       LEFT JOIN units u ON u.id=i.unit_id
                       GROUP BY si.item_id ORDER BY frequency DESC, qty DESC LIMIT 8")->fetchAll(); ?>
<div class="card">
  <h2 style="margin-top:0">🏃 Fastest-moving products <span class="muted">(ranked by no. of sales)</span></h2>
  <table><tr><th>#</th><th>Item</th><th class="right">Times sold</th><th class="right">Qty sold</th><th class="right">Profit</th></tr>
  <?php $r = 1; foreach ($fast as $f): ?>
    <tr><td><span class="rank"><?= $r++ ?></span></td><td><?= e($f['name']) ?></td>
        <td class="right"><?= (int)$f['frequency'] ?></td>
        <td class="right"><?= e(rtrim(rtrim(number_format($f['qty'],2),'0'),'.')) ?> <?= e($f['symbol']) ?></td>
        <td class="right pos"><?= money((float)$f['profit']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$fast): ?><tr><td colspan="5" class="muted">No sales recorded yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php endif; ?>

<?php if (in_array('profitable', $sections, true)):
  $prof = $pdo->query("SELECT i.name, SUM(si.profit) profit, SUM(si.total) revenue,
                       CASE WHEN SUM(si.total)>0 THEN ROUND(SUM(si.profit)*100.0/SUM(si.total),1) ELSE 0 END margin
                       FROM sale_items si JOIN items i ON i.id=si.item_id
                       GROUP BY si.item_id ORDER BY profit DESC LIMIT 8")->fetchAll(); ?>
<div class="card">
  <h2 style="margin-top:0">💰 Most profitable items</h2>
  <table><tr><th>#</th><th>Item</th><th class="right">Profit</th><th class="right">Margin</th></tr>
  <?php $r = 1; foreach ($prof as $f): ?>
    <tr><td><span class="rank"><?= $r++ ?></span></td><td><?= e($f['name']) ?></td>
        <td class="right pos"><?= money((float)$f['profit']) ?></td>
        <td class="right"><?= e((string)$f['margin']) ?>%</td></tr>
  <?php endforeach; ?>
  <?php if (!$prof): ?><tr><td colspan="4" class="muted">No sales recorded yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php endif; ?>

<?php if (in_array('low_stock', $sections, true)):
  $low = $pdo->query("SELECT i.name, i.current_stock, i.reorder_level, u.symbol
                      FROM items i LEFT JOIN units u ON u.id=i.unit_id
                      WHERE i.active=1 AND i.current_stock <= i.reorder_level ORDER BY i.current_stock ASC LIMIT 10")->fetchAll();
  $lowCount = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE active=1 AND current_stock <= reorder_level")->fetchColumn(); ?>
<div class="card">
  <h2 style="margin-top:0">⚠️ Low stock alerts (<?= $lowCount ?> items)</h2>
  <table><tr><th>Item</th><th class="right">In stock</th><th class="right">Reorder at</th><th></th></tr>
  <?php foreach ($low as $l): ?>
    <tr><td><?= e($l['name']) ?></td>
        <td class="right"><?= e(rtrim(rtrim(number_format($l['current_stock'],2),'0'),'.')) ?> <?= e($l['symbol']) ?></td>
        <td class="right"><?= e(rtrim(rtrim(number_format($l['reorder_level'],2),'0'),'.')) ?></td>
        <td><span class="badge amber">restock</span></td></tr>
  <?php endforeach; ?>
  <?php if (!$low): ?><tr><td colspan="4" class="muted">All items are above their reorder levels. 🎉</td></tr><?php endif; ?>
  </table>
</div>
<?php endif; ?>
</div>
