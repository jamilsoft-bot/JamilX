<?php

abstract class JX_GoogleDriveProvider
{
    protected $config;
    protected $ownerType;
    protected $ownerId;

    public function __construct(JX_GoogleDriveConfig $config, $ownerType, $ownerId = null)
    {
        $this->config = $config;
        $this->ownerType = (string) $ownerType;
        $this->ownerId = $ownerId;
    }

    public function getOwnerType()
    {
        return $this->ownerType;
    }

    public function getOwnerId()
    {
        return $this->ownerId;
    }

    public function getConfig()
    {
        return $this->config;
    }

    protected function assertEnabled()
    {
        if (!$this->config->isEnabled()) {
            throw new JX_GoogleDriveException('Google Drive integration is disabled.', 'integration_disabled');
        }
    }
}
