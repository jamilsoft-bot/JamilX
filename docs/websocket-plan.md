# JamilX WebSocket Implementation Plan

**Target branch:** `Jx-with-webSocket`  
**Planning baseline:** `JX-with-Amelio`  
**Status:** Planning only — no WebSocket runtime or application code is introduced by this document.

## 1. Objective

Add real-time, bidirectional communication to JamilX as a **fully independent script extension**.

The WebSocket component will live entirely inside `scripts/`. It will have its own runtime, configuration, connection handling, protocol, authentication adapters, event dispatching, and application handlers.

Its independence means:

- It does not belong to or modify JamilX core.
- It does not depend on the HTTP Services or Actions APIs.
- It does not participate in the normal Apache/PHP request lifecycle.
- It can start, stop, restart, and operate independently of the HTTP application.
- It remains optional; ordinary JamilX applications continue working without it.
- Applications may integrate with it through explicitly defined interfaces, without making the WebSocket runtime structurally dependent on the framework.

Do not assume that independence prevents integration. The intended design is **independent implementation with optional application-level communication**.

## 2. Foundational Architecture

All WebSocket implementation files must reside under `scripts/websocket/`.

Illustrative structure (names and internal layout remain subject to repository conventions):

```text
JamilX/
├── core/
├── services/
├── actions/
├── vars/
├── scripts/
│   └── websocket/
│       ├── server.php
│       ├── config.php
│       ├── runtime/
│       ├── classes/
│       ├── handlers/
│       └── ...
├── Apps/
└── index.php
```

Conceptual runtime:

```text
WebSocket clients
       |
       | WebSocket connection
       v
scripts/websocket/ (independent process)
       |
       +--> Protocol and frame handling
       +--> Connection lifecycle and registry
       +--> Authentication / authorization adapters
       +--> Message validation
       +--> Event dispatching
       +--> WebSocket-specific handlers
       |
       +--> Optional application integration boundary
```

### Architectural boundaries

1. **Scripts-only ownership:** WebSocket code, configuration, and runtime belong under `scripts/websocket/`.
2. **Independent process:** The server runs as its own long-lived process, not inside an ordinary HTTP request.
3. **No core changes:** The WebSocket foundation must not require changes to JamilX core.
4. **No Services/Actions dependency:** It must not call or require the framework's HTTP Services or Actions APIs as its runtime foundation.
5. **Self-contained responsibilities:** Socket handling, connection state, protocol, dispatching, and WebSocket handlers remain within the script extension.
6. **Optional integration:** An application may communicate with the WebSocket component through a separately defined boundary. The exact mechanism must be decided before implementation; do not assume direct imports or shared in-process state.
7. **Independent lifecycle:** Starting, stopping, or restarting WebSocket must not interrupt normal HTTP operation, and HTTP availability must not be required for the WebSocket process to remain alive after startup.
8. **No mandatory dependency:** A JamilX installation that does not use WebSockets must not need to load or configure this component.

The directory sketch is conceptual, not permission to create framework folders or alter the existing scripts loader. Inspect the current repository conventions before choosing exact filenames or integration mechanics.

## 3. Implementation Phases

### Phase 0 — Environment and boundary verification

Inspect the repository and target deployment to establish:

- PHP version and available extensions on the target host.
- Whether the host permits long-running CLI processes and how they are supervised.
- Whether inbound TCP ports or a reverse-proxy WebSocket upgrade route are available.
- Existing authentication/session mechanisms that an independent process could validate without depending on HTTP internals.
- Existing scripts extension loading and configuration conventions, without changing the loader.
- Whether multiple application instances or server workers must share connection/presence state.
- How applications are expected to communicate with the independent process.

**Deliverable:** an architecture decision record (ADR) covering runtime, deployment, authentication boundary, and optional application integration. Do not select a library, port, storage engine, or process manager before verification.

### Phase 1 — Define the WebSocket protocol

Specify a versioned message envelope before writing transport code.

Proposed shape:

```json
{
  "type": "event.name",
  "id": "unique-message-id",
  "data": {},
  "timestamp": "ISO-8601 timestamp"
}
```

Define:

- Client-to-server and server-to-client message types.
- Acknowledgement and error response formats.
- Maximum frame/message size and payload validation rules.
- Heartbeat/ping-pong behavior and idle timeout.
- Reconnection behavior and duplicate-message handling.
- Event naming and compatibility/versioning rules.

The envelope is a proposal and should be finalized in the protocol specification.

### Phase 2 — Build the independent transport foundation

Implement the smallest independently testable component entirely under `scripts/websocket/`:

- WebSocket handshake and protocol handling.
- Connection lifecycle: connect, authenticate, message, disconnect.
- Connection registry with unique connection identifiers.
- Frame decoding/encoding and strict payload limits.
- Heartbeat, idle timeout, graceful shutdown, and cleanup.
- Structured operational logging without credentials or session secrets.

The runtime must not require JamilX core, Services, or Actions to start and handle its transport lifecycle.

### Phase 3 — Define optional application integration

Only after the independent runtime boundary is established, define how applications can request or receive real-time communication.

Possible integration mechanisms must be evaluated rather than assumed. They may include a documented local interface or an inter-process communication mechanism, depending on the hosting model.

Requirements:

- Application integration must remain optional.
- The WebSocket process must not require the HTTP application to stay alive.
- Application business logic must not manipulate raw socket frames.
- The WebSocket component must not become a dependency of core, Services, or Actions.
- Any authentication or application data exchanged across the boundary must use an explicit, validated contract.

### Phase 4 — Authentication and security

Security requirements before exposing the service:

- Validate the WebSocket `Origin` against an explicit allowlist.
- Authenticate using a credential the independent process can validate.
- Do not place long-lived API keys, passwords, or session secrets in URLs.
- Re-check authorization for each privileged event; an authenticated connection is not blanket permission.
- Validate message type, schema, size, rate, and subscription permissions.
- Prevent cross-user delivery and unauthorized room/channel membership.
- Apply connection limits and per-connection/per-user rate limits.
- Avoid logging message secrets or credentials.
- Define credential expiry, revocation, and behavior after logout.

Do not assume that an ordinary PHP session can safely be read or shared by a separate long-running process. Verify the actual session and authentication design.

### Phase 5 — Optional application capabilities

After the independent transport and security foundations are stable, add application-level features as separate increments:

1. Direct user-to-user messages.
2. Private channels/rooms.
3. Presence and online status.
4. Notifications and live dashboard updates.
5. Delivery acknowledgements and retry policy where required.

Do not make these part of the initial transport release. Persistence, message history, and cross-worker fan-out require separate decisions based on actual application requirements.

### Phase 6 — Operations and deployment

Document and implement:

- A standalone command to start the WebSocket process.
- Production process supervision and automatic restart.
- Reverse-proxy configuration for HTTP Upgrade forwarding, if required.
- TLS/WSS termination and trusted proxy handling.
- Health/readiness checks and graceful shutdown.
- Logs, connection metrics, resource limits, and deployment instructions.
- A clear fallback when WebSocket support is unavailable.

### Phase 7 — Verification

Minimum test coverage:

- Handshake success and rejection cases.
- Origin, authentication, expiry, and authorization failures.
- Valid, malformed, oversized, and unknown event messages.
- Multiple simultaneous clients and connection cleanup.
- Heartbeat timeout and reconnect behavior.
- User/room isolation and prevention of cross-user message leakage.
- Rate limits and connection limits.
- Runtime shutdown/restart behavior.
- Independence from JamilX core, Services, Actions, and HTTP availability.
- Optional application integration contract.
- PHP syntax checks and the repository's applicable diagnostics.

Document exactly which tests were run; do not claim unexecuted deployment or load tests.

## 4. Proposed Initial Scope

The first implementation milestone should deliver only:

1. A verified runtime and deployment decision.
2. A documented message protocol.
3. A standalone WebSocket server under `scripts/websocket/`.
4. A minimal connection lifecycle.
5. Authentication and per-event authorization.
6. One demonstrator event with two connected clients.
7. A documented optional application integration boundary.
8. Automated protocol/security tests and deployment notes.

Presence, chat history, queues, horizontal scaling, and advanced delivery guarantees should remain outside the first milestone until their requirements are established.

## 5. Decisions Required Before Implementation

These remain open; repository evidence alone does not establish the answers:

- **Runtime:** Which PHP WebSocket runtime is compatible with the actual hosting environment?
- **Deployment:** Can the target host run a persistent CLI process, or is a separate WebSocket service required?
- **Authentication:** Which credential or validation mechanism can the independent process use?
- **Application integration:** How should applications communicate with the standalone WebSocket process?
- **Initial use case:** Which first feature should consume WebSockets?
- **State:** Is single-process in-memory connection state sufficient initially, or is shared state required?
- **Compatibility:** What is the minimum supported PHP version for this component?

## 6. Constraints and Non-Goals

- All WebSocket implementation files must remain under `scripts/websocket/`.
- Do not modify JamilX core, the HTTP Services/Actions APIs, or the scripts loader to make the WebSocket runtime work.
- Do not make WebSocket a required dependency of ordinary JamilX operation.
- Do not embed the WebSocket server in an ordinary HTTP request.
- Do not introduce a database schema change as part of the transport foundation.
- Do not introduce Composer or a third-party dependency without an explicit decision.
- Do not expose an unauthenticated general-purpose event relay.
- Do not begin implementation until Phase 0 resolves the hosting and runtime constraints.

## 7. Completion Criteria

The WebSocket foundation is ready for its first application feature when:

- Its code and configuration are self-contained under `scripts/websocket/`.
- The runtime can start and stop independently and predictably in the target environment.
- It can operate without JamilX core, Services, or Actions.
- Authorized clients can connect and exchange validated messages.
- Unauthorized origins, identities, and events are rejected.
- Connections are cleaned up after disconnects and timeouts.
- Existing HTTP routes continue to operate unchanged.
- Optional application integration follows a documented contract.
- Tests and deployment instructions cover the supported setup and known limitations.
