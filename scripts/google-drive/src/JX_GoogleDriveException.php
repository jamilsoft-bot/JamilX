<?php

class JX_GoogleDriveException extends RuntimeException
{
    private $errorCode;

    public function __construct($message, $errorCode = 'google_drive_error', $previous = null)
    {
        $this->errorCode = (string) $errorCode;
        parent::__construct($message, 0, $previous);
    }

    public function getErrorCode()
    {
        return $this->errorCode;
    }
}
