<?php

/**
 * Base exception for JXMailer failures.
 */
class JX_MailerException extends RuntimeException
{
    private string $errorCode;

    public function __construct(string $message, string $errorCode = 'MAILER_ERROR', ?Throwable $previous = null)
    {
        $this->errorCode = $errorCode;
        parent::__construct($message, 0, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
