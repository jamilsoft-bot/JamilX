<?php

class JX_GoogleDriveServiceAccount
{
    private $config;
    private $http;
    private $cachedToken;

    public function __construct(JX_GoogleDriveConfig $config, JX_GoogleDriveHttpClient $http = null)
    {
        $this->config = $config;
        $this->http = $http === null ? new JX_GoogleDriveHttpClient() : $http;
    }

    public function getAccessToken()
    {
        if (!$this->config->isEnabled()) {
            throw new JX_GoogleDriveException('Google Drive integration is disabled.', 'integration_disabled');
        }

        $this->config->assertPlatformServiceAccountConfigured();
        if (is_array($this->cachedToken)
            && !empty($this->cachedToken['access_token'])
            && !empty($this->cachedToken['expires_at'])
            && $this->cachedToken['expires_at'] > time() + 60) {
            return $this->cachedToken['access_token'];
        }

        $path = (string) $this->config->get('service_account_json');
        $credentials = json_decode(file_get_contents($path), true);
        $now = time();

        $header = $this->base64UrlEncode(json_encode(array('alg' => 'RS256', 'typ' => 'JWT')));
        $claims = array(
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/drive',
            'aud' => $credentials['token_uri'],
            'iat' => $now,
            'exp' => $now + 3600
        );
        $payload = $this->base64UrlEncode(json_encode($claims));
        $unsigned = $header . '.' . $payload;

        $privateKey = openssl_pkey_get_private($credentials['private_key']);
        if ($privateKey === false || !openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new JX_GoogleDriveException('Unable to sign the service-account assertion.', 'service_account_signing_failed');
        }

        $assertion = $unsigned . '.' . $this->base64UrlEncode($signature);
        $token = $this->http->postForm($credentials['token_uri'], array(
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion
        ));

        if (empty($token['access_token'])) {
            throw new JX_GoogleDriveException('Google did not return a service-account access token.', 'service_account_token_missing');
        }

        $this->cachedToken = array(
            'access_token' => $token['access_token'],
            'expires_at' => $now + (int) (isset($token['expires_in']) ? $token['expires_in'] : 3600)
        );

        return $this->cachedToken['access_token'];
    }

    private function base64UrlEncode($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
