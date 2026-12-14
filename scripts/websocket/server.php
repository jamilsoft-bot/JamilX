<?php
/**
 * Standalone WebSocket CLI entry point.
 *
 * The server is deliberately not started by websocket.php or by an HTTP
 * request. This entry point remains a scaffold until the runtime phases in
 * DEVELOPMENT-CHECKLIST.md are implemented and verified.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

$config = require __DIR__ . '/config.php';

if (!is_array($config)) {
    fwrite(STDERR, "WebSocket configuration must return an array.\n");
    exit(1);
}

fwrite(STDOUT, "JamilX WebSocket runtime scaffold. No listener has been started.\n");
fwrite(STDOUT, "Implementation status: not implemented. See DEVELOPMENT-CHECKLIST.md.\n");
exit(0);
