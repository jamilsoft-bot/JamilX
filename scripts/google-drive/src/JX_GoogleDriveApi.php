<?php

/**
 * Google Drive v3 file and folder operations for one isolated provider identity.
 */
class JX_GoogleDriveApi
{
    private $accessToken;
    private $http;

    public function __construct($accessToken, JX_GoogleDriveHttpClient $http = null)
    {
        if (!is_string($accessToken) || $accessToken === '') {
            throw new InvalidArgumentException('A Google Drive access token is required.');
        }
        $this->accessToken = $accessToken;
        $this->http = $http === null ? new JX_GoogleDriveHttpClient() : $http;
    }

    public function listFiles(array $options = array())
    {
        $query = array(
            'pageSize' => isset($options['pageSize']) ? max(1, min(1000, (int) $options['pageSize'])) : 100,
            'fields' => isset($options['fields']) ? $options['fields'] : 'nextPageToken,files(id,name,mimeType,size,modifiedTime,webViewLink,parents,trashed)',
            'orderBy' => isset($options['orderBy']) ? $options['orderBy'] : 'folder,name',
            'spaces' => 'drive'
        );
        foreach (array('q', 'pageToken', 'orderBy', 'corpora', 'driveId', 'includeItemsFromAllDrives', 'supportsAllDrives') as $key) {
            if (array_key_exists($key, $options)) {
                $query[$key] = $options[$key];
            }
        }
        return $this->request('GET', 'https://www.googleapis.com/drive/v3/files', $query);
    }

    public function getFile($fileId, $fields = 'id,name,mimeType,size,modifiedTime,webViewLink,parents,trashed')
    {
        $this->assertId($fileId);
        return $this->request('GET', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId), array(
            'fields' => $fields
        ));
    }


    /**
     * Find a folder by exact name under a parent, or create it if absent.
     * A null parent means the service account's Drive root.
     */
    public function ensureFolder($name, $parentId = null)
    {
        $name = trim((string) $name);
        if ($name === '') {
            throw new InvalidArgumentException('A folder name is required.');
        }
        if ($parentId !== null && $parentId !== '') {
            $this->assertId($parentId);
        }

        $escapedName = str_replace(array('\\\\', "'"), array('\\\\\\\\', "\\\\'"), $name);
        $query = "name = '" . $escapedName . "' and mimeType = 'application/vnd.google-apps.folder' and trashed = false";
        $query .= $parentId === null || $parentId === ''
            ? " and 'root' in parents"
            : " and '" . str_replace("'", "\\\\'", (string) $parentId) . "' in parents";

        $result = $this->listFiles(array(
            'q' => $query,
            'pageSize' => 100,
            'orderBy' => 'name',
            'fields' => 'files(id,name,mimeType,parents,webViewLink)'
        ));
        if (!empty($result['files'])) {
            return $result['files'][0];
        }

        return $this->createFolder($name, $parentId);
    }

    /**
     * Ensure a sequence of nested folders and return the final folder metadata.
     */
    public function ensureFolderPath(array $segments)
    {
        if (!$segments) {
            throw new InvalidArgumentException('At least one folder path segment is required.');
        }

        $parentId = null;
        $folder = null;
        foreach ($segments as $segment) {
            $folder = $this->ensureFolder($segment, $parentId);
            $parentId = $folder['id'];
        }

        return $folder;
    }

    public function createFolder($name, $parentId = null)
    {
        $name = trim((string) $name);
        if ($name === '') {
            throw new InvalidArgumentException('A folder name is required.');
        }
        $metadata = array('name' => $name, 'mimeType' => 'application/vnd.google-apps.folder');
        if ($parentId !== null && $parentId !== '') {
            $this->assertId($parentId);
            $metadata['parents'] = array((string) $parentId);
        }
        return $this->request('POST', 'https://www.googleapis.com/drive/v3/files', array(
            'fields' => 'id,name,mimeType,parents,webViewLink'
        ), $metadata);
    }

    public function uploadFile($localPath, $name = null, $mimeType = 'application/octet-stream', $parentId = null)
    {
        if (!is_file($localPath) || !is_readable($localPath)) {
            throw new InvalidArgumentException('The upload source must be an existing readable file.');
        }
        $mimeType = trim((string) $mimeType);
        if ($mimeType === '' || preg_match('/[\r\n]/', $mimeType)) {
            throw new InvalidArgumentException('A valid MIME type is required.');
        }
        $name = $name === null ? basename($localPath) : trim((string) $name);
        if ($name === '') {
            throw new InvalidArgumentException('A file name is required.');
        }
        $metadata = array('name' => $name);
        if ($parentId !== null && $parentId !== '') {
            $this->assertId($parentId);
            $metadata['parents'] = array((string) $parentId);
        }
        if (!function_exists('curl_init')) {
            throw new JX_GoogleDriveException('The PHP cURL extension is required for uploads.', 'curl_unavailable');
        }

        // Drive's multipart upload endpoint expects multipart/related, not form-data.
        // This non-resumable implementation buffers the file; use it for ordinary-sized files.
        $fileBytes = file_get_contents($localPath);
        if ($fileBytes === false) {
            throw new InvalidArgumentException('Unable to read the upload source file.');
        }
        $boundary = 'jx_drive_' . bin2hex(random_bytes(12));
        $body = '--' . $boundary . "\r\n"
            . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
            . json_encode($metadata) . "\r\n"
            . '--' . $boundary . "\r\n"
            . 'Content-Type: ' . (string) $mimeType . "\r\n\r\n"
            . $fileBytes . "\r\n"
            . '--' . $boundary . "--\r\n";

        $curl = curl_init('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,mimeType,size,parents,webViewLink');
        curl_setopt_array($curl, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->accessToken,
                'Accept: application/json',
                'Content-Type: multipart/related; boundary=' . $boundary
            ),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false) {
            throw new JX_GoogleDriveException('Google Drive upload failed: ' . $error, 'http_transport_failed');
        }
        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            throw new JX_GoogleDriveException($this->errorMessage($decoded, $status), 'google_api_request_rejected');
        }
        return $decoded;
    }

    public function downloadFile($fileId, $destinationPath)
    {
        $this->assertId($fileId);
        $directory = dirname($destinationPath);
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new InvalidArgumentException('The download destination directory must exist and be writable.');
        }
        if (file_exists($destinationPath)) {
            throw new InvalidArgumentException('The download destination already exists; choose a new path to avoid overwriting data.');
        }
        if (!function_exists('curl_init')) {
            throw new JX_GoogleDriveException('The PHP cURL extension is required.', 'curl_unavailable');
        }
        $handle = fopen($destinationPath, 'wb');
        if ($handle === false) {
            throw new InvalidArgumentException('Unable to open the download destination.');
        }
        $url = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '?alt=media';
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_FILE => $handle,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_HTTPHEADER => array('Authorization: Bearer ' . $this->accessToken),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));
        $ok = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        fclose($handle);
        if ($ok === false || $status < 200 || $status >= 300) {
            @unlink($destinationPath);
            throw new JX_GoogleDriveException(
                $ok === false ? 'Google Drive download failed: ' . $error : 'Google Drive returned HTTP ' . $status . ' for the download.',
                'google_api_request_rejected'
            );
        }
        return array('path' => $destinationPath, 'bytes' => filesize($destinationPath));
    }

    /**
     * Move a file or folder to a new parent folder.
     */
    public function moveFile($fileId, $newParentId)
    {
        $this->assertId($fileId);
        $this->assertId($newParentId);
        $current = $this->getFile($fileId, 'id,parents');
        $query = array(
            'addParents' => (string) $newParentId,
            'fields' => 'id,name,mimeType,parents,webViewLink,trashed'
        );
        if (!empty($current['parents'])) {
            $query['removeParents'] = implode(',', $current['parents']);
        }
        return $this->request(
            'PATCH',
            'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId),
            $query,
            array()
        );
    }

    /**
     * Create a copy of an existing Drive file.
     */
    public function copyFile($fileId, $newName = null, $parentId = null)
    {
        $this->assertId($fileId);
        $metadata = array();
        if ($newName !== null) {
            $newName = trim((string) $newName);
            if ($newName === '') {
                throw new InvalidArgumentException('A copy name cannot be empty.');
            }
            $metadata['name'] = $newName;
        }
        if ($parentId !== null && $parentId !== '') {
            $this->assertId($parentId);
            $metadata['parents'] = array((string) $parentId);
        }
        return $this->request(
            'POST',
            'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '/copy',
            array('fields' => 'id,name,mimeType,size,parents,webViewLink'),
            $metadata
        );
    }

    public function updateFile($fileId, array $metadata)
    {
        $this->assertId($fileId);
        if (!$metadata) {
            throw new InvalidArgumentException('At least one metadata field is required.');
        }
        return $this->request('PATCH', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId), array(
            'fields' => 'id,name,mimeType,parents,webViewLink,trashed'
        ), $metadata);
    }

    public function deleteFile($fileId)
    {
        $this->assertId($fileId);
        $this->request('DELETE', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId));
        return true;
    }

    private function request($method, $url, array $query = array(), $jsonBody = null)
    {
        if (!function_exists('curl_init')) {
            throw new JX_GoogleDriveException('The PHP cURL extension is required.', 'curl_unavailable');
        }
        if ($query) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }
        $headers = array(
            'Authorization: Bearer ' . $this->accessToken,
            'Accept: application/json'
        );
        $options = array(
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        );
        if ($jsonBody !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($jsonBody);
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false) {
            throw new JX_GoogleDriveException('Google Drive request failed: ' . $error, 'http_transport_failed');
        }
        if ($method === 'DELETE' && $status === 204) {
            return array();
        }
        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300 || ($body !== '' && !is_array($decoded))) {
            throw new JX_GoogleDriveException($this->errorMessage($decoded, $status), 'google_api_request_rejected');
        }
        return is_array($decoded) ? $decoded : array();
    }

    private function errorMessage($decoded, $status)
    {
        if (is_array($decoded) && isset($decoded['error']['message'])) {
            return (string) $decoded['error']['message'];
        }
        return 'Google Drive returned HTTP ' . (int) $status . '.';
    }

    private function assertId($fileId)
    {
        if (!is_string($fileId) && !is_numeric($fileId)) {
            throw new InvalidArgumentException('A valid Google Drive file ID is required.');
        }
        if (trim((string) $fileId) === '') {
            throw new InvalidArgumentException('A valid Google Drive file ID is required.');
        }
    }
}
