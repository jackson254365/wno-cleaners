<?php
/** Admin: education topics (safety and waste-handling tips) CRUD. One tip per line. */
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
        db_delete('education_topics', $id);
        flash('success', 'Topic deleted.');
        redirect('admin/education.php');
    }
    if ($action === 'toggle') {
        $t = db_one('SELECT * FROM education_topics WHERE id = ?', [$id]);
        if ($t) { db_update('education_topics', $id, ['is_published' => $t['is_published'] ? 0 : 1, 'updated_at' => now()]); flash('success', 'Topic ' . ($t['is_published'] ? 'unpublished.' : 'published.')); }
        redirect('admin/education.php');
    }
    if ($action === 'save') {
        [$d, $errors] = validate_topic($_POST);
        if (!$errors) {
            if ($id > 0 && db_val('SELECT 1 FROM education_topics WHERE id = ?', [$id])) {
                db_update('education_topics', $id, $d);
                flash('success', 'Topic updated.');
            } else {
                db_insert('education_topics', $d);
                flash('success', 'Topic added.');
            }
            redirect('admin/education.php');
        }
        $form = array_merge($_POST, ['id' => $id]);
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$isNew = isset($_GET['new']) || ($form !== null && (int) ($form['id'] ?? 0) === 0);
if ($form === null && $editId > 0) {
    $form = db_one('SELECT * FROM education_topics WHERE id = ?', [$editId]);
    if (!$form) { flash('error', 'Topic not found.'); redirect('admin/education.php'); }
}

if ($form !== null || $isNew) {
    $form ??= ['id' => 0, 'title' => '', 'category' => '', 'icon' => 'recycle', 'summary' => '', 'content' => '', 'is_hazard' => 0, 'is_published' => 1, 'sort_order' => 100];
    $posted = (bool) $_POST;
    $hazard = $posted ? isset($_POST['is_hazard']) : (bool) $form['is_hazard'];
    $pub = $posted ? isset($_POST['is_published']) : (bool) $form['is_published'];
    admin_start((int) ($form['id'] ?? 0) > 0 ? 'Edit topic' : 'Add topic', 'education');
    ?>
    <p><a class="text-button" href="<?= e(url('admin/education.php')) ?>">&larr; Back to topics</a></p>
    <div class="panel"><form class="admin-form" method="post" data-validate novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($form['id'] ?? 0) ?>">
      <div class="form-grid">
        <label>Title<input name="title" required maxlength="140" value="<?= e($form['title']) ?>"><?= field_msg($errors, 'title') ?></label>
        <label>Category<input name="category" required maxlength="40" list="topic-cats" value="<?= e($form['category']) ?>"><datalist id="topic-cats"><?php foreach (db_all('SELECT DISTINCT category FROM education_topics ORDER BY category') as $c): ?><option value="<?= e($c['category']) ?>"><?php endforeach; ?></datalist><?= field_msg($errors, 'category') ?></label>
      </div>
      <label>Summary (one line)<input name="summary" required maxlength="255" value="<?= e($form['summary']) ?>"><?= field_msg($errors, 'summary') ?></label>
      <label>Tips (one tip per line)<textarea name="content" required rows="9" maxlength="6000"><?= e($form['content']) ?></textarea><?= field_msg($errors, 'content') ?></label>
      <div class="form-grid">
        <label>Icon<select name="icon"><?= select_options(icon_choices(), (string) $form['icon']) ?></select></label>
        <label>Sort order (smaller = earlier)<input name="sort_order" type="number" value="<?= e($form['sort_order']) ?>"></label>
      </div>
      <label class="check"><input type="checkbox" name="is_hazard" value="1"<?= $hazard ? ' checked' : '' ?>> Hazardous topic (shown with the yellow warning style)</label>
      <label class="check"><input type="checkbox" name="is_published" value="1"<?= $pub ? ' checked' : '' ?>> Published on the website</label>
      <div class="actions"><button class="btn" type="submit"><?= icon('check', 15) ?> Save topic</button><a href="<?= e(url('admin/education.php')) ?>">Cancel</a></div>
    </form></div>
    <?php
    admin_end();
    return;
}

$rows = get_topics(false);
admin_start('Education topics', 'education');
?>
<div class="panel">
  <div class="toolbar"><a class="btn btn-small" href="?new=1"><?= icon('plus', 14) ?> Add topic</a><span class="muted" style="font-size:12px">Topics appear on the public "Learn" page in this order.</span></div>
  <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Title</th><th>Category</th><th>Tips</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $t): ?><tr>
    <td><?= (int) $t['sort_order'] ?></td>
    <td><strong><?= $t['is_hazard'] ? icon('alert', 13) . ' ' : '' ?><?= e($t['title']) ?></strong><br><span class="muted"><?= e($t['summary']) ?></span></td>
    <td><?= e($t['category']) ?></td><td><?= count(topic_tips($t)) ?></td>
    <td><?= $t['is_published'] ? '<span class="badge badge-green">Published</span>' : '<span class="badge badge-grey">Draft</span>' ?></td>
    <td class="actions"><a href="?edit=<?= (int) $t['id'] ?>">Edit</a>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="link-btn" type="submit"><?= $t['is_published'] ? 'Unpublish' : 'Publish' ?></button></form>
      <?= is_admin() ? delete_form('delete', (int) $t['id'], 'Delete', 'Delete this topic?') : '' ?></td>
  </tr><?php endforeach; ?></tbody></table></div>
</div>
<?php admin_end();
