<?php
 
/**
 * API service entry and management UI.
 *
 * api: handles JSON API requests under /api.
 * apiservice: provides the UI for managing API operations.
 */
class api extends JX_Serivce implements JX_service
{
    public function __construct()
    {
        $this->setTitle('JamilX API');
    }

    /**
     * Main entry for all API requests.
     */
    public function main()
    {
        global $Url;

        $paths = $Url->get_paths();
        $this->applyCorsHeaders();

        if ($this->handleCorsPreflight()) {
            return;
        }

        $version = $paths[1] ?? null;
        if ($version === null || $version === '') {
            $this->renderDocs();
            return;
        }

        if ($version !== 'v1') {
            $this->respond(404, false, 'API version not found.', null, ['version' => 'Unsupported version.']);
            return;
        }

        $resource = $paths[2] ?? null;
        $resourceId = $paths[3] ?? null;

        if ($resource == 'health') {
            $this->respond(200, true, 'Service healthy.', [
                'service' => 'api',
                'version' => 'v1',
                'timestamp' => gmdate('c'),
            ]);
            return;
        } else if (!$this->authorizeRequest()) {
            return;
        } else {
            // $act = is_null($Url->get('action')) ? "apihome" : $Url->get('action');
            if (class_exists($resource)) {
                $action = new $resource();

                $action->getApi();
            } else {
                $this->respond(404, false, 'Endpoint not found.', null, ['resource' => 'Unknown endpoint.']);
            }
        }
    }

    /**
     * UI documentation for the API service.
     */
    private function renderDocs()
    {
        include 'containers/api/api.php';
    }

    /**
     * Ensure the request is authorized with an API key and within rate limits.
     */
    private function authorizeRequest()
    {
        $apiKey = $this->getApiKeyFromRequest();
        if ($apiKey === null) {
            $this->respond(401, false, 'API key required.', null, ['auth' => 'Provide a valid API key.']);
            return false;
        }

        $keys = $this->getConfiguredApiKeys();
        if (empty($keys)) {
            $this->respond(403, false, 'API keys are not configured.', null, ['auth' => 'Configure API_KEYS in .env.']);
            return false;
        }

        if (!in_array($apiKey, $keys, true)) {
            $this->respond(403, false, 'Invalid API key.', null, ['auth' => 'API key is not recognized.']);
            return false;
        }

        if (!$this->checkRateLimit($apiKey)) {
            $this->respond(429, false, 'Rate limit exceeded.', null, ['rate_limit' => 'Try again later.']);
            return false;
        }

        return true;
    }

    /**
     * Respond with a consistent JSON envelope.
     */
    private function respond($status, $success, $message, $data = null, $errors = [], $meta = [])
    {
        http_response_code($status);
        header('Content-Type: application/json');

        echo json_encode([
            'success' => (bool) $success,
            'message' => $message,
            'data' => $data,
            'errors' => $errors,
            'meta' => $meta,
        ]);
    }

    /**
     * Read API keys from .env.
     */
    private function getConfiguredApiKeys()
    {
        $raw = trim((string) $this->env('API_KEYS', ''));
        if ($raw === '') {
            return [];
        }
        $keys = array_filter(array_map('trim', explode(',', $raw)));
        return array_values($keys);
    }

    /**
     * Extract API key from the request headers or query string.
     */
    private function getApiKeyFromRequest()
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $auth = $headers['Authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null);

        if ($auth && stripos($auth, 'Bearer ') === 0) {
            return trim(substr($auth, 7));
        }

        $apiKey = $headers['X-API-Key'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? null);
        if ($apiKey) {
            return trim($apiKey);
        }

        $apiKey = $_GET['api_key'] ?? null;
        if ($apiKey) {
            return trim($apiKey);
        }

        return null;
    }

    /**
     * Apply CORS headers based on .env allowlist.
     */
    private function applyCorsHeaders()
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowed = $this->getAllowedOrigins();

        if (in_array('*', $allowed, true)) {
            header('Access-Control-Allow-Origin: *');
        } elseif ($origin && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
    }

    /**
     * Handle CORS preflight requests.
     */
    private function handleCorsPreflight()
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'OPTIONS') {
            return false;
        }
        http_response_code(204);
        return true;
    }

    /**
     * Enforce a simple per-key rate limit.
     */
    private function checkRateLimit($apiKey)
    {
        $limit = (int) $this->env('API_RATE_LIMIT', 60);
        $window = (int) $this->env('API_RATE_WINDOW', 60);
        if ($limit <= 0 || $window <= 0) {
            return true;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $bucketKey = hash('sha256', $apiKey . '|' . $ip);
        $path = $this->rateLimitPath();
        $data = $this->readJsonFile($path, []);
        $now = time();

        if (!isset($data[$bucketKey]) || ($now - $data[$bucketKey]['start']) >= $window) {
            $data[$bucketKey] = ['start' => $now, 'count' => 1];
        } else {
            $data[$bucketKey]['count']++;
        }

        $allowed = $data[$bucketKey]['count'] <= $limit;
        $this->writeJsonFile($path, $data);

        return $allowed;
    }

    /**
     * Read JSON data from a file.
     */
    private function readJsonFile($path, $default)
    {
        if (!file_exists($path)) {
            return $default;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return $default;
        }

        $data = json_decode($contents, true);
        if (!is_array($data)) {
            return $default;
        }

        return $data;
    }

    /**
     * Write JSON data to a file safely.
     */
    private function writeJsonFile($path, array $data)
    {
        $directory = dirname($path);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $payload = json_encode($data, JSON_PRETTY_PRINT);
        $tempPath = $path . '.tmp';

        if (file_put_contents($tempPath, $payload, LOCK_EX) === false) {
            return false;
        }

        return rename($tempPath, $path);
    }

    /**
     * Resolve the rate limit storage path.
     */
    private function rateLimitPath()
    {
        return __DIR__ . '/../data/api_rate_limit.json';
    }

    /**
     * Get allowed CORS origins from .env.
     */
    private function getAllowedOrigins()
    {
        $raw = trim((string) $this->env('API_CORS_ALLOWLIST', ''));
        if ($raw === '') {
            return [];
        }
        if ($raw === '*') {
            return ['*'];
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * Read an environment value from .env.
     */
    private function env($key, $default = '')
    {
        static $env = null;
        if ($env === null) {
            $env = parse_ini_file('.env');
        }

        if (isset($env[$key]) && $env[$key] !== '') {
            return $env[$key];
        }

        return $default;
    }
}

// UI interface to manage User API operations, such as creating the API key, etc.
class apiservice extends JX_Serivce implements JX_service
{
    public function __construct()
    {
        $this->setTitle('API Management');
    }

    public function main()
    {
        include 'containers/api/manage.php';
    }
}
