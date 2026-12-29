<?php

class JX_GoogleDriveConfig
{
    private $values = array();

    public function __construct(array $values = array())
    {
        $defaults = require JX_GOOGLE_DRIVE_PATH . '/config/defaults.php';
        $this->values = array_merge($defaults, $this->readEnvironment(), $values);
    }

    private function readEnvironment()
    {
        $keys = array(
            'enabled' => 'GOOGLE_DRIVE_ENABLED',
            'client_id' => 'GOOGLE_DRIVE_CLIENT_ID',
            'client_secret' => 'GOOGLE_DRIVE_CLIENT_SECRET',
            'redirect_uri' => 'GOOGLE_DRIVE_REDIRECT_URI',
            'encryption_key' => 'GOOGLE_DRIVE_ENCRYPTION_KEY',
            'service_account_json' => 'GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON',
            'platform_folder' => 'GOOGLE_DRIVE_PLATFORM_FOLDER'
        );

        $envFile = dirname(JX_GOOGLE_DRIVE_PATH, 2) . DIRECTORY_SEPARATOR . '.env';
        $fileValues = is_file($envFile) ? parse_ini_file($envFile, false, INI_SCANNER_RAW) : array();
        if (!is_array($fileValues)) {
            $fileValues = array();
        }

        $values = array();
        foreach ($keys as $name => $environmentKey) {
            $value = getenv($environmentKey);
            if ($value === false || $value === '') {
                $value = isset($fileValues[$environmentKey]) ? $fileValues[$environmentKey] : null;
            }

            if ($value !== null && $value !== '') {
                $values[$name] = $name === 'enabled'
                    ? filter_var($value, FILTER_VALIDATE_BOOLEAN)
                    : $value;
            }
        }

        return $values;
    }

    public function get($name, $default = null)
    {
        return array_key_exists($name, $this->values) ? $this->values[$name] : $default;
    }

    public function all()
    {
        return $this->values;
    }

    public function isEnabled()
    {
        return (bool) $this->get('enabled', false);
    }

    public function assertUserOAuthConfigured()
    {
        foreach (array('client_id', 'client_secret', 'redirect_uri', 'encryption_key') as $key) {
            if ((string) $this->get($key, '') === '') {
                throw new JX_GoogleDriveException(
                    'Google Drive user OAuth configuration is incomplete: ' . $key,
                    'user_oauth_configuration_missing'
                );
            }
        }

        if (!function_exists('openssl_encrypt') || !function_exists('openssl_decrypt')) {
            throw new JX_GoogleDriveException('The PHP OpenSSL extension is required.', 'openssl_unavailable');
        }

        if (!function_exists('curl_init')) {
            throw new JX_GoogleDriveException('The PHP cURL extension is required.', 'curl_unavailable');
        }

        if (strlen((string) $this->get('encryption_key')) < 32) {
            throw new JX_GoogleDriveException(
                'GOOGLE_DRIVE_ENCRYPTION_KEY must contain at least 32 characters.',
                'encryption_key_too_short'
            );
        }

        return true;
    }

    public function assertPlatformServiceAccountConfigured()
    {
        $credentialFile = (string) $this->get('service_account_json', '');
        if ($credentialFile === '' || !is_file($credentialFile) || !is_readable($credentialFile)) {
            throw new JX_GoogleDriveException(
                'Google Drive platform service-account JSON file is missing or unreadable.',
                'platform_service_account_configuration_missing'
            );
        }

        if (!function_exists('openssl_sign') || !function_exists('curl_init')) {
            throw new JX_GoogleDriveException(
                'The PHP OpenSSL and cURL extensions are required for service-account authentication.',
                'platform_auth_extensions_missing'
            );
        }

        $credentials = json_decode(file_get_contents($credentialFile), true);
        if (!is_array($credentials)
            || empty($credentials['client_email'])
            || empty($credentials['private_key'])
            || empty($credentials['token_uri'])) {
            throw new JX_GoogleDriveException(
                'Google Drive platform service-account JSON is invalid.',
                'platform_service_account_credentials_invalid'
            );
        }

        if (isset($credentials['token_uri']) && $credentials['token_uri'] !== 'https://oauth2.googleapis.com/token') {
            throw new JX_GoogleDriveException(
                'The service-account token_uri must be the official Google OAuth token endpoint.',
                'platform_service_account_token_uri_invalid'
            );
        }

        return true;
    }
}
