<?php

/**
 * JamilX Task Engine.
 *
 * Resolves named PHP function and class tasks declared under /tasks/.
 * Execution strategies and invocation are implemented in later phases.
 */
class JX_TaskEngine
{
    private $taskDirectory;

    public function __construct()
    {
        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'tasks';
        $realDirectory = realpath($directory);
        if ($realDirectory === false || !is_dir($realDirectory)) {
            throw new RuntimeException('The JamilX tasks directory does not exist.');
        }

        $this->taskDirectory = rtrim($realDirectory, DIRECTORY_SEPARATOR);
    }

    /**
     * Resolve a task name to a function or class declared under /tasks/.
     *
     * Task files are inspected before inclusion. Only the PHP file declaring
     * the requested task is loaded; unrelated task files are not included.
     *
     * @param string $taskName PHP function name or class name.
     * @return array Task resolution information.
     */
    public function resolve($taskName)
    {
        if (!is_string($taskName)) {
            throw new InvalidArgumentException('Task name must be a string.');
        }

        $taskName = ltrim(trim($taskName), '\\');
        if ($taskName === '' || !preg_match(
            '/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/',
            $taskName
        )) {
            throw new InvalidArgumentException('Invalid task name.');
        }

        $files = $this->getTaskFiles();
        foreach ($files as $file) {
            $source = file_get_contents($file);
            if ($source === false) {
                throw new RuntimeException('Unable to inspect task file: ' . $file);
            }

            $declaration = $this->findDeclaration($source, $taskName);
            if ($declaration === null) {
                continue;
            }

            try {
                require_once $file;
            } catch (Throwable $exception) {
                throw new RuntimeException(
                    'Unable to load task file: ' . $file,
                    0,
                    $exception
                );
            }

            if ($declaration['type'] === 'function') {
                if (!function_exists($taskName)) {
                    throw new RuntimeException(
                        'The task function was not declared after loading its file.'
                    );
                }

                $reflection = new ReflectionFunction($taskName);
            } else {
                if (!class_exists($taskName, false)) {
                    throw new RuntimeException(
                        'The task class was not declared after loading its file.'
                    );
                }

                $reflection = new ReflectionClass($taskName);
            }

            $declaredFile = $reflection->getFileName();
            $realDeclaredFile = $declaredFile === false ? false : realpath($declaredFile);

            if ($realDeclaredFile === false || !$this->isInsideTaskDirectory($realDeclaredFile)) {
                throw new RuntimeException(
                    'Resolved task is not declared inside the tasks directory.'
                );
            }

            return [
                'name' => $taskName,
                'type' => $declaration['type'],
                'file' => $realDeclaredFile,
            ];
        }

        throw new RuntimeException('Task was not found in the tasks directory: ' . $taskName);
    }

    /**
     * Return PHP files under the tasks directory in deterministic order.
     *
     * Symbolic links are excluded so discovery cannot leave /tasks/.
     *
     * @return array
     */
    private function getTaskFiles()
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $this->taskDirectory,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $item) {
            if (!$item->isFile() || $item->isLink()) {
                continue;
            }

            if (strtolower($item->getExtension()) !== 'php') {
                continue;
            }

            $realFile = realpath($item->getPathname());
            if ($realFile !== false && $this->isInsideTaskDirectory($realFile)) {
                $files[] = $realFile;
            }
        }

        sort($files, SORT_STRING);
        return array_values(array_unique($files));
    }

    /**
     * Check whether a resolved path is inside the configured tasks directory.
     */
    private function isInsideTaskDirectory($path)
    {
        $root = rtrim($this->taskDirectory, DIRECTORY_SEPARATOR);
        if (DIRECTORY_SEPARATOR === '\\\\') {
            $root = strtolower($root);
            $path = strtolower($path);
        }

        return strpos($path, $root . DIRECTORY_SEPARATOR) === 0;
    }

    /**
     * Find a named global or namespaced function/class declaration without
     * executing the file.
     *
     * @return array|null
     */
    private function findDeclaration($source, $taskName)
    {
        $tokens = token_get_all($source);
        $namespace = '';
        $braceDepth = 0;
        $namespaceBraceDepth = null;
        $classBraceDepth = null;
        $pendingClass = false;
        $count = count($tokens);

        for ($index = 0; $index < $count; $index++) {
            $token = $tokens[$index];
            $id = is_array($token) ? $token[0] : null;
            $text = is_array($token) ? $token[1] : $token;

            if ($id === T_NAMESPACE) {
                $namespaceParts = '';
                for ($next = $index + 1; $next < $count; $next++) {
                    $part = $tokens[$next];
                    $partText = is_array($part) ? $part[1] : $part;

                    if ($partText === ';' || $partText === '{') {
                        $index = $next;
                        if ($partText === '{') {
                            $braceDepth++;
                            $namespaceBraceDepth = $braceDepth;
                        } else {
                            $namespaceBraceDepth = null;
                        }
                        break;
                    }

                    if (is_array($part) &&
                        in_array($part[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        continue;
                    }
                    $namespaceParts .= $partText;
                }
                $namespace = trim($namespaceParts, " \\t\\n\\r\\0\\x0B\\\\");
                continue;
            }

            if ($id === T_CLASS) {
                $previous = $this->previousSignificantToken($tokens, $index);
                if ($previous !== T_NEW && $previous !== T_DOUBLE_COLON) {
                    $name = $this->nextDeclarationName($tokens, $index);
                    if ($name !== null && $this->matchesTaskName($namespace, $name, $taskName)) {
                        return ['type' => 'class'];
                    }
                    $pendingClass = true;
                }
            } elseif ($id === T_FUNCTION && $classBraceDepth === null) {
                $name = $this->nextDeclarationName($tokens, $index, true);
                if ($name !== null && $this->matchesTaskName($namespace, $name, $taskName)) {
                    return ['type' => 'function'];
                }
            }

            if ($text === '{') {
                $braceDepth++;
                if ($pendingClass) {
                    $classBraceDepth = $braceDepth;
                    $pendingClass = false;
                }
            } elseif ($text === '}') {
                if ($classBraceDepth !== null && $braceDepth === $classBraceDepth) {
                    $classBraceDepth = null;
                }
                if ($namespaceBraceDepth !== null && $braceDepth === $namespaceBraceDepth) {
                    $namespace = '';
                    $namespaceBraceDepth = null;
                }
                $braceDepth = max(0, $braceDepth - 1);
            }
        }

        return null;
    }

    /**
     * Get the previous meaningful token ID.
     */
    private function previousSignificantToken($tokens, $index)
    {
        for ($cursor = $index - 1; $cursor >= 0; $cursor--) {
            $token = $tokens[$cursor];
            if (is_array($token) &&
                in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            return is_array($token) ? $token[0] : $token;
        }
        return null;
    }

    /**
     * Get a declared function/class name after its declaration token.
     */
    private function nextDeclarationName($tokens, $index, $allowReference = false)
    {
        $count = count($tokens);
        for ($cursor = $index + 1; $cursor < $count; $cursor++) {
            $token = $tokens[$cursor];
            if (is_array($token) &&
                in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            if ($allowReference && $token === '&') {
                continue;
            }

            if (is_array($token) && $token[0] === T_STRING) {
                return $token[1];
            }

            return null;
        }
        return null;
    }

    /**
     * Compare a declaration's fully-qualified name with the requested name.
     */
    private function matchesTaskName($namespace, $declaration, $taskName)
    {
        $qualifiedName = $namespace === ''
            ? $declaration
            : $namespace . '\\' . $declaration;

        return strcasecmp($qualifiedName, ltrim($taskName, '\\')) === 0;
    }

    /**
     * Resolve and execute a task function or task class.
     *
     * Function tasks receive $input as their only argument. Class tasks are
     * instantiated without constructor arguments and must expose a public
     * execute($input) method.
     *
     * The task's return value is returned unchanged. Execution failures are
     * re-thrown with task context and the original Throwable as the cause.
     *
     * @param string $taskName PHP function name or class name.
     * @param mixed $input Task input.
     * @return mixed
     */
    public function run($taskName, $input = null)
    {
        $task = $this->resolve($taskName);

        try {
            if ($task['type'] === 'function') {
                if (!is_callable($task['name'])) {
                    throw new RuntimeException('Resolved task function is not callable.');
                }

                return call_user_func($task['name'], $input);
            }

            $reflection = new ReflectionClass($task['name']);
            if (!$reflection->isInstantiable()) {
                throw new RuntimeException('Task class is not instantiable.');
            }

            if (!$reflection->hasMethod('execute')) {
                throw new RuntimeException('Task class must define a public execute($input) method.');
            }

            $execute = $reflection->getMethod('execute');
            if (!$execute->isPublic()) {
                throw new RuntimeException('Task class execute($input) method must be public.');
            }

            $instance = $reflection->newInstance();
            return $instance->execute($input);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Task execution failed for "' . $task['name'] . '": ' . $exception->getMessage(),
                0,
                $exception
            );
        }
    }
}
