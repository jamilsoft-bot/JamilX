<?php

/**
 * Builds RFC-style MIME message data from a JX_MailMessage.
 */
final class JX_MimeBuilder
{
    public function build(JX_MailMessage $message): string
    {
        $message->validateForSending();
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $message->getFrom()->formatHeader(),
            'To: ' . $this->formatAddressList($message->getTo()),
            'Subject: ' . $this->encodeHeader($message->getSubject()),
            'MIME-Version: 1.0'
        ];

        if ($message->getCc()) {
            $headers[] = 'Cc: ' . $this->formatAddressList($message->getCc());
        }
        if ($message->getReplyTo()) {
            $headers[] = 'Reply-To: ' . $message->getReplyTo()->formatHeader();
        }

        $parts = [];
        if ($message->getText() !== null) {
            $parts[] = $this->textPart('text/plain', $message->getText());
        }
        if ($message->getHtml() !== null) {
            $parts[] = $this->textPart('text/html', $message->getHtml());
        }

        if ($message->getAttachments()) {
            $body = $this->buildMixedBody($parts, $message->getAttachments());
            $headers[] = 'Content-Type: multipart/mixed; boundary="' . $body['boundary'] . '"';
            $content = $body['content'];
        } elseif (count($parts) === 2) {
            $boundary = 'jx_alt_' . bin2hex(random_bytes(16));
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
            $content = $this->joinParts($parts, $boundary);
        } else {
            $headers[] = $parts[0]['headers'];
            $content = $parts[0]['body'];
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . $content . "\r\n";
    }

    private function textPart(string $type, string $body): array
    {
        return [
            'headers' => 'Content-Type: ' . $type . '; charset=UTF-8' . "\r\n" .
                'Content-Transfer-Encoding: base64',
            'body' => rtrim(chunk_split(base64_encode($body), 76, "\r\n"))
        ];
    }

    private function buildMixedBody(array $parts, array $attachments): array
    {
        $boundary = 'jx_mix_' . bin2hex(random_bytes(16));
        $content = '';

        if (count($parts) === 2) {
            $altBoundary = 'jx_alt_' . bin2hex(random_bytes(16));
            $content .= '--' . $boundary . "\r\n";
            $content .= 'Content-Type: multipart/alternative; boundary="' . $altBoundary . '"' . "\r\n\r\n";
            $content .= $this->joinParts($parts, $altBoundary) . "\r\n";
        } else {
            $content .= '--' . $boundary . "\r\n";
            $content .= $parts[0]['headers'] . "\r\n\r\n" . $parts[0]['body'] . "\r\n";
        }

        foreach ($attachments as $attachment) {
            $data = file_get_contents($attachment['path']);
            if ($data === false) {
                throw new JX_MailerException('Unable to read an attachment.', 'ATTACHMENT_READ_FAILED');
            }
            $mime = $attachment['mime_type'] ?? 'application/octet-stream';
            $name = $this->encodeParameter($attachment['name']);
            $content .= '--' . $boundary . "\r\n";
            $content .= 'Content-Type: ' . $mime . '; name="' . $name . '"' . "\r\n";
            $content .= 'Content-Transfer-Encoding: base64' . "\r\n";
            $content .= 'Content-Disposition: attachment; filename="' . $name . '"' . "\r\n\r\n";
            $content .= rtrim(chunk_split(base64_encode($data), 76, "\r\n")) . "\r\n";
        }

        $content .= '--' . $boundary . "--";
        return ['boundary' => $boundary, 'content' => $content];
    }

    private function joinParts(array $parts, string $boundary): string
    {
        $content = '';
        foreach ($parts as $part) {
            $content .= '--' . $boundary . "\r\n" . $part['headers'] . "\r\n\r\n" . $part['body'] . "\r\n";
        }
        return $content . '--' . $boundary . '--';
    }

    private function formatAddressList(array $addresses): string
    {
        return $addresses ? implode(', ', array_map(
            static fn(JX_MailAddress $address): string => $address->formatHeader(),
            $addresses
        )) : 'undisclosed-recipients:;';
    }

    private function encodeHeader(string $value): string
    {
        if (preg_match('/[^\\x20-\\x7E]/', $value)) {
            if (!function_exists('iconv_mime_encode')) {
                throw new JX_MailerException('iconv is required to encode non-ASCII headers.', 'ENCODING_UNAVAILABLE');
            }
            $encoded = iconv_mime_encode('Subject', $value, [
                'scheme' => 'B',
                'input-charset' => 'UTF-8',
                'output-charset' => 'UTF-8',
                'line-length' => 78
            ]);
            if ($encoded === false) {
                throw new JX_MailerException('Unable to encode subject.', 'ENCODING_FAILED');
            }
            return substr($encoded, strpos($encoded, ':') + 2);
        }
        return $value;
    }

    private function encodeParameter(string $value): string
    {
        return addcslashes($value, "\\\"");
    }
}
