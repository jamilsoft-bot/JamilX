<?php

class JX_GoogleDriveManager
{
    private $config;

    public function __construct(JX_GoogleDriveConfig $config = null)
    {
        $this->config = $config === null ? new JX_GoogleDriveConfig() : $config;
    }

    public function config()
    {
        return $this->config;
    }

    public function userDrive($userId)
    {
        return new JX_UserDrive($this->config, $userId);
    }

    public function platformDrive()
    {
        return new JX_PlatformDrive($this->config);
    }

    public function userOAuth(mysqli $db)
    {
        $crypto = new JX_GoogleDriveCrypto($this->config->get('encryption_key'));
        $repository = new JX_GoogleDriveTokenRepository($db, $crypto);
        return new JX_GoogleDriveOAuth($this->config, $repository);
    }

    public function platformAuthentication()
    {
        return new JX_GoogleDriveServiceAccount($this->config);
    }

    /**
     * Return an API client scoped to the connected user's own Drive.
     */
    public function userDriveApi(mysqli $db, $userId)
    {
        $provider = $this->userDrive($userId);
        $provider->assertCredentialsConfigured();
        $oauth = $this->userOAuth($db);
        return new JX_GoogleDriveApi($oauth->getAccessToken($userId));
    }

    /**
     * Return an API client scoped to the JamilX service account's Drive.
     */
    public function platformDriveApi()
    {
        $provider = $this->platformDrive();
        $provider->assertCredentialsConfigured();
        $auth = $this->platformAuthentication();
        return new JX_GoogleDriveApi($auth->getAccessToken());
    }

    public function version()
    {
        return '0.3.0';
    }
}
