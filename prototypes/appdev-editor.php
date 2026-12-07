<?php

function appdev_editor_is_admin(): bool
{
    global $Me;
    if (isset($Me) && method_exists($Me, 'role')) {
        return strtolower((string) $Me->role()) === 'admin';
    }
    return false;
}

function appdev_editor_require_access(): bool
{
    if (!isset($_SESSION['uid'])) {
        http_response_code(401);
        return false;
    }

    // Default policy: admin only for code editing.
    if (!appdev_editor_is_admin()) {
        http_response_code(403);
        return false;
    }

    return true;
}

function appdev_editor_csrf_token(): string
{
    if (!isset($_SESSION['appdev_editor_csrf']) || !is_string($_SESSION['appdev_editor_csrf'])) {
        $_SESSION['appdev_editor_csrf'] = bin2hex(random_bytes(24));
    }

    return $_SESSION['appdev_editor_csrf'];
}

function appdev_editor_verify_csrf(?string $token): bool
{
    if (!isset($_SESSION['appdev_editor_csrf']) || !is_string($_SESSION['appdev_editor_csrf'])) {
        return false;
    }

    if ($token === null || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['appdev_editor_csrf'], $token);
}

function appdev_editor_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function appdev_editor_allowed_extensions(): array
{
    return [
        'php', 'json', 'md', 'txt', 'js', 'css', 'html', 'htm', 'sql', 'xml', 'yml', 'yaml', 'ini'
    ];
}

function appdev_editor_max_file_bytes(): int
{
    return 1024 * 1024; // 1MB
}

function appdev_editor_get_apps(): array
{
    global $Apps;

    if (!isset($Apps) || !method_exists($Apps, 'getAll')) {
        return [];
    }

    $raw = $Apps->getAll();
    $items = [];

    foreach ($raw as $app) {
        $nick = trim((string) ($app['Nick'] ?? ''));
        if ($nick === '') {
            continue;
        }

        $items[] = [
            'nick' => $nick,
            'name' => (string) ($app['Name'] ?? $nick),
        ];
    }

    return $items;
}

function appdev_editor_categories(): array
{
    return [
        'actions' => 'Actions',
        'prototypes' => 'Prototypes',
        'containers' => 'Containers',
        'services' => 'Services',
    ];
}

function appdev_editor_normalize_path(string $path): ?string
{
    $path = str_replace("\0", '', $path);
    $path = str_replace('\\', '/', trim($path));

    if ($path === '' || $path === '/') {
        return '';
    }

    if (strpos($path, ':') !== false) {
        return null;
    }

    $parts = explode('/', $path);
    $safe = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            return null;
        }
        $safe[] = $part;
    }

    return implode('/', $safe);
}

function appdev_editor_resolve_base(string $scope, string $category, ?string $app): array
{
    $projectRoot = rtrim(dirname(__DIR__), '/');

    $categories = appdev_editor_categories();
    if (!isset($categories[$category])) {
        return [null, 'Invalid category.'];
    }

    $scope = strtolower(trim($scope));

    if ($scope === 'global') {
        $base = $projectRoot . '/' . $category;
        return [rtrim($base, '/'), null];
    }

    if ($scope === 'app') {
        $app = trim((string) $app);
        if ($app === '') {
            return [null, 'App is required for app scope.'];
        }

        if (!preg_match('/^[A-Za-z0-9_-]+$/', $app)) {
            return [null, 'Invalid app name.'];
        }

        $base = $projectRoot . '/Apps/' . $app . '/' . $category;
        if (!is_dir($base)) {
            return [null, 'Directory does not exist for this app/category.'];
        }

        return [rtrim($base, '/'), null];
    }

    return [null, 'Invalid scope.'];
}

function appdev_editor_normalize_filesystem_path(string $path): string
{
    return str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
}

function appdev_editor_path_is_within(string $base, string $path): bool
{
    $base = rtrim(appdev_editor_normalize_filesystem_path($base), DIRECTORY_SEPARATOR);
    $path = appdev_editor_normalize_filesystem_path($path);

    // Windows filesystems are case-insensitive by default. Normalize case
    // for comparisons while retaining the original path for filesystem calls.
    if (DIRECTORY_SEPARATOR === '\\') {
        $base = strtolower($base);
        $path = strtolower($path);
    }

    return $path === $base || strpos($path, $base . DIRECTORY_SEPARATOR) === 0;
}

function appdev_editor_relative_path(string $base, string $path): string
{
    $base = rtrim(appdev_editor_normalize_filesystem_path($base), DIRECTORY_SEPARATOR);
    $path = appdev_editor_normalize_filesystem_path($path);

    if (!appdev_editor_path_is_within($base, $path)) {
        return '';
    }

    if ($path === $base) {
        return '';
    }

    return ltrim(substr($path, strlen($base)), DIRECTORY_SEPARATOR);
}

function appdev_editor_resolve_path(string $scope, string $category, ?string $app, string $relative): array
{
    [$base, $baseError] = appdev_editor_resolve_base($scope, $category, $app);
    if ($baseError !== null) {
        return [null, null, $baseError];
    }

    $safeRelative = appdev_editor_normalize_path($relative);
    if ($safeRelative === null) {
        return [null, null, 'Invalid path.'];
    }

    $projectRootReal = realpath(dirname(__DIR__));
    if ($projectRootReal === false) {
        return [null, null, 'Invalid editor base directory.'];
    }

    $projectRootReal = appdev_editor_normalize_filesystem_path($projectRootReal);
    $base = appdev_editor_normalize_filesystem_path($base);
    if (!appdev_editor_path_is_within($projectRootReal, $base)) {
        return [null, null, 'Invalid editor base directory.'];
    }

    // The configured base itself must not contain symlinked components.
    $baseRelative = ltrim(substr($base, strlen(rtrim($projectRootReal, DIRECTORY_SEPARATOR))), DIRECTORY_SEPARATOR);
    $baseCursor = $projectRootReal;
    foreach (explode(DIRECTORY_SEPARATOR, $baseRelative) as $basePart) {
        if ($basePart === '') {
            continue;
        }
        $baseCursor .= DIRECTORY_SEPARATOR . $basePart;
        if (is_link($baseCursor)) {
            return [null, null, 'Symbolic links are not supported by the editor.'];
        }
    }

    $baseReal = realpath($base);
    if ($baseReal === false || !is_dir($baseReal) || !appdev_editor_path_is_within($projectRootReal, $baseReal)) {
        return [null, null, 'Base path is not accessible.'];
    }

    if ($safeRelative === '') {
        return [$baseReal, $baseReal, null];
    }

    // Resolve one component at a time. Symlinks are rejected, including dangling
    // symlinks, so neither reads nor writes can escape through linked parents.
    $target = $baseReal;
    foreach (explode('/', $safeRelative) as $part) {
        $candidate = $target . DIRECTORY_SEPARATOR . $part;
        clearstatcache(true, $candidate);

        if (is_link($candidate)) {
            return [null, null, 'Symbolic links are not supported by the editor.'];
        }

        if (file_exists($candidate)) {
            $candidateReal = realpath($candidate);
            if ($candidateReal === false || !appdev_editor_path_is_within($baseReal, $candidateReal)) {
                return [null, null, 'Access denied.'];
            }
            $target = $candidateReal;
        } else {
            // Once a component is missing, all remaining components are
            // lexical children of this verified in-base parent.
            $target = $candidate;
        }
    }

    if (!appdev_editor_path_is_within($baseReal, $target)) {
        return [null, null, 'Access denied.'];
    }

    return [$baseReal, $target, null];
}

function appdev_editor_audit(string $operation, string $scope, string $category, ?string $app, string $path, array $result): void
{
    $record = [
        'time' => gmdate('c'),
        'actor' => isset($_SESSION['uid']) ? (string) $_SESSION['uid'] : null,
        'operation' => $operation,
        'scope' => $scope,
        'category' => $category,
        'app' => $app,
        'path' => $path,
        'result_path' => $result['path'] ?? null,
        'success' => !empty($result['success']),
    ];

    $line = json_encode($record, JSON_UNESCAPED_SLASHES);
    if (is_string($line)) {
        error_log('JamilX AppDev Editor: ' . $line);
    }
}

function appdev_editor_file_extension_allowed(string $filename): bool
{
    $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
    if ($ext === '') {
        return false;
    }

    return in_array($ext, appdev_editor_allowed_extensions(), true);
}

function appdev_editor_is_text_content(string $content): bool
{
    if ($content === '') {
        return true;
    }

    return strpos($content, "\0") === false;
}

function appdev_editor_list_entries(string $scope, string $category, ?string $app, string $path = ''): array
{
    [$base, $target, $error] = appdev_editor_resolve_path($scope, $category, $app, $path);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }

    if (!is_dir($target)) {
        return ['success' => false, 'error' => 'Path is not a directory.'];
    }

    $entries = scandir($target);
    if ($entries === false) {
        return ['success' => false, 'error' => 'Unable to read directory.'];
    }

    $items = [];
    foreach ($entries as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }

        $fullPath = $target . '/' . $name;
        $relative = appdev_editor_relative_path($base, $fullPath);
        $isDir = is_dir($fullPath);
        $isFile = is_file($fullPath);

        if ($isFile && !appdev_editor_file_extension_allowed($name)) {
            continue;
        }

        $items[] = [
            'name' => $name,
            'path' => $relative,
            'type' => $isDir ? 'dir' : 'file',
            'size' => $isFile ? (int) filesize($fullPath) : null,
            'mtime' => (int) filemtime($fullPath),
        ];
    }

    usort($items, static function ($a, $b) {
        if ($a['type'] !== $b['type']) {
            return $a['type'] === 'dir' ? -1 : 1;
        }
        return strcasecmp($a['name'], $b['name']);
    });

    return [
        'success' => true,
        'path' => appdev_editor_normalize_path($path) ?? '',
        'entries' => $items,
    ];
}

function appdev_editor_read_file(string $scope, string $category, ?string $app, string $path): array
{
    [$base, $target, $error] = appdev_editor_resolve_path($scope, $category, $app, $path);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }

    if (!is_file($target)) {
        return ['success' => false, 'error' => 'File not found.'];
    }

    $filename = basename($target);
    if (!appdev_editor_file_extension_allowed($filename)) {
        return ['success' => false, 'error' => 'File extension is not editable.'];
    }

    $size = (int) filesize($target);
    if ($size > appdev_editor_max_file_bytes()) {
        return ['success' => false, 'error' => 'File is too large to edit.'];
    }

    $content = file_get_contents($target);
    if ($content === false) {
        return ['success' => false, 'error' => 'Unable to read file.'];
    }

    if (!appdev_editor_is_text_content($content)) {
        return ['success' => false, 'error' => 'Binary content is not editable.'];
    }

    return [
        'success' => true,
        'path' => appdev_editor_relative_path($base, $target),
        'content' => $content,
        'size' => $size,
        'mtime' => (int) filemtime($target),
        'hash' => sha1($content),
    ];
}

function appdev_editor_save_file(string $scope, string $category, ?string $app, string $path, string $content, string $expectedHash): array
{
    [$base, $target, $error] = appdev_editor_resolve_path($scope, $category, $app, $path);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }

    if (!is_file($target)) {
        return ['success' => false, 'error' => 'File not found.'];
    }

    if (!is_writable($target)) {
        return ['success' => false, 'error' => 'File is not writable.'];
    }

    if (!preg_match('/^[a-f0-9]{40}$/i', $expectedHash)) {
        return ['success' => false, 'error' => 'Missing or invalid file version. Reopen the file before saving.'];
    }

    $currentHash = hash_file('sha1', $target);
    if (!is_string($currentHash) || !hash_equals(strtolower($expectedHash), strtolower($currentHash))) {
        return ['success' => false, 'error' => 'File changed since it was opened. Reload it before saving.', 'conflict' => true];
    }

    if (!appdev_editor_file_extension_allowed(basename($target))) {
        return ['success' => false, 'error' => 'File extension is not editable.'];
    }

    if (strlen($content) > appdev_editor_max_file_bytes()) {
        return ['success' => false, 'error' => 'Content exceeds size limit.'];
    }

    if (!appdev_editor_is_text_content($content)) {
        return ['success' => false, 'error' => 'Binary content is not supported.'];
    }

    $result = file_put_contents($target, $content, LOCK_EX);
    if ($result === false) {
        return ['success' => false, 'error' => 'Unable to save file.'];
    }

    return [
        'success' => true,
        'path' => appdev_editor_relative_path($base, $target),
        'size' => (int) filesize($target),
        'mtime' => (int) filemtime($target),
        'hash' => sha1($content),
    ];
}

function appdev_editor_create(string $scope, string $category, ?string $app, string $path, string $name, string $kind): array
{
    $path = appdev_editor_normalize_path($path);
    if ($path === null) {
        return ['success' => false, 'error' => 'Invalid path.'];
    }

    $name = trim(str_replace(['\\', '/', "\0"], '', $name));
    if ($name === '' || $name === '.' || $name === '..') {
        return ['success' => false, 'error' => 'Invalid name.'];
    }

    [$base, $targetDir, $error] = appdev_editor_resolve_path($scope, $category, $app, $path);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }

    if (!is_dir($targetDir)) {
        return ['success' => false, 'error' => 'Destination path must be a directory.'];
    }

    $target = $targetDir . '/' . $name;

    if (is_link($target)) {
        return ['success' => false, 'error' => 'Symbolic links are not supported by the editor.'];
    }

    if (file_exists($target)) {
        return ['success' => false, 'error' => 'An item with this name already exists.'];
    }

    if ($kind === 'dir') {
        if (!mkdir($target, 0775, true)) {
            return ['success' => false, 'error' => 'Unable to create folder.'];
        }
    } else {
        if (!appdev_editor_file_extension_allowed($name)) {
            return ['success' => false, 'error' => 'File extension is not editable.'];
        }
        if (file_put_contents($target, "") === false) {
            return ['success' => false, 'error' => 'Unable to create file.'];
        }
    }

    return [
        'success' => true,
        'path' => appdev_editor_relative_path($base, $target),
    ];
}

function appdev_editor_rename(string $scope, string $category, ?string $app, string $path, string $newName): array
{
    [$base, $target, $error] = appdev_editor_resolve_path($scope, $category, $app, $path);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }

    if (!file_exists($target)) {
        return ['success' => false, 'error' => 'Path not found.'];
    }

    $newName = trim(str_replace(['\\', '/', "\0"], '', $newName));
    if ($newName === '' || $newName === '.' || $newName === '..') {
        return ['success' => false, 'error' => 'Invalid name.'];
    }

    if (is_file($target) && !appdev_editor_file_extension_allowed($newName)) {
        return ['success' => false, 'error' => 'File extension is not editable.'];
    }

    $dir = dirname($target);
    $newPath = $dir . '/' . $newName;

    if (file_exists($newPath)) {
        return ['success' => false, 'error' => 'Target name already exists.'];
    }

    if (!rename($target, $newPath)) {
        return ['success' => false, 'error' => 'Unable to rename item.'];
    }

    return [
        'success' => true,
        'path' => appdev_editor_relative_path($base, $newPath),
    ];
}

function appdev_editor_delete(string $scope, string $category, ?string $app, string $path): array
{
    [$base, $target, $error] = appdev_editor_resolve_path($scope, $category, $app, $path);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }

    if (!file_exists($target)) {
        return ['success' => false, 'error' => 'Path not found.'];
    }

    if (is_file($target)) {
        if (!unlink($target)) {
            return ['success' => false, 'error' => 'Unable to delete file.'];
        }
    } else {
        $entries = scandir($target);
        if ($entries === false) {
            return ['success' => false, 'error' => 'Unable to inspect folder.'];
        }
        $entries = array_values(array_diff($entries, ['.', '..']));
        if (!empty($entries)) {
            return ['success' => false, 'error' => 'Folder must be empty before deleting.'];
        }

        if (!rmdir($target)) {
            return ['success' => false, 'error' => 'Unable to delete folder.'];
        }
    }

    return ['success' => true];
}


/**
 * Generate one App-scoped framework component using the existing JamilX
 * CLI stub conventions.
 */
function appdev_editor_generate_component(string $app, string $type, string $name, string $description = ''): array
{
    $app = trim($app);
    $type = strtolower(trim($type));
    $name = trim($name);

    if ($app === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $app)) {
        return ['success' => false, 'error' => 'Select a valid app.'];
    }

    $categories = [
        'action' => 'actions',
        'prototype' => 'prototypes',
        'service' => 'services',
        'container' => 'containers',
    ];
    if (!isset($categories[$type])) {
        return ['success' => false, 'error' => 'Unknown generator type.'];
    }

    if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name)) {
        return ['success' => false, 'error' => 'Name must start with a letter and contain only letters, numbers, underscores or hyphens.'];
    }

    $baseName = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $name));
    $className = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $name)));
    $description = trim($description);
    if ($description === '') {
        $description = $className . ' component.';
    }
    $description = substr($description, 0, 240);

    $category = $categories[$type];
    $fileName = $baseName . '.php';
    $projectRoot = realpath(dirname(__DIR__));
    if ($projectRoot === false) {
        return ['success' => false, 'error' => 'Invalid project directory.'];
    }

    $appsDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'Apps';
    if (is_link($appsDirectory)) {
        return ['success' => false, 'error' => 'App directory cannot be a symbolic link.'];
    }
    $appsReal = realpath($appsDirectory);
    if ($appsReal === false || !is_dir($appsReal) || !appdev_editor_path_is_within($projectRoot, $appsReal)) {
        return ['success' => false, 'error' => 'Apps directory is not accessible.'];
    }

    $appDirectory = $appsReal . DIRECTORY_SEPARATOR . $app;
    if (is_link($appDirectory)) {
        return ['success' => false, 'error' => 'App directory cannot be a symbolic link.'];
    }
    $appReal = realpath($appDirectory);
    if ($appReal === false || !is_dir($appReal) || !appdev_editor_path_is_within($appsReal, $appReal)) {
        return ['success' => false, 'error' => 'Selected app directory does not exist.'];
    }

    $categoryDirectory = $appReal . DIRECTORY_SEPARATOR . $category;
    if (is_link($categoryDirectory)) {
        return ['success' => false, 'error' => 'Component directory cannot be a symbolic link.'];
    }
    if (!is_dir($categoryDirectory) && !mkdir($categoryDirectory, 0775)) {
        return ['success' => false, 'error' => 'Unable to create app component directory.'];
    }

    $relative = 'Apps/' . $app . '/' . $category . '/' . $fileName;
    [$base, $target, $error] = appdev_editor_resolve_path('app', $category, $app, $fileName);
    if ($error !== null) {
        return ['success' => false, 'error' => $error];
    }
    if (file_exists($target) || is_link($target)) {
        return ['success' => false, 'error' => 'A component with this name already exists.'];
    }

    $safeDescription = str_replace(['\\', '*/', "\r", "\n"], ['', '* /', ' ', ' '], $description);
    $safeName = var_export($className, true);
    $safeDescriptionValue = var_export($description, true);

    switch ($type) {
        case 'action':
            $content = "<?php\n/**\n * {$safeDescription}\n */\nclass {$className} extends JX_Action implements JX_ActionI\n{\n    public function getAction()\n    {\n        include \"Apps/{$app}/containers/{$baseName}.php\";\n    }\n}\n";
            break;
        case 'service':
            $content = "<?php\n/**\n * {$safeDescription}\n */\nclass {$className} extends JX_Serivce implements JX_service\n{\n    public function main()\n    {\n        include \"Apps/{$app}/containers/{$baseName}.php\";\n    }\n}\n";
            break;
        case 'prototype':
            $content = "<?php\n/**\n * {$safeDescription}\n */\nreturn [\n    'name' => {$safeName},\n    'description' => {$safeDescriptionValue},\n];\n";
            break;
        case 'container':
            $title = htmlspecialchars($className, ENT_QUOTES, 'UTF-8');
            $content = "<?php\n/**\n * {$safeDescription}\n */\n?>\n<div class=\"app-{$baseName}\">\n    <h1>{$title}</h1>\n    <p>Build your app view here.</p>\n</div>\n";
            break;
    }

    if (strlen($content) > appdev_editor_max_file_bytes()) {
        return ['success' => false, 'error' => 'Generated content exceeds the editor size limit.'];
    }

    if (file_put_contents($target, $content, LOCK_EX) === false) {
        return ['success' => false, 'error' => 'Unable to write generated component.'];
    }

    $result = [
        'success' => true,
        'type' => $type,
        'app' => $app,
        'path' => $fileName,
    ];
    appdev_editor_audit('generate-' . $type, 'app', $category, $app, $relative, $result);
    return $result;
}
