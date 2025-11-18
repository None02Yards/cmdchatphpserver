#!/usr/bin/env php
<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';

try {
    $p = read_json_stdin(); // {nick, status, ts}
    if (!isset($p['nick'], $p['status'], $p['ts'])) {
        throw new InvalidArgumentException('Missing fields');
    }
    $status = strtolower((string)$p['status']);
    if (!in_array($status, ['online','away','busy'], true)) {
        throw new InvalidArgumentException('Invalid status');
    }
    $ts = new DateTimeImmutable($p['ts']);
    $chatService->setStatus((string)$p['nick'], $status, $ts);
} catch (Throwable $e) {
    error_log('[cmdchat] set-status error: ' . $e->getMessage());
}
