#define _POSIX_C_SOURCE 200809L
#include "php_bridge.h"

#include <spawn.h>
#include <unistd.h>
#include <stdlib.h>
#include <stdio.h>
#include <string.h>
#include <time.h>

extern char **environ;

// -------- Config (override at compile time if needed)
#ifndef PHP_BIN_PATH
#define PHP_BIN_PATH "/usr/bin/php"
#endif

#ifndef PHP_SCRIPT_LOG_MESSAGE
#define PHP_SCRIPT_LOG_MESSAGE "/opt/cmdchat-php/bin/log-message.php"
#endif

#ifndef PHP_SCRIPT_SET_STATUS
#define PHP_SCRIPT_SET_STATUS "/opt/cmdchat-php/bin/set-status.php"
#endif

#ifndef PHP_SCRIPT_LOG_FILE
#define PHP_SCRIPT_LOG_FILE "/opt/cmdchat-php/bin/log-file.php"
#endif

#ifndef PHP_SCRIPT_SESSION_EVENT
#define PHP_SCRIPT_SESSION_EVENT "/opt/cmdchat-php/bin/session-event.php"
#endif

// Define to 1 to print spawn/pipe failures to stderr (still non-blocking)
#ifndef PHP_BRIDGE_DEBUG
#define PHP_BRIDGE_DEBUG 0
#endif

// ---------- tiny JSON escaper (escapes \ and ")
static void json_escape(char *dst, size_t dstsz, const char *src) {
    if (!dst || dstsz == 0) return;
    size_t j = 0;
    if (!src) { dst[0] = '\0'; return; }

    for (size_t i = 0; src[i] && j + 2 < dstsz; ++i) {
        unsigned char c = (unsigned char)src[i];
        if (c == '\\' || c == '\"') {
            if (j + 2 >= dstsz) break;
            dst[j++] = '\\';
            dst[j++] = c;
        } else if (c < 0x20) {
            if (j + 1 >= dstsz) break;
            dst[j++] = ' ';
        } else {
            dst[j++] = (char)c;
        }
    }
    dst[j] = '\0';
}

// ---------- ISO-8601 UTC timestamp
static void now_iso8601(char *buf, size_t n) {
    if (!buf || n < 21) return;
    time_t t = time(NULL);
    struct tm u;
    gmtime_r(&t, &u);
    strftime(buf, n, "%Y-%m-%dT%H:%M:%SZ", &u);
}

// ---------- spawn helper: pipe JSON to php script's STDIN
static int spawn_php_with_stdin(const char *script_path, const char *json) {
    if (!script_path || !json) return -1;

    int pipefd[2];
    if (pipe(pipefd) != 0) return -2;

    posix_spawn_file_actions_t fa;
    posix_spawn_file_actions_init(&fa);

    // child stdin <- pipe read end
    posix_spawn_file_actions_adddup2(&fa, pipefd[0], STDIN_FILENO);
    // ensure both pipe ends are closed in child (we dup'd read end to stdin)
    posix_spawn_file_actions_addclose(&fa, pipefd[0]);
    posix_spawn_file_actions_addclose(&fa, pipefd[1]);

    char *const argv[] = { (char *)"php", (char *)script_path, NULL };

    pid_t pid;
    int rc = posix_spawn(&pid, (char *)PHP_BIN_PATH, &fa, NULL, argv, environ);
    posix_spawn_file_actions_destroy(&fa);

    if (rc != 0) {
        close(pipefd[0]);
        close(pipefd[1]);
#if PHP_BRIDGE_DEBUG
        fprintf(stderr, "[php_bridge] posix_spawn failed rc=%d for %s\n", rc, script_path);
#endif
        return -3;
    }

    // parent: write JSON to child's stdin (best effort)
    close(pipefd[0]);
    size_t len = strlen(json);
    (void)write(pipefd[1], json, len);
    close(pipefd[1]);

    // fire-and-forget; do not wait
    return 0;
}

/* ===================== Public API (void) ===================== */

void php_log_message(const char *nick, const char *room, const char *text) {
    char ts[32]; now_iso8601(ts, sizeof ts);

    char text_esc[2048]; json_escape(text_esc, sizeof text_esc, text);
    char nick_esc[128];  json_escape(nick_esc, sizeof nick_esc, nick);
    char room_esc[128];  json_escape(room_esc, sizeof room_esc, room);

    char payload[4096];
    snprintf(payload, sizeof payload,
        "{ \"nick\":\"%s\", \"room\":\"%s\", \"text\":\"%s\", \"ts\":\"%s\" }",
        nick_esc, room_esc, text_esc, ts);

    int rc = spawn_php_with_stdin(PHP_SCRIPT_LOG_MESSAGE, payload);
#if PHP_BRIDGE_DEBUG
    if (rc != 0) fprintf(stderr, "[php_bridge] log_message spawn error=%d\n", rc);
#endif
}

void php_set_status(const char *nick, const char *status) {
    char ts[32]; now_iso8601(ts, sizeof ts);

    char nick_esc[128];   json_escape(nick_esc, sizeof nick_esc, nick);
    char status_esc[32];  json_escape(status_esc, sizeof status_esc, status);

    char payload[512];
    snprintf(payload, sizeof payload,
        "{ \"nick\":\"%s\", \"status\":\"%s\", \"ts\":\"%s\" }",
        nick_esc, status_esc, ts);

    int rc = spawn_php_with_stdin(PHP_SCRIPT_SET_STATUS, payload);
#if PHP_BRIDGE_DEBUG
    if (rc != 0) fprintf(stderr, "[php_bridge] set_status spawn error=%d\n", rc);
#endif
}

void php_log_file_transfer(const char *nick, const char *filename, long size_bytes) {
    char ts[32]; now_iso8601(ts, sizeof ts);

    char nick_esc[128];  json_escape(nick_esc, sizeof nick_esc, nick);
    char file_esc[256];  json_escape(file_esc, sizeof file_esc, filename);

    char payload[1024];
    snprintf(payload, sizeof payload,
        "{ \"nick\":\"%s\", \"filename\":\"%s\", \"size\":%ld, \"ts\":\"%s\" }",
        nick_esc, file_esc, size_bytes, ts);

    int rc = spawn_php_with_stdin(PHP_SCRIPT_LOG_FILE, payload);
#if PHP_BRIDGE_DEBUG
    if (rc != 0) fprintf(stderr, "[php_bridge] log_file spawn error=%d\n", rc);
#endif
}

void php_user_session_event(const char *nick, const char *event) {
    char ts[32]; now_iso8601(ts, sizeof ts);

    char nick_esc[128]; json_escape(nick_esc, sizeof nick_esc, nick);
    char ev_esc[32];    json_escape(ev_esc, sizeof ev_esc, event);

    char payload[512];
    snprintf(payload, sizeof payload,
        "{ \"nick\":\"%s\", \"event\":\"%s\", \"ts\":\"%s\" }",
        nick_esc, ev_esc, ts);

    int rc = spawn_php_with_stdin(PHP_SCRIPT_SESSION_EVENT, payload);
#if PHP_BRIDGE_DEBUG
    if (rc != 0) fprintf(stderr, "[php_bridge] session_event spawn error=%d\n", rc);
#endif
}
