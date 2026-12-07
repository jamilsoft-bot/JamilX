<?php

/**
 * Mutable message composition model. Transport details are intentionally excluded.
 */
final class JX_MailMessage
{
    private ?JX_MailAddress $from = null;
    private ?JX_MailAddress $replyTo = null;
    private array $to = [];
    private array $cc = [];
    private array $bcc = [];
    private string $subject = '';
    private ?string $textBody = null;
    private ?string $htmlBody = null;
    private array $attachments = [];

    public function setFrom(string $email, ?string $name = null): self
    {
        $this->from = new JX_MailAddress($email, $name);
        return $this;
    }

    public function addTo(string $email, ?string $name = null): self
    {
        $this->to[] = new JX_MailAddress($email, $name);
        return $this;
    }

    public function addCc(string $email, ?string $name = null): self
    {
        $this->cc[] = new JX_MailAddress($email, $name);
        return $this;
    }

    public function addBcc(string $email, ?string $name = null): self
    {
        $this->bcc[] = new JX_MailAddress($email, $name);
        return $this;
    }

    public function setReplyTo(string $email, ?string $name = null): self
    {
        $this->replyTo = new JX_MailAddress($email, $name);
        return $this;
    }

    public function setSubject(string $subject): self
    {
        if (preg_match('/[\\r\\n\\x00]/', $subject)) {
            throw new InvalidArgumentException('Subject cannot contain line breaks or null bytes.');
        }
        $this->subject = $subject;
        return $this;
    }

    public function setText(string $body): self
    {
        $this->textBody = $body;
        return $this;
    }

    public function setHtml(string $body): self
    {
        $this->htmlBody = $body;
        return $this;
    }

    public function addAttachment(string $path, ?string $name = null, ?string $mimeType = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('Attachment must be an existing readable file.');
        }

        $fileName = $name ?? basename($path);
        if ($fileName === '' || preg_match('/[\\r\\n\\x00]/', $fileName)) {
            throw new InvalidArgumentException('Attachment filename is invalid.');
        }

        if ($mimeType !== null && !preg_match('~^[a-zA-Z0-9!#$&^_.+-]+/[a-zA-Z0-9!#$&^_.+-]+$~', $mimeType)) {
            throw new InvalidArgumentException('Attachment MIME type is invalid.');
        }

        $this->attachments[] = [
            'path' => $path,
            'name' => basename(str_replace('\\', '/', $fileName)),
            'mime_type' => $mimeType
        ];
        return $this;
    }

    public function getFrom(): ?JX_MailAddress { return $this->from; }
    public function getReplyTo(): ?JX_MailAddress { return $this->replyTo; }
    public function getTo(): array { return $this->to; }
    public function getCc(): array { return $this->cc; }
    public function getBcc(): array { return $this->bcc; }
    public function getSubject(): string { return $this->subject; }
    public function getText(): ?string { return $this->textBody; }
    public function getHtml(): ?string { return $this->htmlBody; }
    public function getAttachments(): array { return $this->attachments; }

    public function getEnvelopeRecipients(): array
    {
        return array_merge($this->to, $this->cc, $this->bcc);
    }

    public function validateForSending(): void
    {
        if ($this->from === null) {
            throw new JX_MailerException('A sender address must be configured.', 'MISSING_SENDER');
        }
        if (count($this->getEnvelopeRecipients()) === 0) {
            throw new JX_MailerException('At least one recipient is required.', 'MISSING_RECIPIENT');
        }
        if ($this->textBody === null && $this->htmlBody === null) {
            throw new JX_MailerException('A plain-text or HTML body is required.', 'MISSING_BODY');
        }
    }
}
