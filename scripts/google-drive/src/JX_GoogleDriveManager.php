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

    public function isEnabled()
    {
        return $this->config->isEnabled();
    }

    /**
     * Fail closed until the integration is explicitly enabled in deployment config.
     */
    public function assertEnabled()
    {
        if (!$this->isEnabled()) {
            throw new JX_GoogleDriveException(
                'Google Drive integration is disabled. Set GOOGLE_DRIVE_ENABLED=true to enable it.',
                'google_drive_disabled'
            );
        }

        return true;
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
        $this->assertEnabled();
        $crypto = new JX_GoogleDriveCrypto($this->config->get('encryption_key'));
        $repository = new JX_GoogleDriveTokenRepository($db, $crypto);
        return new JX_GoogleDriveOAuth($this->config, $repository);
    }

    /**
     * Resolve the signed-in JamilX user from the standard session.
     * Never pass a user ID taken directly from a request parameter.
     */
    public function currentUserId()
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['uid'])) {
            throw new JX_GoogleDriveException(
                'An authenticated JamilX user session is required.',
                'authenticated_user_required'
            );
        }

        $userId = $_SESSION['uid'];
        if (!is_numeric($userId) || (int) $userId < 1) {
            throw new JX_GoogleDriveException(
                'The current JamilX session does not contain a valid user ID.',
                'invalid_authenticated_user'
            );
        }

        return (int) $userId;
    }

    /**
     * Framework convenience factory for the signed-in user's own Drive.
     * Uses JamilX's shared MySQLi connection and authenticated session.
     */
    public function userOAuthForCurrentUser()
    {
        $this->currentUserId();
        global $JX_db;

        if (!isset($JX_db) || !($JX_db instanceof mysqli)) {
            throw new JX_GoogleDriveException(
                'The JamilX MySQLi connection is not available.',
                'database_connection_unavailable'
            );
        }

        return $this->userOAuth($JX_db);
    }

    /**
     * Start User Drive OAuth for the signed-in JamilX user.
     */
    public function createUserAuthorizationUrl()
    {
        $userId = $this->currentUserId();
        return $this->userOAuthForCurrentUser()->createAuthorizationUrl($userId);
    }

    /**
     * Complete User Drive OAuth for the signed-in JamilX user.
     */
    public function completeUserAuthorization(array $query)
    {
        $userId = $this->currentUserId();
        return $this->userOAuthForCurrentUser()->completeAuthorization($userId, $query);
    }

    /**
     * Disconnect the signed-in JamilX user's own Google Drive account.
     */
    public function disconnectCurrentUserDrive()
    {
        $userId = $this->currentUserId();
        return $this->userOAuthForCurrentUser()->disconnect($userId);
    }

    public function userDriveApi(mysqli $db, $userId)
    {
        $this->assertEnabled();
        $provider = $this->userDrive($userId);
        $provider->assertCredentialsConfigured();
        $oauth = $this->userOAuth($db);
        return new JX_GoogleDriveApi($oauth->getAccessToken($userId));
    }

    /**
     * Framework convenience factory for the signed-in user's own Drive.
     * User identity comes from $_SESSION['uid'], never from caller input.
     */
    public function userDriveApiForCurrentUser()
    {
        $userId = $this->currentUserId();
        global $JX_db;

        if (!isset($JX_db) || !($JX_db instanceof mysqli)) {
            throw new JX_GoogleDriveException(
                'The JamilX MySQLi connection is not available.',
                'database_connection_unavailable'
            );
        }

        return $this->userDriveApi($JX_db, $userId);
    }

    public function platformAuthentication()
    {
        $this->assertEnabled();
        return new JX_GoogleDriveServiceAccount($this->config);
    }

    /**
     * Return an API client scoped to the JamilX service account's Drive.
     */
    public function platformDriveApi()
    {
        $this->assertEnabled();
        $provider = $this->platformDrive();
        $provider->assertCredentialsConfigured();
        $auth = $this->platformAuthentication();
        return new JX_GoogleDriveApi($auth->getAccessToken());
    }

    /**
     * Create or reuse the standard JamilX folder tree in the service account's Drive.
     * This is an explicit operation; it is never run during framework bootstrap.
     */
    public function initializePlatformStructure()
    {
        $this->assertEnabled();
        $provider = $this->platformDrive();
        $provider->assertCredentialsConfigured();
        $drive = $this->platformDriveApi();

        $root = $drive->ensureFolder($provider->getRootFolderName());
        $paths = array(
            'backups' => array('backups'),
            'backups.database' => array('backups', 'database'),
            'backups.applications' => array('backups', 'applications'),
            'storage' => array('storage'),
            'storage.documents' => array('storage', 'documents'),
            'storage.media' => array('storage', 'media'),
            'exports' => array('exports'),
            'imports' => array('imports'),
            'temporary' => array('temporary'),
            'system' => array('system')
        );

        $folders = array('root' => $root);
        foreach ($paths as $key => $segments) {
            $folders[$key] = $drive->ensureFolderPath($segments, $root['id']);
        }

        return $folders;
    }

    public function version()
    {
        return '0.5.0';
    }
}
