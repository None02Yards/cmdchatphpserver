#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

$path = __DIR__ . '/../migrations/001_init.sql';
if (!is_file($path)) {
    fwrite(STDERR, "Migration file not found: $path\n");
    exit(1);
}

$sql = file_get_contents($path);
if ($sql === false) {
    fwrite(STDERR, "Failed to read: $path\n");
    exit(1);
}

/**
 * This is robust enough for our simple DDL.
 */
function split_sql_statements(string $sql): array {
    // strip -- comments
    $sql = preg_replace('/--.*$/m', '', $sql);
    // strip /* ... */ comments
    $sql = preg_replace('#/\*.*?\*/#s', '', $sql);

    $stmts = [];
    $buf = '';
    $inSingle = false;
    $inDouble = false;

    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($ch === "'" && !$inDouble) {
            $inSingle = !$inSingle;
            $buf .= $ch;
            continue;
        }
        if ($ch === '"' && !$inSingle) {
            $inDouble = !$inDouble;
            $buf .= $ch;
            continue;
        }
        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trim = trim($buf);
            if ($trim !== '') $stmts[] = $trim;
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }
    $trim = trim($buf);
    if ($trim !== '') $stmts[] = $trim;

    return $stmts;
}

$stmts = split_sql_statements($sql);

try {
    // optional transaction (DDL auto-commits in MySQL; this is mostly for grouping)
    $pdo->beginTransaction();
    foreach ($stmts as $s) {
        $pdo->exec($s);
    }
    $pdo->commit();
    echo "Migration applied successfully.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "[migrate] error: " . $e->getMessage() . "\n");
    exit(1);
}
