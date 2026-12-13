<?php

/**
 * Optional per-execution context source.
 *
 * Implementations can expose application, service, action, container or
 * prototype data without coupling Amelio to a specific JamilX subsystem.
 * The returned data is used only for the current agent run.
 */
interface AmelioContextProvider
{
    /**
     * Return context data for this execution.
     *
     * @param array $input Caller-supplied context-provider input.
     * @return array
     */
    public function getContext(array $input = []): array;
}
