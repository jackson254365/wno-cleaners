<?php
/**
 * Admin only: browse and read ALL website source code (and download it) from inside the admin area.
 * Secrets (.env, databases, logs, storage/) are never exposed - see src/lib/source_viewer.php.
 */
require_once __DIR__ . '/../../src/bootstrap.php';
require_login('admin');

if (($_GET['download'] ?? '') === 'zip') {
    source_zip_download();
}

$rel = trim((string) ($_GET['path'] ?? ''), '/');
$real = source_resolve($rel);
if ($real === null) {
    flash('error', 'That path is not available.');
    redirect('admin/source.php');
}

if (isset($_GET['raw']) && is_file($real)) {   // single file download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($real) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($real);
    exit;
}

$isFile = is_file($real);
$parts = $rel === '' ? [] : explode('/', $rel);
admin_start('Source code', 'source', 'admin');
?>
<div class="panel">
  <div class="panel-head"><div class="crumbs" style="margin:0">
    <a href="<?= e(url('admin/source.php')) ?>"><?= icon('home', 14) ?> project</a>
    <?php $acc = ''; foreach ($parts as $i => $p): $acc .= ($acc === '' ? '' : '/') . $p; ?> / <?php if ($i === count($parts) - 1): ?><strong><?= e($p) ?></strong><?php else: ?><a href="?path=<?= e(urlencode($acc)) ?>"><?= e($p) ?></a><?php endif; endforeach; ?>
  </div>
  <div class="actions"><?php if ($isFile): ?><a class="btn btn-small btn-outline" href="?path=<?= e(urlencode($rel)) ?>&raw=1"><?= icon('download', 13) ?> Download file</a><?php endif; ?><a class="btn btn-small" href="?download=zip"><?= icon('download', 13) ?> Download whole project (.zip)</a></div></div>
  <?php if (!$isFile):
      $items = source_list($rel); $st = $rel === '' ? source_stats() : null; ?>
    <?php if ($st): ?><p class="muted" style="font-size:12px"><?= number_format($st['files']) ?> files &middot; <?= number_format($st['lines']) ?> lines &middot; <?= number_format($st['bytes'] / 1024, 1) ?> KB. Everything is plain PHP, HTML, CSS and JavaScript. <code>.env</code> (passwords and M-Pesa keys) is never shown.</p><?php endif; ?>
    <div class="file-list">
      <?php if ($rel !== ''): $up = dirname($rel); ?><a href="?path=<?= e($up === '.' ? '' : urlencode($up)) ?>"><?= icon('arrow-right', 15) ?> ..</a><?php endif; ?>
      <?php foreach ($items as $it): ?><a href="?path=<?= e(urlencode($it['rel'])) ?>"><?= icon($it['is_dir'] ? 'folder' : 'file', 16) ?> <?= e($it['name']) ?><?php if (!$it['is_dir']): ?><span class="size"><?= number_format($it['size'] / 1024, 1) ?> KB</span><?php endif; ?></a><?php endforeach; ?>
    </div>
  <?php elseif (!source_is_text($real) || filesize($real) > 400000): ?>
    <p class="muted">This file cannot be previewed (binary or very large). Use the download button.</p>
  <?php else:
      $lines = preg_split('/\r\n|\n|\r/', (string) file_get_contents($real)); ?>
    <div class="code-view"><table><?php foreach ($lines as $i => $line): ?><tr><td class="ln"><?= $i + 1 ?></td><td><?= e($line) ?></td></tr><?php endforeach; ?></table></div>
  <?php endif; ?>
</div>
<?php admin_end();
