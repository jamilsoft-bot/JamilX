<?php

class JX_PlatformDrive extends JX_GoogleDriveProvider
{
    public function __construct(JX_GoogleDriveConfig $config)
    {
        parent::__construct($config, 'platform', 'jamilx');
    }

    public function getAuthorizationMode()
    {
        return 'service_account';
    }

    public function getRequiredScope()
    {
        return 'https://www.googleapis.com/auth/drive';
    }

    public function getRootFolderName()
    {
        return (string) $this->config->get('platform_folder', 'JamilX');
    }

    public function assertCredentialsConfigured()
    {
        return $this->config->assertPlatformServiceAccountConfigured();
    }
}
