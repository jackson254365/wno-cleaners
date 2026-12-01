<?php
declare(strict_types=1);

/**
 * Admin "Source code" viewer: browse, read and download the project's code from inside the admin area.
 * Secrets are never exposed: .env, storage/, databases, logs and VCS folders are blocked.
 */
const SOURCE_BLOCKED = ['/.env', '/storage', '/.git', '/node_modules', '/vendor'];
const SOURCE_TEXT_EXT = ['php', 'css', 'js', 'json', 'sql', 'md', 'txt', 'html', 'svg', 'yml', 'yaml', 'htaccess', 'example', 'gitignore', 'xml', 'conf'];

/** Resolve a user supplied relative path to a real path inside ROOT_PATH, or null if unsafe/blocked. */
function source_resolve(string $rel): ?string
{
    $rel = '/' . trim(str_replace('\\', '/', $rel), '/');
    if (str_contains($rel, "\0") || str_contains($rel, '..')) {
        return null;
    }
    $real = realpath(ROOT_PATH . $rel);
    $root = realpath(ROOT_PATH);
    if ($real === false || $root === false || ($real !== $root && !str_starts_with($real, $root . DIRECTORY_SEPARATOR))) {
        return null;
    }
    $relReal = '/' . ltrim(str_replace('\\', '/', substr($real, strlen($root))), '/');
    if ($relReal === '/.env.example') {
        return $real; // the template is safe to show; the real .env is not
    }
    foreach (SOURCE_BLOCKED as $b) {
        if ($relReal === $b || str_starts_with($relReal, $b . '/') || str_starts_with($relReal, $b . '.')) {
            return null;
        }
    }
    if (preg_match('/\.(sqlite|sqlite3|db|log|pem|key)$/i', $relReal)) {
        return null;
    }
    return $real;
}

function source_rel(string $real): string
{
    return trim(str_replace('\\', '/', substr($real, strlen((string) realpath(ROOT_PATH)))), '/');
}

function source_list(string $rel): array
{
    $dir = source_resolve($rel);
    if ($dir === null || !is_dir($dir)) {
        return [];
    }
    $items = [];
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..') continue;
        $child = source_resolve(trim($rel, '/') . '/' . $name);
        if ($child === null) continue;
        $items[] = ['name' => $name, 'rel' => source_rel($child), 'is_dir' => is_dir($child), 'size' => is_file($child) ? filesize($child) : 0];
    }
    usort($items, fn($a, $b) => [$b['is_dir'], strtolower($a['name'])] <=> [$a['is_dir'], strtolower($b['name'])]);
    return $items;
}

function source_is_text(string $path): bool
{
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $base = strtolower(basename($path));
    return in_array($ext, SOURCE_TEXT_EXT, true) || in_array($base, ['.htaccess', 'dockerfile', '.gitignore', '.env.example'], true);
}

/** Count files/lines for the overview card. */
function source_stats(): array
{
    $files = 0; $lines = 0; $bytes = 0;
    $stack = [''];
    while ($stack) {
        $rel = array_pop($stack);
        foreach (source_list($rel) as $it) {
            if ($it['is_dir']) { $stack[] = $it['rel']; continue; }
            $files++;
            $bytes += $it['size'];
            $real = source_resolve($it['rel']);
            if ($real && source_is_text($real) && $it['size'] < 400000) {
                $lines += substr_count((string) file_get_contents($real), "\n") + 1;
            }
        }
    }
    return ['files' => $files, 'lines' => $lines, 'bytes' => $bytes];
}

/** Build a zip of the whole (non-secret) project and stream it. */
function source_zip_download(): never
{
    if (!class_exists('ZipArchive')) {
        http_response_code(501);
        exit('The PHP zip extension is not enabled on this server.');
    }
    $tmp = tempnam(STORAGE_PATH . '/cache', 'zip');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE);
    $stack = [''];
    while ($stack) {
        $rel = array_pop($stack);
        foreach (source_list($rel) as $it) {
            if ($it['is_dir']) { $stack[] = $it['rel']; continue; }
            $real = source_resolve($it['rel']);
            if ($real) $zip->addFile($real, 'wild-n-out-cleaners/' . $it['rel']);
        }
    }
    // keep empty storage folders so the app still works after unzip
    foreach (['storage/logs/.gitkeep', 'storage/cache/.gitkeep'] as $k) $zip->addFromString('wild-n-out-cleaners/' . $k, '');
    $zip->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="wild-n-out-cleaners-source.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}
