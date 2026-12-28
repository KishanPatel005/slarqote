<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../layout.php';
require_tenant();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    if (!is_admin()) { http_response_code(403); die('Only admin can change catalog.'); }
    $act = post('act');
    if ($act === 'cat_add') {
        insert('categories', ['tenant_id' => tid(), 'name' => post('name'), 'default_unit' => post('default_unit', 'Nos'), 'default_gst' => (float)post('default_gst', 0), 'sort' => (int)val("SELECT COALESCE(MAX(sort),0)+1 FROM categories WHERE tenant_id=?", [tid()]), 'active' => 1]);
        flash('Category added.');
    } elseif ($act === 'cat_update') {
        update('categories', ['name' => post('name'), 'default_unit' => post('default_unit', 'Nos'), 'default_gst' => (float)post('default_gst', 0), 'sort' => (int)post('sort', 0), 'active' => post('active') ? 1 : 0], 'id=? AND tenant_id=?', [(int)post('id'), tid()]);
        flash('Category updated.');
    } elseif ($act === 'cat_del') {
        $cid = (int)post('id');
        if (val("SELECT COUNT(*) FROM products WHERE category_id=? AND tenant_id=?", [$cid, tid()]) > 0) flash('Cannot delete: category has products.', 'err');
        else { del('categories', 'id=? AND tenant_id=?', [$cid, tid()]); flash('Category deleted.'); }
    } elseif ($act === 'prod_add') {
        insert('products', ['tenant_id' => tid(), 'category_id' => (int)post('category_id'), 'brand' => post('brand'), 'spec' => post('spec'), 'unit' => post('unit', 'Nos'), 'base_price' => (float)post('base_price'), 'gst_pct' => (float)post('gst_pct', 0), 'warranty' => post('warranty'), 'active' => 1]);
        flash('Product added.');
    } elseif ($act === 'prod_update') {
        update('products', ['category_id' => (int)post('category_id'), 'brand' => post('brand'), 'spec' => post('spec'), 'unit' => post('unit', 'Nos'), 'base_price' => (float)post('base_price'), 'gst_pct' => (float)post('gst_pct', 0), 'warranty' => post('warranty'), 'active' => post('active') ? 1 : 0], 'id=? AND tenant_id=?', [(int)post('id'), tid()]);
        flash('Product updated.');
    } elseif ($act === 'prod_del') {
        del('products', 'id=? AND tenant_id=?', [(int)post('id'), tid()]);
        flash('Product deleted.');
    } elseif ($act === 'prod_toggle') {
        $p = one("SELECT * FROM products WHERE id=? AND tenant_id=?", [(int)post('id'), tid()]);
        if ($p) update('products', ['active' => $p['active'] ? 0 : 1], 'id=?', [$p['id']]);
        flash('Product status updated.');
    } elseif ($act === 'kit_add') {
        insert('kits', ['tenant_id' => tid(), 'name' => post('name'), 'active' => 1]);
        flash('Kit created.');
    } elseif ($act === 'kit_del') {
        $kid = (int)post('id');
        if (val("SELECT COUNT(*) FROM kits WHERE id=? AND tenant_id=?", [$kid, tid()])) {
            del('kit_items', 'kit_id=?', [$kid]);
            del('kits', 'id=?', [$kid]);
            flash('Kit deleted.');
        }
    } elseif ($act === 'kit_item_add') {
        $kid = (int)post('kit_id');
        $kit = one("SELECT * FROM kits WHERE id=? AND tenant_id=?", [$kid, tid()]);
        if ($kit) {
            $row = ['kit_id' => $kid, 'product_id' => null, 'description' => post('description'), 'spec' => post('spec'), 'qty' => (float)post('qty', 1), 'unit' => post('unit', 'Nos'), 'rate' => (float)post('rate'), 'warranty' => post('warranty')];
            $pid = (int)post('product_id');
            if ($pid) {
                $p = one("SELECT * FROM products WHERE id=? AND tenant_id=?", [$pid, tid()]);
                if ($p) {
                    $cat = one("SELECT * FROM categories WHERE id=?", [$p['category_id']]);
                    $row['product_id'] = $p['id'];
                    $row['description'] = $cat['name'] ?? '';
                    $row['spec'] = trim($p['brand'] . ' ' . $p['spec']);
                    $row['unit'] = $p['unit'];
                    $row['rate'] = post('rate') !== '' ? (float)post('rate') : (float)$p['base_price'];
                    $row['warranty'] = $p['warranty'];
                }
            }
            insert('kit_items', $row);
            flash('Kit item added.');
        }
        redirect(url('app/catalog.php?tab=kits&kit=' . $kid));
    } elseif ($act === 'kit_item_del') {
        del('kit_items', 'id=? AND kit_id IN (SELECT id FROM kits WHERE tenant_id=?)', [(int)post('id'), tid()]);
        flash('Kit item removed.');
    }
    $back = post('back') ?: url('app/catalog.php');
    redirect($back);
}
$tab = get('tab', 'categories');
$cats = all("SELECT * FROM categories WHERE tenant_id=? ORDER BY sort, id", [tid()]);
$editCat = get('edit_cat') ? one("SELECT * FROM categories WHERE id=? AND tenant_id=?", [(int)get('edit_cat'), tid()]) : null;
$editProd = get('edit_prod') ? one("SELECT * FROM products WHERE id=? AND tenant_id=?", [(int)get('edit_prod'), tid()]) : null;
$filterCat = (int)get('cat', 0);
$prods = $filterCat
    ? all("SELECT p.*, c.name AS cname, c.default_gst FROM products p JOIN categories c ON c.id=p.category_id WHERE p.tenant_id=? AND p.category_id=? ORDER BY p.id DESC", [tid(), $filterCat])
    : all("SELECT p.*, c.name AS cname, c.default_gst FROM products p JOIN categories c ON c.id=p.category_id WHERE p.tenant_id=? ORDER BY c.sort, p.id DESC", [tid()]);
$kits = all("SELECT k.*, (SELECT COUNT(*) FROM kit_items ki WHERE ki.kit_id=k.id) AS icnt FROM kits k WHERE k.tenant_id=? ORDER BY k.id DESC", [tid()]);
$kitId = (int)get('kit', 0);
$editKit = $kitId ? one("SELECT * FROM kits WHERE id=? AND tenant_id=?", [$kitId, tid()]) : null;
$kitItems = $kitId ? all("SELECT * FROM kit_items WHERE kit_id=? ORDER BY id", [$kitId]) : [];
render_header('Catalog', 'catalog');
?>
<div class="page-head"><h1>Rate Card / Catalog</h1><?php if (!is_admin()): ?><span class="small muted">Read-only (Admin only)</span><?php endif; ?></div>
<div class="tabs">
  <a class="<?= $tab === 'categories' ? 'active' : '' ?>" href="?tab=categories">Categories</a>
  <a class="<?= $tab === 'products' ? 'active' : '' ?>" href="?tab=products">Products</a>
  <a class="<?= $tab === 'kits' ? 'active' : '' ?>" href="?tab=kits">Quick Kits</a>
</div>
<?php if ($tab === 'categories'): ?>
<?php if (is_admin()): ?>
<div class="card"><h2><?= $editCat ? 'Edit Category' : 'Add Category' ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="<?= $editCat ? 'cat_update' : 'cat_add' ?>">
  <?php if ($editCat): ?><input type="hidden" name="id" value="<?= $editCat['id'] ?>"><?php endif; ?>
  <div class="row"><label>Category Name<input name="name" required value="<?= h($editCat['name'] ?? '') ?>" placeholder="Solar Panel"></label>
  <label>Unit<select name="default_unit"><?php foreach (['Nos','Watt','kW','Set','Lot','Meter','SqFt','Hour'] as $u): ?><option <?= ($editCat['default_unit'] ?? 'Nos') === $u ? 'selected' : '' ?>><?= $u ?></option><?php endforeach; ?></select></label></div>
  <div class="row"><label>Default GST %<input type="number" step="0.01" name="default_gst" value="<?= h($editCat['default_gst'] ?? 0) ?>"></label>
  <?php if ($editCat): ?><label>Sort Order<input type="number" name="sort" value="<?= (int)$editCat['sort'] ?>"></label><?php endif; ?></div>
  <?php if ($editCat): ?><label class="chk" style="width:fit-content;margin-bottom:10px"><input type="checkbox" name="active" <?= $editCat['active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
  <div class="btn-row"><button class="btn primary"><?= $editCat ? 'Update' : 'Add Category' ?></button><?php if ($editCat): ?><a class="btn" href="?tab=categories">Cancel</a><?php endif; ?></div>
</form></div>
<?php endif; ?>
<div class="card"><div class="tbl-wrap"><table class="tbl">
<thead><tr><th>#</th><th>Category</th><th>Unit</th><th>GST %</th><th>Active</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($cats as $c): ?>
<tr><td><?= (int)$c['sort'] ?></td><td><strong><?= h($c['name']) ?></strong></td><td><?= h($c['default_unit']) ?></td><td><?= h($c['default_gst']) ?>%</td><td><?= $c['active'] ? '✓' : '✗' ?></td>
<?php if (is_admin()): ?><td><div class="btn-row"><a class="btn sm" href="?tab=categories&edit_cat=<?= $c['id'] ?>">Edit</a>
<form method="post" onsubmit="return confirm('Delete category?')"><?= csrf_field() ?><input type="hidden" name="act" value="cat_del"><input type="hidden" name="id" value="<?= $c['id'] ?>"><input type="hidden" name="back" value="?tab=categories"><button class="btn sm danger">Del</button></form></div></td><?php endif; ?></tr>
<?php endforeach; ?>
<?php if (!$cats): ?><tr><td colspan="6" class="center muted">No categories. Add your first.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php elseif ($tab === 'products'): ?>
<?php if (is_admin()): ?>
<div class="card"><h2><?= $editProd ? 'Edit Product' : 'Add Product' ?></h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="<?= $editProd ? 'prod_update' : 'prod_add' ?>">
  <?php if ($editProd): ?><input type="hidden" name="id" value="<?= $editProd['id'] ?>"><input type="hidden" name="back" value="?tab=products"><?php endif; ?>
  <label>Category<select name="category_id" required onchange="var c=this.options[this.selectedIndex];document.getElementById('pu').value=c.dataset.unit||'Nos';document.getElementById('pg').value=c.dataset.gst||0;">
    <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" data-unit="<?= h($c['default_unit']) ?>" data-gst="<?= h($c['default_gst']) ?>" <?= (($editProd['category_id'] ?? 0) == $c['id']) ? 'selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?>
  </select></label>
  <div class="row"><label>Brand / Make<input name="brand" required value="<?= h($editProd['brand'] ?? '') ?>" placeholder="Adani"></label>
  <label>Spec / Wattage<input name="spec" value="<?= h($editProd['spec'] ?? '') ?>" placeholder="540-555W Mono PERC"></label></div>
  <div class="row"><label>Unit<input id="pu" name="unit" value="<?= h($editProd['unit'] ?? 'Nos') ?>"></label>
  <label>Base Price (₹)<input type="number" step="0.01" name="base_price" required value="<?= h($editProd['base_price'] ?? '') ?>"></label>
  <label>GST %<input id="pg" type="number" step="0.01" name="gst_pct" value="<?= h($editProd['gst_pct'] ?? 0) ?>"></label></div>
  <label>Warranty Text<input name="warranty" value="<?= h($editProd['warranty'] ?? '') ?>" placeholder="12 Yrs Mfg / 30 Yrs Performance"></label>
  <?php if ($editProd): ?><label class="chk" style="width:fit-content;margin-bottom:10px"><input type="checkbox" name="active" <?= $editProd['active'] ? 'checked' : '' ?>> Active</label><?php endif; ?>
  <div class="btn-row"><button class="btn primary"><?= $editProd ? 'Update Product' : 'Add Product' ?></button><?php if ($editProd): ?><a class="btn" href="?tab=products">Cancel</a><?php endif; ?></div>
</form></div>
<?php endif; ?>
<div class="card flat"><div class="tabs" style="margin:0">
  <a class="<?= !$filterCat ? 'active' : '' ?>" href="?tab=products">All</a>
  <?php foreach ($cats as $c): ?><a class="<?= $filterCat === (int)$c['id'] ? 'active' : '' ?>" href="?tab=products&cat=<?= $c['id'] ?>"><?= h($c['name']) ?></a><?php endforeach; ?>
</div></div>
<div class="card"><div class="tbl-wrap"><table class="tbl">
<thead><tr><th>Category</th><th>Brand</th><th>Spec</th><th>Price</th><th>Warranty</th><th>On</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($prods as $p): ?>
<tr><td><span class="small muted"><?= h($p['cname']) ?></span></td>
<td><strong><?= h($p['brand']) ?></strong></td>
<td class="small"><?= h($p['spec']) ?></td>
<td><strong><?= money($p['base_price']) ?></strong><br><span class="small muted">/<?= h($p['unit']) ?></span></td>
<td class="small muted" style="max-width:150px"><?= h($p['warranty']) ?></td>
<td><?= $p['active'] ? '✓' : '✗' ?></td>
<?php if (is_admin()): ?><td><div class="btn-row"><a class="btn sm" href="?tab=products&edit_prod=<?= $p['id'] ?>">Edit</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="prod_toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="back" value="?tab=products<?= $filterCat ? '&cat=' . $filterCat : '' ?>"><button class="btn sm"><?= $p['active'] ? 'Off' : 'On' ?></button></form>
<form method="post" onsubmit="return confirm('Delete product?')"><?= csrf_field() ?><input type="hidden" name="act" value="prod_del"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="back" value="?tab=products"><button class="btn sm danger">Del</button></form></div></td><?php endif; ?></tr>
<?php endforeach; ?>
<?php if (!$prods): ?><tr><td colspan="7" class="center muted">No products yet.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php else: ?>
<?php if (is_admin()): ?>
<div class="card"><h2>Create Quick Kit</h2>
<form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="act" value="kit_add"><input type="hidden" name="back" value="?tab=kits">
  <div class="row"><label>Kit Name<input name="name" required placeholder="3 kW Residential Kit"></label><button class="btn primary fix">＋ Create Kit</button></div>
</form></div>
<?php endif; ?>
<?php foreach ($kits as $k): ?>
<div class="card">
  <div class="flex between wrapx">
    <div><strong><?= h($k['name']) ?></strong><div class="small muted"><?= (int)$k['icnt'] ?> items</div></div>
    <div class="btn-row"><a class="btn sm primary" href="?tab=kits&kit=<?= $k['id'] ?>">Open</a>
    <?php if (is_admin()): ?><form method="post" onsubmit="return confirm('Delete kit?')"><?= csrf_field() ?><input type="hidden" name="act" value="kit_del"><input type="hidden" name="id" value="<?= $k['id'] ?>"><input type="hidden" name="back" value="?tab=kits"><button class="btn sm danger">Del</button></form><?php endif; ?></div>
  </div>
</div>
<?php endforeach; ?>
<?php if (!$kits): ?><div class="card center muted">No kits yet.</div><?php endif; ?>
<?php if ($editKit): ?>
<div class="card"><h2>Kit Items — <?= h($editKit['name']) ?></h2>
<?php if (is_admin()): ?>
<form method="post" class="form mb12"><?= csrf_field() ?><input type="hidden" name="act" value="kit_item_add"><input type="hidden" name="kit_id" value="<?= $editKit['id'] ?>">
  <label>Pick Product from Catalog<select name="product_id" id="kitProd">
    <option value="">— Custom item —</option>
    <?php foreach ($prods as $p): ?><option value="<?= $p['id'] ?>"><?= h($p['cname'] . ' — ' . $p['brand'] . ' ' . $p['spec'] . ' — ₹' . $p['base_price']) ?></option><?php endforeach; ?>
  </select></label>
  <div class="row"><label>Qty<input type="number" step="0.01" name="qty" value="1"></label>
  <label>Rate (₹, optional override)<input type="number" step="0.01" name="rate"></label></div>
  <div class="sec-title">Or Custom Item</div>
  <div class="row"><label>Description<input name="description" placeholder="Solar Panel"></label><label>Spec<input name="spec"></label></div>
  <div class="row"><label>Unit<input name="unit" value="Nos"></label><label>Warranty<input name="warranty"></label></div>
  <button class="btn primary block">Add to Kit</button>
</form>
<?php endif; ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>#</th><th>Description</th><th>Spec</th><th>Qty</th><th>Rate</th><?php if (is_admin()): ?><th></th><?php endif; ?></tr></thead><tbody>
<?php foreach ($kitItems as $ki): ?>
<tr><td><?= (int)$ki['id'] % 1000 ?></td><td><strong><?= h($ki['description']) ?></strong></td><td class="small"><?= h($ki['spec']) ?></td><td><?= (float)$ki['qty'] ?> <?= h($ki['unit']) ?></td><td><?= money($ki['rate']) ?></td>
<?php if (is_admin()): ?><td><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="kit_item_del"><input type="hidden" name="id" value="<?= $ki['id'] ?>"><input type="hidden" name="back" value="?tab=kits&kit=<?= $editKit['id'] ?>"><button class="btn sm danger">×</button></form></td><?php endif; ?></tr>
<?php endforeach; ?>
<?php if (!$kitItems): ?><tr><td colspan="6" class="center muted">Empty kit.</td></tr><?php endif; ?>
</tbody></table></div>
<a class="btn mt12" href="?tab=kits">← All Kits</a>
</div>
<?php endif; ?>
<?php endif; ?>
<?php render_footer('catalog'); ?>
