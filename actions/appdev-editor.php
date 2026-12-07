<?php

/**
 * Shared behavior for AppDev editor endpoint actions.
 */
abstract class appdeveditorendpoint extends JX_Action implements JX_ActionI
{
    protected function canAccess(): bool
    {
        if (appdev_editor_require_access()) {
            return true;
        }

        $this->respond([
            'success' => false,
            'error' => 'Access denied.',
        ], http_response_code() ?: 403);

        return false;
    }

    protected bool $invalidRequest = false;

    protected function requestData(): array
    {
        $body = file_get_contents('php://input');
        if (!is_string($body) || trim($body) === '') {
            return $_POST;
        }

        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        $looksLikeJson = in_array(substr(ltrim($body), 0, 1), ['{', '['], true);
        if (strpos($contentType, 'application/json') !== false || $looksLikeJson) {
            $json = json_decode($body, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
                $this->invalidRequest = true;
                return [];
            }
            return $json;
        }

        return $_POST;
    }

    protected function requestIsValid(): bool
    {
        if (!$this->invalidRequest) {
            return true;
        }

        $this->respond(['success' => false, 'error' => 'Malformed JSON request body.'], 400);
        return false;
    }

    protected function respond(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($payload);
    }

    protected function context(array $data): array
    {
        global $Url;

        $scope = strtolower((string) ($Url->get('scope') ?? ($data['scope'] ?? 'global')));
        $category = strtolower((string) ($Url->get('category') ?? ($data['category'] ?? 'actions')));
        $app = $Url->get('app') ?? ($data['app'] ?? null);

        return [$scope, $category, is_string($app) ? $app : null];
    }

    protected function operationData(): ?array
    {
        global $Url;

        $data = $this->requestData();
        if (!$this->requestIsValid()) {
            return null;
        }
        [$scope, $category, $app] = $this->context($data);

        return [$data, $scope, $category, $app, $Url];
    }

    protected function requirePost(array $data): bool
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            $this->respond(['success' => false, 'error' => 'Method not allowed.'], 405);
            return false;
        }

        if (!appdev_editor_verify_csrf((string) ($data['csrf'] ?? ''))) {
            $this->respond(['success' => false, 'error' => 'Invalid CSRF token.'], 419);
            return false;
        }

        return true;
    }
}

class appdeveditor extends JX_Action implements JX_ActionI
{
    public function __construct()
    {
        $this->setTitle('Code Editor');
        $this->setText('Edit app files across actions, prototypes, containers and services.');
    }

    public function getAction()
    {
        if (!appdev_editor_require_access()) {
            echo 'Access denied.';
            return;
        }

        include 'containers/appdev/editor.php';
    }
}

/**
 * API dispatcher. Each operation is handled by its own class-based action.
 */
class appdeveditorapi extends appdeveditorendpoint
{
    public function __construct()
    {
        $this->setTitle('Code Editor API');
    }

    public function getAction()
    {
        global $Url;

        $operation = strtolower((string) ($Url->get('op') ?? ''));
        $actions = [
            'bootstrap' => appdeveditorbootstrap::class,
            'list' => appdeveditorlist::class,
            'read' => appdeveditorread::class,
            'save' => appdeveditorsave::class,
            'create' => appdeveditorcreate::class,
            'rename' => appdeveditorrename::class,
            'delete' => appdeveditordelete::class,
            'generate' => appdeveditorgenerate::class,
        ];

        if (!isset($actions[$operation])) {
            $this->respond(['success' => false, 'error' => 'Unknown operation.'], 400);
            return;
        }

        $action = new $actions[$operation]();
        $action->getAction();
    }
}

class appdeveditorbootstrap extends appdeveditorendpoint
{
    public function getAction()
    {
        if (!$this->canAccess()) {
            return;
        }

        $this->respond([
            'success' => true,
            'csrf' => appdev_editor_csrf_token(),
            'categories' => appdev_editor_categories(),
            'apps' => appdev_editor_get_apps(),
            'defaults' => ['scope' => 'global', 'category' => 'actions', 'path' => ''],
        ]);
    }
}

class appdeveditorlist extends appdeveditorendpoint
{
    public function getAction()
    {
        if (!$this->canAccess()) {
            return;
        }

        $operationData = $this->operationData();
        if ($operationData === null) {
            return;
        }
        [$data, $scope, $category, $app, $Url] = $operationData;
        $path = (string) ($Url->get('path') ?? ($data['path'] ?? ''));
        $result = appdev_editor_list_entries($scope, $category, $app, $path);
        $this->respond($result, $result['success'] ? 200 : 400);
    }
}

class appdeveditorread extends appdeveditorendpoint
{
    public function getAction()
    {
        if (!$this->canAccess()) {
            return;
        }

        $operationData = $this->operationData();
        if ($operationData === null) {
            return;
        }
        [$data, $scope, $category, $app, $Url] = $operationData;
        $path = (string) ($Url->get('path') ?? ($data['path'] ?? ''));
        $result = appdev_editor_read_file($scope, $category, $app, $path);
        $this->respond($result, $result['success'] ? 200 : 400);
    }
}

class appdeveditorsave extends appdeveditorendpoint
{
    public function getAction()
    {
        $data = $this->requestData();
        if (!$this->requestIsValid() || !$this->canAccess() || !$this->requirePost($data)) {
            return;
        }

        [$scope, $category, $app] = $this->context($data);
        $result = appdev_editor_save_file(
            $scope,
            $category,
            $app,
            (string) ($data['path'] ?? ''),
            (string) ($data['content'] ?? ''),
            (string) ($data['expectedHash'] ?? '')
        );
        if ($result['success']) {
            appdev_editor_audit('save', $scope, $category, $app, (string) ($data['path'] ?? ''), $result);
        }
        $this->respond($result, !empty($result['conflict']) ? 409 : ($result['success'] ? 200 : 400));
    }
}

class appdeveditorcreate extends appdeveditorendpoint
{
    public function getAction()
    {
        $data = $this->requestData();
        if (!$this->requestIsValid() || !$this->canAccess() || !$this->requirePost($data)) {
            return;
        }

        [$scope, $category, $app] = $this->context($data);
        $kind = strtolower((string) ($data['kind'] ?? 'file')) === 'dir' ? 'dir' : 'file';
        $result = appdev_editor_create(
            $scope,
            $category,
            $app,
            (string) ($data['path'] ?? ''),
            (string) ($data['name'] ?? ''),
            $kind
        );
        if ($result['success']) {
            appdev_editor_audit('create', $scope, $category, $app, (string) ($data['path'] ?? ''), $result);
        }
        $this->respond($result, $result['success'] ? 200 : 400);
    }
}

class appdeveditorrename extends appdeveditorendpoint
{
    public function getAction()
    {
        $data = $this->requestData();
        if (!$this->requestIsValid() || !$this->canAccess() || !$this->requirePost($data)) {
            return;
        }

        [$scope, $category, $app] = $this->context($data);
        $result = appdev_editor_rename(
            $scope,
            $category,
            $app,
            (string) ($data['path'] ?? ''),
            (string) ($data['newName'] ?? '')
        );
        if ($result['success']) {
            appdev_editor_audit('rename', $scope, $category, $app, (string) ($data['path'] ?? ''), $result);
        }
        $this->respond($result, $result['success'] ? 200 : 400);
    }
}

class appdeveditordelete extends appdeveditorendpoint
{
    public function getAction()
    {
        $data = $this->requestData();
        if (!$this->requestIsValid() || !$this->canAccess() || !$this->requirePost($data)) {
            return;
        }

        [$scope, $category, $app] = $this->context($data);
        $result = appdev_editor_delete(
            $scope,
            $category,
            $app,
            (string) ($data['path'] ?? '')
        );
        if ($result['success']) {
            appdev_editor_audit('delete', $scope, $category, $app, (string) ($data['path'] ?? ''), $result);
        }
        $this->respond($result, $result['success'] ? 200 : 400);
    }
}


class appdeveditorgenerate extends appdeveditorendpoint
{
    public function getAction()
    {
        $data = $this->requestData();
        if (!$this->requestIsValid() || !$this->canAccess() || !$this->requirePost($data)) {
            return;
        }

        $app = trim((string) ($data['app'] ?? ''));
        $type = strtolower((string) ($data['type'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));

        if (($data['scope'] ?? 'app') !== 'app') {
            $this->respond(['success' => false, 'error' => 'Generators are available only in App scope.'], 400);
            return;
        }

        $result = appdev_editor_generate_component($app, $type, $name, $description);
        $this->respond($result, $result['success'] ? 201 : 400);
    }
}
