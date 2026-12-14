<?php
/**
 * WebSocket runtime configuration.
 *
 * These are development defaults only. Review and secure every value for the
 * target deployment before exposing a listener.
 */
return [
    'host' => '127.0.0.1',
    'port' => 8081,

    // Empty means no browser Origin is trusted until an allowlist is configured.
    'allowed_origins' => [],

    'limits' => [
        'max_frame_bytes' => 1024 * 1024,
        'max_message_bytes' => 1024 * 1024,
        'max_connections' => 100,
        'idle_timeout_seconds' => 60,
    ],

    'heartbeat' => [
        'enabled' => true,
        'interval_seconds' => 30,
    ],

    'logging' => [
        'enabled' => true,
        'level' => 'info',
    ],
];
