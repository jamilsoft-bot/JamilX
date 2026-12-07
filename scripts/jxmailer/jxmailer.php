<?php
/**
 * JXMailer - standalone SMTP email extension for JamilX.
 *
 * This entry point can also be included directly by plain PHP applications.
 */
require_once __DIR__ . '/src/JXMailerException.php';
require_once __DIR__ . '/src/JXMailAddress.php';
require_once __DIR__ . '/src/JXMailMessage.php';
require_once __DIR__ . '/src/JXMimeBuilder.php';
require_once __DIR__ . '/src/JXSmtpTransport.php';
require_once __DIR__ . '/src/JXMimeParser.php';
require_once __DIR__ . '/src/JXImapClient.php';
require_once __DIR__ . '/src/JXMailer.php';
