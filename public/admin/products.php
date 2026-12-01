<?php
/** Admin: product catalogue CRUD. Prices are restricted to KES 20 - 2,500 (affordability motto). */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login();

$errors = [];
$form = null;

if (is_post()) {
    csrf_require();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'delete') {
        require_login('admin');
        if (get_product($id)) { db_delete('products', $id); flash('success', 'Product deleted. Past orders keep their original item names and prices.'); }
        redirect('admin/products.php');
    }
    if ($action === 'toggle') {
        $p = get_product($id);
        if ($p) { db_update('products', $id, ['is_available' => $p['is_available'] ? 0 : 1]); flash('success', $p['name'] . ($p['is_available'] ? ' hidden from the shop.' : ' is now visible in the shop.')); }
        redirect('admin/products.php');
    }
    if ($action === 'save') {
        [$d, $errors] = validate_product($_POST);
        if (!$errors) {
            if ($id > 0 && get_product($id)) {
                db_update('products', $id, $d);
                flash('success', 'Product updated.');
            } else {
                $d['created_at'] = now();
                db_insert('products', $d);
                flash('success', 'Product added.');
            }
            redirect('admin/products.php');
        }
        $form = array_merge($_POST, ['id' => $id]);
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$isNew = isset($_GET['new']) || ($form !== null && (int) ($form['id'] ?? 0) === 0);
if ($form === null && $editId > 0) {
    $form = get_product($editId);
    if (!$form) { flash('error', 'Product not found.'); redirect('admin/products.php'); }
}

if ($form !== null || $isNew) {
    $form ??= ['id' => 0, 'name' => '', 'category' => '', 'purpose' => '', 'description' => '', 'unit_price' => '', 'stock' => 100, 'is_available' => 1, 'color' => 'mint', 'icon' => 'package'];
    $avail = $_POST ? isset($_POST['is_available']) : (bool) ($form['is_available'] ?? 1);
    admin_start((int) ($form['id'] ?? 0) > 0 ? 'Edit product' : 'Add product', 'products');
    ?>
    <p><a class="text-button" href="<?= e(url('admin/products.php')) ?>">&larr; Back to products</a></p>
    <div class="panel"><form class="admin-form" method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">
      <div class="form-grid">
        <label>Name<input name="name" required maxlength="120" value="<?= e($form['name']) ?>"><?= field_msg($errors, 'name') ?></label>
        <label>Category<select name="category" required><option value="">Select category</option><?= select_options(PRODUCT_CATEGORIES, (string) $form['category']) ?></select><?= field_msg($errors, 'category') ?></label>
      </div>
      <label>What is it used for (purpose)<input name="purpose" required maxlength="160" value="<?= e($form['purpose']) ?>"><?= field_msg($errors, 'purpose') ?></label>
      <label>Short description<input name="description" required maxlength="255" value="<?= e($form['description']) ?>"><?= field_msg($errors, 'description') ?></label>
      <div class="form-grid">
        <label>Price (KES <?= PRODUCT_MIN_PRICE ?> to <?= number_format(PRODUCT_MAX_PRICE) ?>)<input name="unit_price" type="number" required min="<?= PRODUCT_MIN_PRICE ?>" max="<?= PRODUCT_MAX_PRICE ?>" step="1" value="<?= e($form['unit_price']) ?>"><?= field_msg($errors, 'unit_price') ?></label>
        <label>Stock<input name="stock" type="number" min="0" step="1" value="<?= e($form['stock']) ?>"></label>
      </div>
      <div class="form-grid">
        <label>Card colour<select name="color"><?= select_options(['mint', 'blue', 'yellow', 'sky', 'aqua', 'peach'], (string) $form['color']) ?></select><span class="hint">Yellow is reserved for hazard and safety items.</span></label>
        <label>Icon<select name="icon"><?= select_options(icon_choices(), (string) $form['icon']) ?></select></label>
      </div>
      <label class="check"><input type="checkbox" name="is_available" value="1"<?= $avail ? ' checked' : '' ?>> Visible and available in the shop</label>
      <div class="actions"><button class="btn" type="submit"><?= icon('check', 15) ?> Save product</button><a href="<?= e(url('admin/products.php')) ?>">Cancel</a></div>
    </form></div>
    <?php
    admin_end();
    return;
}

$cat = pick('category', PRODUCT_CATEGORIES);
$q = clean_text((string) ($_GET['q'] ?? ''), 60);
$where = ['1=1']; $params = [];
if ($cat !== '') { $where[] = 'category = ?'; $params[] = $cat; }
if ($q !== '') { $where[] = '(name LIKE ? OR purpose LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
$rows = db_all('SELECT * FROM products WHERE ' . implode(' AND ', $where) . ' ORDER BY category, unit_price, name', $params);

admin_start('Products', 'products');
?>
<div class="panel">
  <form class="toolbar" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products...">
    <select name="category"><option value="">All categories</option><?= select_options(PRODUCT_CATEGORIES, $cat) ?></select>
    <button class="btn btn-small" type="submit">Filter</button>
    <a class="btn btn-small" href="?new=1"><?= icon('plus', 14) ?> Add product</a>
  </form>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>Product</th><th>Category</th><th>Purpose</th><th>Price</th><th>Stock</th><th>Shop</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $p): ?><tr>
    <td><strong><?= e($p['name']) ?></strong></td><td><?= e($p['category']) ?></td><td><?= e($p['purpose']) ?></td><td><?= e(kes($p['unit_price'])) ?></td><td><?= (int) $p['stock'] ?></td>
    <td><?= $p['is_available'] ? '<span class="badge badge-green">Visible</span>' : '<span class="badge badge-grey">Hidden</span>' ?></td>
    <td class="actions"><a href="?edit=<?= (int) $p['id'] ?>">Edit</a>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="link-btn" type="submit"><?= $p['is_available'] ? 'Hide' : 'Show' ?></button></form>
      <?= is_admin() ? delete_form('delete', (int) $p['id'], 'Delete', 'Delete this product? Past orders are kept.') : '' ?></td>
  </tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No products match.</td></tr><?php endif; ?></tbody></table></div>
  <p class="muted" style="font-size:12px"><?= count($rows) ?> product<?= count($rows) === 1 ? '' : 's' ?>. Prices must stay between <?= e(kes(PRODUCT_MIN_PRICE)) ?> and <?= e(kes(PRODUCT_MAX_PRICE)) ?>.</p>
</div>
<?php admin_end();
