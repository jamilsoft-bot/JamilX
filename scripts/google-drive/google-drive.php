<?php
/**
 * JamilX Google Drive sub-framework entry point.
 * Loading this file does not initiate authentication, network requests, or DB access.
 */

if (!defined('JX_GOOGLE_DRIVE_PATH')) {
    define('JX_GOOGLE_DRIVE_PATH', __DIR__);
}

require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveException.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveConfig.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveCrypto.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveHttpClient.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveTokenRepository.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveOAuth.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveServiceAccount.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/providers/JX_GoogleDriveProvider.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/providers/JX_UserDrive.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/providers/JX_PlatformDrive.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveApi.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveManager.php';

if (!isset($JamilXGoogleDrive)) {
    $JamilXGoogleDrive = new JX_GoogleDriveManager();
}
