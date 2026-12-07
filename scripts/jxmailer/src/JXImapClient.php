<?php

/**
 * Native-stream IMAP client for retrieving messages from an IMAP mailbox.
 * Message source is returned unchanged so callers can preserve full MIME data.
 */
final class JX_IMAPClient
{
    private $socket = null;
    private int $tag = 0;
    private bool $authenticated = false;
    private string $lastMailbox = 'INBOX';

    public function __construct(private array $config)
    {
        foreach (['host', 'username', 'password'] as $key) {
            if (!isset($config[$key]) || !is_string($config[$key]) || trim($config[$key]) === '') {
                throw new InvalidArgumentException('IMAP ' . $key . ' must be a non-empty string.');
            }
        }
        $this->config += [
            'port' => 993,
            'security' => 'tls',
            'timeout' => 20,
            'verify_peer' => true,
            'verify_peer_name' => true
        ];
        if (!is_int($this->config['port']) || $this->config['port'] < 1 || $this->config['port'] > 65535) {
            throw new InvalidArgumentException('IMAP port is invalid.');
        }
        if (!in_array($this->config['security'], ['tls', 'starttls', 'none'], true)) {
            throw new InvalidArgumentException('IMAP security must be tls, starttls, or none.');
        }
        if (!is_int($this->config['timeout']) || $this->config['timeout'] < 1 || $this->config['timeout'] > 300) {
            throw new InvalidArgumentException('IMAP timeout is invalid.');
        }
    }

    public function connect(): self
    {
        if (is_resource($this->socket)) {
            return $this;
        }
        $host = $this->config['host'];
        $target = ($this->config['security'] === 'tls' ? 'tls://' : 'tcp://') . $host . ':' . $this->config['port'];
        $context = stream_context_create(['ssl' => [
            'verify_peer' => $this->config['verify_peer'],
            'verify_peer_name' => $this->config['verify_peer_name'],
            'peer_name' => $host,
            'SNI_enabled' => true
        ]]);
        $errno = 0;
        $errstr = '';
        $this->socket = @stream_socket_client($target, $errno, $errstr, $this->config['timeout'], STREAM_CLIENT_CONNECT, $context);
        if (!is_resource($this->socket)) {
            throw new JX_MailerException('Unable to connect to IMAP server (' . $errno . ').', 'IMAP_CONNECTION_FAILED');
        }
        stream_set_timeout($this->socket, $this->config['timeout']);
        $greeting = fgets($this->socket, 8192);
        if ($greeting === false || !preg_match('/^\* OK\b/i', $greeting)) {
            $this->close();
            throw new JX_MailerException('IMAP server returned an invalid greeting.', 'IMAP_GREETING_FAILED');
        }
        if ($this->config['security'] === 'starttls') {
            $this->command('STARTTLS', ['OK']);
            $tls = @stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($tls !== true) {
                $this->close();
                throw new JX_MailerException('IMAP TLS negotiation failed.', 'IMAP_TLS_FAILED');
            }
        }
        return $this;
    }

    public function login(): self
    {
        if ($this->config['security'] === 'none') {
            throw new JX_MailerException('IMAP password authentication requires TLS or STARTTLS.', 'IMAP_AUTH_REQUIRES_TLS');
        }
        $this->connect();
        $user = $this->quote($this->config['username']);
        $pass = $this->quote($this->config['password']);
        $this->command('LOGIN ' . $user . ' ' . $pass, ['OK']);
        $this->authenticated = true;
        return $this;
    }

    public function listMailboxes(string $reference = '', string $pattern = '*'): array
    {
        $this->requireLogin();
        $response = $this->command('LIST ' . $this->quote($reference) . ' ' . $this->quote($pattern), ['OK']);
        $mailboxes = [];
        foreach ($response['lines'] as $line) {
            if (preg_match('/^\* LIST \((.*?)\) "(.*?)" (.+)$/i', $line, $m)) {
                $mailboxes[] = [
                    'flags' => preg_split('/\s+/', trim($m[1])) ?: [],
                    'delimiter' => stripcslashes($m[2]),
                    'name' => $this->decodeMailbox(trim($m[3]))
                ];
            }
        }
        return $mailboxes;
    }

    public function selectMailbox(string $mailbox = 'INBOX'): array
    {
        $this->requireLogin();
        $response = $this->command('SELECT ' . $this->quote($mailbox), ['OK']);
        $this->lastMailbox = $mailbox;
        $result = ['mailbox' => $mailbox, 'exists' => 0, 'recent' => 0, 'uid_validity' => null, 'uid_next' => null, 'flags' => []];
        foreach ($response['lines'] as $line) {
            if (preg_match('/^\* (\d+) EXISTS$/i', $line, $m)) $result['exists'] = (int) $m[1];
            if (preg_match('/^\* (\d+) RECENT$/i', $line, $m)) $result['recent'] = (int) $m[1];
            if (preg_match('/^\* OK \[UIDVALIDITY (\d+)\]/i', $line, $m)) $result['uid_validity'] = (int) $m[1];
            if (preg_match('/^\* OK \[UIDNEXT (\d+)\]/i', $line, $m)) $result['uid_next'] = (int) $m[1];
            if (preg_match('/^\* FLAGS \((.*?)\)/i', $line, $m)) $result['flags'] = preg_split('/\s+/', trim($m[1])) ?: [];
        }
        return $result;
    }

    public function search(string $criteria = 'ALL', bool $useUid = true): array
    {
        $this->requireLogin();
        if (!preg_match('/^[A-Za-z0-9 ():"\\.\\/<>@_-]+$/', $criteria)) {
            throw new InvalidArgumentException('Unsupported characters in IMAP search criteria.');
        }
        $response = $this->command(($useUid ? 'UID SEARCH ' : 'SEARCH ') . $criteria, ['OK']);
        foreach ($response['lines'] as $line) {
            if (preg_match('/^\* SEARCH(?: (.*))?$/i', $line, $m)) {
                return isset($m[1]) && trim($m[1]) !== '' ? array_map('intval', preg_split('/\s+/', trim($m[1]))) : [];
            }
        }
        return [];
    }

    public function fetchMessage(int $id, bool $useUid = true, bool $markSeen = false): array
    {
        $this->requireLogin();
        if ($id < 1) throw new InvalidArgumentException('Message identifier must be positive.');
        $item = $markSeen ? 'RFC822' : 'BODY.PEEK[]';
        $response = $this->command(($useUid ? 'UID FETCH ' : 'FETCH ') . $id . ' (' . $item . ')', ['OK']);
        $raw = '';
        foreach ($response['literals'] as $literal) $raw .= $literal;
        if ($raw === '') {
            throw new JX_MailerException('IMAP server returned no message content.', 'IMAP_EMPTY_MESSAGE');
        }
        return [
            'id' => $id,
            'uid' => $useUid,
            'mailbox' => $this->lastMailbox,
            'raw' => $raw,
            'headers' => $this->parseHeaders($raw),
            'parsed' => (new JX_MimeParser())->parse($raw),
            'size' => strlen($raw)
        ];
    }

    public function setSeen(int $id, bool $seen = true, bool $useUid = true): void
    {
        $this->requireLogin();
        $this->command(($useUid ? 'UID STORE ' : 'STORE ') . $id . ' ' . ($seen ? '+FLAGS' : '-FLAGS') . ' (\\Seen)', ['OK']);
    }

    public function delete(int $id, bool $useUid = true): void
    {
        $this->requireLogin();
        $this->command(($useUid ? 'UID STORE ' : 'STORE ') . $id . ' +FLAGS (\\Deleted)', ['OK']);
    }

    public function expunge(): void
    {
        $this->requireLogin();
        $this->command('EXPUNGE', ['OK']);
    }

    public function closeMailbox(): void
    {
        if ($this->authenticated && is_resource($this->socket)) $this->command('UNSELECT', ['OK']);
    }

    public function logout(): void
    {
        if (is_resource($this->socket)) {
            try { $this->command('LOGOUT', ['OK']); } catch (Throwable $ignored) {}
        }
        $this->close();
    }

    public function __destruct()
    {
        $this->close();
    }

    private function command(string $command, array $expected): array
    {
        if (!is_resource($this->socket)) throw new JX_MailerException('IMAP connection is not open.', 'IMAP_NOT_CONNECTED');
        if (preg_match('/[\r\n\x00]/', $command)) throw new InvalidArgumentException('Invalid IMAP command.');
        $tag = 'JX' . str_pad((string) ++$this->tag, 6, '0', STR_PAD_LEFT);
        $this->writeAll($tag . ' ' . $command . "\r\n");
        $lines = [];
        $literals = [];
        for ($i = 0; $i < 10000; $i++) {
            $line = fgets($this->socket, 65536);
            if ($line === false) throw new JX_MailerException('IMAP connection ended while reading a response.', 'IMAP_READ_FAILED');
            $line = rtrim($line, "\r\n");
            if (preg_match('/\{(\d+)\+?\}$/', $line, $m)) {
                $length = (int) $m[1];
                if ($length > 52428800) throw new JX_MailerException('IMAP literal exceeds the 50 MB safety limit.', 'IMAP_LITERAL_TOO_LARGE');
                $literal = $this->readExact($length);
                $literals[] = $literal;
                $line .= $literal;
                $tail = fgets($this->socket, 65536);
                if ($tail === false) throw new JX_MailerException('IMAP literal response was truncated.', 'IMAP_READ_FAILED');
                $line .= rtrim($tail, "\r\n");
            }
            $lines[] = $line;
            if (preg_match('/^' . preg_quote($tag, '/') . ' (OK|NO|BAD)\b(.*)$/i', $line, $m)) {
                $status = strtoupper($m[1]);
                if (!in_array($status, $expected, true)) {
                    throw new JX_MailerException('IMAP command failed with status ' . $status . '.', 'IMAP_COMMAND_REJECTED');
                }
                return ['status' => $status, 'lines' => $lines, 'literals' => $literals];
            }
        }
        throw new JX_MailerException('IMAP response exceeded the line limit.', 'IMAP_RESPONSE_TOO_LONG');
    }

    private function readExact(int $length): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = fread($this->socket, min(8192, $length - strlen($data)));
            if ($chunk === false || $chunk === '') throw new JX_MailerException('IMAP literal was truncated.', 'IMAP_READ_FAILED');
            $data .= $chunk;
        }
        return $data;
    }

    private function writeAll(string $data): void
    {
        $offset = 0;
        while ($offset < strlen($data)) {
            $written = fwrite($this->socket, substr($data, $offset));
            if ($written === false || $written === 0) throw new JX_MailerException('Unable to write to IMAP connection.', 'IMAP_WRITE_FAILED');
            $offset += $written;
        }
    }

    private function parseHeaders(string $raw): array
    {
        $split = preg_split("/\r?\n\r?\n/", $raw, 2);
        $headerBlock = $split[0] ?? '';
        $headerBlock = preg_replace("/\r?\n[ \t]+/", ' ', $headerBlock);
        $headers = [];
        foreach (preg_split("/\r?\n/", $headerBlock) as $line) {
            $pos = strpos($line, ':');
            if ($pos === false) continue;
            $name = strtolower(trim(substr($line, 0, $pos)));
            $value = trim(substr($line, $pos + 1));
            $headers[$name][] = $this->decodeHeader($value);
        }
        return $headers;
    }

    private function decodeHeader(string $value): string
    {
        if (function_exists('iconv_mime_decode')) {
            $decoded = iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if ($decoded !== false) return $decoded;
        }
        return $value;
    }

    private function quote(string $value): string
    {
        if (preg_match('/[\r\n\x00]/', $value)) throw new InvalidArgumentException('IMAP credentials contain invalid control characters.');
        return '"' . addcslashes($value, "\\\"") . '"';
    }

    private function decodeMailbox(string $value): string
    {
        $value = trim($value, '"');
        return preg_replace_callback('/&([A-Za-z0-9+,]+)-/', static function ($m) {
            $encoded = strtr($m[1], ',', '/');
            $decoded = base64_decode($encoded . str_repeat('=', (4 - strlen($encoded) % 4) % 4), true);
            if ($decoded === false) return $m[0];
            $utf = iconv('UTF-7', 'UTF-8//IGNORE', $decoded);
            return $utf === false ? $m[0] : $utf;
        }, $value);
    }

    private function requireLogin(): void
    {
        if (!$this->authenticated) throw new JX_MailerException('Call login() before accessing the mailbox.', 'IMAP_NOT_AUTHENTICATED');
    }

    private function close(): void
    {
        if (is_resource($this->socket)) fclose($this->socket);
        $this->socket = null;
        $this->authenticated = false;
    }
}
