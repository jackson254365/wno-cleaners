<?php
declare(strict_types=1);

/**
 * Shared list + detail + update screen used by BOTH "Service requests" and "Problem reports"
 * (they have the same workflow: filter, open, set status, assign, add notes, delete, export).
 *
 * $c keys: table, script, title, active, statuses, type_col, type_options(value=>label), type_label, summary_col(label=>column)
 */
function admin_case_page(array $c): void
{
    require_login();
    $table = $c['table'];
    $self = $c['script'];

    /* ---------- POST: update / delete ---------- */
    if (is_post()) {
        csrf_require();
        $id = (int) input('id');
        $row = db_one("SELECT * FROM $table WHERE id = ?", [$id]);
        if (!$row) {
            flash('error', 'That record no longer exists.');
            redirect($self);
        }
        if (input('action') === 'update') {
            $status = input('status');
            if (!in_array($status, $c['statuses'], true)) {
                flash('error', 'Choose a valid status.');
                redirect($self . '?id=' . $id);
            }
            $assigned = (int) input('assigned_to');
            if ($assigned && !db_val('SELECT 1 FROM users WHERE id = ? AND is_active = 1', [$assigned])) {
                $assigned = 0;
            }
            db_update($table, $id, [
                'status' => $status, 'assigned_to' => $assigned ?: null,
                'admin_notes' => clean_multiline(input('admin_notes'), 2000) ?: null, 'updated_at' => now(),
            ]);
            flash('success', 'Updated ' . $row['ref_code'] . '.');
            redirect($self . '?id=' . $id);
        }
        if (input('action') === 'delete') {
            require_login('admin');
            db_delete($table, $id);
            flash('success', 'Deleted ' . $row['ref_code'] . '.');
            redirect($self);
        }
        redirect($self);
    }

    /* ---------- Filters ---------- */
    $status = pick('status', $c['statuses']);
    $type = pick('type', array_keys($c['type_options']));
    $county = pick('county', ['Kirinyaga', 'Embu']);
    $q = clean_text((string) ($_GET['q'] ?? ''), 60);
    $where = ['1=1'];
    $params = [];
    if ($status !== '') { $where[] = 'r.status = ?'; $params[] = $status; }
    if ($type !== '') { $where[] = 'r.' . $c['type_col'] . ' = ?'; $params[] = $type; }
    if ($county !== '') { $where[] = 'r.county = ?'; $params[] = $county; }
    if ($q !== '') {
        $where[] = '(r.ref_code LIKE ? OR r.full_name LIKE ? OR r.phone LIKE ? OR r.ward LIKE ? OR r.location LIKE ? OR r.specifics LIKE ?)';
        for ($i = 0; $i < 6; $i++) $params[] = '%' . $q . '%';
    }
    $whereSql = implode(' AND ', $where);

    /* ---------- CSV export ---------- */
    if (isset($_GET['export'])) {
        $rows = db_all("SELECT r.ref_code, r.{$c['type_col']} AS kind, r.full_name, r.phone, r.county, r.sub_county, r.location, r.ward, r.specifics, r.status, r.created_at FROM $table r WHERE $whereSql ORDER BY r.created_at DESC", $params);
        csv_download($c['active'] . '-' . date('Ymd') . '.csv', ['Reference', 'Type', 'Name', 'Phone', 'County', 'District', 'Location', 'Ward', 'Specifics', 'Status', 'Created'], $rows);
    }

    /* ---------- Detail view ---------- */
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        $r = db_one("SELECT r.*, u.full_name AS assignee FROM $table r LEFT JOIN users u ON u.id = r.assigned_to WHERE r.id = ?", [$id]);
        if (!$r) {
            flash('error', 'Record not found.');
            redirect($self);
        }
        admin_start($r['ref_code'], $c['active']);
        $kind = $c['type_options'][$r[$c['type_col']]] ?? $r[$c['type_col']];
        ?>
        <p><a class="text-button" href="<?= e(url($self)) ?>">&larr; Back to <?= e(strtolower($c['title'])) ?></a></p>
        <div class="two-col">
          <div class="panel"><h2>Details</h2>
            <dl class="detail-grid">
              <dt>Reference</dt><dd><span class="ref-code"><?= e($r['ref_code']) ?></span></dd>
              <dt><?= e($c['type_label']) ?></dt><dd><?= e($kind) ?></dd>
              <dt>Status</dt><dd><?= status_badge($r['status']) ?></dd>
              <dt>Name</dt><dd><?= e($r['full_name']) ?></dd>
              <dt>Phone</dt><dd><a href="tel:+<?= e($r['phone']) ?>"><?= e(display_phone($r['phone'])) ?></a></dd>
              <dt>Email</dt><dd><?= $r['email'] ? e($r['email']) : '<span class="muted">-</span>' ?></dd>
              <dt>County</dt><dd><?= e($r['county']) ?></dd>
              <dt>District</dt><dd><?= e($r['sub_county']) ?></dd>
              <dt>Location</dt><dd><?= e($r['location']) ?></dd>
              <dt>Ward</dt><dd><?= e($r['ward']) ?></dd>
              <dt>Specifics</dt><dd><?= e($r['specifics']) ?></dd>
              <?php if (!empty($r['waste_type'])): ?><dt>Waste type</dt><dd><?= e($r['waste_type']) ?></dd><?php endif; ?>
              <?php if (!empty($r['preferred_date'])): ?><dt>Preferred date</dt><dd><?= e($r['preferred_date']) ?></dd><?php endif; ?>
              <dt>Received</dt><dd><?= e($r['created_at']) ?> (<?= e(time_ago($r['created_at'])) ?>)</dd>
              <dt>Assigned to</dt><dd><?= $r['assignee'] ? e($r['assignee']) : '<span class="muted">Unassigned</span>' ?></dd>
            </dl>
            <?php $text = $r['details'] ?? $r['description'] ?? ''; if ($text !== ''): ?><h3 style="margin:18px 0 8px;font-size:14px">Customer message</h3><div class="pre"><?= e($text) ?></div><?php endif; ?>
          </div>
          <div class="panel"><h2>Update</h2>
            <form class="admin-form" method="post">
              <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <label>Status<select name="status"><?= select_options($c['statuses'], $r['status']) ?></select></label>
              <label>Assign to<select name="assigned_to"><option value="0">Unassigned</option><?php foreach (users_for_assignment() as $u): ?><option value="<?= (int) $u['id'] ?>"<?= (int) $r['assigned_to'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select></label>
              <label>Internal notes<textarea name="admin_notes" rows="5" maxlength="2000" placeholder="Visible to staff only"><?= e($r['admin_notes'] ?? '') ?></textarea></label>
              <div class="actions"><button class="btn" type="submit"><?= icon('check', 15) ?> Save changes</button><?= is_admin() ? delete_form('delete', (int) $r['id'], 'Delete record') : '' ?></div>
            </form>
          </div>
        </div>
        <?php
        admin_end();
        return;
    }

    /* ---------- List view ---------- */
    $total = (int) db_val("SELECT COUNT(*) FROM $table r WHERE $whereSql", $params);
    [$offset, $pages, $page] = paginate($total, 15);
    $rows = db_all("SELECT r.* FROM $table r WHERE $whereSql ORDER BY r.created_at DESC, r.id DESC LIMIT 15 OFFSET " . (int) $offset, $params);
    admin_start($c['title'], $c['active']);
    ?>
    <div class="panel">
      <form class="toolbar" method="get">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search reference, name, phone, ward...">
        <select name="status"><option value="">All statuses</option><?= select_options($c['statuses'], $status) ?></select>
        <select name="type"><option value="">All <?= e(strtolower($c['type_label'])) ?>s</option><?php foreach ($c['type_options'] as $k => $label): ?><option value="<?= e($k) ?>"<?= $type === (string) $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
        <select name="county"><option value="">All counties</option><?= select_options(['Kirinyaga', 'Embu'], $county) ?></select>
        <button class="btn btn-small" type="submit">Filter</button>
        <a class="btn btn-small btn-outline" href="?<?= e(query_without(['page']) . '&export=1') ?>"><?= icon('download', 13) ?> CSV</a>
      </form>
      <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Reference</th><th>Customer</th><th><?= e($c['type_label']) ?></th><th>Area</th><th>Status</th><th>Received</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><span class="ref-code"><?= e($r['ref_code']) ?></span></td>
            <td><strong><?= e($r['full_name']) ?></strong><br><span class="muted"><?= e(display_phone($r['phone'])) ?></span></td>
            <td><?= e($c['type_options'][$r[$c['type_col']]] ?? $r[$c['type_col']]) ?></td>
            <td><?= e($r['ward']) ?>, <?= e($r['sub_county']) ?><br><span class="muted"><?= e($r['county']) ?></span></td>
            <td><?= status_badge($r['status']) ?></td>
            <td><?= e(time_ago($r['created_at'])) ?></td>
            <td class="actions"><a href="?id=<?= (int) $r['id'] ?>">Open</a></td>
          </tr>
        <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="muted">Nothing matches these filters yet.</td></tr><?php endif; ?>
        </tbody></table></div>
      <p class="muted" style="font-size:12px"><?= $total ?> record<?= $total === 1 ? '' : 's' ?></p>
      <?= render_pager($page, $pages) ?>
    </div>
    <?php
    admin_end();
}
