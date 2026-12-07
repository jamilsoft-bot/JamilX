# JXMailer

JXMailer is a standalone PHP email extension being developed for JamilX. It is designed to work through the JamilX script loader and through direct inclusion in ordinary PHP applications.

## Current implementation status

**Milestone 1 implemented: configuration, message composition, address validation, and MIME generation.**

SMTP network delivery, SMTP authentication, TLS negotiation, and the `send()` method are not implemented yet. Do not use this milestone to send production email.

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

$mime = $mailer->buildMessage(); // MIME content only; does not send.
$envelopeRecipients = $mailer->getEnvelopeRecipients();
```

Available configuration keys:

| Key | Default | Meaning |
|---|---:|---|
| `host` | empty | SMTP hostname (used by the upcoming transport). |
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
- The current milestone only composes MIME. It does not open network connections or transmit credentials.

## Next milestone

Implement and test the SMTP transport: connection and response parsing, EHLO, STARTTLS/implicit TLS, authentication, recipient handling, DATA transfer, and reliable cleanup.
