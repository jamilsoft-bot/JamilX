<?php

class JX_GoogleDriveTokenRepository
{
    private $db;
    private $crypto;

    public function __construct(mysqli $db, JX_GoogleDriveCrypto $crypto)
    {
        $this->db = $db;
        $this->crypto = $crypto;
    }

    public function saveUserToken($userId, array $token, $email = null)
    {
        $userId = (int) $userId;
        if ($userId < 1 || empty($token['access_token'])) {
            throw new InvalidArgumentException('A valid user ID and access token are required.');
        }

        $previous = $this->getUserToken($userId);
        if (empty($token['refresh_token']) && is_array($previous) && !empty($previous['refresh_token'])) {
            $token['refresh_token'] = $previous['refresh_token'];
        }

        $payload = array(
            'access_token' => $token['access_token'],
            'refresh_token' => isset($token['refresh_token']) ? $token['refresh_token'] : null,
            'token_type' => isset($token['token_type']) ? $token['token_type'] : 'Bearer',
            'scope' => isset($token['scope']) ? $token['scope'] : 'https://www.googleapis.com/auth/drive',
            'expires_at' => time() + (int) (isset($token['expires_in']) ? $token['expires_in'] : 3600)
        );
        $encrypted = $this->crypto->encrypt(json_encode($payload));
        $ownerType = 'user';
        $ownerId = (string) $userId;

        $sql = "INSERT INTO google_drive_connections
                (owner_type, owner_id, google_email, credentials_encrypted, connected_at, updated_at)
                VALUES (?, ?, ?, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE google_email = VALUES(google_email),
                credentials_encrypted = VALUES(credentials_encrypted),
                connected_at = NOW(), updated_at = NOW()";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new JX_GoogleDriveException('Unable to prepare token storage.', 'token_storage_failed');
        }
        $stmt->bind_param('ssss', $ownerType, $ownerId, $email, $encrypted);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            throw new JX_GoogleDriveException('Unable to save Google Drive connection.', 'token_storage_failed');
        }

        return true;
    }

    public function getUserToken($userId)
    {
        $ownerType = 'user';
        $ownerId = (string) ((int) $userId);
        $stmt = $this->db->prepare(
            "SELECT credentials_encrypted FROM google_drive_connections WHERE owner_type = ? AND owner_id = ? LIMIT 1"
        );
        if (!$stmt) {
            throw new JX_GoogleDriveException('Unable to prepare token lookup.', 'token_lookup_failed');
        }
        $stmt->bind_param('ss', $ownerType, $ownerId);
        $stmt->execute();
        $stmt->bind_result($encrypted);
        $found = $stmt->fetch();
        $stmt->close();

        if (!$found) {
            return null;
        }

        $payload = json_decode($this->crypto->decrypt($encrypted), true);
        return is_array($payload) ? $payload : null;
    }

    public function disconnectUser($userId)
    {
        $ownerType = 'user';
        $ownerId = (string) ((int) $userId);
        $stmt = $this->db->prepare(
            "DELETE FROM google_drive_connections WHERE owner_type = ? AND owner_id = ?"
        );
        if (!$stmt) {
            throw new JX_GoogleDriveException('Unable to prepare connection removal.', 'token_delete_failed');
        }
        $stmt->bind_param('ss', $ownerType, $ownerId);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            throw new JX_GoogleDriveException('Unable to remove Google Drive connection.', 'token_delete_failed');
        }

        return true;
    }
}
