# JXMailer

JXMailer is a standalone PHP email extension being developed for JamilX. It is designed to work through the JamilX script loader and through direct inclusion in ordinary PHP applications.

## Current implementation status

**Milestones 1 and 2 implemented: configuration, message composition, address validation, MIME generation, and initial SMTP delivery.**

SMTP delivery supports EHLO, STARTTLS, implicit TLS, AUTH PLAIN/LOGIN when advertised, envelope recipients, DATA transfer, and cleanup. Runtime verification has not yet been performed; treat this implementation as unverified until tested against a controlled SMTP server.

## Requirements

- PHP 8.1+
- Native PHP functions
- `iconv` is needed for non-ASCII encoded subject lines and display names.
- OpenSSL will be required for the planned TLS SMTP transports.

No Composer package or JamilX framework class is required.

## Loading

JamilX automatically loads this extension from `scripts/jxmailer/jxmailer.php`.

For standalone use:

```php
require_once '/path/to/JamilX/scripts/jxmailer/jxmailer.php';
```

## Current API

```php
$mailer = new JX_Mailer([
    'host' => 'smtp.example.com',
    'port' => 587,
    'security' => 'starttls',
    'username' => getenv('SMTP_USERNAME') ?: '',
    'password' => getenv('SMTP_PASSWORD') ?: '',
    'timeout' => 20
]);

$mailer->setFrom('notifications@example.com', 'Example App')
    ->to('customer@example.com', 'Customer')
    ->cc('accounts@example.com')
    ->bcc('audit@example.com')
    ->replyTo('support@example.com')
    ->subject('Your account is ready')
    ->text('Your account has been created.')
    ->html('<p>Your account has been created.</p>');

$result = $mailer->send(); // Throws JX_MailerException on SMTP failure.
// ['success' => true, 'accepted' => true, 'recipient_count' => 2]

// For inspection without network delivery:
$mime = $mailer->buildMessage();
$envelopeRecipients = $mailer->getEnvelopeRecipients();
```

Available configuration keys:

| Key | Default | Meaning |
|---|---:|---|
| `host` | empty | SMTP hostname (required by send()). |
| `port` | 587 | SMTP port. |
| `security` | `starttls` | `none`, `starttls`, or implicit `tls`. |
| `username` | empty | SMTP username. |
| `password` | empty | SMTP password. |
| `timeout` | 20 | Connection timeout in seconds. |
| `verify_peer` | true | Verify TLS certificate chain. |
| `verify_peer_name` | true | Verify TLS hostname. |
| `max_message_size` | 10485760 | Maximum generated MIME size in bytes. |

## Security and behavior

- Addresses, display names, subjects, attachment names, and MIME types are validated against basic header injection.
- BCC addresses are retained in the SMTP envelope recipient list and are not emitted in message headers.
- Attachments are read from local readable files. The current builder loads each attachment into memory; message size is limited after MIME composition.
- Passwords are redacted by `getConfig()`.
- TLS verification defaults to enabled.
- SMTP AUTH is refused when `security` is `none`; use STARTTLS or implicit TLS for authenticated SMTP. TLS verification defaults to enabled. SMTP server acceptance is reported only after a successful DATA response. No automatic retry is attempted.

## Current limitations and next milestone

- Only AUTH PLAIN and AUTH LOGIN are supported, and only when advertised by the server.
- The SMTP server must support EHLO; there is no legacy HELO-only fallback.
- Runtime tests, mock-server tests, independent MIME parsing, and controlled delivery tests remain outstanding.
- Attachment size is currently checked after MIME composition, so large files may consume memory before the message-size check.
- SMTP server acceptance does not guarantee final mailbox delivery.
