<?php

class JX_GoogleDriveCrypto
{
    private $key;

    public function __construct($secret)
    {
        $secret = (string) $secret;
        if ($secret === '') {
            throw new JX_GoogleDriveException('A token encryption key is required.', 'encryption_key_missing');
        }

        $this->key = hash('sha256', $secret, true);
    }

    public function encrypt($plainText)
    {
        if (!function_exists('openssl_encrypt')) {
            throw new JX_GoogleDriveException('OpenSSL is required for token encryption.', 'openssl_unavailable');
        }

        $iv = random_bytes(12);
        $tag = '';
        $cipherText = openssl_encrypt(
            (string) $plainText,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($cipherText === false) {
            throw new JX_GoogleDriveException('Unable to encrypt Google Drive credentials.', 'credential_encryption_failed');
        }

        return base64_encode($iv . $tag . $cipherText);
    }

    public function decrypt($encoded)
    {
        $raw = base64_decode((string) $encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            throw new JX_GoogleDriveException('Stored Google Drive credentials are invalid.', 'credential_payload_invalid');
        }

        $plainText = openssl_decrypt(
            substr($raw, 28),
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            substr($raw, 0, 12),
            substr($raw, 12, 16)
        );

        if ($plainText === false) {
            throw new JX_GoogleDriveException('Unable to decrypt Google Drive credentials.', 'credential_decryption_failed');
        }

        return $plainText;
    }
}
