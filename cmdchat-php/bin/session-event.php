#!/usr/bin/env php
<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';

try {
    $p = read_json_stdin(); // {nick, event, ts}
    if (!isset($p['nick'], $p['event'], $p['ts'])) {
        throw new InvalidArgumentException('Missing fields');
    }
    $ts = new DateTimeImmutable($p['ts']);
    $chatService->sessionEvent((string)$p['nick'], (string)$p['event'], $ts);
} catch (Throwable $e) {
    error_log('[cmdchat] session-event error: ' . $e->getMessage());
}
