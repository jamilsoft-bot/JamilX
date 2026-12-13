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
     * The active Amelio framework instance.
     *
     * @var Amelio|null
     */
    protected static $instance = null;

    /**
     * Register this instance as the shared framework instance.
     */
    public function __construct()
    {
        self::$instance = $this;
    }

    /**
     * Get the shared Amelio framework instance.
     *
     * This accessor is available from functions, class methods, services,
     * actions, containers, prototypes and Apps without relying on the
     * caller's local variable scope.
     *
     * @return Amelio
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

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
