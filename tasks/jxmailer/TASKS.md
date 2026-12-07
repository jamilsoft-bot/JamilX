# JXMailer Tasks

**Target:** `scripts/jxmailer/`  
**Reference plan:** `JXMAILER_IMPROVEMENT_PLAN.md`  
**Status:** Not started  
**Rule:** A task is complete only after its acceptance criteria have been executed and recorded. Code presence alone is not proof.

## P0 — Core correctness and safety

### JM-001 — Establish verification baseline
- [ ] Confirm and document the minimum supported PHP version.
- [ ] Run PHP syntax checks on every JXMailer PHP file.
- [ ] Add a repeatable test runner that requires no public mail credentials.
- [ ] Create deterministic SMTP and IMAP protocol fixtures or mock servers.
- [ ] Record passed, failed, skipped, and not-run checks separately.

**Acceptance:** Syntax and test commands are documented; tests run without a real mail provider; results are reproducible.

### JM-002 — Verify and harden SMTP sending
- [ ] Test greeting and multiline response parsing.
- [ ] Test EHLO, STARTTLS, post-TLS EHLO, authentication, envelope, DATA, final acceptance, and QUIT.
- [ ] Test partial writes, timeouts, disconnects, and server rejection at each stage.
- [ ] Verify final DATA acceptance is required before reporting success.
- [ ] Verify CRLF handling, dot-stuffing, and message line lengths.
- [ ] Verify BCC is envelope-only and absent from message headers.
- [ ] Verify cleanup after success and failure.
- [ ] Ensure ambiguous delivery outcomes are not automatically retried.

**Acceptance:** Every SMTP failure stage has predictable handling; TLS is not silently downgraded; success means server transaction acceptance only.

### JM-003 — Verify and harden IMAP receiving
- [ ] Test tagged, untagged, and continuation responses.
- [ ] Test multiline responses and literal payload boundaries.
- [ ] Test disconnects, timeouts, authentication rejection, and malformed responses.
- [ ] Verify UID search/fetch returns the requested message.
- [ ] Test mailbox names containing spaces and quoted characters.
- [ ] Verify `BODY.PEEK[]` does not mark messages as read.
- [ ] Verify seen-state changes only when explicitly requested.
- [ ] Verify delete marks messages and expunge performs permanent removal.
- [ ] Verify close/logout does not accidentally expunge messages.
- [ ] Test behavior when server capabilities such as UNSELECT are unavailable.

**Acceptance:** Retrieved bytes and UIDs are correct; read/unread and delete/expunge behavior matches documentation; unsupported capabilities fail safely.

### JM-004 — Verify MIME parsing and generation
- [ ] Build fixtures for text, HTML, multipart/alternative, multipart/mixed, and nested multipart.
- [ ] Test base64 and quoted-printable decoding.
- [ ] Test folded headers, encoded words, missing headers, and malformed boundaries.
- [ ] Test binary attachments, including null bytes.
- [ ] Test content-type parameters, boundary quoting, and non-ASCII filenames.
- [ ] Add RFC 2231 handling where needed for common attachments.
- [ ] Distinguish inline parts and Content-ID from downloadable attachments.
- [ ] Bound recursion depth and MIME part count.
- [ ] Validate generated messages with an independent MIME parser.
- [ ] Preserve raw source when a part cannot be decoded.

**Acceptance:** Common message structures parse correctly; binary bytes round-trip exactly; malformed input fails safely within documented limits.

### JM-005 — Complete security review
- [ ] Review CRLF injection across headers, mailbox commands, and attachment metadata.
- [ ] Confirm TLS peer and hostname verification remain enabled by default.
- [ ] Ensure credentials and authentication payloads never enter logs or exceptions.
- [ ] Confirm IMAP LOGIN requires encrypted transport.
- [ ] Review TLS stream context, hostname, and SNI behavior.
- [ ] Treat all received content and metadata as untrusted.
- [ ] Add configurable raw-message, header, part-count, nesting, and attachment limits.
- [ ] Verify temporary files and streams are cleaned up on exceptions.
- [ ] Document HTML email sanitization requirements for consuming applications.

**Acceptance:** Secure defaults are documented and covered by regression tests; resource limits are enforced; secrets are not exposed.

## P1 — Stability and usability

### JM-006 — Add resource and size management
- [ ] Enforce attachment limits before fully reading files.
- [ ] Enforce outgoing message-size limits before SMTP transaction start.
- [ ] Enforce incoming raw-message and decoded-attachment limits.
- [ ] Reduce duplicate large-buffer copies where practical.
- [ ] Define safe configurable defaults and explicit limit errors.

**Acceptance:** Oversized messages are rejected predictably and resource usage is bounded.

### JM-007 — Stabilize the public API
- [ ] Document SMTP and IMAP configuration schemas separately.
- [ ] Standardize exception types/error codes and failure-stage information.
- [ ] Standardize send, search, fetch, and mailbox return values.
- [ ] Define and test message reuse and repeated-send behavior.
- [ ] Document connection lifecycle and side effects.
- [ ] Define handling for duplicate and multiple recipients.
- [ ] Make reset/clear behavior explicit.
- [ ] Align README examples with actual method signatures.

**Acceptance:** Every public method has verified parameters, return values, side effects, and failure behavior.

### JM-008 — Test provider and PHP compatibility
- [ ] Test STARTTLS and implicit TLS separately.
- [ ] Test representative hosted and self-hosted SMTP/IMAP servers.
- [ ] Test authentication success, failure, and unsupported mechanisms.
- [ ] Test the declared PHP support range.
- [ ] Record required and optional PHP extensions.
- [ ] Maintain a compatibility matrix based on observed results.

**Acceptance:** Compatibility claims are backed by recorded test results.

### JM-009 — Complete documentation and examples
- [ ] Add verified examples for text mail, HTML mail, and attachments.
- [ ] Add verified IMAP search, retrieval, and attachment extraction examples.
- [ ] Document DNS, ports, TLS, authentication, mailbox permissions, and provider policies.
- [ ] Document safe credential storage.
- [ ] Explain SMTP acceptance versus final delivery.
- [ ] Explain IMAP delete and expunge semantics.
- [ ] Add guidance for consuming untrusted email safely.

**Acceptance:** Examples execute against the tested API and documentation reflects actual behavior.

## P2 — Optional capabilities (deferred)

### JM-010 — Evaluate optional protocol and convenience features
- [ ] Evaluate POP3 only if a concrete use case exists.
- [ ] Evaluate SMTP connection reuse.
- [ ] Evaluate IMAP folder management and pagination.
- [ ] Evaluate optional queue integration through a separate adapter.
- [ ] Evaluate DKIM and OAuth2 only after core stability.
- [ ] Evaluate lifecycle event hooks.

**Acceptance:** Each proposed feature has a use case and design review; no optional feature delays P0 release gates.

## Release gate
- [ ] PHP syntax checks pass on the minimum supported PHP version.
- [ ] SMTP automated tests pass, including rejection and interrupted connections.
- [ ] IMAP automated tests pass, including literals and mailbox safety.
- [ ] MIME validation and binary round-trip tests pass.
- [ ] TLS and credential handling pass security review.
- [ ] Incoming and outgoing resource limits are enforced.
- [ ] Controlled end-to-end send and receive tests pass against test accounts.
- [ ] Documentation matches tested behavior.
- [ ] Known limitations and compatibility results are recorded.

## Scope constraints
- Keep implementation within `scripts/jxmailer/` unless a loader change is demonstrated to be necessary.
- Preserve standalone extension architecture and avoid mandatory Composer dependencies.
- Do not add GitHub Actions.
- Work on the requested branch; do not modify `main` without explicit instruction.
- Do not claim production readiness until every release gate is satisfied.
