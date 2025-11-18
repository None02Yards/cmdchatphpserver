#!/usr/bin/env php
<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap.php';

try {
    $p = read_json_stdin(); // {nick, room, text, ts}
    if (!isset($p['nick'], $p['room'], $p['text'], $p['ts'])) {
        throw new InvalidArgumentException('Missing fields');
    }
    $ts = new DateTimeImmutable($p['ts']);
    $chatService->logMessage((string)$p['nick'], (string)$p['room'], (string)$p['text'], $ts);
} catch (Throwable $e) {
    // Fire-and-forget: log and exit 0 to avoid backpressure
    error_log('[cmdchat] log-message error: ' . $e->getMessage());
}
