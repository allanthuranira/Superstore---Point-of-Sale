<?php
$pdo = db();
if (is_post()) {
    $action = post('action');
    if ($action === 'save') {
        $id     = (int)post('id');
        $name   = trim((string)post('name'));
        $symbol = trim((string)post('symbol')) ?: $name;
        if ($name === '') { flash('Unit name is required.', 'error'); redirect('index.php?page=units'); }
        if ($id) {
            $pdo->prepare('UPDATE units SET name=?, symbol=? WHERE id=?')->execute([$name, $symbol, $id]);
            flash("Unit \"$name\" updated.");
        } else {
            try {
                $pdo->prepare('INSERT INTO units(name,symbol) VALUES(?,?)')->execute([$name, $symbol]);
                flash("Unit \"$name\" added — you can now use it on any item.");
            } catch (PDOException $e) { flash("Unit \"$name\" already exists.", 'error'); }
        }
    }
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM units WHERE id=?')->execute([(int)post('id')]);
            flash('Unit deleted.');
        } catch (PDOException $e) { flash('Cannot delete: some items still use this unit.', 'error'); }
    }
    redirect('index.php?page=units');
}
$edit = null;
if (getp('edit')) { $st = $pdo->prepare('SELECT * FROM units WHERE id=?'); $st->execute([(int)getp('edit')]); $edit = $st->fetch(); }
$units = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM items i WHERE i.unit_id=u.id) used FROM units u ORDER BY u.name")->fetchAll();
?>
<h1>📏 Units of Measure <span class="muted" style="font-size:14px">— fully customisable: add litres, kgs, dozens, cartons, sacks… anything</span></h1>
<div class="card">
  <h2 style="margin-top:0"><?= $edit ? '✏️ Edit unit' : '➕ Add a custom unit' ?></h2>
  <form method="post" class="toolbar">
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div><label>Unit name *</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Crate, Bale, Jerrican, Gallon, Bundle"></div>
    <div><label>Short symbol</label><input name="symbol" value="<?= e($edit['symbol'] ?? '') ?>" placeholder="e.g. crt, bale, jerr"></div>
    <div><button><?= $edit ? '💾 Save' : '➕ Add unit' ?></button>
    <?php if ($edit): ?><a class="btn secondary" href="index.php?page=units">Cancel</a><?php endif; ?></div>
  </form>
</div>
<div class="card" style="padding:0;overflow:auto">
<table>
<tr><th>Unit</th><th>Symbol</th><th class="right">Items using it</th><th>Actions</th></tr>
<?php foreach ($units as $u): ?>
<tr><td><?= e($u['name']) ?></td><td><?= e($u['symbol']) ?></td><td class="right"><?= (int)$u['used'] ?></td>
<td><a class="btn small" href="index.php?page=units&edit=<?= $u['id'] ?>">Edit</a>
<form class="inline" method="post" onsubmit="return confirm('Delete this unit?')">
<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>">
<button class="btn small danger">Delete</button></form></td></tr>
<?php endforeach; ?>
</table>
</div>
