<?php

/**
 * Amelio — JamilX AI Agent Framework.
 *
 * This class is the framework-level entry point for Amelio.
 * AI providers, models, agents and other capabilities will be added behind
 * this entry point in subsequent implementation phases.
 *
 * Keep this file in core/classes/ so it is discovered by JamilX's existing
 * flat core class loader. Do not move it into a nested directory unless the
 * loader is deliberately extended to support that directory.
 */
class Amelio
{
    /**
     * Return the framework component name.
     *
     * @return string
     */
    public function getName()
    {
        return 'Amelio';
    }
}
