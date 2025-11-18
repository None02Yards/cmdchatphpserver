#!/usr/bin/env php
<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tables: " . implode(', ', $tables) . PHP_EOL;
