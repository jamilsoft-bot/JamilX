<?php

/**
 * Amelio — JamilX AI Agent Framework.
 *
 * Providers are integrated through AmelioProviderAdapter. Models are tracked
 * separately by AmelioModelRegistry, allowing multiple models per provider.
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
     * Model registry.
     *
     * @var AmelioModelRegistry
     */
    protected $models;

    /**
     * Register this instance and its built-in provider adapters.
     */
    public function __construct()
    {
        self::$instance = $this;
        $this->models = new AmelioModelRegistry();

        $this->registerAdapter(new AmelioGeminiAdapter());
        $this->registerAdapter(new AmelioHuggingFaceAdapter());

        // Expose the models already configured as defaults by the legacy clients.
        $this->registerModel('gemini.default', 'gemini', 'gemini-3-flash-preview');
        $this->registerModel('huggingface.default', 'huggingface', 'deepseek-ai/DeepSeek-R1');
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
     * Access the model registry.
     *
     * @return AmelioModelRegistry
     */
    public function models()
    {
        return $this->models;
    }

    /**
     * Register a model against an existing provider.
     *
     * @param string $key Stable Amelio model key.
     * @param string $provider Provider adapter name.
     * @param string $modelId Provider-specific model identifier.
     * @param array $metadata Optional model metadata.
     * @return Amelio
     */
    public function registerModel($key, $provider, $modelId, array $metadata = [])
    {
        $provider = strtolower(trim($provider));
        $this->provider($provider);

        $this->models->register($key, $provider, $modelId, $metadata);

        return $this;
    }

    /**
     * Generate using a registered Amelio model key.
     *
     * The model registry resolves the provider and provider-specific model ID.
     * The raw response contract remains unchanged.
     *
     * @param string $modelKey
     * @param array $request
     * @return string
     */
    public function generateWithModel($modelKey, array $request)
    {
        $model = $this->models->get($modelKey);
        $request['model'] = $model['model_id'];

        return $this->provider($model['provider'])->generate($request);
    }

    /**
     * Dispatch using an explicitly selected provider.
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
