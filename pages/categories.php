<?php
$pdo = db();
if (is_post()) {
    $action = post('action');
    if ($action === 'save') {
        $id   = (int)post('id');
        $name = trim((string)post('name'));
        if ($name === '') { flash('Category name is required.', 'error'); redirect('index.php?page=categories'); }
        if ($id) { $pdo->prepare('UPDATE categories SET name=? WHERE id=?')->execute([$name, $id]); flash("Category \"$name\" updated."); }
        else {
            try { $pdo->prepare('INSERT INTO categories(name) VALUES(?)')->execute([$name]); flash("Category \"$name\" added."); }
            catch (PDOException $e) { flash("Category \"$name\" already exists.", 'error'); }
        }
    }
    if ($action === 'delete') {
        try { $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([(int)post('id')]); flash('Category deleted.'); }
        catch (PDOException $e) { flash('Cannot delete: some items still use this category.', 'error'); }
    }
    redirect('index.php?page=categories');
}
$edit = null;
if (getp('edit')) { $st = $pdo->prepare('SELECT * FROM categories WHERE id=?'); $st->execute([(int)getp('edit')]); $edit = $st->fetch(); }
$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM items i WHERE i.category_id=c.id) items,
                     (SELECT COALESCE(SUM(si.profit),0) FROM sale_items si JOIN items i2 ON i2.id=si.item_id WHERE i2.category_id=c.id) profit
                     FROM categories c ORDER BY c.name")->fetchAll();
?>
<h1>🗂️️ Categories</h1>
<div class="card">
  <h2 style="margin-top:0"><?= $edit ? '✏️ Edit category' : '➕ Add category' ?></h2>
  <form method="post" class="toolbar">
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <div><label>Category name *</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Snacks, Cleaning, Electronics"></div>
    <div><button><?= $edit ? '💾 Save' : '➕ Add' ?></button>
    <?php if ($edit): ?><a class="btn secondary" href="index.php?page=categories">Cancel</a><?php endif; ?></div>
  </form>
</div>
<div class="card" style="padding:0;overflow:auto">
<table>
<tr><th>Category</th><th class="right">Items</th><th class="right">Lifetime profit</th><th>Actions</th></tr>
<?php foreach ($cats as $c): ?>
<tr><td><?= e($c['name']) ?></td><td class="right"><?= (int)$c['items'] ?></td><td class="right pos"><?= money((float)$c['profit']) ?></td>
<td><a class="btn small" href="index.php?page=categories&edit=<?= $c['id'] ?>">Edit</a>
<form class="inline" method="post" onsubmit="return confirm('Delete this category?')">
<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
<button class="btn small danger">Delete</button></form></td></tr>
<?php endforeach; ?>
</table>
</div>
