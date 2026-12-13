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
     * Agent definition registry.
     *
     * @var AmelioAgentRegistry
     */
    protected $agents;

    /**
     * Tool registry.
     *
     * @var AmelioToolRegistry
     */
    protected $tools;

    /** @var AmelioConversationManager */
    protected $conversations;

    /**
     * Register this instance and its built-in provider adapters.
     */
    public function __construct(AmelioConversationStore $conversationStore = null)
    {
        self::$instance = $this;
        $this->models = new AmelioModelRegistry();
        $this->agents = new AmelioAgentRegistry();
        $this->tools = new AmelioToolRegistry();
        $this->conversations = new AmelioConversationManager(
            $conversationStore === null ? new AmelioFileConversationStore() : $conversationStore
        );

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
     * Access the agent definition registry.
     *
     * @return AmelioAgentRegistry
     */
    public function agents()
    {
        return $this->agents;
    }

    /**
     * Register a reusable agent definition.
     *
     * Exactly one routing target is required: model_key or provider.
     * Provider and model references are checked against current registries.
     *
     * @param string $key
     * @param array $definition
     * @return Amelio
     */
    public function registerAgent($key, array $definition)
    {
        $hasModelKey = isset($definition['model_key'])
            && is_string($definition['model_key'])
            && trim($definition['model_key']) !== '';
        $hasProvider = isset($definition['provider'])
            && is_string($definition['provider'])
            && trim($definition['provider']) !== '';

        if ($hasModelKey === $hasProvider) {
            throw new InvalidArgumentException('An Amelio agent requires exactly one of model_key or provider.');
        }

        if ($hasModelKey) {
            if (array_key_exists('model', $definition)) {
                throw new InvalidArgumentException('An agent using model_key cannot also define model.');
            }

            $this->models->get(trim($definition['model_key']));
        } else {
            $this->provider(trim($definition['provider']));

            if (isset($definition['model']) && (!is_string($definition['model']) || trim($definition['model']) === '')) {
                throw new InvalidArgumentException('Agent model must be a non-empty string when supplied.');
            }
        }

        if (isset($definition['system_prompt']) && !is_string($definition['system_prompt'])) {
            throw new InvalidArgumentException('Agent system_prompt must be a string.');
        }

        if (isset($definition['tools'])) {
            if (!is_array($definition['tools'])) {
                throw new InvalidArgumentException('Agent tools must be an array of tool identifiers.');
            }

            $allowedTools = [];

            foreach ($definition['tools'] as $toolName) {
                if (!is_string($toolName) || trim($toolName) === '') {
                    throw new InvalidArgumentException('Agent tool identifiers must be non-empty strings.');
                }

                $allowedTools[] = strtolower(trim($toolName));
            }

            $definition['tools'] = array_values(array_unique($allowedTools));
        }

        $this->agents->register($key, $definition);

        return $this;
    }

    /**
     * Retrieve a configured agent instance.
     *
     * Agent instances are lightweight execution objects; definitions remain
     * stored in the shared registry.
     *
     * @param string $key
     * @return AmelioAgent
     */
    public function agent($key)
    {
        return new AmelioAgent($this, $key, $this->agents->get($key));
    }


    /**
     * Access persistent conversation management.
     *
     * @return AmelioConversationManager
     */
    public function conversations()
    {
        return $this->conversations;
    }

    /**
     * Create a conversation owned by an authenticated App/module user.
     */
    public function createConversation($ownerId, array $metadata = [])
    {
        return $this->conversations->create($ownerId, $metadata);
    }

    /**
     * Replace the conversation backend without changing agent APIs.
     */
    public function setConversationStore(AmelioConversationStore $store)
    {
        $this->conversations->setStore($store);
        return $this;
    }

    /**
     * Execute an Amelio agent through JamilX's existing Task Engine.
     *
     * @param string $agentKey
     * @param string $prompt
     * @param array $options Agent run options.
     * @param array $context Task Engine execution context.
     * @return mixed
     */
    public function runTask($agentKey, $prompt, array $options = [], array $context = [])
    {
        if (!isset($GLOBALS['TASK_ENGINE']) || !($GLOBALS['TASK_ENGINE'] instanceof JX_TaskEngine)) {
            throw new RuntimeException('JamilX Task Engine is not available.');
        }

        return $GLOBALS['TASK_ENGINE']->run(
            'AmelioAgentTask',
            [
                'agent' => $agentKey,
                'prompt' => $prompt,
                'options' => $options,
            ],
            $context
        );
    }

    /**
     * Execute an Amelio agent task and return the Task Engine execution report.
     */
    public function runTaskWithReport($agentKey, $prompt, array $options = [], array $context = [])
    {
        if (!isset($GLOBALS['TASK_ENGINE']) || !($GLOBALS['TASK_ENGINE'] instanceof JX_TaskEngine)) {
            throw new RuntimeException('JamilX Task Engine is not available.');
        }

        return $GLOBALS['TASK_ENGINE']->runWithReport(
            'AmelioAgentTask',
            [
                'agent' => $agentKey,
                'prompt' => $prompt,
                'options' => $options,
            ],
            $context
        );
    }

    /**
     * Execute an agent turn in an existing conversation through Task Engine.
     */
    public function runConversationTask($agentKey, $conversationId, $ownerId, $message, array $options = [], array $context = [])
    {
        if (!isset($GLOBALS['TASK_ENGINE']) || !($GLOBALS['TASK_ENGINE'] instanceof JX_TaskEngine)) {
            throw new RuntimeException('JamilX Task Engine is not available.');
        }

        return $GLOBALS['TASK_ENGINE']->run(
            'AmelioAgentTask',
            [
                'agent' => $agentKey,
                'prompt' => $message,
                'conversation_id' => $conversationId,
                'owner_id' => $ownerId,
                'options' => $options,
            ],
            $context
        );
    }

    /**
     * Execute a conversation turn and return its Task Engine execution report.
     */
    public function runConversationTaskWithReport($agentKey, $conversationId, $ownerId, $message, array $options = [], array $context = [])
    {
        if (!isset($GLOBALS['TASK_ENGINE']) || !($GLOBALS['TASK_ENGINE'] instanceof JX_TaskEngine)) {
            throw new RuntimeException('JamilX Task Engine is not available.');
        }

        return $GLOBALS['TASK_ENGINE']->runWithReport(
            'AmelioAgentTask',
            [
                'agent' => $agentKey,
                'prompt' => $message,
                'conversation_id' => $conversationId,
                'owner_id' => $ownerId,
                'options' => $options,
            ],
            $context
        );
    }

    /**
     * Access the tool registry.
     *
     * @return AmelioToolRegistry
     */
    public function tools()
    {
        return $this->tools;
    }

    /**
     * Register a tool implementation.
     *
     * @param AmelioTool $tool
     * @return Amelio
     */
    public function registerTool(AmelioTool $tool)
    {
        $this->tools->register($tool);

        return $this;
    }

    /**
     * Execute a registered tool by name.
     *
     * This is a direct framework operation. Agent-level execution applies
     * the agent's own explicit tool allowlist before reaching this method.
     *
     * @param string $name
     * @param array $input
     * @return mixed
     */
    public function executeTool($name, array $input = [])
    {
        return $this->tools->execute($name, $input);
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
     * Run a provider-independent text generation operation.
     *
     * Supply exactly one routing option:
     * - model_key: a registered Amelio model key; or
     * - provider: an explicitly registered provider name, with optional
     *   provider-specific model identifier in model.
     *
     * The operation validates the common request shape and preserves the
     * provider's raw response. It does not choose a default provider, perform
     * fallback, normalize responses, or persist conversation state.
     *
     * @param array $request
     * @return string
     */
    public function complete(array $request)
    {
        if (!isset($request['prompt']) || !is_string($request['prompt']) || trim($request['prompt']) === '') {
            throw new InvalidArgumentException('Amelio completion requires a non-empty string prompt.');
        }

        if (isset($request['system_prompt']) && !is_string($request['system_prompt'])) {
            throw new InvalidArgumentException('Amelio system_prompt must be a string.');
        }

        $hasModelKey = isset($request['model_key']) && is_string($request['model_key']) && trim($request['model_key']) !== '';
        $hasProvider = isset($request['provider']) && is_string($request['provider']) && trim($request['provider']) !== '';

        if ($hasModelKey === $hasProvider) {
            throw new InvalidArgumentException('Amelio completion requires exactly one of model_key or provider.');
        }

        $providerRequest = [
            'prompt' => $request['prompt'],
        ];

        if (array_key_exists('system_prompt', $request)) {
            $providerRequest['system_prompt'] = $request['system_prompt'];
        }

        if ($hasModelKey) {
            if (array_key_exists('model', $request)) {
                throw new InvalidArgumentException('Do not provide model when using model_key; the model registry resolves it.');
            }

            return $this->generateWithModel(trim($request['model_key']), $providerRequest);
        }

        if (isset($request['model'])) {
            if (!is_string($request['model']) || trim($request['model']) === '') {
                throw new InvalidArgumentException('Amelio model must be a non-empty string when supplied.');
            }

            $providerRequest['model'] = $request['model'];
        }

        return $this->generate(trim($request['provider']), $providerRequest);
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
