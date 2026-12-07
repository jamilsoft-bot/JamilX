<?php

/**
 * Validated email address and optional display name.
 */
final class JX_MailAddress
{
    private string $email;
    private ?string $name;

    public function __construct(string $email, ?string $name = null)
    {
        $email = trim($email);
        if ($email === '' || preg_match('/[\\r\\n\\x00]/', $email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('A valid email address is required.');
        }

        if ($name !== null && preg_match('/[\\r\\n\\x00]/', $name)) {
            throw new InvalidArgumentException('Display names cannot contain line breaks or null bytes.');
        }

        $this->email = $email;
        $this->name = $name !== null && trim($name) !== '' ? trim($name) : null;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function formatHeader(): string
    {
        if ($this->name === null) {
            return $this->email;
        }

        $name = $this->name;
        if (preg_match('/[^\\x20-\\x7E]/', $name)) {
            if (!function_exists('iconv_mime_encode')) {
                throw new JX_MailerException('iconv is required to encode non-ASCII display names.', 'ENCODING_UNAVAILABLE');
            }
            $encoded = iconv_mime_encode('X-Display-Name', $name, [
                'scheme' => 'B',
                'input-charset' => 'UTF-8',
                'output-charset' => 'UTF-8',
                'line-length' => 自78
            ]);
            if ($encoded === false) {
                throw new JX_MailerException('Unable to encode display name.', 'ENCODING_FAILED');
            }
            $name = substr($encoded, strpos($encoded, ':') + 2);
        } else {
            $name = '"' . addcslashes($name, "\\\"") . '"';
        }

        return $name . ' <' . $this->email . '>';
    }
}
