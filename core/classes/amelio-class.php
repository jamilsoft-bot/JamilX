<?php

/**
 * Amelio — JamilX AI Agent Framework.
 *
 * Providers are integrated through AmelioProviderAdapter. New providers can
 * implement that interface and register themselves without modifying the
 * existing provider clients or Amelio's core dispatch logic.
 *
 * Keep this file in core/classes/ for JamilX's existing flat class loader.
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
     * Registered provider adapters, keyed by provider name.
     *
     * @var array
     */
    protected $providers = [];

    /**
     * Register this instance and its built-in provider adapters.
     */
    public function __construct()
    {
        self::$instance = $this;

        $this->registerAdapter(new AmelioGeminiAdapter());
        $this->registerAdapter(new AmelioHuggingFaceAdapter());
    }

    /**
     * Get the shared Amelio framework instance.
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

    /**
     * Register a provider adapter.
     *
     * Custom providers can implement AmelioProviderAdapter and register an
     * instance here. Registering an existing name replaces that adapter.
     *
     * @param AmelioProviderAdapter $adapter
     * @return Amelio
     */
    public function registerAdapter(AmelioProviderAdapter $adapter)
    {
        $name = strtolower(trim($adapter->getName()));

        if ($name === '') {
            throw new InvalidArgumentException('An Amelio provider adapter must have a name.');
        }

        $this->providers[$name] = $adapter;

        return $this;
    }

    /**
     * Retrieve a registered provider adapter.
     *
     * @param string $name
     * @return AmelioProviderAdapter
     */
    public function provider($name)
    {
        $name = strtolower(trim($name));

        if (!isset($this->providers[$name])) {
            throw new InvalidArgumentException('Amelio provider is not registered: ' . $name);
        }

        return $this->providers[$name];
    }

    /**
     * Return the names of all registered providers.
     *
     * @return array
     */
    public function getProviders()
    {
        return array_keys($this->providers);
    }

    /**
     * Dispatch a request through the explicitly selected provider.
     *
     * Request shape: ['prompt' => string, 'model' => string|null,
     * 'system_prompt' => string|null]. The adapter returns the raw provider
     * response; Amelio does not impose a response format at this stage.
     *
     * @param string $provider
     * @param array $request
     * @return string
     */
    public function generate($provider, array $request)
    {
        return $this->provider($provider)->generate($request);
    }
}
