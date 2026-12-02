<?php
$pdo = db();
$period = in_array(getp('period'), ['day','week','month','quarter','year'], true) ? getp('period') : 'month';

// CSV export (must run before any HTML output is flushed)
if (getp('export') === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="profit-report-' . $period . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Period','Sales','Items sold','Revenue','Cost','Profit','Margin %','Retail revenue','Wholesale revenue']);
    $expr = period_expr($period);
    $rows = $pdo->query("SELECT $expr p, COUNT(DISTINCT s.id) sales, SUM(si.qty) qty,
                         SUM(si.total) revenue, SUM(si.unit_cost*si.qty) cost, SUM(si.profit) profit,
                         SUM(CASE WHEN si.sale_type='wholesale' THEN si.total ELSE 0 END) wholesale
                         FROM sales s JOIN sale_items si ON si.sale_id=s.id
                         GROUP BY p ORDER BY p DESC")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['p'], $r['sales'], $r['qty'], round($r['revenue'],2), round($r['cost'],2),
                       round($r['profit'],2), $r['revenue'] > 0 ? round($r['profit']/$r['revenue']*100,1) : 0,
                       round($r['revenue'] - $r['wholesale'],2), round($r['wholesale'],2)]);
    }
    exit;
}

$expr = period_expr($period);
$rows = $pdo->query("SELECT $expr p, COUNT(DISTINCT s.id) sales, SUM(si.qty) qty,
                     SUM(si.total) revenue, SUM(si.unit_cost*si.qty) cost, SUM(si.profit) profit,
                     SUM(CASE WHEN si.sale_type='wholesale' THEN si.total ELSE 0 END) wholesale
                     FROM sales s JOIN sale_items si ON si.sale_id=s.id
                     GROUP BY p ORDER BY p DESC")->fetchAll();
$tot = ['sales'=>0,'qty'=>0,'revenue'=>0,'cost'=>0,'profit'=>0,'wholesale'=>0];
foreach ($rows as $r) { $tot['sales']+=$r['sales']; $tot['qty']+=$r['qty']; $tot['revenue']+=$r['revenue']; $tot['cost']+=$r['cost']; $tot['profit']+=$r['profit']; $tot['wholesale']+=$r['wholesale']; }

// ---- Rankings ----
$from = trim((string)getp('from')); $to = trim((string)getp('to'));
$dateFilter = '';
$params = [];
if ($from !== '') { $dateFilter .= " AND date(s.sold_at) >= ?"; $params[] = $from; }
if ($to   !== '') { $dateFilter .= " AND date(s.sold_at) <= ?"; $params[] = $to; }
function ranked(string $order, string $filter, array $params): array {
    $st = db()->prepare("SELECT i.name, u.symbol, COUNT(*) frequency, SUM(si.qty) qty,
                        SUM(si.total) revenue, SUM(si.profit) profit,
                        CASE WHEN SUM(si.total)>0 THEN ROUND(SUM(si.profit)*100.0/SUM(si.total),1) ELSE 0 END margin
                        FROM sale_items si JOIN sales s ON s.id=si.sale_id
                        JOIN items i ON i.id=si.item_id LEFT JOIN units u ON u.id=i.unit_id
                        WHERE 1=1 $filter GROUP BY si.item_id ORDER BY $order LIMIT 10");
    $st->execute($params); return $st->fetchAll();
}
$byFrequency = ranked('frequency DESC, qty DESC', $dateFilter, $params);
$byQty       = ranked('qty DESC',                 $dateFilter, $params);
$byProfit    = ranked('profit DESC',              $dateFilter, $params);
$byMargin    = ranked('margin DESC',              $dateFilter, $params);
?>
<h1>📈 Reports &amp; Analytics</h1>

<div class="card">
  <div class="toolbar">
    <div><label>Report period</label>
      <select onchange="location='index.php?page=reports&period='+this.value">
        <?php foreach (['day'=>'Per Day','week'=>'Per Week','month'=>'Per Month','quarter'=>'Per Quarter','year'=>'Per Year'] as $k=>$lbl): ?>
        <option value="<?= $k ?>" <?= $period===$k?'selected':'' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select></div>
    <div><a class="btn secondary" href="index.php?page=reports&period=<?= e($period) ?>&export=csv">⬇️ Export CSV (opens in Excel)</a></div>
  </div>
  <table><tr><th>Period</th><th class="right">Sales</th><th class="right">Items sold</th><th class="right">Revenue</th><th class="right">Wholesale</th><th class="right">Retail</th><th class="right">Cost</th><th class="right">Profit</th><th class="right">Margin</th></tr>
  <?php foreach ($rows as $r): $m = $r['revenue']>0 ? $r['profit']/$r['revenue']*100 : 0; ?>
    <tr><td><?= e($r['p']) ?></td><td class="right"><?= (int)$r['sales'] ?></td>
        <td class="right"><?= e(rtrim(rtrim(number_format($r['qty'],2),'0'),'.')) ?></td>
        <td class="right"><?= money((float)$r['revenue']) ?></td>
        <td class="right"><?= money((float)$r['wholesale']) ?></td>
        <td class="right"><?= money((float)$r['revenue'] - (float)$r['wholesale']) ?></td>
        <td class="right"><?= money((float)$r['cost']) ?></td>
        <td class="right pos"><strong><?= money((float)$r['profit']) ?></strong></td>
        <td class="right"><?= number_format($m,1) ?>%</td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="muted">No sales recorded yet.</td></tr><?php endif; ?>
  <tr><th>ALL TIME TOTAL</th><th class="right"><?= (int)$tot['sales'] ?></th>
      <th class="right"><?= e(rtrim(rtrim(number_format($tot['qty'],2),'0'),'.')) ?></th>
      <th class="right"><?= money($tot['revenue']) ?></th>
      <th class="right"><?= money($tot['wholesale']) ?></th>
      <th class="right"><?= money($tot['revenue'] - $tot['wholesale']) ?></th>
      <th class="right"><?= money($tot['cost']) ?></th>
      <th class="right pos"><?= money($tot['profit']) ?></th>
      <th class="right"><?= $tot['revenue']>0 ? number_format($tot['profit']/$tot['revenue']*100,1) : 0 ?>%</th></tr>
  </table>
</div>

<form class="toolbar card" method="get">
  <input type="hidden" name="page" value="reports"><input type="hidden" name="period" value="<?= e($period) ?>">
  <div><label>Rankings date range — from</label><input type="date" name="from" value="<?= e($from) ?>"></div>
  <div><label>to</label><input type="date" name="to" value="<?= e($to) ?>"></div>
  <div><button class="btn secondary">Apply</button></div>
  <?php if ($from || $to): ?><div><a class="btn secondary" href="index.php?page=reports">Reset</a></div><?php endif; ?>
</form>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(330px,1fr))">
<?php
$blocks = [
  ['🏃 Fastest-moving products', 'by frequency of sales', $byFrequency, true],
  ['📦 Best sellers by quantity', 'total units moved', $byQty, false],
  ['💰 Most profitable items', 'total profit earned', $byProfit, false],
  ['📊 Best margin items', 'profit as % of revenue', $byMargin, false],
];
foreach ($blocks as [$title, $sub, $data, $showFreq]):
?>
<div class="card">
  <h2 style="margin-top:0"><?= $title ?> <span class="muted" style="font-size:12px">(<?= $sub ?>)</span></h2>
  <table><tr><th>#</th><th>Item</th><?php if ($showFreq): ?><th class="right">Times sold</th><?php endif; ?>
    <th class="right">Qty</th><th class="right">Profit</th><th class="right">Margin</th></tr>
  <?php $r=1; foreach ($data as $d): ?>
    <tr><td><span class="rank"><?= $r++ ?></span></td><td><?= e($d['name']) ?></td>
    <?php if ($showFreq): ?><td class="right"><?= (int)$d['frequency'] ?></td><?php endif; ?>
    <td class="right"><?= e(rtrim(rtrim(number_format($d['qty'],2),'0'),'.')) ?> <?= e($d['symbol'] ?? '') ?></td>
    <td class="right pos"><?= money((float)$d['profit']) ?></td>
    <td class="right"><?= e((string)$d['margin']) ?>%</td></tr>
  <?php endforeach; ?>
  <?php if (!$data): ?><tr><td colspan="6" class="muted">No sales in this range.</td></tr><?php endif; ?>
  </table>
</div>
<?php endforeach; ?>
</div>
