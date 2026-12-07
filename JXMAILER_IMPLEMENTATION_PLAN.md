# JXMailer — Implementation Plan

## 1. Purpose

Build **JXMailer**, a standalone PHP email-sending extension for JamilX. It will let PHP applications compose and send standards-based email through an SMTP server without requiring Composer, a third-party mailer package, or JamilX framework classes.

JXMailer is an extension for JamilX, not a separate product or framework subsystem. It must also be usable by a plain PHP application through direct inclusion.

**Planned public class:** `JX_Mailer`

**Planned extension entry point:** `scripts/jxmailer/jxmailer.php`

**Current status:** Initial implementations are committed for SMTP sending and IMAP receiving, including message composition, MIME generation/parsing, mailbox listing/selection, search, message retrieval, seen flags, and deletion/expunge. Runtime verification, automated tests, independent MIME parsing, and controlled send/receive tests remain outstanding.

## 2. Design principles

- Follow the existing automatic script-extension convention: `scripts/<name>/<name>.php`.
- Keep the extension independent of JamilX classes, services, database, and application bootstrap.
- Use native PHP functionality and streams/sockets; do not require Composer or a third-party runtime package.
- Keep message composition, MIME generation, SMTP transport, and configuration logically separate.
- Make SMTP failures explicit. Never report success unless the server accepts the message at the SMTP transaction stage.
- Do not log passwords, authentication exchanges, message bodies, or full recipient data by default.
- Validate and encode headers; do not permit CR/LF header injection.
- Keep TLS certificate verification enabled by default.
- Document optional PHP extensions and transport limitations accurately.
- Avoid silently retrying a message after an ambiguous network failure, because this can cause duplicate delivery.

## 3. Proposed extension structure

```text
scripts/
└── jxmailer/
    ├── jxmailer.php
    ├── README.md
    ├── examples/
    │   ├── basic.php
    │   ├── html.php
    │   └── attachment.php
    └── src/
        ├── JXMailer.php
        ├── JXMailMessage.php
        ├── JXMailAddress.php
        ├── JXMimeBuilder.php
        ├── JXSmtpTransport.php
        └── JXMailerException.php
```

The final file split may be adjusted during implementation, but public behavior must remain clear and testable.

### Component responsibilities

| Component | Responsibility |
|---|---|
| `JX_Mailer` | Public configuration and send API. |
| `JX_MailMessage` | Sender, recipients, subject, body, reply-to, and attachments. |
| `JX_MailAddress` | Address parsing, validation, and safe display-name handling. |
| `JX_MimeBuilder` | MIME headers, multipart boundaries, transfer encoding, and message assembly. |
| `JX_SMTPTransport` | SMTP connection, command/reply handling, TLS, authentication, and message transfer. |
| `JX_MailerException` | Predictable error reporting with safe diagnostic context. |

The entry point should load the required source files with `require_once` and paths based on `__DIR__`, matching the existing PDF extension pattern.

## 4. Scope of the first release

### Included

1. SMTP delivery.
2. IMAP mailbox access and message retrieval.
3. SMTP server configuration: host, port, security mode, credentials, timeout, and sender identity.
4. Plain-text and HTML message bodies.
5. To, CC, BCC, and Reply-To recipients.
6. Multiple recipients.
7. UTF-8 subjects and display names with safe MIME header encoding.
8. MIME multipart/alternative for text and HTML bodies.
9. File attachments with validated filenames, MIME type, and base64 transfer encoding.
10. SMTP authentication using supported mechanisms negotiated with the server.
11. STARTTLS and implicit TLS.
12. IMAP over TLS/STARTTLS, mailbox listing and selection, UID search/fetch, seen flags, deletion, and expunge.
13. Decode common MIME text/HTML bodies and attachments from retrieved messages.
14. Structured success/failure results and exceptions.
15. Optional, redacted diagnostic logging controlled by the caller.

### Explicitly out of scope for the first release

- POP3 inbox access (IMAP is now included).
- Reading, searching, or deleting mailbox messages.
- A built-in email queue or background worker.
- Automatic retry after uncertain delivery outcomes.
- Newsletter campaign management, contact lists, or bulk marketing automation.
- DKIM signing, S/MIME, and PGP.
- A full template language or template designer.
- Direct sendmail binary integration.
- A framework-specific configuration or database dependency.

These can be considered separately after SMTP delivery is stable.

## 5. Proposed public API

The public API should be small, chainable where appropriate, and independent of the transport internals.

Illustrative usage:

```php
$mailer = new JX_Mailer([
    'host' => 'smtp.example.com',
    'port' => 587,
    'security' => 'starttls',
    'username' => getenv('SMTP_USERNAME'),
    'password' => getenv('SMTP_PASSWORD'),
    'timeout' => 20,
]);

$mailer->setFrom('notifications@example.com', 'Example App');

$mailer->to('customer@example.com', 'Customer')
    ->subject('Your account is ready')
    ->text('Your account has been created.')
    ->html('<p>Your account has been created.</p>');

$result = $mailer->send();

if (!$result['success']) {
    // Handle the reported failure.
}
```

The example is a proposed contract, not an existing implementation. Final method names and result fields must be confirmed during API design before implementation.

### Proposed methods

| Method | Purpose |
|---|---|
| `__construct(array $config = [])` | Create a mailer with SMTP configuration. |
| `configure(array $config)` | Set or update validated transport configuration. |
| `setFrom($email, $name = null)` | Set the sender identity. |
| `to($email, $name = null)` | Add a primary recipient. |
| `cc($email, $name = null)` | Add a carbon-copy recipient. |
| `bcc($email, $name = null)` | Add a blind-copy recipient. |
| `replyTo($email, $name = null)` | Set a reply-to address. |
| `subject($subject)` | Set the subject. |
| `text($body)` | Set the plain-text body. |
| `html($body)` | Set the HTML body. |
| `attach($path, $name = null, $mimeType = null)` | Add a file attachment. |
| `send()` | Send the composed message and return a structured result. |
| `clear()` | Reset message data while retaining transport configuration. |

The implementation must define whether repeated `send()` calls resend the current message or require an explicit reset. This behavior must be documented and tested.

## 6. Implementation phases

## Phase 1 — API and configuration foundation

### Work

- Define the public class and method contracts.
- Define required and optional SMTP configuration keys.
- Validate host, port, security mode, timeout, username, and password types.
- Support security modes: `none`, `starttls`, and `tls` (implicit TLS).
- Set safe defaults for timeouts and TLS verification.
- Keep credentials out of exception messages and diagnostic output.
- Define a consistent exception hierarchy or error-code scheme.

### Acceptance criteria

- Invalid configuration fails before attempting a network connection.
- Missing required configuration produces a clear error.
- Unknown configuration keys are handled consistently and documented.
- Secrets are not exposed in returned errors or logs.

## Phase 2 — Message composition and address validation

### Work

- Implement sender, To, CC, BCC, and Reply-To handling.
- Validate email addresses and reject CR/LF in addresses and display names.
- Support multiple recipients without exposing BCC addresses in message headers.
- Validate subject and body input types.
- Encode non-ASCII subjects and display names safely.
- Define handling for empty recipients, empty subjects, and empty bodies.
- Keep SMTP envelope recipients separate from visible message headers.

### Acceptance criteria

- Invalid addresses and header injection attempts are rejected.
- BCC recipients receive the message but are not disclosed in message headers.
- UTF-8 subject and display-name encoding is valid.
- SMTP envelope recipients match the configured To, CC, and BCC recipients.

## Phase 3 — MIME message generation

### Work

- Generate valid RFC-style message headers with CRLF line endings.
- Generate unique multipart boundaries.
- Support plain text only, HTML only, and multipart/alternative text plus HTML.
- Encode body content using a documented transfer-encoding policy.
- Add attachment parts with base64 encoding and safe filenames.
- Detect or accept an explicit MIME type for attachments; do not trust a filename as proof of content type.
- Prevent malformed boundary nesting and header/body confusion.
- Keep MIME generation separate from SMTP network code.

### Acceptance criteria

- Generated messages have correctly structured headers and MIME boundaries.
- Text-only, HTML-only, alternative, and attachment messages can be parsed by an independent MIME parser.
- Filenames containing quotes, CR/LF, or path separators cannot inject headers or disclose local paths.
- Binary attachments survive encode/decode round trips without corruption.

## Phase 4 — SMTP transport

**Implementation status:** Initial transport code is committed in `scripts/jxmailer/src/JXSmtpTransport.php`. It implements connection setup, multiline response parsing, EHLO capability parsing, STARTTLS and implicit TLS, AUTH PLAIN/LOGIN, MAIL FROM, RCPT TO, DATA, dot-stuffing, and socket cleanup. Authentication is blocked on unencrypted SMTP. This is implementation status, not verified behavior.

### Work

- Connect using PHP stream sockets with configurable timeouts.
- Parse multiline SMTP responses and validate response codes.
- Implement the SMTP conversation: greeting, EHLO, optional STARTTLS, EHLO again after TLS, authentication, MAIL FROM, RCPT TO, DATA, message terminator, and QUIT.
- Negotiate supported authentication mechanisms; implement only mechanisms that can be handled safely.
- Support implicit TLS and STARTTLS with peer and peer-name verification enabled by default.
- Handle partial writes and line-length constraints.
- Track the SMTP stage that failed and retain a safe diagnostic response.
- Close sockets reliably on success and failure.

### Acceptance criteria

- The client rejects unexpected SMTP response codes and malformed responses.
- STARTTLS upgrades the existing connection and repeats EHLO.
- TLS verification is not silently disabled.
- Authentication failure is distinguishable from connection and message rejection.
- The send operation reports success only after the server confirms acceptance of the DATA transaction.
- The connection is closed cleanly, including after exceptions.

## Phase 5 — IMAP receiving\n\n**Implementation status:** Initial native-stream IMAP support is committed in `scripts/jxmailer/src/JXImapClient.php`, with common MIME parsing in `JXMimeParser.php`. It supports TLS/STARTTLS, LOGIN over encrypted connections, mailbox listing/selection, UID search/fetch, seen flags, delete marking, expunge, raw message retention, and common text/HTML/attachment extraction. This is not yet runtime-verified; provider compatibility and MIME edge cases remain to be tested.\n\n### Remaining verification\n\n- Validate tagged and multiline responses, literals, timeouts, disconnects, and server rejection paths against a mock IMAP server.\n- Test common provider mailbox naming and modified UTF-7 handling.\n- Test nested multipart/alternative and multipart/mixed messages, quoted-printable/base64 bodies, encoded headers, and binary attachments.\n- Confirm fetch does not mark messages read unless explicitly requested.\n- Confirm delete only marks messages and expunge is the explicit permanent-removal operation.\n\n## Phase 6 — Attachments, limits, and operational safety

### Work

- Validate attachment paths and readable-file status.
- Add configurable maximum message and attachment sizes.
- Avoid loading arbitrarily large files into memory without a documented limit.
- Sanitize attachment names and normalize MIME metadata.
- Define behavior when a file changes or becomes unreadable during message composition.
- Ensure temporary resources and sockets are released on all paths.
- Add optional redacted diagnostic callbacks or logging hooks.

### Acceptance criteria

- Missing, unreadable, oversized, or invalid attachments fail before message submission.
- Attachment data is not silently truncated.
- Diagnostics never include passwords or AUTH payloads.
- Resource cleanup occurs after both successful and failed sends.

## Phase 7 — Testing and compatibility

### Static checks

- Review syntax against the declared PHP minimum.
- Review type handling and public method contracts.
- Review CRLF/header injection defenses.
- Review MIME boundary construction and transfer encodings.
- Review SMTP response parsing, state transitions, and cleanup.
- Review TLS defaults and authentication negotiation.
- Review binary-safe file handling and memory limits.

### Automated tests

Use a local mock SMTP server or controlled test SMTP endpoint. Do not make public SMTP credentials part of the repository.

Test at least:

1. Valid and invalid configuration.
2. Valid and invalid sender and recipient addresses.
3. Multiple To, CC, and BCC recipients.
4. BCC privacy in generated headers.
5. UTF-8 subjects and display names.
6. Text-only, HTML-only, and multipart/alternative messages.
7. One and multiple attachments, including binary files.
8. Missing and oversized attachments.
9. SMTP greeting and multiline response parsing.
10. Server rejection at each SMTP stage.
11. Authentication success and failure.
12. STARTTLS and implicit TLS with certificate verification.
13. Connection timeout, disconnect, and partial write behavior.
14. Cleanup after failed transactions.
15. Confirmation that ambiguous delivery failures are not automatically retried.

### Runtime verification

When a PHP execution environment is available:

- Run PHP lint on every JXMailer PHP file.
- Run the automated test suite against the mock SMTP server.
- Parse generated MIME messages with an independent parser.
- Send a controlled end-to-end message through a test SMTP account.
- Verify delivery and inspect headers, body alternatives, and attachments.
- Record the PHP version and enabled extensions used.

Static inspection must not be reported as runtime testing.

## Phase 8 — Documentation and release

Create `scripts/jxmailer/README.md` documenting:

- Requirements and optional extensions.
- Automatic loading by JamilX and standalone inclusion.
- SMTP configuration and supported security modes.
- Public API and return/error behavior.
- Plain-text, HTML, recipient, and attachment examples.
- Credential management using environment variables or protected configuration.
- TLS verification defaults.
- Size limits and operational constraints.
- Known limitations and tested PHP versions.

Add runnable examples under `scripts/jxmailer/examples/`. Examples must use placeholders or environment variables, never real credentials.

Update `scripts/README.md` only if the extension catalogue is intended to list each available script.

### Release acceptance criteria

- The extension loads through the existing script loader.
- It can be included directly outside JamilX.
- No Composer or framework dependency is required.
- SMTP, MIME, TLS, and error behavior have documented test evidence.
- README examples match the actual implemented API.
- Known limitations are explicit.

## 7. Proposed dependency and compatibility policy

- **PHP baseline:** PHP 8.1+, aligned with the current JamilX repository requirement.
- **Core transport:** PHP stream socket functions; no third-party SMTP library.
- **TLS:** OpenSSL support is required for STARTTLS and implicit TLS. Plain SMTP may be available without it, but should be discouraged for credentialed production use.
- **Encoding:** Prefer native `iconv` when needed for MIME header encoding; ASCII headers must work without it. If required encoding support is unavailable, fail clearly rather than corrupting header data.
- **MIME:** Use native PHP string and base64 functions.
- **Framework integration:** none required.

The implementation should confirm actual runtime requirements rather than assuming every PHP installation has identical extensions enabled.

## 8. Suggested implementation order

| Order | Workstream | Priority |
|---|---|---|
| 1 | API, configuration, and error contracts | Critical |
| 2 | Address validation and message composition | Critical |
| 3 | MIME generation | Critical |
| 4 | SMTP transport without authentication, then authenticated SMTP | Critical |
| 5 | STARTTLS and implicit TLS | Critical |
| 6 | Attachments and operational limits | High |
| 7 | Automated tests and independent MIME validation | Critical |
| 8 | Documentation and release review | High |

## 9. Definition of done

JXMailer is ready for its first release only when:

- Its public API is stable and documented.
- It sends plain-text and HTML email through a standards-compliant SMTP server.
- It supports To, CC, BCC, Reply-To, and attachments.
- TLS verification and credential handling follow secure defaults.
- SMTP failures are surfaced accurately without leaking secrets.
- MIME output is independently validated.
- Automated tests cover normal, malformed, rejected, and interrupted transactions.
- The extension works both through JamilX automatic loading and standalone inclusion.
- Runtime verification is recorded separately from static review.

This plan defines intended work. A feature is not complete merely because it appears in this document or has been committed.
