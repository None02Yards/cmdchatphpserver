// php_bridge.h
#pragma once
#include <stddef.h>
#include <stdint.h>
#include <time.h>

// Fire-and-forget JSON to a PHP CLI script. Returns 0 on spawn success.
void php_set_status(const char *nick, const char *status);
void php_log_file_transfer(const char *nick, const char *filename, long size_bytes);
void php_log_message(const char *nick, const char *room, const char *text);
void php_user_session_event(const char *nick, const char *event);
