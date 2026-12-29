<?php

class JX_GoogleDriveHttpClient
{
    public function postForm($url, array $data)
    {
        if (!function_exists('curl_init')) {
            throw new JX_GoogleDriveException('The PHP cURL extension is required.', 'curl_unavailable');
        }

        $curl = curl_init((string) $url);
        curl_setopt_array($curl, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data, '', '&', PHP_QUERY_RFC3986),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => array('Accept: application/json'),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));

        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($body === false) {
            throw new JX_GoogleDriveException('Google authentication request failed: ' . $error, 'http_transport_failed');
        }

        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            $reason = is_array($decoded) && !empty($decoded['error_description'])
                ? $decoded['error_description']
                : 'Google returned HTTP ' . $status . '.';
            throw new JX_GoogleDriveException($reason, 'google_auth_request_rejected');
        }

        return $decoded;
    }

    public function getJson($url, $accessToken)
    {
        if (!function_exists('curl_init')) {
            throw new JX_GoogleDriveException('The PHP cURL extension is required.', 'curl_unavailable');
        }

        $curl = curl_init((string) $url);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Authorization: Bearer ' . $accessToken
            ),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));

        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($body === false) {
            throw new JX_GoogleDriveException('Google request failed: ' . $error, 'http_transport_failed');
        }

        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            throw new JX_GoogleDriveException('Google returned HTTP ' . $status . '.', 'google_api_request_rejected');
        }

        return $decoded;
    }
}
