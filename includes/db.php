<?php
declare(strict_types=1);

/** Shared PDO connection (exceptions, utf8mb4, native prepared statements). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = require APP_ROOT . '/config/database.php';
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], (int)$c['port'], $c['name'], $c['charset']);
    try {
        $pdo = new PDO($dsn, (string)$c['user'], (string)$c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $e) {
        // Never leak the DSN or credentials to the browser.
        error_log('[CMS] Database connection failed: ' . $e->getMessage());
        throw new HttpException(503, 'Unable to connect to the database. Check config/database.php.');
    }
    return $pdo;
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function db_value(string $sql, array $params = []): mixed
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function db_exec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/** Quote a table/column identifier after validating it. */
function db_ident(string $name): string
{
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
        throw new InvalidArgumentException("Invalid identifier: $name");
    }
    return "`$name`";
}

function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . db_ident($table) . ' (' . implode(', ', array_map('db_ident', $cols)) . ')'
         . ' VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
    db_exec($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function db_update(string $table, array $data, string $pk, int $id): int
{
    $sets = implode(', ', array_map(fn($c) => db_ident($c) . ' = ?', array_keys($data)));
    $sql = 'UPDATE ' . db_ident($table) . " SET $sets WHERE " . db_ident($pk) . ' = ?';
    return db_exec($sql, [...array_values($data), $id]);
}

/** Build "IN (?,?,?)" placeholders for a non-empty list. */
function db_in(array $values): string
{
    return '(' . implode(',', array_fill(0, max(1, count($values)), '?')) . ')';
}

/** Run $fn inside a transaction; rolls back and rethrows on any error. */
function db_transaction(callable $fn): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
