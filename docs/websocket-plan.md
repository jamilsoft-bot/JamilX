# JamilX WebSocket Implementation Plan

**Target branch:** `Jx-with-webSocket`  
**Planning baseline:** `JX-with-Amelio`  
**Status:** Planning only — no WebSocket runtime or application code is introduced by this document.

## 1. Objective

Add real-time, bidirectional communication to JamilX while preserving its existing PHP framework conventions:

- Keep the normal HTTP request lifecycle and existing Service/Action/Container/Prototype architecture intact.
- Make WebSocket support an optional framework capability rather than a requirement for every deployment.
- Avoid Composer or third-party runtime dependencies unless a later, explicit architecture decision approves one.
- Keep transport concerns separate from application events, authorization, and business logic.

## 2. Proposed Architecture

Treat WebSocket communication as a long-running server process, separate from Apache's normal PHP request lifecycle.

Conceptual flow:

```text
Browser / WebSocket client
        |
        | WebSocket handshake and frames
        v
JamilX WebSocket runtime (long-running process)
        |
        +--> Connection manager
        +--> Authentication / authorization adapter
        +--> Message decoder and validator
        +--> Event dispatcher
                    |
                    v
             Application handlers
             (reusable JamilX Actions/services where suitable)
                    |
                    v
             Optional persistence / notifications
```

The WebSocket runtime should not be embedded in an ordinary Apache request. The HTTP application may expose the authentication/bootstrap endpoint or issue a short-lived connection credential, while the separate runtime validates the connection.

This is a proposed boundary, not a decision about the final server implementation.

## 3. Implementation Phases

### Phase 0 — Environment and architecture verification

Before implementation, inspect the actual deployment and framework code to establish:

- PHP version and available extensions on the target host.
- Whether the host permits long-running CLI processes and how they are supervised.
- Whether inbound TCP ports or a reverse-proxy WebSocket upgrade route are available.
- Existing session initialization, authentication, user identity, and authorization APIs.
- Existing event, task, logging, configuration, and autoloading conventions.
- Whether multiple application instances or multiple server workers must share connection/presence state.

**Deliverable:** a short architecture decision record (ADR) selecting the runtime and deployment model. Do not select a library, port, storage engine, or process manager before this check.

### Phase 1 — Define the public WebSocket contract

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

The envelope is a proposal and should be finalized in the ADR/specification.

### Phase 2 — Build the transport foundation

Implement the smallest independently testable runtime:

- WebSocket handshake and protocol handling.
- Connection lifecycle: connect, authenticate, message, disconnect.
- Connection registry with unique connection identifiers.
- Frame decoding/encoding and strict payload limits.
- Heartbeat, idle timeout, graceful shutdown, and cleanup.
- Structured operational logging without credentials or session secrets.

Keep the runtime behind a small interface so the framework is not coupled to one transport implementation.

### Phase 3 — Integrate with JamilX

Add a focused WebSocket integration point that follows existing autoloading and naming conventions.

Responsibilities should be separated:

- **Runtime/server:** owns sockets and connection lifecycle.
- **Connection manager:** tracks active connections and subscriptions.
- **Authenticator:** validates the connection identity.
- **Authorizer:** checks whether a connection may perform or receive an event.
- **Dispatcher:** maps validated event names to application handlers.
- **Application handlers:** perform business operations; they do not manipulate raw socket frames.

Reuse existing Actions or services only where their current contracts fit. Do not force WebSocket messages through HTTP-only request assumptions.

### Phase 4 — Authentication and security

Security requirements before exposing the service:

- Validate the WebSocket `Origin` against an explicit allowlist.
- Authenticate during the handshake or immediately after connection using a short-lived credential.
- Do not place long-lived API keys, passwords, or session secrets in URLs.
- Re-check authorization for each privileged event; an authenticated connection is not blanket permission.
- Validate message type, schema, size, rate, and subscription permissions.
- Prevent cross-user delivery and unauthorized room/channel membership.
- Apply connection limits and per-connection/per-user rate limits.
- Avoid logging message secrets or credentials.
- Define credential expiry, revocation, and behavior after logout.

Do not assume that a normal PHP session can safely be read or shared by a separate long-running process without verifying the current session design.

### Phase 5 — Optional application capabilities

After the transport and security foundations are stable, add application-level features as separate increments:

1. Direct user-to-user messages.
2. Private channels/rooms.
3. Presence and online status.
4. Notifications and live dashboard updates.
5. Delivery acknowledgements and retry policy where required.

Do not make all of these part of the initial transport release. Persistence, message history, and cross-worker fan-out require separate decisions based on the actual application requirements.

### Phase 6 — Operations and deployment

Document and implement:

- A CLI command to start the WebSocket runtime, if consistent with the existing CLI.
- Production process supervision and automatic restart.
- Reverse-proxy configuration for HTTP Upgrade forwarding, if required by the selected hosting model.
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
- Integration with the existing HTTP application.
- PHP syntax checks and the repository's applicable diagnostics.

Document exactly which tests were run; do not claim unexecuted deployment or load tests.

## 4. Proposed Initial Scope

The first implementation milestone should deliver only:

1. A verified runtime/deployment decision.
2. A documented message protocol.
3. A minimal WebSocket server and connection lifecycle.
4. Authentication and per-event authorization.
5. One demonstrator event with two connected clients.
6. Automated protocol/security tests and deployment notes.

Presence, chat history, queues, horizontal scaling, and advanced delivery guarantees should remain outside the first milestone until their requirements are established.

## 5. Decisions Required Before Implementation

These are intentionally open; repository evidence alone does not establish the answers:

- **Runtime:** Which PHP WebSocket runtime is compatible with the actual hosting environment?
- **Deployment:** Can the target host run a persistent CLI process, or is a separate WebSocket service required?
- **Authentication:** Should connections use existing sessions, short-lived signed credentials, or another established JamilX identity mechanism?
- **Initial use case:** Which first feature should consume WebSockets?
- **State:** Is single-process in-memory connection state sufficient initially, or is shared state required?
- **Compatibility:** What is the minimum supported PHP version for the WebSocket component?

## 6. Constraints and Non-Goals

- Do not replace or disrupt the existing HTTP routing system.
- Do not require WebSockets for ordinary framework operation.
- Do not introduce a database schema change as part of the transport foundation.
- Do not introduce Composer or a third-party dependency without an explicit decision.
- Do not expose an unauthenticated general-purpose event relay.
- Do not begin implementation until Phase 0 resolves the hosting and runtime constraints.

## 7. Completion Criteria

The WebSocket foundation is ready for its first application feature when:

- The runtime can start and stop predictably in the target environment.
- Authorized clients can connect and exchange validated messages.
- Unauthorized origins, identities, and events are rejected.
- Connections are cleaned up after disconnects and timeouts.
- Existing HTTP routes continue to operate unchanged.
- Tests and deployment instructions cover the supported setup and known limitations.
