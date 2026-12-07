# JXMailer

JXMailer is a standalone PHP email extension being developed for JamilX. It is designed to work through the JamilX script loader and through direct inclusion in ordinary PHP applications.

## Current implementation status

**Initial send and receive implementations are present: configuration, message composition, address validation, MIME generation, SMTP delivery, IMAP mailbox access, and MIME message parsing.**

SMTP delivery supports EHLO, STARTTLS, implicit TLS, AUTH PLAIN/LOGIN when advertised, envelope recipients, DATA transfer, and cleanup. Receiving supports IMAP over implicit TLS or STARTTLS, mailbox listing/selection, UID search/fetch, seen flags, deletion/expunge, and MIME text/HTML/attachment extraction. Runtime verification has not yet been performed; treat these implementations as unverified until tested against controlled mail servers.

## Requirements

- PHP 8.1+
- Native PHP functions
- `iconv` is needed for non-ASCII encoded subject lines and display names.
- OpenSSL is required for SMTP TLS/STARTTLS and IMAP TLS/STARTTLS connections.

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

## Receiving email (IMAP)

JXMailer includes a native-stream IMAP client. It does not require PHP's optional IMAP extension.

```php
$inbox = new JX_IMAPClient([
    'host' => 'imap.example.com',
    'port' => 993,
    'security' => 'tls', // tls, starttls, or none
    'username' => getenv('IMAP_USERNAME'),
    'password' => getenv('IMAP_PASSWORD'),
    'timeout' => 20,
]);

try {
    $inbox->login();
    $mailboxes = $inbox->listMailboxes();
    $state = $inbox->selectMailbox('INBOX');
    $unreadUids = $inbox->search('UNSEEN'); // UIDs by default

    if ($unreadUids) {
        $email = $inbox->fetchMessage($unreadUids[0]); // BODY.PEEK[]; does not mark read
        $headers = $email['headers'];
        $text = $email['parsed']['text'];
        $html = $email['parsed']['html'];
        $attachments = $email['parsed']['attachments'];
        // $inbox->setSeen($unreadUids[0]);
    }
} finally {
    $inbox->logout();
}
```

fetchMessage() returns the complete raw RFC 5322/MIME source, normalized decoded headers, decoded text and HTML bodies, and attachment records (filename, MIME type, binary content, and byte size). It also returns the message identifier, UID mode, mailbox, and source size.

Mailbox operations include listMailboxes(), selectMailbox(), search(), fetchMessage(), setSeen(), delete(), expunge(), closeMailbox(), and logout(). closeMailbox() uses IMAP UNSELECT to leave the mailbox without expunging; the server must support UNSELECT. delete() only marks a message deleted; expunge() permanently removes messages marked deleted in the selected mailbox.

Use TLS or STARTTLS for real accounts. The none mode should only be used on trusted test networks. Attachment bytes are returned in memory; callers should enforce storage and size policies when processing untrusted mail.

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
- IMAP retrieval returns complete raw messages plus decoded common MIME text/HTML and attachment parts; unusual MIME encodings and provider-specific IMAP extensions need compatibility testing.
- Runtime tests, mock-server tests, independent MIME parsing, and controlled delivery tests remain outstanding.
- Attachment size is currently checked after MIME composition, so large files may consume memory before the message-size check.
- SMTP server acceptance does not guarantee final mailbox delivery.
