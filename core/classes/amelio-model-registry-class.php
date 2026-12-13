<?php

/**
 * Amelio model registry.
 *
 * Stores provider-specific model identifiers behind stable Amelio model keys.
 * Metadata is intentionally open-ended so future model capabilities and
 * configuration can be added without changing the provider adapter contract.
 */
class AmelioModelRegistry
{
    /**
     * Registered models keyed by their Amelio model key.
     *
     * @var array
     */
    protected $models = [];

    /**
     * Register or update a model definition.
     *
     * @param string $key Stable Amelio model key.
     * @param string $provider Registered provider name.
     * @param string $modelId Provider-specific model identifier.
     * @param array $metadata Optional descriptive or capability metadata.
     * @return AmelioModelRegistry
     */
    public function register($key, $provider, $modelId, array $metadata = [])
    {
        $key = trim($key);
        $provider = strtolower(trim($provider));
        $modelId = trim($modelId);

        if ($key === '' || $provider === '' || $modelId === '') {
            throw new InvalidArgumentException('Model key, provider and model identifier are required.');
        }

        $this->models[$key] = [
            'key' => $key,
            'provider' => $provider,
            'model_id' => $modelId,
            'metadata' => $metadata,
        ];

        return $this;
    }

    /**
     * Check whether a model key is registered.
     *
     * @param string $key
     * @return bool
     */
    public function has($key)
    {
        return isset($this->models[$key]);
    }

    /**
     * Retrieve a model definition.
     *
     * @param string $key
     * @return array
     */
    public function get($key)
    {
        if (!$this->has($key)) {
            throw new InvalidArgumentException('Amelio model is not registered: ' . $key);
        }

        return $this->models[$key];
    }

    /**
     * List registered model definitions.
     *
     * @return array
     */
    public function all()
    {
        return $this->models;
    }

    /**
     * Remove a registered model.
     *
     * @param string $key
     * @return bool
     */
    public function remove($key)
    {
        if (!$this->has($key)) {
            return false;
        }

        unset($this->models[$key]);

        return true;
    }
}
