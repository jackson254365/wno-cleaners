<?php
declare(strict_types=1);

/**
 * Database access (PDO, prepared statements only).
 * MySQL is the production driver; SQLite is supported for quick local testing.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $defaultDriver = (env('DB_HOST', '') === '' && is_file(ROOT_PATH . '/storage/database.sqlite')) ? 'sqlite' : 'mysql';
    $driver = (string) env('DB_DRIVER', $defaultDriver);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if ($driver === 'sqlite') {
        $path = (string) env('DB_SQLITE_PATH', 'storage/database.sqlite');
        if ($path[0] !== '/') {
            $path = ROOT_PATH . '/' . $path;
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', 'localhost'),
            env('DB_PORT', '3306'),
            env('DB_NAME', 'wildnout')
        );
        $pdo = new PDO($dsn, (string) env('DB_USER', 'root'), (string) env('DB_PASS', ''), $options);
        $pdo->exec("SET time_zone = '+03:00'");
    }
    return $pdo;
}

function db_driver(): string
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'sqlite' : 'mysql';
}

/** Run a query and return all rows. */
function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Return the first row or null. */
function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

/** Return the first column of the first row. */
function db_val(string $sql, array $params = []): mixed
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

/** Execute INSERT/UPDATE/DELETE; returns affected rows. */
function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/** INSERT from an associative array; returns the new id. Column names are whitelisted by regex. */
function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    foreach ($cols as $c) {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $c)) {
            throw new InvalidArgumentException('Bad column name');
        }
    }
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(',', $cols),
        implode(',', array_fill(0, count($cols), '?'))
    );
    db_exec($sql, array_values($data));
    return (int) db()->lastInsertId();
}

/** UPDATE a row by id from an associative array. */
function db_update(string $table, int $id, array $data): int
{
    $sets = [];
    foreach (array_keys($data) as $c) {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $c)) {
            throw new InvalidArgumentException('Bad column name');
        }
        $sets[] = "$c = ?";
    }
    $params = array_values($data);
    $params[] = $id;
    return db_exec(sprintf('UPDATE %s SET %s WHERE id = ?', $table, implode(', ', $sets)), $params);
}

function db_delete(string $table, int $id): int
{
    return db_exec("DELETE FROM $table WHERE id = ?", [$id]);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Portable "year-month" expression for reports. */
function sql_month(string $col): string
{
    return db_driver() === 'sqlite' ? "strftime('%Y-%m', $col)" : "DATE_FORMAT($col, '%Y-%m')";
}

/** Generate a human-friendly reference code, e.g. WNO-PU-20261130-A7K2. */
function make_ref(string $prefix): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $suffix = '';
    for ($i = 0; $i < 4; $i++) {
        $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return sprintf('WNO-%s-%s-%s', $prefix, date('Ymd'), $suffix);
}
