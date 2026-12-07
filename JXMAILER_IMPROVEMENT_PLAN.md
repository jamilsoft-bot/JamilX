# JXMailer — Improvement Plan

**Repository:** `jamilsoft-bot/JamilX`  
**Target branch:** `updates`  
**Extension:** `scripts/jxmailer/`  
**Status:** Planning document — no implementation or verification is implied by this file.

## 1. Objective

Improve the existing JXMailer implementation into a reliable, secure, maintainable PHP email extension that can both send and receive email.

The current implementation already contains SMTP sending, IMAP receiving, message composition, MIME generation, and basic MIME parsing. The next work should strengthen correctness and operational safety before adding more protocols or convenience features.

## 2. Current baseline

The following components are present in the repository:

- SMTP transport: `JXSmtpTransport.php`
- IMAP client: `JXImapClient.php`
- MIME builder: `JXMimeBuilder.php`
- MIME parser: `JXMimeParser.php`
- Message, address, mailer, and exception classes
- Extension entry point and README documentation

The README and implementation plan state that runtime verification has not yet been performed. Treat all current behavior as **implemented but unverified** until tests establish otherwise.

## 3. Improvement priorities

| Priority | Area | Goal |
|---|---|---|
| P0 | Verification foundation | Establish syntax, protocol, and regression tests before expanding features. |
| P0 | SMTP correctness | Verify protocol state handling, response parsing, delivery outcomes, and cleanup. |
| P0 | IMAP correctness | Verify tagged responses, literals, UID handling, mailbox state, and safe deletion behavior. |
| P0 | MIME correctness | Validate nested multipart parsing, encodings, headers, and binary attachments. |
| P0 | Security | Strengthen TLS, credential, input, resource, and untrusted-message handling. |
| P1 | Size and memory management | Prevent oversized messages and attachments from exhausting memory. |
| P1 | API consistency | Make send/receive results, errors, configuration, and lifecycle behavior predictable. |
| P1 | Compatibility | Test against representative mail servers and supported PHP environments. |
| P2 | Developer experience | Add examples, troubleshooting guidance, and clear operational documentation. |
| P2 | Optional capabilities | Consider additional features only after the core passes its acceptance tests. |

## 4. Workstreams

### P0.1 — Establish a verification baseline

**Tasks**
- Confirm the declared PHP minimum and lint every JXMailer PHP file against it.
- Add a repeatable test runner that does not require public mail credentials.
- Build controlled mock SMTP and IMAP servers or equivalent deterministic protocol fixtures.
- Add regression tests for every discovered defect.
- Record which checks were actually run and their results.

**Acceptance criteria**
- Every PHP source file passes syntax validation on the declared minimum PHP version.
- Tests can run without contacting a real mail provider.
- Test output distinguishes passed, failed, skipped, and not-run checks.
- No test result is described as successful unless it was executed.

### P0.2 — Harden SMTP delivery

**Tasks**
- Test SMTP greeting and multiline response parsing, including malformed and truncated replies.
- Test every protocol transition: EHLO, STARTTLS, post-TLS EHLO, AUTH, MAIL FROM, RCPT TO, DATA, final acceptance, and QUIT.
- Verify partial socket writes, timeouts, abrupt disconnects, and server rejection at each stage.
- Confirm the client never reports acceptance before the server's final successful DATA response.
- Preserve useful failure-stage information without exposing credentials or message content.
- Verify dot-stuffing, CRLF handling, and message line-length behavior.
- Review authentication negotiation and ensure unsupported mechanisms fail explicitly.
- Test that cleanup runs after both success and failure.
- Keep automatic retry disabled when delivery outcome is ambiguous.

**Acceptance criteria**
- Each SMTP failure stage has a predictable exception or error classification.
- The client does not silently downgrade TLS or disable certificate verification.
- BCC recipients are included in the envelope but absent from message headers.
- A successful result means the SMTP server accepted the message transaction, not that final delivery is guaranteed.

### P0.3 — Harden IMAP receiving

**Tasks**
- Test tagged command completion, untagged responses, continuation responses, multiline data, and literal payload boundaries.
- Test server disconnects, timeouts, authentication rejection, and malformed responses.
- Verify UID-based search and fetch behavior independently from sequence-number mode.
- Test mailbox names with spaces, quoted characters, and international characters; implement the required mailbox-name encoding where appropriate.
- Review mailbox delimiter and LIST response parsing across server variations.
- Verify `BODY.PEEK[]` does not mark messages as read.
- Verify seen-state changes only happen when explicitly requested.
- Verify `delete()` marks messages and `expunge()` is the explicit permanent-removal operation.
- Verify mailbox exit does not accidentally expunge messages; test behavior when the server does not support UNSELECT.
- Define and test behavior for servers that advertise pre-authenticated sessions, if those servers are intended to be supported.

**Acceptance criteria**
- Message retrieval returns the correct message for the requested UID.
- Literal content is read exactly, including embedded CRLF and binary bytes.
- Read/unread and delete/expunge behavior matches the documented API.
- Unsupported server capabilities produce explicit, safe errors.

### P0.4 — Improve MIME parsing and generation

**Tasks**
- Create a MIME test corpus covering plain text, HTML, multipart/alternative, multipart/mixed, nested multipart messages, and mixed attachment/body combinations.
- Test base64 and quoted-printable decoding, folded headers, encoded words, missing headers, and malformed boundaries.
- Test binary attachments containing null bytes and arbitrary byte values.
- Review Content-Type parameters, quoted boundary values, filename parameters, and non-ASCII filenames.
- Add RFC 2231 parameter handling where required for common real-world attachments.
- Handle inline parts and Content-ID metadata distinctly from downloadable attachments.
- Ensure recursive multipart parsing cannot cause unbounded recursion or excessive resource consumption.
- Verify generated MIME messages with an independent parser.
- Keep raw message source available even when a part cannot be decoded.

**Acceptance criteria**
- Common multipart messages produce correct text, HTML, and attachment results.
- Binary attachment bytes are preserved exactly.
- Malformed MIME input fails safely or returns a documented partial parse without crashing.
- Parser limits prevent pathological nesting and excessive part counts.

### P0.5 — Security review

**Tasks**
- Review CRLF injection defenses across all message headers, mailbox commands, and attachment metadata.
- Keep TLS peer and hostname verification enabled by default.
- Ensure passwords and authentication payloads never appear in logs, exceptions, or debug output.
- Confirm IMAP LOGIN cannot be used over an unencrypted connection; document any deliberate test-only exception policy.
- Review TLS stream context options and hostname/SNI behavior.
- Treat all received email headers, bodies, filenames, MIME types, and attachment bytes as untrusted input.
- Add configurable limits for raw message size, MIME part count, nesting depth, header size, and attachment size.
- Ensure temporary files and streams are cleaned up on exceptions.
- Document that HTML email must be sanitized by the consuming application before browser rendering.

**Acceptance criteria**
- Security-sensitive defaults are conservative and documented.
- Untrusted messages cannot bypass configured parsing limits.
- No secret is exposed through normal error reporting.
- Security checks have automated regression tests.

### P1.1 — Resource and size management

**Tasks**
- Enforce attachment size limits before reading the complete file into memory.
- Enforce total outgoing message size before opening the SMTP transaction.
- Add receive-side limits for raw message bytes and decoded attachment bytes.
- Consider streaming attachment encoding and message retrieval for larger messages.
- Avoid duplicate copies of large raw and decoded buffers where possible.
- Make limits configurable with safe defaults and clear error messages.

**Acceptance criteria**
- Oversized outgoing files are rejected before expensive composition.
- Oversized incoming messages and parts are rejected or safely truncated only under an explicit documented policy.
- Resource usage is bounded by configuration.

### P1.2 — Stabilize the public API

**Tasks**
- Document the exact configuration schema for SMTP and IMAP separately.
- Standardize exception types or error codes and include the failing operation/stage.
- Standardize return structures for send, search, fetch, and mailbox operations.
- Define whether a message object is reusable after `send()`, and test repeated-send behavior.
- Define connection lifecycle rules: connect, authenticate, select, fetch, close, logout.
- Define how multiple recipients and duplicate addresses are handled.
- Make reset/clear behavior explicit and ensure transport configuration is retained only when intended.
- Ensure the README examples match actual method signatures and return values.

**Acceptance criteria**
- Every public method has documented parameters, return values, side effects, and failure behavior.
- No documented method or result field is speculative.
- Existing working API behavior is not changed without a compatibility note.

### P1.3 — Provider and PHP compatibility

**Tasks**
- Test with representative SMTP and IMAP servers, including common hosted providers and a self-hosted server.
- Test STARTTLS and implicit TLS separately.
- Test authentication success, failure, and unsupported mechanisms.
- Test PHP versions within the declared support range.
- Record required and optional PHP extensions accurately.
- Document provider-specific setup requirements without hard-coding provider assumptions.

**Acceptance criteria**
- A compatibility matrix records server, PHP version, enabled extensions, and test outcome.
- Provider-specific limitations are documented from observed test results.

### P2.1 — Documentation and examples

**Tasks**
- Add runnable examples for SMTP text mail, HTML mail, attachments, IMAP search, message retrieval, and attachment extraction.
- Add troubleshooting guidance for DNS, ports, TLS, authentication, mailbox permissions, and provider app-password policies.
- Document safe credential storage and environment-variable configuration.
- Document the difference between SMTP acceptance and final delivery.
- Document IMAP deletion semantics and the risk of expunge.
- Add a security checklist for applications consuming untrusted email.

**Acceptance criteria**
- Examples use placeholders or environment variables only.
- Every example is checked against the implemented API.
- Installation and standalone loading instructions are reproducible.

### P2.2 — Optional features after core stability

These are candidates, not commitments. Do not begin them until all P0 work is complete.

- POP3 receiving, if a real use case requires it.
- SMTP connection reuse for sending multiple messages.
- IMAP folder creation, rename, and move operations.
- IMAP pagination and date/from/subject search helpers.
- Optional message queue integration through a separate extension or adapter.
- DKIM signing.
- OAuth2 authentication for providers that require it.
- Structured event hooks for connection and delivery lifecycle events.

Any new feature must preserve the extension's standalone nature and avoid introducing mandatory Composer or framework dependencies without an explicit design decision.

## 5. Recommended execution sequence

1. **P0 verification foundation** — establish PHP lint and deterministic test infrastructure.
2. **P0 SMTP tests and fixes** — prove send behavior before expanding it.
3. **P0 IMAP tests and fixes** — prove receiving and mailbox safety.
4. **P0 MIME corpus and parser fixes** — validate real-world message structures.
5. **P0 security review** — close high-impact input, TLS, and resource risks.
6. **P1 memory and size controls** — bound resource consumption.
7. **P1 public API stabilization** — align implementation, README, and examples.
8. **P1 compatibility testing** — verify supported servers and PHP versions.
9. **P2 documentation and examples** — prepare the extension for external use.
10. **P2 optional features** — evaluate only after the core release criteria are met.

## 6. Release gates

JXMailer should not be described as production-ready until all of these gates are satisfied:

- [ ] PHP syntax checks pass for every source file on the minimum supported PHP version.
- [ ] Automated SMTP tests pass, including rejection and interrupted-connection cases.
- [ ] Automated IMAP tests pass, including literal parsing and mailbox safety cases.
- [ ] MIME generation and parsing pass independent validation and binary round-trip tests.
- [ ] TLS verification and credential handling pass security review.
- [ ] Resource limits are enforced for outgoing and incoming messages.
- [ ] Controlled end-to-end send and receive tests pass against real test accounts.
- [ ] Documentation and examples match the tested implementation.
- [ ] Known limitations and compatibility results are recorded.

## 7. Scope control

- Keep all work inside the existing JXMailer extension unless a change to the JamilX extension loader is proven necessary.
- Preserve JamilX's extension architecture; do not turn JXMailer into a separate framework subsystem.
- Do not introduce Composer or third-party runtime dependencies by default.
- Do not add GitHub Actions.
- Work on the requested development branch; do not modify `main` unless explicitly instructed.
- Prefer fixing and verifying existing functionality over adding more features.
- Never mark a task complete based only on code being present or committed.

## 8. Definition of success

JXMailer succeeds when applications can reliably send and receive email through documented SMTP and IMAP configurations, handle common MIME messages and attachments, operate with secure defaults, recover predictably from protocol failures, and do so without mandatory external packages or tight coupling to JamilX internals.
