<?php
/** Admin: manage the County > District > Location > Ward list that feeds the pickup form dropdowns. */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login();

if (is_post()) {
    csrf_require();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'add') {
        $d = [
            'county' => clean_text(input('county'), 60), 'sub_county' => clean_text(input('sub_county'), 80),
            'location' => clean_text(input('location'), 80), 'ward' => clean_text(input('ward'), 80), 'is_active' => 1,
        ];
        if (in_array('', [$d['county'], $d['sub_county'], $d['location'], $d['ward']], true)) {
            flash('error', 'County, district, location and ward are all required.');
        } elseif (db_val('SELECT 1 FROM locations WHERE county = ? AND sub_county = ? AND location = ? AND ward = ?', [$d['county'], $d['sub_county'], $d['location'], $d['ward']])) {
            flash('error', 'That combination already exists.');
        } else {
            db_insert('locations', $d);
            flash('success', 'Location added. It now appears in the pickup form.');
        }
    } elseif ($action === 'toggle') {
        $l = db_one('SELECT * FROM locations WHERE id = ?', [$id]);
        if ($l) { db_update('locations', $id, ['is_active' => $l['is_active'] ? 0 : 1]); flash('success', 'Location ' . ($l['is_active'] ? 'disabled.' : 'enabled.')); }
    } elseif ($action === 'delete') {
        require_login('admin');
        db_delete('locations', $id);
        flash('success', 'Location deleted. Existing requests keep their saved address.');
    }
    redirect('admin/locations.php?' . http_build_query(array_filter(['county' => input('f_county'), 'sub' => input('f_sub')])));
}

$counties = array_column(db_all('SELECT DISTINCT county FROM locations ORDER BY county'), 'county');
$county = pick('county', $counties);
$subs = $county !== '' ? array_column(db_all('SELECT DISTINCT sub_county FROM locations WHERE county = ? ORDER BY sub_county', [$county]), 'sub_county') : [];
$sub = pick('sub', $subs);
$where = ['1=1']; $params = [];
if ($county !== '') { $where[] = 'county = ?'; $params[] = $county; }
if ($sub !== '') { $where[] = 'sub_county = ?'; $params[] = $sub; }
$total = (int) db_val('SELECT COUNT(*) FROM locations WHERE ' . implode(' AND ', $where), $params);
[$offset, $pages, $page] = paginate($total, 25);
$rows = db_all('SELECT * FROM locations WHERE ' . implode(' AND ', $where) . ' ORDER BY county, sub_county, location, ward LIMIT 25 OFFSET ' . (int) $offset, $params);

admin_start('Locations', 'locations');
?>
<div class="two-col">
  <div class="panel"><h2>Add a location</h2>
    <form class="admin-form" method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="form-grid">
        <label>County<input name="county" required list="l-counties" maxlength="60" placeholder="e.g. Kirinyaga"><datalist id="l-counties"><?php foreach ($counties as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label>
        <label>District (sub-county)<input name="sub_county" required maxlength="80" placeholder="e.g. Mwea"></label>
        <label>Location<input name="location" required maxlength="80" placeholder="e.g. Thiba"></label>
        <label>Ward<input name="ward" required maxlength="80" placeholder="e.g. Thiba"></label>
      </div>
      <div><button class="btn" type="submit"><?= icon('plus', 14) ?> Add location</button></div>
    </form>
    <p class="muted" style="font-size:12px;margin-top:14px">Seeded with Kirinyaga and Embu. Please verify ward and location names against county records and correct them here. Add other counties the same way and they appear in the form automatically.</p>
  </div>
  <div class="panel"><h2>Coverage</h2>
    <?php foreach (db_all('SELECT county, COUNT(DISTINCT sub_county) AS d, COUNT(DISTINCT location) AS l, COUNT(DISTINCT ward) AS w FROM locations WHERE is_active = 1 GROUP BY county ORDER BY county') as $c): ?>
      <p style="margin:0 0 8px;font-size:13px"><strong><?= e($c['county']) ?></strong> &middot; <?= (int) $c['d'] ?> districts &middot; <?= (int) $c['l'] ?> locations &middot; <?= (int) $c['w'] ?> wards</p>
    <?php endforeach; ?>
  </div>
</div>
<div class="panel">
  <form class="toolbar" method="get">
    <select name="county" onchange="this.form.sub && (this.form.sub.value=''); this.form.submit()"><option value="">All counties</option><?= select_options($counties, $county) ?></select>
    <select name="sub" onchange="this.form.submit()"><option value="">All districts</option><?= select_options($subs, $sub) ?></select>
    <noscript><button class="btn btn-small" type="submit">Filter</button></noscript>
  </form>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>County</th><th>District</th><th>Location</th><th>Ward</th><th>Active</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $l): ?><tr><td><?= e($l['county']) ?></td><td><?= e($l['sub_county']) ?></td><td><?= e($l['location']) ?></td><td><?= e($l['ward']) ?></td>
    <td><?= $l['is_active'] ? '<span class="badge badge-green">Yes</span>' : '<span class="badge badge-grey">No</span>' ?></td>
    <td class="actions">
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><input type="hidden" name="f_county" value="<?= e($county) ?>"><input type="hidden" name="f_sub" value="<?= e($sub) ?>"><button class="link-btn" type="submit"><?= $l['is_active'] ? 'Disable' : 'Enable' ?></button></form>
      <?= is_admin() ? delete_form('delete', (int) $l['id'], 'Delete', 'Delete this location row?') : '' ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <p class="muted" style="font-size:12px"><?= $total ?> row<?= $total === 1 ? '' : 's' ?></p>
  <?= render_pager($page, $pages) ?>
</div>
<?php admin_end();
