# JamilX WebSocket Framework Plan

**Target branch:** Jx-with-webSocket  
**Planning baseline:** JX-with-Amelio  
**Status:** Architecture direction selected; implementation not started.

## 1. Objective

Build a **small, reusable WebSocket framework inside JamilX**, owned entirely by the independent scripts/websocket/ extension.

This is a framework component, not a ready-made chat server or application. It provides reusable WebSocket transport and communication capabilities that JamilX applications may optionally use.

The framework will use **native PHP capabilities**. It will not require Composer packages, a third-party WebSocket framework, or a special PHP networking extension as a design dependency.

Its independence means:

- All WebSocket code, configuration, and runtime files remain under scripts/websocket/.
- It does not belong to or modify JamilX core.
- It does not depend on HTTP Services or Actions APIs.
- It runs as its own long-lived PHP CLI process, separate from ordinary HTTP requests.
- It can start, stop, and restart independently of HTTP operations.
- It remains optional; ordinary JamilX applications continue working without it.
- Applications may optionally integrate through an explicit communication boundary. The exact boundary must be designed and verified rather than assumed.

## 2. Selected Runtime Direction

### Native PHP CLI runtime

The selected direction is a custom WebSocket runtime implemented with PHP's native networking and stream capabilities.

The runtime is the long-running PHP process and event loop that accept connections, monitor network activity, and drive the WebSocket framework. It is not a separate framework or external server product.

Initial implementation direction:

- Run through PHP CLI, not through an ordinary Apache/PHP request.
- Use native PHP stream/socket facilities with non-blocking I/O.
- Use a custom event loop, initially evaluating stream_select() for monitoring readable and writable streams.
- Implement the WebSocket handshake, frame processing, protocol validation, and connection lifecycle within this extension.
- Keep the transport/runtime boundary clear so it can evolve without moving WebSocket code into JamilX core.

No Composer dependency, third-party WebSocket package, or mandatory extension such as Swoole/OpenSwoole is part of this decision.

**Important:** Native PHP removes a third-party PHP networking framework from the design; it does not remove deployment requirements. The host must still provide a suitable PHP CLI runtime and permit a persistent process and network listener. The exact PHP version, enabled functions/extensions, process supervision, and network access must be verified against the target host before implementation.

## 3. Foundational Architecture

All WebSocket implementation files must reside under scripts/websocket/.

Illustrative structure only; exact names and layout will be settled against repository conventions:

    JamilX/
    ├── core/
    ├── services/
    ├── actions/
    ├── vars/
    ├── scripts/
    │   └── websocket/
    │       ├── server.php
    │       ├── config.php
    │       ├── Runtime/
    │       ├── Framework/
    │       ├── Protocol/
    │       ├── Security/
    │       └── Handlers/
    ├── Apps/
    └── index.php

Conceptual execution:

    WebSocket clients
           |
           v
    Native PHP CLI process
           |
           v
    scripts/websocket/
           |
           +--> Native I/O and event loop
           +--> HTTP Upgrade handshake
           +--> WebSocket frame/protocol handling
           +--> Connection lifecycle and registry
           +--> Authentication / authorization boundary
           +--> Message validation and event dispatch
           +--> Reusable framework interfaces
           |
           +--> Optional application communication boundary

### Architectural boundaries

1. **Scripts-only ownership:** WebSocket code, configuration, and runtime belong under scripts/websocket/.
2. **Native PHP implementation:** Use native PHP networking/stream capabilities; do not require Composer or a third-party WebSocket framework.
3. **Independent process:** The server runs as its own long-lived PHP CLI process.
4. **No core changes:** The WebSocket foundation must not require changes to JamilX core.
5. **No Services/Actions dependency:** It must not call or require the framework's HTTP Services or Actions APIs as its runtime foundation.
6. **Self-contained responsibilities:** Socket I/O, event loop, handshake, frame protocol, connection state, dispatching, and WebSocket handlers remain inside this extension.
7. **Reusable framework, not an application:** Provide reusable primitives and extension points. Do not hard-code chat, notifications, presence, or another particular application as the framework's purpose.
8. **Optional integration:** Applications may communicate with the independent process through a separately defined contract. Do not assume direct imports or shared in-process state.
9. **Independent lifecycle:** Starting, stopping, or restarting WebSocket must not interrupt HTTP operation.
10. **Optional use:** A JamilX installation that does not use WebSockets must not need to start or configure this component.

The directory sketch is conceptual, not permission to modify the existing scripts loader or other framework areas.

## 4. Framework Requirements

### 4.1 Native networking and runtime

- Start a standalone PHP CLI process.
- Bind to a configurable address and port after deployment requirements are confirmed.
- Use non-blocking network I/O.
- Monitor multiple clients without blocking on one connection.
- Handle partial reads and writes.
- Detect and clean up disconnected clients.
- Support graceful shutdown and release listening resources.
- Keep runtime errors isolated from normal HTTP operations.

### 4.2 WebSocket protocol

Implement and test applicable WebSocket protocol requirements, including:

- HTTP Upgrade handshake and Sec-WebSocket-Accept calculation.
- Client frame masking validation and server frame encoding.
- Text, binary, continuation, close, ping, and pong control/data frame handling as supported by the framework's stated scope.
- Partial frame reads, payload lengths, fragmentation, and control-frame constraints.
- UTF-8 validation for text messages.
- Close handshakes and protocol error handling.
- Maximum frame/message size limits to protect memory and CPU.

Protocol behavior must follow WebSocket standard RFC 6455; do not treat WebSocket as arbitrary raw TCP messaging.

### 4.3 Reusable framework capabilities

- Connection objects with unique identifiers.
- Connection registry/manager.
- Structured message representation.
- Event dispatching and custom handlers.
- Send to one connection.
- Broadcast to selected connections.
- Explicit application-defined event names.
- Acknowledgement and error conventions.
- Heartbeat and idle-timeout controls.
- Configurable limits and lifecycle hooks.

Keep application-specific features outside the transport foundation.

## 5. Implementation Phases

### Phase 0 — Environment and boundary verification

Inspect the repository and target deployment to establish:

- Supported PHP version and availability of native stream/socket functions.
- Whether PHP CLI is available and can run persistently.
- Whether the host permits long-running processes and how they are supervised.
- Whether inbound TCP ports or a reverse-proxy WebSocket Upgrade route are available.
- TLS/WSS termination options.
- Existing authentication/session mechanisms that an independent process could validate without depending on HTTP internals.
- Existing scripts extension conventions, without changing the loader.
- How applications are expected to communicate with the independent process.
- Whether multiple server workers or application instances must share state.

**Deliverable:** an environment verification record and an architecture decision record for the event loop, deployment, authentication boundary, and application integration. Native PHP is the selected implementation direction; verify its feasibility on the target host rather than reopening the choice without evidence.

### Phase 1 — Define the WebSocket protocol and framework contracts

Specify the message envelope and framework interfaces before implementation.

Proposed message shape:

    {
      "type": "event.name",
      "id": "unique-message-id",
      "data": {},
      "timestamp": "ISO-8601 timestamp"
    }

Define:

- Client-to-server and server-to-client message types.
- Acknowledgement and error response formats.
- Maximum frame/message size and payload validation rules.
- Heartbeat/ping-pong behavior and idle timeout.
- Event naming and compatibility rules.
- Connection lifecycle hooks and handler contracts.
- Application-to-process communication contract.

The envelope is a proposal and must be finalized in the protocol specification.

### Phase 2 — Build the native transport/runtime foundation

Implement the smallest independently testable component entirely under scripts/websocket/:

- Native PHP listener and non-blocking event loop.
- HTTP Upgrade handshake.
- WebSocket frame encoding/decoding and protocol validation.
- Connection lifecycle and registry.
- Partial read/write handling.
- Heartbeat, idle timeout, graceful shutdown, and cleanup.
- Structured operational logging without credentials or session secrets.

The runtime must start and handle its transport lifecycle without JamilX core, Services, or Actions.

### Phase 3 — Build reusable framework capabilities

Add reusable abstractions for:

- Connections and connection management.
- Messages and protocol operations.
- Event dispatching and custom handlers.
- Direct messaging and controlled broadcasting.
- Lifecycle hooks and configurable policies.

Keep the framework independent of any single JamilX application or use case.

### Phase 4 — Define optional application integration

After the independent runtime boundary is established, define how applications can send events to and receive events from the WebSocket process.

Evaluate a documented local interface or inter-process communication mechanism based on the verified hosting model. Do not assume direct PHP imports, shared memory, or shared in-process state.

Requirements:

- Integration remains optional.
- The WebSocket process does not require the HTTP application to stay alive.
- Application business logic does not manipulate raw socket frames.
- The WebSocket component does not become a dependency of core, Services, or Actions.
- Data and credentials crossing the boundary use an explicit, validated contract.

### Phase 5 — Authentication and security

Before exposing the service:

- Validate the WebSocket Origin against an explicit allowlist.
- Authenticate using a credential the independent process can validate.
- Do not place long-lived API keys, passwords, or session secrets in URLs.
- Re-check authorization for privileged events; authentication is not blanket permission.
- Validate message type, schema, size, rate, and subscription permissions.
- Prevent cross-user delivery and unauthorized room/channel membership.
- Apply connection and per-connection/per-user rate limits.
- Avoid logging message secrets or credentials.
- Define credential expiry, revocation, and behavior after logout.

Do not assume an ordinary PHP session can safely be read or shared by a separate long-running process. Verify the actual authentication design.

### Phase 6 — Operations and deployment

Document and implement:

- A standalone command to start the PHP CLI process.
- Production process supervision and automatic restart where supported.
- Reverse-proxy configuration for HTTP Upgrade forwarding, if required.
- TLS/WSS termination and trusted proxy handling.
- Health/readiness checks and graceful shutdown.
- Logs, connection metrics, resource limits, and deployment instructions.
- A clear fallback when WebSocket support is unavailable.

### Phase 7 — Verification

Minimum test coverage:

- Handshake success and rejection cases.
- Frame masking, fragmentation, partial reads/writes, and control frames.
- Origin, authentication, expiry, and authorization failures.
- Valid, malformed, oversized, and unknown event messages.
- Multiple simultaneous clients and connection cleanup.
- Heartbeat timeout and reconnect behavior.
- User/room isolation and prevention of cross-user message leakage.
- Rate limits and connection limits.
- Runtime shutdown/restart behavior.
- Independence from JamilX core, Services, Actions, and HTTP availability.
- Optional application integration contract.
- PHP syntax checks and applicable repository diagnostics.

Document exactly which tests were run; do not claim unexecuted deployment or load tests.

## 6. Proposed Initial Scope

The first implementation milestone should deliver:

1. Verified PHP CLI and native networking feasibility on the target host.
2. A documented native runtime/event-loop design.
3. A documented WebSocket protocol and framework contracts.
4. A standalone native PHP WebSocket server under scripts/websocket/.
5. A minimal connection lifecycle and registry.
6. Bidirectional text messaging with protocol validation.
7. Event dispatching and a small demonstrator with two clients.
8. An explicit security baseline.
9. A documented optional application integration boundary.
10. Automated protocol tests and deployment notes.

Presence, chat history, queues, horizontal scaling, and advanced delivery guarantees remain outside the first milestone until actual application requirements establish their need.

## 7. Decisions and Constraints

### Selected

- **Implementation language:** PHP.
- **Networking approach:** Native PHP stream/socket capabilities.
- **Execution model:** Standalone, long-running PHP CLI process.
- **Event loop:** Custom native-PHP loop; evaluate stream_select() as the initial mechanism.
- **Third-party runtime/framework:** Not required.
- **Composer dependency:** Not required.
- **Ownership:** Entirely under scripts/websocket/.
- **Product shape:** A small reusable WebSocket framework, not a WebSocket application.

### Must be verified before implementation

- Minimum PHP version supported by the component.
- Exact native functions/extensions available on the target host.
- Persistent CLI process availability and process supervision.
- Network listener and reverse-proxy configuration.
- Authentication/credential validation boundary.
- Application communication mechanism.
- Whether one process is sufficient for the initial use case.

### Non-goals and restrictions

- Do not modify JamilX core, HTTP Services/Actions APIs, or the scripts loader.
- Do not make WebSocket a required dependency of ordinary JamilX operation.
- Do not run the server inside an ordinary HTTP request.
- Do not introduce Composer or third-party WebSocket packages as runtime requirements.
- Do not require Swoole, OpenSwoole, or another special PHP networking extension.
- Do not introduce a database schema change as part of the transport foundation.
- Do not expose an unauthenticated general-purpose event relay.
- Do not hard-code application-specific behavior into the framework.

## 8. Completion Criteria

The WebSocket framework foundation is ready for its first application integration when:

- Its code and configuration are self-contained under scripts/websocket/.
- It uses native PHP capabilities without mandatory third-party PHP packages.
- Its PHP CLI runtime starts and stops independently and predictably in the verified target environment.
- It operates without JamilX core, Services, or Actions.
- Authorized clients can connect and exchange validated WebSocket messages.
- Protocol violations, unauthorized origins, identities, and events are rejected.
- Connections are cleaned up after disconnects and timeouts.
- Existing HTTP routes continue operating unchanged.
- Applications can optionally integrate through a documented contract.
- Tests and deployment instructions describe the supported setup and known limitations.
