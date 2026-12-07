<?php

/**
 * JamilX Task Engine.
 *
 * Core entry point for executing named task functions and classes defined
 * under the framework's tasks directory.
 *
 * Task resolution and execution strategies are implemented in later phases.
 */
class JX_TaskEngine
{
    /**
     * Execute a named task.
     *
     * @param string $taskName PHP function or class name identifying the task.
     * @param mixed $input Input supplied to the task.
     * @return mixed Task result.
     */
    public function run($taskName, $input = null)
    {
        throw new BadMethodCallException(
            'Task execution is not available yet. The Task Engine interface is initialized.'
        );
    }
}
