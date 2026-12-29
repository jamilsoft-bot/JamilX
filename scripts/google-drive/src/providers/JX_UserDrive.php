<?php

class JX_UserDrive extends JX_GoogleDriveProvider
{
    public function __construct(JX_GoogleDriveConfig $config, $userId)
    {
        if (!is_numeric($userId) || (int) $userId < 1) {
            throw new InvalidArgumentException('A valid JamilX user ID is required.');
        }

        parent::__construct($config, 'user', (int) $userId);
    }

    public function getAuthorizationMode()
    {
        return 'user_oauth';
    }

    public function getRequiredScope()
    {
        return 'https://www.googleapis.com/auth/drive';
    }

    public function assertCredentialsConfigured()
    {
        return $this->config->assertUserOAuthConfigured();
    }
}
