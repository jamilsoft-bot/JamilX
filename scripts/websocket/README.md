# JamilX WebSocket

A small, reusable WebSocket framework extension inside JamilX. It is not a chat application or a ready-made application server.

## Current state

**Scaffold only.** The configuration and CLI entry point exist, but no WebSocket listener, handshake, frame codec, event loop, connection manager, authentication, or message dispatch runtime has been implemented.

## Runtime boundary

- All component files belong under this directory.
- `websocket.php` is the scripts-loader entry point. It must remain lightweight and must never start a server.
- `server.php` is the separate PHP CLI entry point for the future long-running process.
- The server must not run inside an ordinary HTTP request.
- The extension must not depend on JamilX core, HTTP Services, or Actions.
- Do not change the scripts loader to accommodate this extension.
- Use native PHP stream/socket capabilities. Composer packages and special networking extensions are not required.
- Keep application-specific behavior outside the transport framework.

## Development

Read these files before implementation:

- [Development checklist](DEVELOPMENT-CHECKLIST.md) — current implementation state and verification gates.
- [Improvement plan](IMPROVEMENT-PLAN.md) — staged implementation path and acceptance outcomes.
- [Architecture plan](../../docs/websocket-plan.md) — overall architecture decisions and constraints.

## Local scaffold check

From the repository root:

```sh
php -l scripts/websocket/websocket.php
php -l scripts/websocket/config.php
php -l scripts/websocket/server.php
php scripts/websocket/server.php
```

The CLI command currently prints a scaffold notice. It does **not** open a socket or accept WebSocket clients.

## Configuration

Edit `config.php` only after confirming the target host's PHP CLI capabilities, process supervision, network access, and reverse-proxy/TLS arrangement. The included values are development defaults, not production recommendations. Configure an explicit Origin allowlist before accepting browser clients.
