<?php

/**
 * Small SMTP client using PHP streams. It never logs credentials or message data.
 */
final class JX_SMTPTransport
{
    private $socket = null;
    private array $capabilities = [];
    private int $timeout;

    public function __construct(private array $config)
    {
        $this->timeout = $config['timeout'];
    }

    public function send(JX_MailMessage $message, string $mime): void
    {
        $message->validateForSending();
        if (trim($this->config['host']) === '') {
            throw new JX_MailerException('An SMTP host must be configured.', 'MISSING_SMTP_HOST');
        }

        try {
            $this->connect();
            $this->expect([220], 'SMTP greeting');
            $this->ehlo();

            if ($this->config['security'] === 'starttls') {
                if (!isset($this->capabilities['STARTTLS'])) {
                    throw new JX_MailerException('The SMTP server does not advertise STARTTLS.', 'STARTTLS_UNAVAILABLE');
                }
                $this->command('STARTTLS', [220], 'STARTTLS');
                $this->enableTls();
                $this->ehlo();
            }

            if ($this->config['security'] === 'tls') {
                // Implicit TLS is negotiated by the stream before the SMTP greeting.
            }

            if ($this->config['username'] !== '' || $this->config['password'] !== '') {
                $this->authenticate();
            }

            $from = $message->getFrom()->getEmail();
            $this->command('MAIL FROM:<' . $from . '>', [250], 'MAIL FROM');
            foreach ($message->getEnvelopeRecipients() as $recipient) {
                $this->command('RCPT TO:<' . $recipient->getEmail() . '>', [250, 251, 252], 'RCPT TO');
            }

            $this->command('DATA', [354], 'DATA');
            $wire = preg_replace("/\r\n|\r|\n/", "\r\n", $mime);
            $wire = preg_replace('/(?m)^\./', '..', $wire);
            $wire = rtrim($wire, "\r\n") . "\r\n.\r\n";
            $this->writeAll($wire);
            $this->expect([250], 'message acceptance');
            // Delivery is already accepted. QUIT is best-effort and must not
            // turn an accepted message into a reported delivery failure.
            try { $this->command('QUIT', [221, 250], 'QUIT'); } catch (Throwable $ignored) {}
        } finally {
            $this->close();
        }
    }

    private function connect(): void
    {
        $host = $this->config['host'];
        $security = $this->config['security'];
        $target = ($security === 'tls' ? 'tls://' : 'tcp://') . $host . ':' . $this->config['port'];
        $context = stream_context_create(['ssl' => [
            'verify_peer' => $this->config['verify_peer'],
            'verify_peer_name' => $this->config['verify_peer_name'],
            'peer_name' => $host,
            'SNI_enabled' => true
        ]]);
        $errno = 0;
        $errstr = '';
        $this->socket = @stream_socket_client(
            $target,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($this->socket)) {
            throw new JX_MailerException('Unable to connect to SMTP server (' . $errno . ').', 'SMTP_CONNECTION_FAILED');
        }
        stream_set_timeout($this->socket, $this->timeout);
    }

    private function enableTls(): void
    {
        $result = @stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        if ($result !== true) {
            throw new JX_MailerException('SMTP TLS negotiation failed.', 'TLS_NEGOTIATION_FAILED');
        }
    }

    private function ehlo(): void
    {
        $hostname = gethostname() ?: 'localhost';
        $reply = $this->command('EHLO ' . preg_replace('/[^A-Za-z0-9.-]/', '', $hostname), [250], 'EHLO');
        $this->capabilities = [];
        foreach (array_slice($reply['lines'], 1) as $line) {
            $value = trim(substr($line, 4));
            if ($value === '') {
                continue;
            }
            $parts = preg_split('/\s+/', $value);
            $key = strtoupper(array_shift($parts));
            $this->capabilities[$key] = $parts;
        }
    }

    private function authenticate(): void
    {
        if ($this->config['security'] === 'none') {
            throw new JX_MailerException('SMTP authentication requires STARTTLS or implicit TLS.', 'SMTP_AUTH_REQUIRES_TLS');
        }

        $auth = $this->capabilities['AUTH'] ?? [];
        $auth = array_map('strtoupper', $auth);
        $username = $this->config['username'];
        $password = $this->config['password'];

        if (in_array('PLAIN', $auth, true)) {
            $payload = base64_encode("\0" . $username . "\0" . $password);
            $reply = $this->command('AUTH PLAIN ' . $payload, [235, 334], 'AUTH PLAIN');
            if ($reply['code'] === 334) {
                $this->writeAll($payload . "\r\n");
                $this->expect([235], 'AUTH PLAIN response');
            }
            return;
        }

        if (in_array('LOGIN', $auth, true)) {
            $reply = $this->command('AUTH LOGIN', [334], 'AUTH LOGIN');
            $this->writeAll(base64_encode($username) . "\r\n");
            $this->expect([334], 'AUTH LOGIN username');
            $this->writeAll(base64_encode($password) . "\r\n");
            $this->expect([235], 'AUTH LOGIN password');
            return;
        }

        throw new JX_MailerException('The SMTP server offers no supported AUTH PLAIN or AUTH LOGIN mechanism.', 'SMTP_AUTH_UNSUPPORTED');
    }

    private function command(string $command, array $expected, string $stage): array
    {
        if (preg_match('/[\r\n\x00]/', $command)) {
            throw new JX_MailerException('Invalid SMTP command data.', 'SMTP_INVALID_COMMAND');
        }
        $this->writeAll($command . "\r\n");
        return $this->expect($expected, $stage);
    }

    private function expect(array $expected, string $stage): array
    {
        $lines = [];
        $code = null;
        for ($i = 0; $i < 100; $i++) {
            $line = fgets($this->socket, 8192);
            if ($line === false) {
                $meta = stream_get_meta_data($this->socket);
                $reason = !empty($meta['timed_out']) ? 'timeout' : 'connection closed';
                throw new JX_MailerException('SMTP ' . $stage . ' failed: ' . $reason . '.', 'SMTP_' . strtoupper(str_replace(' ', '_', $stage)) . '_FAILED');
            }
            $line = rtrim($line, "\r\n");
            if (!preg_match('/^(\d{3})([ -])(.*)$/', $line, $match)) {
                throw new JX_MailerException('SMTP server returned a malformed response during ' . $stage . '.', 'SMTP_MALFORMED_RESPONSE');
            }
            $lineCode = (int) $match[1];
            if ($code === null) {
                $code = $lineCode;
            } elseif ($lineCode !== $code) {
                throw new JX_MailerException('SMTP server returned inconsistent multiline response codes.', 'SMTP_MALFORMED_RESPONSE');
            }
            $lines[] = $line;
            if ($match[2] === ' ') {
                if (!in_array($code, $expected, true)) {
                    throw new JX_MailerException('SMTP ' . $stage . ' rejected with code ' . $code . '.', 'SMTP_' . strtoupper(str_replace(' ', '_', $stage)) . '_REJECTED');
                }
                return ['code' => $code, 'lines' => $lines];
            }
        }
        throw new JX_MailerException('SMTP response exceeded the line limit.', 'SMTP_RESPONSE_TOO_LONG');
    }

    private function writeAll(string $data): void
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = @fwrite($this->socket, substr($data, $offset));
            if ($written === false || $written === 0) {
                throw new JX_MailerException('Unable to write to SMTP connection.', 'SMTP_WRITE_FAILED');
            }
            $offset += $written;
        }
    }

    private function close(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
        }
        $this->socket = null;
    }
}
