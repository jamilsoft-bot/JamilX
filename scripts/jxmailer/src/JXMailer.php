<?php

/**
 * Public JXMailer facade. SMTP delivery is added in the transport milestone.
 */
final class JX_Mailer
{
    private array $config;
    private JX_MailMessage $message;

    private const DEFAULTS = [
        'host' => '',
        'port' => 587,
        'security' => 'starttls',
        'username' => '',
        'password' => '',
        'timeout' => 20,
        'verify_peer' => true,
        'verify_peer_name' => true,
        'max_message_size' => 10485760
    ];

    public function __construct(array $config = [])
    {
        $this->config = self::DEFAULTS;
        $this->message = new JX_MailMessage();
        $this->configure($config);
    }

    public function configure(array $config): self
    {
        $unknown = array_diff(array_keys($config), array_keys(self::DEFAULTS));
        if ($unknown) {
            throw new InvalidArgumentException('Unknown JXMailer configuration option: ' . reset($unknown));
        }

        $candidate = array_merge($this->config, $config);
        if (!is_int($candidate['port']) || $candidate['port'] < 1 || $candidate['port'] > 65535) {
            throw new InvalidArgumentException('SMTP port must be an integer between 1 and 65535.');
        }
        if (!in_array($candidate['security'], ['none', 'starttls', 'tls'], true)) {
            throw new InvalidArgumentException('SMTP security must be none, starttls, or tls.');
        }
        if (!is_int($candidate['timeout']) || $candidate['timeout'] < 1 || $candidate['timeout'] > 300) {
            throw new InvalidArgumentException('SMTP timeout must be an integer between 1 and 300 seconds.');
        }
        if (!is_bool($candidate['verify_peer']) || !is_bool($candidate['verify_peer_name'])) {
            throw new InvalidArgumentException('TLS verification options must be boolean.');
        }
        if (!is_int($candidate['max_message_size']) || $candidate['max_message_size'] < 1024) {
            throw new InvalidArgumentException('Maximum message size must be an integer of at least 1024 bytes.');
        }
        foreach (['host', 'username', 'password'] as $key) {
            if (!is_string($candidate[$key])) {
                throw new InvalidArgumentException($key . ' must be a string.');
            }
        }

        $this->config = $candidate;
        return $this;
    }

    public function setFrom(string $email, ?string $name = null): self
    {
        $this->message->setFrom($email, $name);
        return $this;
    }

    public function to(string $email, ?string $name = null): self
    {
        $this->message->addTo($email, $name);
        return $this;
    }

    public function cc(string $email, ?string $name = null): self
    {
        $this->message->addCc($email, $name);
        return $this;
    }

    public function bcc(string $email, ?string $name = null): self
    {
        $this->message->addBcc($email, $name);
        return $this;
    }

    public function replyTo(string $email, ?string $name = null): self
    {
        $this->message->setReplyTo($email, $name);
        return $this;
    }

    public function subject(string $subject): self
    {
        $this->message->setSubject($subject);
        return $this;
    }

    public function text(string $body): self
    {
        $this->message->setText($body);
        return $this;
    }

    public function html(string $body): self
    {
        $this->message->setHtml($body);
        return $this;
    }

    public function attach(string $path, ?string $name = null, ?string $mimeType = null): self
    {
        $this->message->addAttachment($path, $name, $mimeType);
        return $this;
    }

    /**
     * Sends the current message through the configured SMTP server.
     * The message remains composed after sending; call clear() before composing another.
     */
    public function send(): array
    {
        $mime = $this->buildMessage();
        (new JX_SMTPTransport($this->config))->send($this->message, $mime);
        return [
            'success' => true,
            'accepted' => true,
            'recipient_count' => count($this->getEnvelopeRecipients())
        ];
    }

    /**
     * Exposes the validated message as MIME for testing. BCC is excluded from headers.
     */
    public function buildMessage(): string
    {
        $mime = (new JX_MimeBuilder())->build($this->message);
        if (strlen($mime) > $this->config['max_message_size']) {
            throw new JX_MailerException('Composed message exceeds the configured size limit.', 'MESSAGE_TOO_LARGE');
        }
        return $mime;
    }

    public function getEnvelopeRecipients(): array
    {
        return array_map(
            static fn(JX_MailAddress $address): string => $address->getEmail(),
            $this->message->getEnvelopeRecipients()
        );
    }

    public function getConfig(): array
    {
        $config = $this->config;
        $config['password'] = $config['password'] === '' ? '' : '[redacted]';
        return $config;
    }

    public function clear(): self
    {
        $this->message = new JX_MailMessage();
        return $this;
    }
}
