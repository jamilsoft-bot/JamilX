<?php

/**
 * Contract for tools that can be registered with Amelio.
 *
 * Implementations may wrap framework services, application capabilities,
 * external APIs, or other controlled operations.
 */
interface AmelioTool
{
    /**
     * Return a stable, unique tool identifier.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Execute the tool with structured input.
     *
     * @param array $input
     * @return mixed Tool-specific result.
     */
    public function execute(array $input);
}
