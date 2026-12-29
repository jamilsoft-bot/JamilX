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

    public function assertOAuthConfigured()
    {
        foreach (array('client_id', 'client_secret', 'redirect_uri') as $key) {
            if ((string) $this->get($key, '') === '') {
                throw new JX_GoogleDriveException(
                    'Google Drive OAuth configuration is incomplete: ' . $key,
                    'oauth_configuration_missing'
                );
            }
        }

        return true;
    }
}
