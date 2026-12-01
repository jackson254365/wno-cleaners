<?php
/** Admin only: manage staff accounts (create, activate/deactivate, reset password, change role). */
require_once __DIR__ . '/../../src/bootstrap.php';
$me = require_login('admin');
$errors = [];

function temp_password(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $p = '';
    for ($i = 0; $i < 10; $i++) $p .= $chars[random_int(0, strlen($chars) - 1)];
    return $p . 'a1A'; // guarantees the strength rule
}

if (is_post()) {
    csrf_require();
    $action = input('action');
    $id = (int) input('id');
    $target = $id ? db_one('SELECT * FROM users WHERE id = ?', [$id]) : null;

    if ($action === 'add') {
        $name = clean_text(input('full_name'), 120);
        $email = strtolower(input('email'));
        $role = input('role') === 'admin' ? 'admin' : 'staff';
        if (mb_strlen($name) < 2) $errors['full_name'] = 'Enter a name.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
        elseif (db_val('SELECT 1 FROM users WHERE email = ?', [$email])) $errors['email'] = 'That email already has an account.';
        if (!$errors) {
            $pw = temp_password();
            db_insert('users', ['full_name' => $name, 'email' => $email, 'role' => $role, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
                'is_active' => 1, 'must_change_password' => 1, 'created_at' => now()]);
            flash('success', "Account created for $email. Temporary password (shown once): $pw");
            redirect('admin/users.php');
        }
    } elseif ($target && $action === 'toggle' && (int) $target['id'] !== (int) $me['id']) {
        db_update('users', $id, ['is_active' => $target['is_active'] ? 0 : 1]);
        flash('success', $target['full_name'] . ($target['is_active'] ? ' deactivated.' : ' re-activated.'));
        redirect('admin/users.php');
    } elseif ($target && $action === 'reset') {
        $pw = temp_password();
        db_update('users', $id, ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1]);
        flash('success', 'New temporary password for ' . $target['email'] . ' (shown once): ' . $pw);
        redirect('admin/users.php');
    } elseif ($target && $action === 'role' && (int) $target['id'] !== (int) $me['id']) {
        db_update('users', $id, ['role' => input('role') === 'admin' ? 'admin' : 'staff']);
        flash('success', 'Role updated for ' . $target['full_name'] . '.');
        redirect('admin/users.php');
    } else {
        flash('error', 'That action is not allowed (you cannot change your own role or deactivate yourself).');
        redirect('admin/users.php');
    }
}

$users = db_all('SELECT id, full_name, email, role, is_active, last_login_at, created_at FROM users ORDER BY role, full_name');
admin_start('Staff accounts', 'users', 'admin');
?>
<div class="two-col">
  <div class="panel"><h2>Add a staff account</h2>
    <form class="admin-form" method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <label>Full name<input name="full_name" required maxlength="120" value="<?= e(input('full_name')) ?>"><?= field_msg($errors, 'full_name') ?></label>
      <label>Email<input name="email" type="email" required value="<?= e(input('email')) ?>"><?= field_msg($errors, 'email') ?></label>
      <label>Role<select name="role"><option value="staff">Staff (manage requests, orders, content)</option><option value="admin">Administrator (also delete, accounts, source code)</option></select></label>
      <div><button class="btn" type="submit"><?= icon('plus', 14) ?> Create account</button></div>
    </form>
    <p class="muted" style="font-size:12px;margin-top:12px">A temporary password is shown once. The person must set their own at first sign-in.</p>
  </div>
  <div class="panel"><h2>Roles</h2>
    <p style="font-size:13px"><b>Staff</b> can review and update requests, reports, orders and payments, edit products and education content, and send M-Pesa prompts.</p>
    <p style="font-size:13px"><b>Administrators</b> can also delete records, manage staff accounts and view the website source code.</p>
  </div>
</div>
<div class="panel"><div class="table-wrap"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead><tbody>
<?php foreach ($users as $u): $self = (int) $u['id'] === (int) $me['id']; ?><tr>
  <td><strong><?= e($u['full_name']) ?></strong><?= $self ? ' <span class="muted">(you)</span>' : '' ?></td><td><?= e($u['email']) ?></td>
  <td><?= e(ucfirst($u['role'])) ?></td><td><?= $u['is_active'] ? '<span class="badge badge-green">Active</span>' : '<span class="badge badge-grey">Inactive</span>' ?></td>
  <td><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : '<span class="muted">never</span>' ?></td>
  <td class="actions">
    <form method="post" class="inline-form" onsubmit="return confirm('Generate a new temporary password?')"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="link-btn" type="submit">Reset password</button></form>
    <?php if (!$self): ?>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="link-btn" type="submit"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'staff' : 'admin' ?>"><button class="link-btn" type="submit">Make <?= $u['role'] === 'admin' ? 'staff' : 'admin' ?></button></form>
    <?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php admin_end();
