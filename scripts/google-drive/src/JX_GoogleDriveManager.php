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

    public function version()
    {
        return '0.1.0';
    }
}
