<?php

/**
 * Exposes API handlers implemented by JamilX Actions.
 */
class api extends JX_Serivce implements JX_service
{
    public function main()
    {
        global $Url;

        header('Content-Type: application/json; charset=utf-8');

        // Validate a supplied JSON request body.
        $body = file_get_contents('php://input');
        if ($body !== false && trim($body) !== '') {
            json_decode($body);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->jsonResponse(400, [
                    'success' => false,
                    'message' => 'Invalid JSON request body.',
                    'errors' => ['json' => json_last_error_msg()],
                ]);
                return;
            }
        }

        // API routes use /api/{action}.
        $paths = $Url->get_paths();
        $resource = $paths[1] ?? null;

        if (!is_string($resource) || $resource === '' || !class_exists($resource)) {
            $this->jsonResponse(404, [
                'success' => false,
                'message' => 'API Action not found.',
            ]);
            return;
        }

        $action = new $resource();

        if (!method_exists($action, 'getApi')) {
            $this->jsonResponse(404, [
                'success' => false,
                'message' => 'This Action does not expose an API.',
            ]);
            return;
        }

        // An Action API must produce valid JSON.
        ob_start();
        $action->getApi();
        $output = ob_get_clean();

        json_decode($output);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->jsonResponse(500, [
                'success' => false,
                'message' => 'The Action API did not return valid JSON.',
            ]);
            return;
        }

        echo $output;
    }

    private function jsonResponse($status, array $payload)
    {
        http_response_code($status);
        echo json_encode($payload);
    }
}
