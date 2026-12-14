# JamilX WebSocket Improvement Plan

This plan evolves the current scaffold into a small, reusable native-PHP WebSocket framework. Work remains inside `scripts/websocket/` unless an explicit architecture decision changes that boundary.

## Guiding constraints

- Native PHP stream/socket capabilities; no mandatory Composer package or third-party WebSocket framework.
- Standalone long-running PHP CLI process.
- Independent from JamilX core, HTTP Services, Actions, and normal HTTP request lifecycle.
- The scripts-loader entry point must remain side-effect free.
- Optional application integration through a defined boundary.
- Implement protocol correctness and security before feature breadth.
- No application-specific product behavior in the transport foundation.

## Stage 0 — Verify the execution environment

**Goal:** Establish that the selected native-PHP approach is deployable.

Work:
1. Inspect the target PHP CLI version and available native functions.
2. Verify persistent-process permissions and supervision options.
3. Verify listener/network and reverse-proxy Upgrade support.
4. Confirm TLS/WSS termination.
5. Establish how credentials can be validated by an independent process.
6. Record hosting limits and deployment assumptions.

Exit condition: a written environment record with verified facts and unresolved constraints clearly identified.

## Stage 1 — Freeze contracts before implementation

**Goal:** Avoid coupling runtime internals to an undefined application protocol.

Work:
1. Define connection lifecycle states and callbacks.
2. Define the message envelope, event naming, IDs, timestamps, acknowledgements, and errors.
3. Define frame/message limits and malformed-input behavior.
4. Define handler registration and dispatch contracts.
5. Define the optional application-to-process boundary.

Exit condition: concise protocol and framework specifications with examples and explicit limits.

## Stage 2 — Implement the native transport

**Goal:** Establish a correct, testable WebSocket transport.

Work:
1. Implement a non-blocking listener and event loop; evaluate `stream_select()`.
2. Implement HTTP Upgrade handshake and accept-key calculation.
3. Implement frame parsing/encoding, masking rules, control frames, fragmentation, and UTF-8 checks.
4. Handle partial reads/writes and bounded output queues.
5. Add connection registration, disconnect detection, cleanup, and graceful shutdown.

Exit condition: protocol tests pass for handshake, frames, fragmentation, partial I/O, and connection lifecycle.

## Stage 3 — Build reusable framework APIs

**Goal:** Expose useful abstractions without embedding an application.

Work:
1. Add connection and message abstractions.
2. Add event dispatch and custom handlers.
3. Add direct send and controlled broadcast.
4. Add lifecycle hooks and configurable limits.
5. Add heartbeat and idle timeout behavior.

Exit condition: a minimal two-client example exchanges validated messages through handlers, without application-specific features in the framework.

## Stage 4 — Establish security baseline

**Goal:** Prevent the component from becoming an unauthenticated relay.

Work:
1. Enforce Origin policy.
2. Implement a credential-validation boundary suitable for a separate process.
3. Apply event-level authorization.
4. Validate schemas, encoding, message sizes, and rates.
5. Enforce connection limits and isolation.
6. Ensure logs do not expose credentials or secrets.

Exit condition: negative tests demonstrate rejection of unauthorized origins, identities, events, malformed messages, and resource abuse.

## Stage 5 — Optional application integration

**Goal:** Let JamilX applications use the service without coupling the runtime to HTTP internals.

Work:
1. Select a local interface or IPC mechanism based on the verified host.
2. Define the request/event contract and authentication between processes.
3. Add a small integration adapter only if required.
4. Verify application behavior when the WebSocket process is unavailable or restarting.

Exit condition: integration is documented, authenticated, optional, and does not require core/Services/Actions changes.

## Stage 6 — Operations and hardening

**Goal:** Make the process manageable in the intended hosting environment.

Work:
1. Add predictable start/stop behavior and process supervision instructions.
2. Document reverse-proxy and TLS/WSS configuration.
3. Add health/readiness reporting and structured logs.
4. Add resource limits and operational diagnostics.
5. Run concurrency, soak, reconnect, and restart tests appropriate to the host.

Exit condition: deployment guide describes tested conditions, limits, and recovery behavior.

## Stage 7 — Evidence-based future enhancements

Only consider these after the first secure, tested runtime is stable and actual application requirements justify them:

- Multiple worker processes and shared coordination.
- Backpressure and advanced delivery guarantees.
- Persistent queues or message history.
- Presence and room/channel abstractions.
- Metrics/observability integrations.
- Horizontal scaling and cross-instance routing.

These are not initial requirements. Do not add them pre-emptively.

## Priority order

1. Environment feasibility.
2. Protocol/framework contracts.
3. Correct native transport.
4. Reusable framework APIs.
5. Security.
6. Optional integration.
7. Operations and hardening.
8. Requirement-driven enhancements.

Update [DEVELOPMENT-CHECKLIST.md](DEVELOPMENT-CHECKLIST.md) as work is implemented and verified. Keep this plan aligned with [the architecture plan](../../docs/websocket-plan.md).
