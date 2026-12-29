<?php

class JX_GoogleDriveOAuth
{
    private $config;
    private $http;
    private $tokens;

    public function __construct(
        JX_GoogleDriveConfig $config,
        JX_GoogleDriveTokenRepository $tokens,
        JX_GoogleDriveHttpClient $http = null
    ) {
        $this->config = $config;
        $this->tokens = $tokens;
        $this->http = $http === null ? new JX_GoogleDriveHttpClient() : $http;
    }

    public function createAuthorizationUrl($userId)
    {
        $this->assertEnabled();
        $this->config->assertUserOAuthConfigured();
        $this->assertSession();

        $userId = $this->normalizeUserId($userId);

        $state = bin2hex(random_bytes(32));
        $_SESSION['jx_google_drive_oauth_state'][$userId] = array(
            'value' => $state,
            'created_at' => time()
        );

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(array(
            'client_id' => $this->config->get('client_id'),
            'redirect_uri' => $this->config->get('redirect_uri'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/drive https://www.googleapis.com/auth/userinfo.email',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state
        ), '', '&', PHP_QUERY_RFC3986);
    }

    public function completeAuthorization($userId, array $query)
    {
        $this->assertEnabled();
        $this->config->assertUserOAuthConfigured();
        $this->assertSession();

        $userId = $this->normalizeUserId($userId);
        $stored = isset($_SESSION['jx_google_drive_oauth_state'][$userId])
            ? $_SESSION['jx_google_drive_oauth_state'][$userId]
            : null;
        unset($_SESSION['jx_google_drive_oauth_state'][$userId]);

        if (!is_array($stored)
            || empty($stored['value'])
            || empty($stored['created_at'])
            || time() - (int) $stored['created_at'] > 600
            || empty($query['state'])
            || !hash_equals($stored['value'], (string) $query['state'])) {
            throw new JX_GoogleDriveException('Google Drive authorization state is invalid or expired.', 'oauth_state_invalid');
        }

        if (!empty($query['error'])) {
            throw new JX_GoogleDriveException('Google authorization was not granted.', 'oauth_access_denied');
        }

        if (empty($query['code'])) {
            throw new JX_GoogleDriveException('Google did not return an authorization code.', 'oauth_code_missing');
        }

        $token = $this->http->postForm('https://oauth2.googleapis.com/token', array(
            'code' => (string) $query['code'],
            'client_id' => $this->config->get('client_id'),
            'client_secret' => $this->config->get('client_secret'),
            'redirect_uri' => $this->config->get('redirect_uri'),
            'grant_type' => 'authorization_code'
        ));

        if (empty($token['access_token'])) {
            throw new JX_GoogleDriveException('Google did not return an access token.', 'oauth_token_missing');
        }

        $identity = $this->http->getJson(
            'https://www.googleapis.com/oauth2/v2/userinfo',
            $token['access_token']
        );
        $email = isset($identity['email']) ? (string) $identity['email'] : null;
        $this->tokens->saveUserToken($userId, $token, $email);

        return array(
            'connected' => true,
            'email' => $email,
            'scope' => isset($token['scope']) ? $token['scope'] : 'https://www.googleapis.com/auth/drive'
        );
    }

    public function getAccessToken($userId)
    {
        $this->assertEnabled();
        $userId = $this->normalizeUserId($userId);
        $token = $this->tokens->getUserToken($userId);
        if (!is_array($token)) {
            throw new JX_GoogleDriveException('This user has not connected Google Drive.', 'user_drive_not_connected');
        }

        if (!empty($token['access_token']) && !empty($token['expires_at']) && $token['expires_at'] > time() + 60) {
            return $token['access_token'];
        }

        if (empty($token['refresh_token'])) {
            throw new JX_GoogleDriveException('The Google Drive connection has expired. Reconnect the account.', 'oauth_refresh_token_missing');
        }

        $this->config->assertUserOAuthConfigured();
        $refreshed = $this->http->postForm('https://oauth2.googleapis.com/token', array(
            'client_id' => $this->config->get('client_id'),
            'client_secret' => $this->config->get('client_secret'),
            'refresh_token' => $token['refresh_token'],
            'grant_type' => 'refresh_token'
        ));

        if (empty($refreshed['access_token'])) {
            throw new JX_GoogleDriveException('Google did not refresh the access token.', 'oauth_refresh_failed');
        }

        $refreshed['refresh_token'] = $token['refresh_token'];
        $this->tokens->saveUserToken($userId, $refreshed);
        return $refreshed['access_token'];
    }

    public function disconnect($userId)
    {
        $this->assertEnabled();
        $userId = $this->normalizeUserId($userId);
        $token = $this->tokens->getUserToken($userId);
        if (is_array($token)) {
            $revoke = !empty($token['refresh_token']) ? $token['refresh_token'] : $token['access_token'];
            if (!empty($revoke)) {
                try {
                    $this->http->postForm('https://oauth2.googleapis.com/revoke', array('token' => $revoke));
                } catch (Exception $ignored) {
                    // Local disconnection must still remove the stored credentials.
                }
            }
        }

        return $this->tokens->disconnectUser($userId);
    }

    private function normalizeUserId($userId)
    {
        if (!is_numeric($userId) || (int) $userId < 1) {
            throw new InvalidArgumentException('A valid JamilX user ID is required.');
        }

        return (int) $userId;
    }

    private function assertEnabled()
    {
        if (!$this->config->isEnabled()) {
            throw new JX_GoogleDriveException('Google Drive integration is disabled.', 'integration_disabled');
        }
    }

    private function assertSession()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            if (headers_sent()) {
                throw new JX_GoogleDriveException('A session must be started before Google Drive OAuth.', 'session_unavailable');
            }
            session_start();
        }
    }
}
