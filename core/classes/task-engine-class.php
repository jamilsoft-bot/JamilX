<?php

/**
 * JamilX Task Engine.
 *
 * Resolves and executes named PHP function and class tasks declared under /tasks/.
 *
 * This class coordinates execution; it is not an authorization or approval
 * layer. Callers decide which task names to expose and what policies to apply.
 * Task implementations own their operations and may call other tasks through
 * this engine rather than invoking task implementations directly.
 */
class JX_TaskEngine
{
    private $taskDirectory;
    private $executionRegistry = [];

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
     * The tasks directory is the engine's discovery boundary. Authorization,
     * approval, and operation-specific policies belong to the caller.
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
     * Function tasks receive $input and optional $context arguments. Class
     * tasks are instantiated without constructor arguments and must expose a
     * public execute($input, $context = []) method.
     *
     * The task's return value is returned unchanged. Execution failures are
     * re-thrown with task context and the original Throwable as the cause.
     *
     * @param string $taskName PHP function name or class name.
     * @param mixed $input Task input.
     * @param array $context Optional execution context supplied by the caller.
     * @return mixed
     */
    public function run($taskName, $input = null, $context = [])
    {
        if (!is_array($context)) {
            throw new InvalidArgumentException('Task context must be an array.');
        }

        $task = $this->resolve($taskName);

        try {
            if ($task['type'] === 'function') {
                if (!is_callable($task['name'])) {
                    throw new RuntimeException('Resolved task function is not callable.');
                }

                return call_user_func($task['name'], $input, $context);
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
            return $instance->execute($input, $context);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Task execution failed for "' . $task['name'] . '": ' . $exception->getMessage(),
                0,
                $exception
            );
        }
    }

    /**
     * Execute one task and return a structured execution report.
     *
     * Unlike run(), this method captures failures instead of throwing them.
     * The original Throwable is retained in the report for callers that need
     * to inspect or re-throw it; error details are also provided for display
     * or serialization.
     *
     * @param string $taskName
     * @param mixed $input
     * @return array
     */
    public function runWithReport($taskName, $input = null, $context = [])
    {
        $executionId = $this->beginExecution([
            'task' => $taskName,
        ]);

        $this->updateExecutionTask($executionId, 'task', 'running');

        try {
            $result = $this->run($taskName, $input, $context);
            $report = [
                'success' => true,
                'status' => 'completed',
                'task' => $taskName,
                'result' => $result,
                'error' => null,
                'exception' => null,
                'execution_id' => $executionId,
            ];
            $this->updateExecutionTask($executionId, 'task', 'completed', $report);
        } catch (Throwable $exception) {
            $report = $this->createExecutionReport($taskName, $exception);
            $report['status'] = 'failed';
            $report['execution_id'] = $executionId;
            $this->updateExecutionTask($executionId, 'task', 'failed', $report);
        }

        $this->finishExecution($executionId);
        return $report;
    }

    /**
     * Execute task entries one after another.
     *
     * Each entry has the shape: ['name' => 'TaskName', 'input' => $input].
     * Results retain the task entry's numeric position.
     *
     * @param array $tasks
     * @return array
     */
    public function sequential($tasks)
    {
        $tasks = $this->validateTaskCollection($tasks);
        $results = [];

        foreach ($tasks as $index => $task) {
            $results[$index] = $this->run($task['name'], $task['input'], $task['context']);
        }

        return $results;
    }

    /**
     * Execute task entries using cooperative Fiber scheduling.
     *
     * Fibers are started in input order and resumed round-robin whenever they
     * suspend. Tasks must voluntarily suspend (Fiber::suspend()) to yield;
     * blocking I/O and CPU-bound code are not made concurrent automatically.
     *
     * @param array $tasks
     * @return array
     */
    public function parallel($tasks)
    {
        if (!class_exists('Fiber')) {
            throw new RuntimeException('JamilX parallel execution requires PHP 8.1 or newer with Fibers.');
        }

        $tasks = $this->validateTaskCollection($tasks);
        return $this->runFiberBatch($tasks);
    }

    /**
     * Execute ordered stages. Each stage is an array of task entries; a stage
     * completes before the next stage starts. Tasks within a stage use the
     * same cooperative Fiber scheduler as parallel().
     *
     * @param array $steps
     * @return array Results grouped by stage, then task position.
     */
    public function stepByStep($steps)
    {
        if (!is_array($steps)) {
            throw new InvalidArgumentException('Steps must be an array of task stages.');
        }

        $results = [];
        foreach ($steps as $stageIndex => $stage) {
            if (!is_array($stage)) {
                throw new InvalidArgumentException('Each step must be an array of task entries.');
            }

            $results[$stageIndex] = $this->parallel($stage);
        }

        return $results;
    }

    /**
     * Execute tasks when all their declared dependencies have completed.
     *
     * Each task entry must contain a unique "id", "name", and optional
     * "input" and "depends_on" (an array of task IDs). Ready tasks are run
     * together using cooperative Fiber scheduling. Results are keyed by ID.
     *
     * @param array $tasks
     * @return array
     */
    public function linked($tasks)
    {
        if (!is_array($tasks)) {
            throw new InvalidArgumentException('Linked tasks must be an array.');
        }

        $pending = [];
        foreach ($tasks as $task) {
            if (!is_array($task) ||
                !isset($task['id']) || !is_string($task['id']) || trim($task['id']) === '' ||
                !isset($task['name']) || !is_string($task['name'])) {
                throw new InvalidArgumentException('Each linked task requires a non-empty string id and task name.');
            }

            $id = $task['id'];
            if (array_key_exists($id, $pending)) {
                throw new InvalidArgumentException('Duplicate linked task ID: ' . $id);
            }

            $dependencies = isset($task['depends_on']) ? $task['depends_on'] : [];
            if (!is_array($dependencies)) {
                throw new InvalidArgumentException('depends_on must be an array of task IDs.');
            }

            $context = isset($task['context']) ? $task['context'] : [];
            if (!is_array($context)) {
                throw new InvalidArgumentException('Linked task context must be an array.');
            }

            $pending[$id] = [
                'id' => $id,
                'name' => $task['name'],
                'input' => array_key_exists('input', $task) ? $task['input'] : null,
                'context' => $context,
                'depends_on' => array_values(array_unique($dependencies)),
            ];
        }

        foreach ($pending as $id => $task) {
            foreach ($task['depends_on'] as $dependency) {
                if (!is_string($dependency) || !array_key_exists($dependency, $pending)) {
                    throw new InvalidArgumentException(
                        'Task "' . $id . '" depends on an unknown task ID.'
                    );
                }
                if ($dependency === $id) {
                    throw new InvalidArgumentException('A linked task cannot depend on itself: ' . $id);
                }
            }
        }

        $results = [];
        while (count($pending) > 0) {
            $ready = [];
            foreach ($pending as $id => $task) {
                $complete = true;
                foreach ($task['depends_on'] as $dependency) {
                    if (!array_key_exists($dependency, $results)) {
                        $complete = false;
                        break;
                    }
                }

                if ($complete) {
                    $dependencyResults = [];
                    foreach ($task['depends_on'] as $dependency) {
                        $dependencyResults[$dependency] = $results[$dependency];
                    }

                    $context = $task['context'];
                    $context['task_id'] = $id;
                    $context['dependencies'] = $dependencyResults;

                    $ready[$id] = [
                        'name' => $task['name'],
                        'input' => $task['input'],
                        'context' => $context,
                    ];
                }
            }

            if (count($ready) === 0) {
                throw new RuntimeException('Linked task dependencies contain a cycle.');
            }

            $batchResults = $this->parallel(array_values($ready));
            $position = 0;
            foreach (array_keys($ready) as $id) {
                $results[$id] = $batchResults[$position];
                unset($pending[$id]);
                $position++;
            }
        }

        return $results;
    }

    /**
     * Execute sequentially while collecting each task's outcome.
     * Failed tasks do not prevent later entries from running.
     */
    public function sequentialWithReport($tasks)
    {
        $tasks = $this->validateTaskCollection($tasks);
        $reports = [];

        foreach ($tasks as $index => $task) {
            $reports[$index] = $this->runWithReport(
                $task['name'],
                $task['input'],
                $task['context']
            );
        }

        return $reports;
    }

    /**
     * Execute a Fiber batch and collect outcomes without aborting on a task failure.
     */
    public function parallelWithReport($tasks)
    {
        if (!class_exists('Fiber')) {
            throw new RuntimeException('JamilX parallel execution requires PHP 8.1 or newer with Fibers.');
        }

        $tasks = $this->validateTaskCollection($tasks);
        $fibers = [];
        $reports = [];

        foreach ($tasks as $index => $task) {
            $fibers[$index] = new Fiber(function () use ($task) {
                return $this->runWithReport(
                    $task['name'],
                    $task['input'],
                    $task['context']
                );
            });
        }

        foreach ($fibers as $index => $fiber) {
            try {
                $fiber->start();
                if ($fiber->isTerminated()) {
                    $reports[$index] = $fiber->getReturn();
                }
            } catch (Throwable $exception) {
                $reports[$index] = $this->createExecutionReport(
                    $tasks[$index]['name'],
                    $exception
                );
            }
        }

        do {
            $hasSuspendedFiber = false;
            foreach ($fibers as $index => $fiber) {
                if (!$fiber->isSuspended()) {
                    continue;
                }

                $hasSuspendedFiber = true;
                try {
                    $fiber->resume();
                    if ($fiber->isTerminated()) {
                        $reports[$index] = $fiber->getReturn();
                    }
                } catch (Throwable $exception) {
                    $reports[$index] = $this->createExecutionReport(
                        $tasks[$index]['name'],
                        $exception
                    );
                }
            }
        } while ($hasSuspendedFiber);

        ksort($reports);
        return $reports;
    }

    /**
     * Execute ordered stages and report every task outcome.
     * Later stages still run after a failed earlier stage.
     */
    public function stepByStepWithReport($steps)
    {
        if (!is_array($steps)) {
            throw new InvalidArgumentException('Steps must be an array of task stages.');
        }

        $reports = [];
        foreach ($steps as $stageIndex => $stage) {
            $reports[$stageIndex] = $this->parallelWithReport($stage);
        }

        return $reports;
    }

    /**
     * Execute dependency-linked tasks while preserving partial results.
     * Tasks whose dependencies failed or were skipped are marked as skipped.
     */
    public function linkedWithReport($tasks)
    {
        if (!is_array($tasks)) {
            throw new InvalidArgumentException('Linked tasks must be an array.');
        }

        $pending = [];
        foreach ($tasks as $task) {
            if (!is_array($task) ||
                !isset($task['id']) || !is_string($task['id']) || trim($task['id']) === '' ||
                !isset($task['name']) || !is_string($task['name'])) {
                throw new InvalidArgumentException('Each linked task requires a non-empty string id and task name.');
            }

            $id = $task['id'];
            if (array_key_exists($id, $pending)) {
                throw new InvalidArgumentException('Duplicate linked task ID: ' . $id);
            }

            $dependencies = isset($task['depends_on']) ? $task['depends_on'] : [];
            if (!is_array($dependencies)) {
                throw new InvalidArgumentException('depends_on must be an array of task IDs.');
            }

            $context = isset($task['context']) ? $task['context'] : [];
            if (!is_array($context)) {
                throw new InvalidArgumentException('Linked task context must be an array.');
            }

            $pending[$id] = [
                'id' => $id,
                'name' => $task['name'],
                'input' => array_key_exists('input', $task) ? $task['input'] : null,
                'context' => $context,
                'depends_on' => array_values(array_unique($dependencies)),
            ];
        }

        foreach ($pending as $id => $task) {
            foreach ($task['depends_on'] as $dependency) {
                if (!is_string($dependency) || !array_key_exists($dependency, $pending)) {
                    throw new InvalidArgumentException('Task "' . $id . '" depends on an unknown task ID.');
                }
                if ($dependency === $id) {
                    throw new InvalidArgumentException('A linked task cannot depend on itself: ' . $id);
                }
            }
        }

        $reports = [];
        while (count($pending) > 0) {
            $ready = [];
            $skipped = [];

            foreach ($pending as $id => $task) {
                $complete = true;
                $dependencyReports = [];
                foreach ($task['depends_on'] as $dependency) {
                    if (!array_key_exists($dependency, $reports)) {
                        $complete = false;
                        break;
                    }
                    $dependencyReports[$dependency] = $reports[$dependency];
                }

                if (!$complete) {
                    continue;
                }

                $failedDependencies = [];
                foreach ($dependencyReports as $dependency => $report) {
                    if (!$report['success']) {
                        $failedDependencies[] = $dependency;
                    }
                }

                if (count($failedDependencies) > 0) {
                    $skipped[$id] = [
                        'success' => false,
                        'skipped' => true,
                        'task' => $task['name'],
                        'result' => null,
                        'error' => [
                            'type' => 'DependencyFailed',
                            'message' => 'Task skipped because one or more dependencies did not succeed.',
                            'dependencies' => $failedDependencies,
                        ],
                        'exception' => null,
                    ];
                    continue;
                }

                $context = $task['context'];
                $context['task_id'] = $id;
                $context['dependencies'] = [];
                foreach ($dependencyReports as $dependency => $report) {
                    $context['dependencies'][$dependency] = $report['result'];
                }

                $ready[$id] = [
                    'name' => $task['name'],
                    'input' => $task['input'],
                    'context' => $context,
                ];
            }

            foreach ($skipped as $id => $report) {
                $reports[$id] = $report;
                unset($pending[$id]);
            }

            if (count($ready) > 0) {
                $batchReports = $this->parallelWithReport(array_values($ready));
                $position = 0;
                foreach (array_keys($ready) as $id) {
                    $reports[$id] = $batchReports[$position];
                    $reports[$id]['task_id'] = $id;
                    unset($pending[$id]);
                    $position++;
                }
            }

            if (count($ready) === 0 && count($skipped) === 0) {
                throw new RuntimeException('Linked task dependencies contain a cycle.');
            }
        }

        return $reports;
    }

    /**
     * Build a standard failure report from an exception.
     */
    private function createExecutionReport($taskName, Throwable $exception)
    {
        $cause = $exception;
        while ($cause->getPrevious() !== null) {
            $cause = $cause->getPrevious();
        }

        return [
            'success' => false,
            'task' => $taskName,
            'result' => null,
            'error' => [
                'type' => get_class($cause),
                'message' => $cause->getMessage(),
            ],
            'exception' => $exception,
        ];
    }

    /**
     * Register an execution and its task states in the in-memory registry.
     */
    private function beginExecution($tasks)
    {
        $executionId = 'jx_' . bin2hex(random_bytes(12));
        $this->executionRegistry[$executionId] = [
            'execution_id' => $executionId,
            'status' => 'running',
            'started_at' => microtime(true),
            'finished_at' => null,
            'tasks' => [],
        ];

        foreach ($tasks as $key => $taskName) {
            $this->executionRegistry[$executionId]['tasks'][$key] = [
                'task' => $taskName,
                'status' => 'pending',
                'started_at' => null,
                'finished_at' => null,
                'report' => null,
            ];
        }

        return $executionId;
    }

    /**
     * Update one task's lifecycle state.
     */
    private function updateExecutionTask($executionId, $taskKey, $status, $report = null)
    {
        if (!isset($this->executionRegistry[$executionId]['tasks'][$taskKey])) {
            return;
        }

        $task =& $this->executionRegistry[$executionId]['tasks'][$taskKey];
        $task['status'] = $status;

        if ($status === 'running' && $task['started_at'] === null) {
            $task['started_at'] = microtime(true);
        }

        if (in_array($status, ['completed', 'failed', 'skipped'], true)) {
            $task['finished_at'] = microtime(true);
            $task['report'] = $report;
        }

        unset($task);
    }

    /**
     * Mark an execution complete after all registered tasks reach terminal states.
     */
    private function finishExecution($executionId)
    {
        if (!isset($this->executionRegistry[$executionId])) {
            return;
        }

        $hasFailure = false;
        $hasSkipped = false;
        foreach ($this->executionRegistry[$executionId]['tasks'] as $task) {
            if ($task['status'] === 'failed') {
                $hasFailure = true;
            } elseif ($task['status'] === 'skipped') {
                $hasSkipped = true;
            }
        }

        $this->executionRegistry[$executionId]['status'] = $hasFailure
            ? 'failed'
            : ($hasSkipped ? 'completed_with_skips' : 'completed');
        $this->executionRegistry[$executionId]['finished_at'] = microtime(true);
    }

    /**
     * Retrieve a snapshot of an execution and its task lifecycle states.
     */
    public function getExecutionStatus($executionId)
    {
        if (!is_string($executionId) || !isset($this->executionRegistry[$executionId])) {
            return null;
        }

        return $this->executionRegistry[$executionId];
    }

    /**
     * Remove a completed execution from the in-memory registry.
     * Running executions cannot be cleared.
     */
    public function clearExecutionStatus($executionId)
    {
        if (!is_string($executionId) || !isset($this->executionRegistry[$executionId])) {
            return false;
        }

        if ($this->executionRegistry[$executionId]['finished_at'] === null) {
            return false;
        }

        unset($this->executionRegistry[$executionId]);
        return true;
    }

    /**
     * Validate the shared task-entry structure.
     *
     * @param mixed $tasks
     * @return array
     */
    private function validateTaskCollection($tasks)
    {
        if (!is_array($tasks)) {
            throw new InvalidArgumentException('Tasks must be an array.');
        }

        $validated = [];
        foreach ($tasks as $index => $task) {
            if (!is_array($task) || !isset($task['name']) || !is_string($task['name'])) {
                throw new InvalidArgumentException(
                    'Each task entry must contain a string "name" field.'
                );
            }

            $validated[$index] = [
                'name' => $task['name'],
                'input' => array_key_exists('input', $task) ? $task['input'] : null,
                'context' => isset($task['context']) ? $task['context'] : [],
            ];
        }

        return $validated;
    }

    /**
     * Start a batch of tasks and cooperatively resume suspended Fibers.
     *
     * @param array $tasks Validated task entries.
     * @return array
     */
    private function runFiberBatch($tasks)
    {
        $fibers = [];
        $results = [];

        foreach ($tasks as $index => $task) {
            $fibers[$index] = new Fiber(function () use ($task) {
                return $this->run($task['name'], $task['input'], $task['context']);
            });
        }

        foreach ($fibers as $index => $fiber) {
            try {
                $fiber->start();
                if ($fiber->isTerminated()) {
                    $results[$index] = $fiber->getReturn();
                }
            } catch (Throwable $exception) {
                throw new RuntimeException(
                    'Parallel task batch failed at entry ' . $index . ': ' . $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }

        do {
            $hasSuspendedFiber = false;
            foreach ($fibers as $index => $fiber) {
                if (!$fiber->isSuspended()) {
                    continue;
                }

                $hasSuspendedFiber = true;
                try {
                    $fiber->resume();
                    if ($fiber->isTerminated()) {
                        $results[$index] = $fiber->getReturn();
                    }
                } catch (Throwable $exception) {
                    throw new RuntimeException(
                        'Parallel task batch failed at entry ' . $index . ': ' . $exception->getMessage(),
                        0,
                        $exception
                    );
                }
            }
        } while ($hasSuspendedFiber);

        ksort($results);
        return $results;
    }
}
