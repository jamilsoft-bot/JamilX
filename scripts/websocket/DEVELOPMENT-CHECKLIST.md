# WebSocket Development State Checklist

**Status:** Boilerplate created; runtime implementation has not started.  
**Source of truth:** [Architecture plan](../../docs/websocket-plan.md)

Legend: [x] present/verified · [ ] pending · [~] partial/scaffold only

## 1. Repository and deployment verification

- [ ] Confirm minimum supported PHP version.
- [ ] Verify required native stream/socket functions on the target host.
- [ ] Confirm PHP CLI is available.
- [ ] Confirm persistent CLI processes are permitted.
- [ ] Select and verify process supervision/restart mechanism.
- [ ] Confirm inbound TCP listener or reverse-proxy WebSocket Upgrade support.
- [ ] Confirm TLS/WSS termination and trusted proxy arrangement.
- [ ] Verify how the independent process will validate credentials.
- [ ] Verify the intended application-to-process communication boundary.
- [ ] Decide whether the first deployment needs one process or multiple workers.

## 2. Boilerplate and boundaries

- [x] Create `scripts/websocket/` extension directory.
- [x] Add loader-matching `websocket.php` entry point.
- [x] Keep the loader entry point side-effect free.
- [x] Add standalone CLI entry point scaffold.
- [x] Add development configuration scaffold.
- [x] Document the framework boundary and non-goals.
- [ ] Confirm the scaffold against the target PHP version.
- [ ] Add automated syntax checks to the project workflow, if appropriate.

## 3. Protocol and framework contracts

- [ ] Specify HTTP Upgrade handshake requirements.
- [ ] Specify client masking validation and server frame encoding.
- [ ] Specify text, binary, continuation, close, ping, and pong handling.
- [ ] Specify partial reads/writes, payload lengths, and fragmentation.
- [ ] Specify UTF-8 validation for text messages.
- [ ] Specify close codes and protocol-error behavior.
- [ ] Finalize message envelope, identifiers, timestamps, and event naming.
- [ ] Define acknowledgement and error formats.
- [ ] Define maximum frame/message sizes and validation policy.
- [ ] Define handler and connection lifecycle contracts.

## 4. Native transport/runtime

- [ ] Implement native listener with configurable bind address/port.
- [ ] Implement non-blocking client sockets.
- [ ] Implement event loop (evaluate `stream_select()` first).
- [ ] Implement HTTP Upgrade handshake.
- [ ] Implement frame parser and encoder.
- [ ] Handle partial reads and queued partial writes.
- [ ] Handle multiple simultaneous connections.
- [ ] Implement connection registry and unique connection IDs.
- [ ] Implement disconnect detection and resource cleanup.
- [ ] Implement ping/pong heartbeat and idle timeout.
- [ ] Implement graceful shutdown and listener release.

## 5. Reusable framework capabilities

- [ ] Add connection abstraction.
- [ ] Add structured message representation.
- [ ] Add event dispatcher and custom handler contract.
- [ ] Add send-to-connection operation.
- [ ] Add controlled broadcast to selected connections.
- [ ] Add lifecycle hooks.
- [ ] Keep chat, notifications, presence, and other app features out of the transport core.

## 6. Security

- [ ] Enforce explicit Origin allowlist.
- [ ] Define independent-process authentication.
- [ ] Define credential expiry and revocation behavior.
- [ ] Authorize each privileged event/action.
- [ ] Validate message schema, type, size, and encoding.
- [ ] Add connection and message rate limits.
- [ ] Prevent cross-user and unauthorized group delivery.
- [ ] Avoid credentials and secrets in URLs and logs.
- [ ] Define safe behavior for malformed frames and resource exhaustion.

## 7. Optional application integration

- [ ] Choose a documented local interface or IPC mechanism based on deployment evidence.
- [ ] Authenticate and validate messages crossing the boundary.
- [ ] Keep business logic outside raw socket/frame handling.
- [ ] Confirm WebSocket can restart without interrupting HTTP.
- [ ] Confirm JamilX works normally when WebSocket is unused.

## 8. Operations and verification

- [ ] Document start, stop, and restart commands.
- [ ] Configure process supervision for the target host.
- [ ] Document reverse-proxy Upgrade forwarding, if used.
- [ ] Document TLS/WSS setup.
- [ ] Add health/readiness visibility and operational logs.
- [ ] Test handshake success and rejection.
- [ ] Test masking, fragmentation, control frames, and partial I/O.
- [ ] Test malformed and oversized messages.
- [ ] Test authentication, authorization, expiry, and Origin rejection.
- [ ] Test concurrent clients, cleanup, heartbeat, and reconnect.
- [ ] Test rate/connection limits and cross-user isolation.
- [ ] Test shutdown/restart and HTTP independence.
- [ ] Record the exact tests run; do not mark unrun tests as passed.

## Current implementation snapshot

| Component | State |
|---|---|
| Extension directory | [x] Created |
| Loader entry point | [x] Created; intentionally no-op |
| Configuration | [x] Development defaults only |
| CLI entry point | [~] Scaffold notice only; no listener |
| Native event loop | [ ] Not implemented |
| Handshake and frame protocol | [ ] Not implemented |
| Connections and dispatch | [ ] Not implemented |
| Authentication/security | [ ] Not implemented |
| Application integration | [ ] Not implemented |
| Automated tests | [ ] Not implemented |
| Deployment setup | [ ] Not verified |

**Rule:** A checkbox means the work has actually been completed and verified. Do not mark a feature complete merely because a file or class exists.
