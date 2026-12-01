<?php
/** Change own password (forced at first login for the default admin). */
require_once __DIR__ . '/../../src/bootstrap.php';
$user = require_login();
$errors = [];

if (is_post()) {
    csrf_require();
    $current = (string) ($_POST['current'] ?? '');
    $new = (string) ($_POST['new'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
    if (!$row || !password_verify($current, $row['password_hash'])) {
        $errors['current'] = 'Current password is incorrect.';
    }
    if ($msg = validate_password_strength($new)) {
        $errors['new'] = $msg;
    } elseif ($new === $current) {
        $errors['new'] = 'Choose a password different from the current one.';
    }
    if ($new !== $confirm) {
        $errors['confirm'] = 'The two passwords do not match.';
    }
    if (!$errors) {
        db_update('users', (int) $user['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change_password' => 0]);
        session_regenerate_id(true);
        flash('success', 'Password updated.');
        redirect('admin/index.php');
    }
}

admin_start('Change password', '');
?>
<div class="panel"><form class="admin-form" method="post" data-validate novalidate>
  <?= csrf_field() ?>
  <label>Current password<input type="password" name="current" required autocomplete="current-password"><?= field_msg($errors, 'current') ?></label>
  <label>New password<input type="password" name="new" required minlength="10" autocomplete="new-password"><?= field_msg($errors, 'new') ?><span class="hint">At least 10 characters with upper-case, lower-case and a number.</span></label>
  <label>Confirm new password<input type="password" name="confirm" required autocomplete="new-password"><?= field_msg($errors, 'confirm') ?></label>
  <div><button class="btn" type="submit"><?= icon('lock', 15) ?> Update password</button></div>
</form></div>
<?php admin_end();
