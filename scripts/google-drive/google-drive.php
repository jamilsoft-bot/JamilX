<?php
/**
 * JamilX Google Drive sub-framework entry point.
 *
 * Loaded automatically by the root bootstrap script extension loader.
 * No network requests, OAuth redirects, or database access occur here.
 */

if (!defined('JX_GOOGLE_DRIVE_PATH')) {
    define('JX_GOOGLE_DRIVE_PATH', __DIR__);
}

require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveException.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveConfig.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/providers/JX_GoogleDriveProvider.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/providers/JX_UserDrive.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/providers/JX_PlatformDrive.php';
require_once JX_GOOGLE_DRIVE_PATH . '/src/JX_GoogleDriveManager.php';

if (!isset($JamilXGoogleDrive)) {
    $JamilXGoogleDrive = new JX_GoogleDriveManager();
}
