<?php

/**
 * Lightweight RFC 5322/MIME reader for messages retrieved by JX_IMAPClient.
 * Attachment content is returned as bytes; callers decide where to store it.
 */
final class JX_MimeParser
{
    public function parse(string $raw): array
    {
        $message = $this->parseEntity($raw);
        return [
            'headers' => $message['headers'],
            'text' => $message['text'],
            'html' => $message['html'],
            'attachments' => $message['attachments']
        ];
    }

    private function parseEntity(string $raw): array
    {
        $parts = preg_split("/\r?\n\r?\n/", $raw, 2);
        $headerBlock = $parts[0] ?? '';
        $body = $parts[1] ?? '';
        $headers = $this->headers($headerBlock);
        $contentType = $headers['content-type'][0] ?? 'text/plain';
        $disposition = $headers['content-disposition'][0] ?? '';
        $transfer = strtolower(trim($headers['content-transfer-encoding'][0] ?? ''));
        [$type, $params] = $this->parseParameters($contentType);
        [$disp] = $this->parseParameters($disposition);
        $filename = $params['name'] ?? null;
        $filename = $this->parameterFilename($disposition) ?? $filename;
        $result = ['headers' => $headers, 'text' => null, 'html' => null, 'attachments' => []];

        if (str_starts_with($type, 'multipart/')) {
            $boundary = $params['boundary'] ?? '';
            if ($boundary === '') return $result;
            $chunks = preg_split('/(?:^|\r?\n)--' . preg_quote($boundary, '/') . '(?:--)?[ \t]*(?:\r?\n|$)/', $body);
            foreach ($chunks ?: [] as $chunk) {
                $chunk = trim($chunk, "\r\n");
                if ($chunk === '' || $chunk === '--') continue;
                $child = $this->parseEntity($chunk);
                if ($child['text'] !== null) $result['text'] = ($result['text'] ?? '') . $child['text'];
                if ($child['html'] !== null) $result['html'] = ($result['html'] ?? '') . $child['html'];
                $result['attachments'] = array_merge($result['attachments'], $child['attachments']);
            }
            return $result;
        }

        $decoded = $this->decodeBody($body, $transfer);
        if ($filename !== null || str_starts_with($disp, 'attachment')) {
            $result['attachments'][] = [
                'filename' => $filename ?? 'attachment',
                'mime_type' => $type,
                'content' => $decoded,
                'size' => strlen($decoded)
            ];
            return $result;
        }

        $charset = $params['charset'] ?? 'UTF-8';
        if (strcasecmp($charset, 'UTF-8') !== 0 && function_exists('iconv')) {
            $converted = @iconv($charset, 'UTF-8//IGNORE', $decoded);
            if ($converted !== false) $decoded = $converted;
        }
        if ($type === 'text/html') $result['html'] = $decoded;
        elseif (str_starts_with($type, 'text/')) $result['text'] = $decoded;
        return $result;
    }

    private function headers(string $block): array
    {
        $block = preg_replace("/\r?\n[ \t]+/", ' ', $block);
        $headers = [];
        foreach (preg_split("/\r?\n/", $block) as $line) {
            $pos = strpos($line, ':');
            if ($pos === false) continue;
            $name = strtolower(trim(substr($line, 0, $pos)));
            $value = trim(substr($line, $pos + 1));
            if (function_exists('iconv_mime_decode')) {
                $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
                if ($decoded !== false) $value = $decoded;
            }
            $headers[$name][] = $value;
        }
        return $headers;
    }

    private function parseParameters(string $value): array
    {
        $segments = preg_split('/;(?=(?:[^"]*"[^"]*")*[^"]*$)/', $value);
        $type = strtolower(trim(array_shift($segments) ?? 'application/octet-stream'));
        $params = [];
        foreach ($segments as $segment) {
            if (preg_match('/^\s*([A-Za-z0-9_*.-]+)\s*=\s*(?:"((?:\\\\.|[^"])*)"|(.*))\s*$/', $segment, $m)) {
                $key = strtolower($m[1]);
                $params[$key] = isset($m[2]) && $m[2] !== '' ? stripcslashes($m[2]) : trim($m[3] ?? '');
            }
        }
        return [$type, $params];
    }

    private function parameterFilename(string $disposition): ?string
    {
        if (preg_match("/filename\*=([^']*)''([^;]+)/i", $disposition, $m)) {
            $decoded = rawurldecode(trim($m[2], '"'));
            return $decoded !== '' ? basename(str_replace('\\', '/', $decoded)) : null;
        }
        if (preg_match('/filename\s*=\s*(?:"((?:\\\\.|[^"])*)"|([^;]+))/i', $disposition, $m)) {
            $name = stripcslashes($m[1] !== '' ? $m[1] : trim($m[2]));
            return $name !== '' ? basename(str_replace('\\', '/', $name)) : null;
        }
        return null;
    }

    private function decodeBody(string $body, string $encoding): string
    {
        if ($encoding === 'base64') {
            $decoded = base64_decode(preg_replace('/\s+/', '', $body), true);
            return $decoded === false ? '' : $decoded;
        }
        if ($encoding === 'quoted-printable') return quoted_printable_decode($body);
        return $body;
    }
}
